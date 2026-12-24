<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * White-Label module.
 *
 * Provides the controls AppsValle resellers use to deploy MemberOS
 * for a customer (TAREA, TIOB, TBA, AFRACA, etc.):
 *
 *   - Custom admin footer text
 *   - "Powered by" footer toggle
 *   - License key recording (informational — no enforcement)
 *   - Quick "Set up new client" wizard
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_WhiteLabel {

    public function __construct() {
        add_filter( 'admin_footer_text', array( $this, 'admin_footer' ), 100 );
    }

    public function admin_footer( $text ) {
        $screen = get_current_screen();
        if ( ! $screen || ( false === strpos( $screen->id, 'memberos' ) && false === strpos( $screen->post_type, 'mos_' ) ) ) {
            return $text;
        }
        $show_brand = MOS_Helpers::setting( 'show_appsvalle_brand', 1 );
        if ( $show_brand ) {
            return 'AppsValle MemberOS v' . MEMBEROS_VERSION . ' · <a href="https://appsvalle.com/memberos" target="_blank">appsvalle.com/memberos</a>';
        }
        return MOS_Helpers::setting( 'whitelabel_footer', '' ) ?: $text;
    }

    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die();

        if ( ! empty( $_POST['memberos_wl_save'] ) && check_admin_referer( 'mos_wl_save' ) ) {
            $keys = array( 'show_appsvalle_brand', 'whitelabel_footer', 'whitelabel_client_name', 'whitelabel_license_key' );
            foreach ( $keys as $k ) {
                if ( $k === 'show_appsvalle_brand' ) {
                    MOS_Helpers::set_setting( $k, isset( $_POST[ $k ] ) ? 1 : 0 );
                } else {
                    MOS_Helpers::set_setting( $k, sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ) );
                }
            }
            echo '<div class="notice notice-success"><p>✓ Saved.</p></div>';
        }
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'White-Label & Licensing', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <p class="mos-muted"><?php esc_html_e( 'AppsValle reseller controls. Use this page when deploying MemberOS for a sector body customer.', MEMBEROS_TEXTDOMAIN ); ?></p>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Quick setup checklist for new clients', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <ol style="line-height:1.9;margin-left:1.4em;">
              <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-settings' ) ); ?>">Set the organisation name, sector, currency, primary/accent colours, and terminology overrides</a></li>
              <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-settings' ) ); ?>">Configure the tier definitions and annual fees</a></li>
              <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-import' ) ); ?>">Bulk-import the existing members from CSV</a></li>
              <li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=mos_resource' ) ); ?>">Upload starter resources (constitution, code of conduct, AGM minutes)</a></li>
              <li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=mos_subm_tpl' ) ); ?>">Customise the regulatory submission templates if needed</a></li>
              <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-mpesa' ) ); ?>">Configure M-Pesa / Tigo Pesa / Airtel Money credentials (optional)</a></li>
              <li>Configure the client's email DNS to allow the WordPress sender</li>
              <li>Hand over Secretariat training (typically 1 hour)</li>
            </ol>
          </div>

          <form method="post">
            <?php wp_nonce_field( 'mos_wl_save' ); ?>
            <input type="hidden" name="memberos_wl_save" value="1">

            <h2><?php esc_html_e( 'Branding', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <table class="form-table"><tbody>
              <tr><th><?php esc_html_e( '"Powered by AppsValle" branding', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><label><input type="checkbox" name="show_appsvalle_brand" value="1" <?php checked( MOS_Helpers::setting( 'show_appsvalle_brand', 1 ), 1 ); ?>> <?php esc_html_e( 'Show AppsValle credit in admin footer and emails', MEMBEROS_TEXTDOMAIN ); ?></label>
                <p class="description"><?php esc_html_e( 'Required by the AppsValle reseller agreement unless your license tier includes white-label rights.', MEMBEROS_TEXTDOMAIN ); ?></p></td></tr>
              <tr><th><?php esc_html_e( 'Custom admin footer text', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><input type="text" name="whitelabel_footer" value="<?php echo esc_attr( MOS_Helpers::setting( 'whitelabel_footer' ) ); ?>" class="large-text">
                <p class="description"><?php esc_html_e( 'Used only if AppsValle branding is disabled above.', MEMBEROS_TEXTDOMAIN ); ?></p></td></tr>
            </tbody></table>

            <h2><?php esc_html_e( 'License', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <table class="form-table"><tbody>
              <tr><th><?php esc_html_e( 'Client name', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><input type="text" name="whitelabel_client_name" value="<?php echo esc_attr( MOS_Helpers::setting( 'whitelabel_client_name' ) ); ?>" class="regular-text"></td></tr>
              <tr><th><?php esc_html_e( 'License key', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><input type="text" name="whitelabel_license_key" value="<?php echo esc_attr( MOS_Helpers::setting( 'whitelabel_license_key' ) ); ?>" class="regular-text" placeholder="MOS-XXXX-XXXX-XXXX">
                <p class="description"><?php esc_html_e( 'Recorded for support traceability. Get keys from AppsValle reseller portal.', MEMBEROS_TEXTDOMAIN ); ?></p></td></tr>
            </tbody></table>

            <?php submit_button( __( 'Save', MEMBEROS_TEXTDOMAIN ) ); ?>
          </form>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Reseller programme', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <p><?php esc_html_e( 'AppsValle is rolling out MemberOS to sector bodies across East Africa. If you would like to resell MemberOS deployments to professional associations in your country, contact AppsValle at:', MEMBEROS_TEXTDOMAIN ); ?></p>
            <p><a href="mailto:secretariat@example.invalid">secretariat@example.invalid</a> · <a href="https://appsvalle.com/memberos" target="_blank">appsvalle.com/memberos</a></p>
          </div>
        </div>
        <?php
    }
}
