<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * M-Pesa Tanzania (Vodacom Daraja API) client.
 *
 * Implements the Customer to Business (C2B) flow for collecting
 * membership fees via M-Pesa STK push.
 *
 * Configuration (under MemberOS → Settings):
 *   mpesa_enabled       — boolean
 *   mpesa_env           — 'sandbox' or 'production'
 *   mpesa_api_key
 *   mpesa_api_secret
 *   mpesa_short_code    — paybill / business short code
 *   mpesa_passkey       — STK push initiator passkey
 *
 * Callback endpoint registered at /?memberos_mpesa_callback=1
 *
 * NOTE: Vodacom Tanzania's API URLs differ slightly from M-Pesa Kenya.
 * This client uses Vodacom Tanzania's openapi.m-pesa.com endpoints.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Mpesa {

    const ENDPOINT_SANDBOX    = 'https://openapi.m-pesa.com/sandbox';
    const ENDPOINT_PRODUCTION = 'https://openapi.m-pesa.com/openapi';

    public function register_callback_endpoint() {
        add_action( 'init', array( $this, 'maybe_handle_callback' ), 1 );
    }

    public static function enabled() {
        return (bool) MOS_Helpers::setting( 'mpesa_enabled', 0 );
    }

    public static function endpoint() {
        $env = MOS_Helpers::setting( 'mpesa_env', 'sandbox' );
        return $env === 'production' ? self::ENDPOINT_PRODUCTION : self::ENDPOINT_SANDBOX;
    }

    /**
     * Encrypt API key with Vodacom's public RSA key to produce Bearer token.
     * (Standard Vodacom Daraja flow.)
     */
    public static function session_token() {
        $cache_key = 'memberos_mpesa_token_' . md5( MOS_Helpers::setting( 'mpesa_api_key', '' ) );
        $cached = get_transient( $cache_key );
        if ( $cached ) return $cached;

        $api_key    = MOS_Helpers::setting( 'mpesa_api_key', '' );
        $public_key = MOS_Helpers::setting( 'mpesa_public_key', '' );
        if ( ! $api_key || ! $public_key ) {
            return new WP_Error( 'mpesa_no_creds', 'M-Pesa credentials not configured' );
        }

        // Encrypt API key with the public key
        $key_resource = openssl_pkey_get_public( $public_key );
        if ( ! $key_resource ) {
            return new WP_Error( 'mpesa_bad_key', 'Invalid M-Pesa public key' );
        }
        $encrypted = '';
        openssl_public_encrypt( $api_key, $encrypted, $key_resource, OPENSSL_PKCS1_PADDING );
        $bearer = base64_encode( $encrypted );

        // Request session
        $url = self::endpoint() . '/getSession/';
        $resp = wp_remote_get( $url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $bearer,
                'Content-Type'  => 'application/json',
                'Origin'        => '*',
            ),
            'timeout' => 20,
        ) );
        if ( is_wp_error( $resp ) ) return $resp;
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( empty( $body['output_SessionID'] ) ) {
            return new WP_Error( 'mpesa_no_session', 'No session in response' );
        }
        $session = $body['output_SessionID'];

        // Now encrypt session_id to get the actual bearer
        openssl_public_encrypt( $session, $encrypted2, $key_resource, OPENSSL_PKCS1_PADDING );
        $session_bearer = base64_encode( $encrypted2 );

        set_transient( $cache_key, $session_bearer, 50 * MINUTE_IN_SECONDS );
        return $session_bearer;
    }

    /**
     * Initiate a C2B single-stage payment (STK push).
     */
    public static function stk_push( $args ) {
        if ( ! self::enabled() ) return new WP_Error( 'mpesa_disabled', 'M-Pesa not enabled' );

        $defaults = array(
            'msisdn'       => '',
            'amount'       => 0,
            'reference'    => '',
            'invoice_id'   => 0,
            'institution_id' => 0,
        );
        $a = wp_parse_args( $args, $defaults );

        $token = self::session_token();
        if ( is_wp_error( $token ) ) return $token;

        $payload = array(
            'input_Amount'           => (string) (int) $a['amount'],
            'input_Country'          => 'TZN',
            'input_Currency'         => 'TZS',
            'input_CustomerMSISDN'   => preg_replace( '/[^0-9]/', '', $a['msisdn'] ),
            'input_ServiceProviderCode' => MOS_Helpers::setting( 'mpesa_short_code', '' ),
            'input_ThirdPartyConversationID' => 'MOS' . time() . wp_rand( 100, 999 ),
            'input_TransactionReference'   => $a['reference'],
            'input_PurchasedItemsDesc'     => 'Annual membership · ' . $a['reference'],
        );

        $url = self::endpoint() . '/c2bPayment/singleStage/';
        $resp = wp_remote_post( $url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
                'Origin'        => '*',
            ),
            'body'    => wp_json_encode( $payload ),
            'timeout' => 30,
        ) );
        if ( is_wp_error( $resp ) ) return $resp;

        $body = json_decode( wp_remote_retrieve_body( $resp ), true );

        MOS_Audit::log( 'mpesa_stk_push', (int) $a['institution_id'], array(
            'invoice_id' => $a['invoice_id'],
            'msisdn'     => $a['msisdn'],
            'amount'     => $a['amount'],
            'response'   => $body,
        ) );

        return $body;
    }

    /**
     * Handle the M-Pesa callback (transaction confirmation).
     *
     * Authentication is enforced via TWO independent mechanisms:
     *   1. A shared secret in the URL (mpesa_callback_secret setting)
     *   2. An optional IP whitelist (mpesa_allowed_ips setting)
     *
     * If neither is configured the callback rejects ALL requests by default.
     * This prevents anyone from POSTing a fake payload to mark an
     * invoice paid.
     */
    public function maybe_handle_callback() {
        if ( empty( $_GET['memberos_mpesa_callback'] ) ) return;

        // 1. Shared secret verification
        $expected_secret = MOS_Helpers::setting( 'mpesa_callback_secret', '' );
        $provided_secret = sanitize_text_field( wp_unslash( $_GET['memberos_mpesa_callback'] ?? '' ) );

        // If the secret hasn't been generated yet, reject and log.
        if ( empty( $expected_secret ) || $expected_secret === '1' ) {
            MOS_Audit::log( 'mpesa_callback_no_secret', null, array(
                'ip' => MOS_Audit::ip(),
                'received_secret' => $provided_secret,
            ) );
            status_header( 403 );
            wp_send_json( array( 'output_ResponseCode' => 'INS-998', 'output_ResponseDesc' => 'Callback not configured' ) );
        }

        if ( ! hash_equals( $expected_secret, $provided_secret ) ) {
            MOS_Audit::log( 'mpesa_callback_bad_secret', null, array(
                'ip' => MOS_Audit::ip(),
            ) );
            status_header( 403 );
            wp_send_json( array( 'output_ResponseCode' => 'INS-999', 'output_ResponseDesc' => 'Unauthorised' ) );
        }

        // 2. IP whitelist (optional but recommended)
        $allowed_ips = trim( (string) MOS_Helpers::setting( 'mpesa_allowed_ips', '' ) );
        if ( $allowed_ips ) {
            $ips = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", '', $allowed_ips ) ) ) );
            $client = MOS_Audit::ip();
            if ( ! in_array( $client, $ips, true ) ) {
                MOS_Audit::log( 'mpesa_callback_bad_ip', null, array( 'ip' => $client ) );
                status_header( 403 );
                wp_send_json( array( 'output_ResponseCode' => 'INS-997', 'output_ResponseDesc' => 'Source not allowed' ) );
            }
        }

        $raw = file_get_contents( 'php://input' );
        $payload = json_decode( $raw, true );

        if ( ! is_array( $payload ) ) {
            status_header( 400 );
            wp_send_json( array( 'output_ResponseCode' => 'INS-0', 'output_ResponseDesc' => 'Invalid payload' ) );
        }

        $reference = isset( $payload['input_TransactionReference'] ) ? sanitize_text_field( $payload['input_TransactionReference'] ) : '';
        $msisdn    = isset( $payload['input_CustomerMSISDN'] ) ? preg_replace( '/[^0-9]/', '', $payload['input_CustomerMSISDN'] ) : '';
        $amount    = isset( $payload['input_Amount'] ) && is_numeric( $payload['input_Amount'] ) ? (float) $payload['input_Amount'] : 0;
        $conv_id   = isset( $payload['input_TransactionID'] ) ? sanitize_text_field( $payload['input_TransactionID'] ) :
                     ( isset( $payload['input_ThirdPartyConversationID'] ) ? sanitize_text_field( $payload['input_ThirdPartyConversationID'] ) : '' );

        // Find invoice by reference (we use invoice_no as reference)
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mos_invoices WHERE invoice_no=%s LIMIT 1",
            $reference
        ) );

        if ( $invoice && $invoice->status !== 'paid' ) {
            // Amount sanity check — must match invoice total within 1 unit tolerance
            if ( abs( (float) $invoice->total - $amount ) > 1 ) {
                MOS_Audit::log( 'mpesa_amount_mismatch', $invoice->institution_id, array(
                    'invoice_id' => $invoice->id,
                    'invoice_total' => (float) $invoice->total,
                    'received_amount' => $amount,
                ) );
                // Still acknowledge to Vodacom; but DO NOT mark paid
                wp_send_json( array(
                    'output_ResponseCode' => 'INS-0',
                    'output_ResponseDesc' => 'Acknowledged (amount mismatch — manual review queued)',
                ) );
            }

            MOS_Payments::record_payment( $invoice->id, array(
                'amount'    => $amount,
                'method'    => 'mpesa',
                'reference' => $conv_id ?: $msisdn,
                'paid_at'   => current_time( 'mysql' ),
                'notes'     => 'M-Pesa callback · MSISDN: ' . $msisdn,
            ) );
        }

        MOS_Audit::log( 'mpesa_callback', $invoice ? $invoice->institution_id : null, $payload );

        wp_send_json( array(
            'output_ResponseCode' => 'INS-0',
            'output_ResponseDesc' => 'Request processed successfully',
        ) );
    }

    /**
     * Render the MemberOS → M-Pesa admin settings.
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );

        // Generate callback secret if missing or rotate on request
        if ( isset( $_GET['rotate_secret'] ) && check_admin_referer( 'mos_mpesa_rotate' ) ) {
            MOS_Helpers::set_setting( 'mpesa_callback_secret', wp_generate_password( 32, false, false ) );
            echo '<div class="notice notice-success"><p>✓ Callback secret rotated.</p></div>';
        }
        $secret = MOS_Helpers::setting( 'mpesa_callback_secret', '' );
        if ( empty( $secret ) || $secret === '1' ) {
            $secret = wp_generate_password( 32, false, false );
            MOS_Helpers::set_setting( 'mpesa_callback_secret', $secret );
        }

        if ( ! empty( $_POST['memberos_mpesa_save'] ) && check_admin_referer( 'mos_mpesa_save' ) ) {
            $keys = array( 'mpesa_enabled','mpesa_env','mpesa_api_key','mpesa_api_secret','mpesa_short_code','mpesa_passkey','mpesa_public_key','mpesa_allowed_ips','mobile_money_instructions','bank_details' );
            foreach ( $keys as $k ) {
                if ( $k === 'mpesa_enabled' ) {
                    MOS_Helpers::set_setting( $k, isset( $_POST[ $k ] ) ? 1 : 0 );
                } else {
                    MOS_Helpers::set_setting( $k, sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) );
                }
            }
            echo '<div class="notice notice-success"><p>✓ Saved.</p></div>';
        }
        $callback_url = home_url( '/?memberos_mpesa_callback=' . $secret );
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'M-Pesa Tanzania (Vodacom Daraja API)', MEMBEROS_TEXTDOMAIN ); ?>
            <span style="font-size:.55em;color:#c97a1a;background:#fdf4e3;padding:.2em .8em;border-radius:3px;vertical-align:middle;margin-left:.5em;">BETA</span>
          </h1>
          <div class="notice notice-warning inline" style="margin:1em 0;padding:.75em 1em;">
            <p><strong><?php esc_html_e( 'BETA — sandbox test required before production use.', MEMBEROS_TEXTDOMAIN ); ?></strong>
            <?php esc_html_e( 'The Daraja API client has not yet been verified end-to-end against Vodacom Tanzania\'s production environment. Configure sandbox credentials first, run a test transaction, then switch to production only after the sandbox flow works.', MEMBEROS_TEXTDOMAIN ); ?></p>
          </div>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Callback URL (REQUIRED — register this in M-Pesa portal)', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <p><code style="background:#f7f3ea;padding:.5em .8em;display:block;word-break:break-all;border-left:3px solid #c9a227;"><?php echo esc_html( $callback_url ); ?></code></p>
            <p class="description"><?php esc_html_e( 'This URL includes a 32-char shared secret. Requests without the exact secret are rejected. Treat this URL as confidential.', MEMBEROS_TEXTDOMAIN ); ?></p>
            <p>
              <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'rotate_secret', '1' ), 'mos_mpesa_rotate' ) ); ?>" class="button" onclick="return confirm('<?php esc_attr_e( 'Rotating will require you to update the URL in the M-Pesa portal. Continue?', MEMBEROS_TEXTDOMAIN ); ?>');"><?php esc_html_e( '↻ Rotate secret', MEMBEROS_TEXTDOMAIN ); ?></a>
            </p>
          </div>

          <form method="post">
            <?php wp_nonce_field( 'mos_mpesa_save' ); ?>
            <input type="hidden" name="memberos_mpesa_save" value="1">
            <table class="form-table"><tbody>
              <tr><th><?php esc_html_e( 'Enable M-Pesa', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><label><input type="checkbox" name="mpesa_enabled" value="1" <?php checked( MOS_Helpers::setting( 'mpesa_enabled', 0 ), 1 ); ?>> <?php esc_html_e( 'Active', MEMBEROS_TEXTDOMAIN ); ?></label></td></tr>
              <tr><th><?php esc_html_e( 'Environment', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td>
                  <select name="mpesa_env">
                    <option value="sandbox" <?php selected( MOS_Helpers::setting( 'mpesa_env', 'sandbox' ), 'sandbox' ); ?>><?php esc_html_e( 'Sandbox (testing)', MEMBEROS_TEXTDOMAIN ); ?></option>
                    <option value="production" <?php selected( MOS_Helpers::setting( 'mpesa_env' ), 'production' ); ?>><?php esc_html_e( 'Production (live)', MEMBEROS_TEXTDOMAIN ); ?></option>
                  </select>
                </td></tr>
              <tr><th><?php esc_html_e( 'API key', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><input type="text" name="mpesa_api_key" value="<?php echo esc_attr( MOS_Helpers::setting( 'mpesa_api_key' ) ); ?>" class="regular-text"></td></tr>
              <tr><th><?php esc_html_e( 'API secret', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><input type="password" name="mpesa_api_secret" value="<?php echo esc_attr( MOS_Helpers::setting( 'mpesa_api_secret' ) ); ?>" class="regular-text"></td></tr>
              <tr><th><?php esc_html_e( 'Business short code', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><input type="text" name="mpesa_short_code" value="<?php echo esc_attr( MOS_Helpers::setting( 'mpesa_short_code' ) ); ?>" class="small-text"></td></tr>
              <tr><th><?php esc_html_e( 'Passkey', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><input type="text" name="mpesa_passkey" value="<?php echo esc_attr( MOS_Helpers::setting( 'mpesa_passkey' ) ); ?>" class="regular-text"></td></tr>
              <tr><th><?php esc_html_e( 'Public key (PEM format)', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><textarea name="mpesa_public_key" rows="8" class="large-text code"><?php echo esc_textarea( MOS_Helpers::setting( 'mpesa_public_key' ) ); ?></textarea>
                  <p class="description"><?php esc_html_e( 'Paste the Vodacom-provided RSA public key including the -----BEGIN PUBLIC KEY----- header and footer.', MEMBEROS_TEXTDOMAIN ); ?></p></td></tr>
              <tr><th><?php esc_html_e( 'Allowed source IPs (one per line)', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><textarea name="mpesa_allowed_ips" rows="4" class="large-text code"><?php echo esc_textarea( MOS_Helpers::setting( 'mpesa_allowed_ips', '' ) ); ?></textarea>
                  <p class="description"><?php esc_html_e( 'Optional but strongly recommended. Restrict callbacks to Vodacom-published IPs. Leave blank to allow any IP (the shared secret in the URL is still required).', MEMBEROS_TEXTDOMAIN ); ?></p></td></tr>
              <tr><th><?php esc_html_e( 'Mobile money instructions (for unpaid invoices)', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><textarea name="mobile_money_instructions" rows="3" class="large-text"><?php echo esc_textarea( MOS_Helpers::setting( 'mobile_money_instructions', '' ) ); ?></textarea></td></tr>
              <tr><th><?php esc_html_e( 'Bank details (for unpaid invoices)', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><textarea name="bank_details" rows="3" class="large-text"><?php echo esc_textarea( MOS_Helpers::setting( 'bank_details', '' ) ); ?></textarea></td></tr>
            </tbody></table>
            <?php submit_button( __( 'Save M-Pesa settings', MEMBEROS_TEXTDOMAIN ) ); ?>
          </form>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Security model', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <ol style="line-height:1.7;">
              <li><strong><?php esc_html_e( 'Shared-secret callback URL.', MEMBEROS_TEXTDOMAIN ); ?></strong> <?php esc_html_e( 'A 32-character random secret is embedded in the callback URL. Requests without the exact secret return HTTP 403.', MEMBEROS_TEXTDOMAIN ); ?></li>
              <li><strong><?php esc_html_e( 'Optional IP allow-list.', MEMBEROS_TEXTDOMAIN ); ?></strong> <?php esc_html_e( 'Requests from IPs not in the allow-list return HTTP 403.', MEMBEROS_TEXTDOMAIN ); ?></li>
              <li><strong><?php esc_html_e( 'Amount sanity check.', MEMBEROS_TEXTDOMAIN ); ?></strong> <?php esc_html_e( 'If the callback amount differs from the invoice total by more than 1 unit, the invoice is NOT marked paid and the discrepancy is logged for manual review.', MEMBEROS_TEXTDOMAIN ); ?></li>
              <li><strong><?php esc_html_e( 'Full audit trail.', MEMBEROS_TEXTDOMAIN ); ?></strong> <?php esc_html_e( 'Every callback (success, bad-secret, bad-IP, amount-mismatch) is logged in MemberOS → Audit Log.', MEMBEROS_TEXTDOMAIN ); ?></li>
            </ol>
          </div>
        </div>
        <?php
    }
}
