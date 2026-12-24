<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Membership Application.
 *
 * Shortcode: [memberos_apply]
 *
 * Phase 1: Single-page application form that creates a draft
 * mos_institution post with status=submitted and emails the Secretariat.
 *
 * Phase 2 will add: multi-step wizard, document uploads, Code of Conduct
 * e-signature, automated tier suggestion, payment of pro-rated first fee.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Application {

    public function __construct() {
        add_shortcode( 'memberos_apply', array( $this, 'render' ) );
        add_action( 'admin_post_mos_submit_application',        array( $this, 'handle_submit' ) );
        add_action( 'admin_post_nopriv_mos_submit_application', array( $this, 'handle_submit' ) );
    }

    public function render( $atts = array() ) {
        if ( ! MOS_Helpers::setting( 'applications_open', 1 ) ) {
            return '<div class="mos-notice">' . esc_html__( 'Membership applications are currently closed. Please contact the Secretariat.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }

        ob_start();
        $org = MOS_Helpers::setting( 'org_name', get_bloginfo( 'name' ) );
        ?>
        <div class="mos-apply">
          <?php $pdf = get_option( 'mos_application_pdf', '' ); if ( $pdf ) : ?><p>Choose one method: complete the online form below, or <a href="<?php echo esc_url( $pdf ); ?>">download the blank membership form</a>.</p><?php endif; ?>
          <header class="mos-apply__head">
            <span class="mos-eyebrow"><?php esc_html_e( 'Apply for membership', MEMBEROS_TEXTDOMAIN ); ?></span>
            <h2><?php printf( esc_html__( 'Join %s', MEMBEROS_TEXTDOMAIN ), esc_html( $org ) ); ?></h2>
            <p class="mos-muted"><?php esc_html_e( 'Complete the form below. The Secretariat will review your application and respond within 10 working days. You will be required to sign the Code of Conduct and pay the annual fee on approval.', MEMBEROS_TEXTDOMAIN ); ?></p>
          </header>

          <?php if ( isset( $_GET['submitted'] ) ) : ?>
            <div class="mos-notice mos-notice--ok">
              <strong>✓ <?php esc_html_e( 'Application received.', MEMBEROS_TEXTDOMAIN ); ?></strong><br>
              <?php esc_html_e( 'We will be in touch by email shortly.', MEMBEROS_TEXTDOMAIN ); ?>
            </div>
          <?php else : ?>

          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mos-form mos-apply-form">
            <input type="hidden" name="action" value="mos_submit_application">
            <input type="hidden" name="mos_t0" value="<?php echo esc_attr( time() ); ?>">
            <?php wp_nonce_field( 'mos_apply', 'mos_apply_nonce' ); ?>

            <!-- Honeypot — humans don't fill this; bots do -->
            <div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
              <label>Website (leave blank):<input type="text" name="mos_website_url" autocomplete="off" tabindex="-1"></label>
            </div>

            <fieldset>
              <legend><?php esc_html_e( '1 · Institution', MEMBEROS_TEXTDOMAIN ); ?></legend>
              <div class="mos-form-grid">
                <label class="mos-field"><span><?php esc_html_e( 'Legal name *', MEMBEROS_TEXTDOMAIN ); ?></span><input type="text" name="legal_name" required></label>
                <label class="mos-field"><span><?php esc_html_e( 'Trading / public name', MEMBEROS_TEXTDOMAIN ); ?></span><input type="text" name="trading_name"></label>
                <label class="mos-field"><span><?php esc_html_e( 'Registration number *', MEMBEROS_TEXTDOMAIN ); ?></span><input type="text" name="registration_no" required></label>
                <label class="mos-field"><span><?php esc_html_e( 'Year established', MEMBEROS_TEXTDOMAIN ); ?></span><input type="number" name="year_established" min="1900" max="<?php echo (int) date('Y'); ?>"></label>
                <label class="mos-field"><span><?php esc_html_e( 'Legal form *', MEMBEROS_TEXTDOMAIN ); ?></span>
                  <select name="legal_form" required>
                    <option value=""><?php esc_html_e( '— Select —', MEMBEROS_TEXTDOMAIN ); ?></option>
                    <?php foreach ( MOS_Helpers::legal_forms() as $k => $v ) : ?>
                      <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="mos-field"><span><?php esc_html_e( 'Website', MEMBEROS_TEXTDOMAIN ); ?></span><input type="url" name="website" placeholder="https://"></label>
              </div>
            </fieldset>

            <fieldset>
              <legend><?php esc_html_e( '2 · Membership tier', MEMBEROS_TEXTDOMAIN ); ?></legend>
              <div class="mos-tier-pick">
              <?php foreach ( MOS_Helpers::tiers() as $k => $t ) : ?>
                <label class="mos-tier-option">
                  <input type="radio" name="tier" value="<?php echo esc_attr( $k ); ?>" required>
                  <div>
                    <strong><?php echo esc_html( $t['label'] ); ?></strong>
                    <p><?php echo esc_html( $t['description'] ?? '' ); ?></p>
                    <?php if ( ! empty( $t['fee'] ) ) : ?>
                      <span class="mos-tier-fee"><?php echo esc_html( MOS_Helpers::money( $t['fee'] ) ); ?> / <?php esc_html_e( 'year', MEMBEROS_TEXTDOMAIN ); ?></span>
                    <?php endif; ?>
                  </div>
                </label>
              <?php endforeach; ?>
              </div>
            </fieldset>

            <fieldset>
              <legend><?php esc_html_e( '3 · Location', MEMBEROS_TEXTDOMAIN ); ?></legend>
              <div class="mos-form-grid">
                <label class="mos-field"><span><?php esc_html_e( 'HQ region *', MEMBEROS_TEXTDOMAIN ); ?></span>
                  <select name="hq_region" required>
                    <option value=""><?php esc_html_e( '— Select —', MEMBEROS_TEXTDOMAIN ); ?></option>
                    <?php foreach ( MOS_Helpers::regions() as $r ) : ?>
                      <option value="<?php echo esc_attr( $r ); ?>"><?php echo esc_html( $r ); ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="mos-field"><span><?php esc_html_e( 'HQ district', MEMBEROS_TEXTDOMAIN ); ?></span><input type="text" name="hq_district"></label>
                <label class="mos-field mos-field--full"><span><?php esc_html_e( 'Street address', MEMBEROS_TEXTDOMAIN ); ?></span><input type="text" name="hq_street"></label>
              </div>
            </fieldset>

            <fieldset>
              <legend><?php esc_html_e( '4 · Primary contact', MEMBEROS_TEXTDOMAIN ); ?></legend>
              <div class="mos-form-grid">
                <label class="mos-field"><span><?php esc_html_e( 'CEO / MD name *', MEMBEROS_TEXTDOMAIN ); ?></span><input type="text" name="ceo_name" required></label>
                <label class="mos-field"><span><?php esc_html_e( 'CEO / MD email *', MEMBEROS_TEXTDOMAIN ); ?></span><input type="email" name="ceo_email" required></label>
                <label class="mos-field"><span><?php esc_html_e( 'CEO / MD phone', MEMBEROS_TEXTDOMAIN ); ?></span><input type="text" name="ceo_phone"></label>
                <label class="mos-field"><span><?php esc_html_e( 'Main institutional email', MEMBEROS_TEXTDOMAIN ); ?></span><input type="email" name="main_email"></label>
              </div>
            </fieldset>

            <fieldset>
              <legend><?php esc_html_e( '5 · About', MEMBEROS_TEXTDOMAIN ); ?></legend>
              <label class="mos-field"><span><?php esc_html_e( 'Brief description of your institution', MEMBEROS_TEXTDOMAIN ); ?></span>
                <textarea name="about" rows="4"></textarea>
              </label>
            </fieldset>

            <fieldset>
              <legend><?php esc_html_e( '6 · Code of Conduct', MEMBEROS_TEXTDOMAIN ); ?></legend>
              <label class="mos-checkbox">
                <input type="checkbox" name="code_agreed" value="1" required>
                <span><?php esc_html_e( 'I agree, on behalf of the institution, to abide by the Code of Conduct, by-laws and decisions of the Annual General Meeting.', MEMBEROS_TEXTDOMAIN ); ?> *</span>
              </label>
              <label class="mos-checkbox">
                <input type="checkbox" name="data_agreed" value="1" required>
                <span><?php esc_html_e( 'I consent to the processing of the data submitted above for membership administration in accordance with the Personal Data Protection Act, 2022.', MEMBEROS_TEXTDOMAIN ); ?> *</span>
              </label>
            </fieldset>

            <p><button type="submit" class="mos-btn mos-btn-primary"><?php esc_html_e( 'Submit application →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
          </form>

          <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_submit() {
        if ( ! isset( $_POST['mos_apply_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_apply_nonce'] ) ), 'mos_apply' ) ) {
            wp_die( esc_html__( 'Security check failed. Please refresh and try again.', MEMBEROS_TEXTDOMAIN ) );
        }

        // Honeypot — if filled, silently swallow (bots only)
        if ( ! empty( $_POST['mos_website_url'] ) ) {
            MOS_Audit::log( 'application_honeypot_blocked', null, array( 'ip' => MOS_Audit::ip() ) );
            wp_safe_redirect( add_query_arg( 'submitted', 1, MOS_Pages::url( 'apply' ) ) );
            exit;
        }

        // Submit-time floor — humans take more than 3s to fill a multi-field form
        $t0 = isset( $_POST['mos_t0'] ) ? (int) $_POST['mos_t0'] : 0;
        if ( $t0 && ( time() - $t0 ) < 3 ) {
            MOS_Audit::log( 'application_too_fast_blocked', null, array( 'ip' => MOS_Audit::ip(), 'delta' => time() - $t0 ) );
            wp_safe_redirect( add_query_arg( 'submitted', 1, MOS_Pages::url( 'apply' ) ) );
            exit;
        }

        // Per-IP rate limit — max 3 applications per hour from one IP
        $ip = MOS_Audit::ip();
        $ip_key = 'memberos_apply_rl_' . md5( $ip );
        $count = (int) get_transient( $ip_key );
        if ( $count >= 3 ) {
            MOS_Audit::log( 'application_rate_limited', null, array( 'ip' => $ip ) );
            wp_die( esc_html__( 'Too many applications from this address. Please contact the Secretariat directly if this is a mistake.', MEMBEROS_TEXTDOMAIN ) );
        }
        set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );

        $req = function( $k ) { return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; };

        $legal_name = $req( 'legal_name' );
        if ( ! $legal_name ) {
            wp_safe_redirect( add_query_arg( 'error', 'missing', wp_get_referer() ?: home_url() ) );
            exit;
        }

        $reg = $req( 'registration_no' );
        if ( ! $reg ) wp_die( 'Enter the institution registration number.' );
        global $wpdb;
        $existing = $wpdb->get_var( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_mos_registration_no' WHERE p.post_type='mos_institution' AND p.post_status NOT IN ('trash','auto-draft') AND (p.post_title=%s OR m.meta_value=%s) LIMIT 1", $legal_name, $reg ) );
        // Do not expose membership/private application status to anonymous applicants.
        if ( $existing ) {
            wp_die( 'This application needs Secretariat review. Please contact TAMFI rather than submitting it again.' );
        }

        // Create the institution draft
        $post_id = wp_insert_post( array(
            'post_type'   => 'mos_institution',
            'post_status' => 'draft',
            'post_title'  => $legal_name,
            'post_content' => $req( 'about' ),
        ) );
        if ( is_wp_error( $post_id ) || ! $post_id ) {
            wp_die( is_wp_error( $post_id ) ? esc_html( $post_id->get_error_message() ) : 'Could not save application.' );
        }

        $meta_map = array(
            '_mos_legal_name'        => $req( 'legal_name' ),
            '_mos_trading_name'      => $req( 'trading_name' ),
            '_mos_registration_no'   => $req( 'registration_no' ),
            '_mos_year_established'  => is_numeric( $req( 'year_established' ) ) ? (int) $req( 'year_established' ) : '',
            '_mos_legal_form'        => sanitize_key( $req( 'legal_form' ) ),
            '_mos_website'           => esc_url_raw( $req( 'website' ) ),
            '_mos_tier'              => sanitize_key( $req( 'tier' ) ),
            '_mos_status'            => 'submitted',
            '_mos_hq_region'         => $req( 'hq_region' ),
            '_mos_hq_district'       => $req( 'hq_district' ),
            '_mos_hq_street'         => $req( 'hq_street' ),
            '_mos_ceo_name'          => $req( 'ceo_name' ),
            '_mos_ceo_email'         => sanitize_email( $req( 'ceo_email' ) ),
            '_mos_ceo_phone'         => $req( 'ceo_phone' ),
            '_mos_main_email'        => sanitize_email( $req( 'main_email' ) ),
            '_mos_about'             => sanitize_textarea_field( isset( $_POST['about'] ) ? wp_unslash( $_POST['about'] ) : '' ),
            '_mos_code_signed_at'    => isset( $_POST['code_agreed'] ) ? current_time( 'mysql' ) : '',
            '_mos_public_listing'    => 0,
        );
        foreach ( $meta_map as $k => $v ) {
            update_post_meta( $post_id, $k, $v );
        }

        // Fill fee_amount from tier
        $tier = $meta_map['_mos_tier'];
        if ( $tier ) {
            $t = MOS_Helpers::tier( $tier );
            if ( $t && isset( $t['fee'] ) ) {
                update_post_meta( $post_id, '_mos_fee_amount', $t['fee'] );
            }
        }

        MOS_Audit::log( 'application_submitted', $post_id, array( 'tier' => $tier ) );

        // Email applicant + admin
        $applicant = sanitize_email( $req( 'ceo_email' ) );
        $admin     = MOS_Helpers::setting( 'org_email', get_bloginfo( 'admin_email' ) );
        $org       = MOS_Helpers::setting( 'org_name',  get_bloginfo( 'name' ) );

        $body_app = '<p>' . esc_html__( 'Thank you for applying to join', MEMBEROS_TEXTDOMAIN ) . ' <strong>' . esc_html( $org ) . '</strong>.</p>';
        $body_app .= '<p>' . esc_html__( 'We have received your application and will review it within 10 working days.', MEMBEROS_TEXTDOMAIN ) . '</p>';
        $body_app .= '<p>' . esc_html__( 'Reference:', MEMBEROS_TEXTDOMAIN ) . ' <code>MOS-' . esc_html( str_pad( $post_id, 6, '0', STR_PAD_LEFT ) ) . '</code></p>';
        MOS_Emails::send( $applicant, sprintf( __( 'Application received — %s', MEMBEROS_TEXTDOMAIN ), $org ), $body_app );

        $admin_body = '<p>' . esc_html__( 'New membership application received:', MEMBEROS_TEXTDOMAIN ) . '</p>';
        $admin_body .= '<p><strong>' . esc_html( $legal_name ) . '</strong> — ' . esc_html( $req( 'ceo_name' ) ) . ' &lt;' . esc_html( $applicant ) . '&gt;</p>';
        $admin_body .= '<p><a href="' . esc_url( get_edit_post_link( $post_id, 'raw' ) ) . '">' . esc_html__( 'Open in admin →', MEMBEROS_TEXTDOMAIN ) . '</a></p>';
        MOS_Emails::send( $admin, sprintf( __( 'New application — %s', MEMBEROS_TEXTDOMAIN ), $legal_name ), $admin_body );

        wp_safe_redirect( add_query_arg( 'submitted', 1, MOS_Pages::url( 'apply' ) ) );
        exit;
    }
}
