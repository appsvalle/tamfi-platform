<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Certificates module.
 *
 * Issues printable HTML certificates (members can save as PDF via
 * browser print) with verifiable hash for authenticity. Each cert
 * is stored in wp_mos_certificates and accessible via:
 *
 *   /?memberos_certificate=NO         — printable certificate
 *   /?memberos_verify=HASH            — public verify
 *
 * Used by Events module to auto-issue attendance certificates with
 * CPD points; also available for membership certificates and
 * any other recognition the Secretariat needs to award.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Certificates {

    public function register_verify_endpoint() {
        add_action( 'init', array( $this, 'maybe_render' ), 2 );
        add_shortcode( 'memberos_certificate_verify', array( $this, 'verify_shortcode' ) );
    }

    public static function next_number() {
        global $wpdb;
        $prefix = strtoupper( substr( MOS_Helpers::setting( 'org_name', 'MEM' ), 0, 3 ) );
        $prefix = preg_replace( '/[^A-Z0-9]/', '', $prefix ) ?: 'MEM';
        $year = date( 'Y' );
        $like = $wpdb->esc_like( "$prefix-CERT-$year-" ) . '%';
        $max_no = $wpdb->get_var( $wpdb->prepare(
            "SELECT certificate_no FROM {$wpdb->prefix}mos_certificates
             WHERE certificate_no LIKE %s
             ORDER BY id DESC LIMIT 1",
            $like
        ) );
        $next = 1;
        if ( $max_no && preg_match( '/-(\d+)$/', $max_no, $m ) ) {
            $next = ( (int) $m[1] ) + 1;
        }
        $seq = str_pad( $next, 4, '0', STR_PAD_LEFT );
        return "$prefix-CERT-$year-$seq";
    }

    /**
     * Issue a new certificate.
     */
    public static function issue( $args ) {
        global $wpdb;
        $defaults = array(
            'kind'           => 'attendance',
            'recipient_name' => '',
            'institution_id' => null,
            'event_id'       => null,
            'user_id'        => null,
            'cpd_points'     => 0,
        );
        $a = wp_parse_args( $args, $defaults );
        if ( ! $a['recipient_name'] ) return false;

        $cert_no = self::next_number();
        $hash = hash( 'sha256', $cert_no . $a['recipient_name'] . $a['kind'] . wp_salt() . microtime( true ) );
        $hash = substr( $hash, 0, 48 );

        $wpdb->insert( $wpdb->prefix . 'mos_certificates', array(
            'issued_at'      => current_time( 'mysql' ),
            'certificate_no' => $cert_no,
            'kind'           => sanitize_key( $a['kind'] ),
            'recipient_name' => sanitize_text_field( $a['recipient_name'] ),
            'institution_id' => $a['institution_id'] ? (int) $a['institution_id'] : null,
            'event_id'       => $a['event_id'] ? (int) $a['event_id'] : null,
            'user_id'        => $a['user_id'] ? (int) $a['user_id'] : null,
            'cpd_points'     => (float) $a['cpd_points'],
            'verify_hash'    => $hash,
        ) );
        $id = (int) $wpdb->insert_id;
        MOS_Audit::log( 'certificate_issued', $a['institution_id'], array( 'cert_no' => $cert_no, 'kind' => $a['kind'] ) );
        return $id;
    }

    public static function get( $id_or_no ) {
        global $wpdb;
        if ( is_numeric( $id_or_no ) ) {
            return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mos_certificates WHERE id=%d", (int) $id_or_no ) );
        }
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mos_certificates WHERE certificate_no=%s", $id_or_no ) );
    }

    public static function get_by_hash( $hash ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mos_certificates WHERE verify_hash=%s", $hash ) );
    }

    public static function url( $cert ) {
        return add_query_arg( array(
            'memberos_certificate' => $cert->certificate_no,
            'h' => $cert->verify_hash,
        ), home_url( '/' ) );
    }

    public static function verify_url( $cert ) {
        return add_query_arg( array( 'memberos_verify' => $cert->verify_hash ), home_url( '/' ) );
    }

    public function maybe_render() {
        if ( ! empty( $_GET['memberos_certificate'] ) ) {
            $no   = sanitize_text_field( wp_unslash( $_GET['memberos_certificate'] ) );
            $hash = isset( $_GET['h'] ) ? sanitize_text_field( wp_unslash( $_GET['h'] ) ) : '';
            $cert = self::get( $no );
            if ( ! $cert || ! hash_equals( $cert->verify_hash, $hash ) ) {
                wp_die( esc_html__( 'Invalid certificate.', MEMBEROS_TEXTDOMAIN ), '', array( 'response' => 404 ) );
            }
            self::render_html( $cert );
            exit;
        }
        if ( ! empty( $_GET['memberos_verify'] ) ) {
            $hash = sanitize_text_field( wp_unslash( $_GET['memberos_verify'] ) );
            $cert = self::get_by_hash( $hash );
            self::render_verify_page( $cert );
            exit;
        }
    }

    /**
     * Email the certificate link to the recipient.
     */
    public static function email( $cert_id, $to_email ) {
        $cert = self::get( $cert_id );
        if ( ! $cert ) return false;
        $url = self::url( $cert );
        $org = MOS_Helpers::setting( 'org_name' );

        $body  = '<p>Hongera ' . esc_html( $cert->recipient_name ) . '!</p>';
        $body .= '<p>Your certificate <code>' . esc_html( $cert->certificate_no ) . '</code> has been issued by ' . esc_html( $org ) . '.</p>';
        if ( $cert->cpd_points ) {
            $body .= '<p>CPD points awarded: <strong>' . esc_html( $cert->cpd_points ) . '</strong></p>';
        }
        $body .= '<p><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:10px 22px;background:#0a3d55;color:#fff;text-decoration:none;border-radius:3px;font-weight:700;">View & print certificate →</a></p>';
        $body .= '<p>Verify authenticity: <a href="' . esc_url( self::verify_url( $cert ) ) . '">' . esc_html( self::verify_url( $cert ) ) . '</a></p>';

        return MOS_Emails::send( $to_email, sprintf( 'Certificate %s — %s', $cert->certificate_no, $org ), $body );
    }

    /**
     * Render printable certificate (HTML — browser print → PDF).
     */
    public static function render_html( $cert ) {
        $org      = esc_html( MOS_Helpers::setting( 'org_name' ) );
        $primary  = esc_attr( MOS_Helpers::setting( 'colour_primary', '#0a3d55' ) );
        $accent   = esc_attr( MOS_Helpers::setting( 'colour_accent',  '#c9a227' ) );
        $event    = $cert->event_id       ? get_post( $cert->event_id )       : null;
        $inst     = $cert->institution_id ? get_post( $cert->institution_id ) : null;

        $title = '';
        $body  = '';
        switch ( $cert->kind ) {
            case 'attendance':
                $title = __( 'Certificate of Attendance', MEMBEROS_TEXTDOMAIN );
                $body  = sprintf(
                    /* translators: %s: event title */
                    __( 'is hereby acknowledged for attending and successfully participating in %s', MEMBEROS_TEXTDOMAIN ),
                    '<strong>' . esc_html( $event ? $event->post_title : '' ) . '</strong>'
                );
                break;
            case 'membership':
                $title = __( 'Certificate of Membership', MEMBEROS_TEXTDOMAIN );
                $body  = __( 'is recognised as a member institution in good standing.', MEMBEROS_TEXTDOMAIN );
                break;
            default:
                $title = __( 'Certificate of Recognition', MEMBEROS_TEXTDOMAIN );
                $body  = __( 'is hereby recognised by ' . $org, MEMBEROS_TEXTDOMAIN );
        }

        nocache_headers();
        header( 'Content-Type: text/html; charset=UTF-8' );
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo esc_html( $cert->certificate_no ); ?> · <?php echo $org; ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:Georgia,serif;background:#f7f3ea;padding:24px;color:#0d1b25;}
.cert{max-width:900px;margin:0 auto;background:#fff;padding:60px 80px 50px;border:14px solid <?php echo $primary; ?>;position:relative;}
.cert::before{content:"";position:absolute;top:6px;left:6px;right:6px;bottom:6px;border:2px solid <?php echo $accent; ?>;pointer-events:none;}
.head{text-align:center;border-bottom:1px solid <?php echo $accent; ?>;padding-bottom:18px;margin-bottom:30px;position:relative;z-index:2;}
.head .org{font-size:14px;letter-spacing:.2em;text-transform:uppercase;color:#8a6d10;font-family:-apple-system,sans-serif;font-weight:700;}
.head .org-name{font-size:32px;color:<?php echo $primary; ?>;margin-top:6px;letter-spacing:-.01em;}
.title{text-align:center;font-size:22px;color:#8a6d10;letter-spacing:.16em;text-transform:uppercase;margin:34px 0 14px;font-family:-apple-system,sans-serif;font-weight:600;}
.preamble{text-align:center;font-size:18px;color:#6b7b85;margin-bottom:14px;font-style:italic;}
.recipient{text-align:center;font-size:46px;color:<?php echo $primary; ?>;font-weight:700;letter-spacing:-.01em;margin:10px 0 16px;border-bottom:2px solid <?php echo $accent; ?>;padding-bottom:14px;}
.body{text-align:center;font-size:18px;color:#0d1b25;line-height:1.55;margin-bottom:28px;max-width:680px;margin-left:auto;margin-right:auto;}
.cpd{text-align:center;margin:18px 0;}
.cpd span{display:inline-block;padding:8px 24px;background:#fbf2d6;border:2px solid <?php echo $accent; ?>;color:#8a6d10;font-family:-apple-system,sans-serif;font-weight:700;letter-spacing:.06em;font-size:14px;border-radius:3px;}
.signoff{display:grid;grid-template-columns:1fr 1fr 1fr;gap:30px;margin-top:50px;font-family:-apple-system,sans-serif;}
.sig{text-align:center;}
.sig .line{border-top:1px solid #6b7b85;padding-top:6px;margin:30px 8px 0;font-size:12px;color:#6b7b85;text-transform:uppercase;letter-spacing:.06em;}
.sig .v{font-size:14px;color:#0d1b25;font-weight:600;}
.foot{margin-top:40px;display:flex;justify-content:space-between;font-family:-apple-system,sans-serif;font-size:11px;color:#6b7b85;border-top:1px solid #e0d8c2;padding-top:12px;}
.foot code{font-size:11px;color:#0a3d55;}
.noprint{text-align:center;margin:20px 0;}
.btn{display:inline-block;padding:10px 22px;background:<?php echo $primary; ?>;color:#fff;text-decoration:none;font-family:-apple-system,sans-serif;font-size:13px;border-radius:3px;font-weight:600;}
@media print { body{background:#fff;padding:0;} .noprint{display:none;} }
</style>
</head>
<body>
<div class="cert">
  <div class="head">
    <div class="org"><?php esc_html_e( 'Issued by', MEMBEROS_TEXTDOMAIN ); ?></div>
    <div class="org-name"><?php echo $org; ?></div>
  </div>

  <div class="title"><?php echo esc_html( $title ); ?></div>
  <div class="preamble"><?php esc_html_e( 'This is to certify that', MEMBEROS_TEXTDOMAIN ); ?></div>
  <div class="recipient"><?php echo esc_html( $cert->recipient_name ); ?></div>
  <?php if ( $inst ) : ?><div style="text-align:center;font-size:16px;color:#6b7b85;margin-top:-10px;margin-bottom:14px;font-family:-apple-system,sans-serif;"><?php echo esc_html( $inst->post_title ); ?></div><?php endif; ?>

  <div class="body"><?php echo wp_kses_post( $body ); ?></div>

  <?php if ( $cert->cpd_points ) : ?>
    <div class="cpd"><span><?php echo esc_html( $cert->cpd_points ); ?> <?php esc_html_e( 'CPD points awarded', MEMBEROS_TEXTDOMAIN ); ?></span></div>
  <?php endif; ?>

  <div class="signoff">
    <div class="sig"><div class="v"><?php echo esc_html( MOS_Helpers::setting( 'ceo_signature_name', '' ) ); ?></div><div class="line"><?php esc_html_e( 'Chief Executive Officer', MEMBEROS_TEXTDOMAIN ); ?></div></div>
    <div class="sig"><div class="v" style="font-size:11px;color:#8a6d10;letter-spacing:.06em;text-transform:uppercase;"><?php esc_html_e( 'Date issued', MEMBEROS_TEXTDOMAIN ); ?></div><div style="font-size:14px;margin-top:6px;"><?php echo esc_html( date_i18n( 'd F Y', strtotime( $cert->issued_at ) ) ); ?></div></div>
    <div class="sig"><div class="v" style="font-size:11px;color:#8a6d10;letter-spacing:.06em;text-transform:uppercase;"><?php esc_html_e( 'Certificate No.', MEMBEROS_TEXTDOMAIN ); ?></div><div style="font-size:14px;margin-top:6px;font-family:ui-monospace,monospace;"><?php echo esc_html( $cert->certificate_no ); ?></div></div>
  </div>

  <div class="foot">
    <div>Verify authenticity: <a href="<?php echo esc_url( self::verify_url( $cert ) ); ?>"><?php echo esc_html( self::verify_url( $cert ) ); ?></a></div>
    <div>Powered by AppsValle MemberOS</div>
  </div>
</div>
<div class="noprint"><button onclick="window.print()" class="btn">Print / Save as PDF</button></div>
</body>
</html>
        <?php
    }

    public static function render_verify_page( $cert ) {
        $org = esc_html( MOS_Helpers::setting( 'org_name' ) );
        ?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Verify Certificate</title>
<style>body{font-family:-apple-system,sans-serif;background:#f7f3ea;padding:40px 20px;color:#0d1b25;}
.box{max-width:560px;margin:0 auto;background:#fff;padding:40px;border-top:6px solid <?php echo $cert ? '#1f7a3a' : '#a83a2b'; ?>;}
h1{margin:0 0 16px;color:#0a3d55;}.row{margin:8px 0;}.row strong{display:inline-block;width:160px;color:#8a6d10;font-size:13px;text-transform:uppercase;letter-spacing:.05em;}
.badge{display:inline-block;padding:6px 16px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;font-size:12px;border-radius:3px;margin-bottom:18px;}
.ok{background:#d8efd8;color:#1f5a1f;}.bad{background:#f5d4cc;color:#7a2418;}
</style></head><body>
<div class="box">
<?php if ( $cert ) : ?>
  <div class="badge ok">✓ Authentic</div>
  <h1>Verified Certificate</h1>
  <p>This certificate was issued by <?php echo $org; ?>.</p>
  <div class="row"><strong>Certificate No.</strong> <?php echo esc_html( $cert->certificate_no ); ?></div>
  <div class="row"><strong>Recipient</strong> <?php echo esc_html( $cert->recipient_name ); ?></div>
  <div class="row"><strong>Type</strong> <?php echo esc_html( ucfirst( $cert->kind ) ); ?></div>
  <div class="row"><strong>Issued</strong> <?php echo esc_html( date_i18n( 'd F Y', strtotime( $cert->issued_at ) ) ); ?></div>
  <?php if ( $cert->cpd_points ) : ?><div class="row"><strong>CPD points</strong> <?php echo esc_html( $cert->cpd_points ); ?></div><?php endif; ?>
  <p style="margin-top:20px;"><a href="<?php echo esc_url( self::url( $cert ) ); ?>">View full certificate →</a></p>
<?php else : ?>
  <div class="badge bad">✗ Not found</div>
  <h1>Certificate not verified</h1>
  <p>This verification code does not match any certificate on file. It may have been entered incorrectly or revoked.</p>
<?php endif; ?>
</div></body></html>
        <?php
    }

    public function verify_shortcode() {
        ob_start(); ?>
        <div class="mos-card mos-card-padded">
          <h3><?php esc_html_e( 'Verify a certificate', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <p class="mos-muted"><?php esc_html_e( 'Paste the verification code from the certificate footer.', MEMBEROS_TEXTDOMAIN ); ?></p>
          <form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="mos-form">
            <label class="mos-field"><span><?php esc_html_e( 'Verification code', MEMBEROS_TEXTDOMAIN ); ?></span>
              <input type="text" name="memberos_verify" required pattern="[a-f0-9]+" maxlength="64"></label>
            <p><button type="submit" class="mos-btn mos-btn-primary"><?php esc_html_e( 'Verify →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
          </form>
        </div>
        <?php
        return ob_get_clean();
    }
}
