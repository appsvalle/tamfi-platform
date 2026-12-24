<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Transactional email helper.
 *
 * Light wrapper around wp_mail with HTML templates and
 * settings-driven sender/footer.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Emails {

    /**
     * Send an HTML email.
     *
     * @param string|array $to
     * @param string $subject
     * @param string $body_html
     * @param array  $headers
     */
    public static function send( $to, $subject, $body_html, $headers = array() ) {
        $org   = MOS_Helpers::setting( 'org_name', get_bloginfo( 'name' ) );
        $email = MOS_Helpers::setting( 'org_email', get_bloginfo( 'admin_email' ) );

        if ( empty( $headers ) ) {
            $headers = array(
                'Content-Type: text/html; charset=UTF-8',
                sprintf( 'From: %s <%s>', $org, $email ),
            );
        }
        $html = self::wrap( $subject, $body_html );
        return wp_mail( $to, $subject, $html, $headers );
    }

    private static function wrap( $subject, $body ) {
        $org    = esc_html( MOS_Helpers::setting( 'org_name', get_bloginfo( 'name' ) ) );
        $accent = esc_attr( MOS_Helpers::setting( 'colour_accent',  '#c9a227' ) );
        $primary= esc_attr( MOS_Helpers::setting( 'colour_primary', '#0a3d55' ) );
        $home   = esc_url( home_url( '/' ) );
        $year   = date( 'Y' );

        ob_start(); ?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title><?php echo esc_html( $subject ); ?></title></head>
<body style="margin:0;padding:0;background:#fbf8f1;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0d1b25;">
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding:24px 0;">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" border="0" style="background:#fff;border:1px solid #d9d3c4;border-top:4px solid <?php echo $accent; ?>;">
      <tr><td style="padding:24px 32px;border-bottom:1px solid #f0e8d0;">
        <div style="font-family:Georgia,serif;font-size:18px;color:<?php echo $primary; ?>;font-weight:600;letter-spacing:-0.01em;"><?php echo $org; ?></div>
      </td></tr>
      <tr><td style="padding:32px;font-size:15px;line-height:1.6;">
        <?php echo $body; // already wp_kses-safe by caller ?>
      </td></tr>
      <tr><td style="padding:18px 32px;background:#f7f3ea;font-size:12px;color:#6b7b85;border-top:1px solid #d9d3c4;">
        <?php echo $org; ?> · <a href="<?php echo $home; ?>" style="color:<?php echo $primary; ?>;"><?php echo $home; ?></a><br>
        © <?php echo $year; ?> · Powered by <a href="https://appsvalle.com/memberos" style="color:<?php echo $primary; ?>;">AppsValle MemberOS</a>.
      </td></tr>
    </table>
  </td></tr>
</table>
</body></html>
        <?php
        return ob_get_clean();
    }
}
