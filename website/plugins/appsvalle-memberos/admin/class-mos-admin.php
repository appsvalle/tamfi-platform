<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * MemberOS Admin Console.
 *
 * Builds the top-level "MemberOS" menu used by the Secretariat:
 *   - Dashboard (overview stats)
 *   - Institutions (auto-attached via CPT show_in_menu)
 *   - Resources    (auto-attached via CPT show_in_menu)
 *   - Audit Log
 *   - Settings
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Admin {

    public function __construct() {
        add_action( 'admin_post_mos_repair_admin_access', array( $this, 'repair_admin_access' ) );
        add_action( 'admin_menu',           array( $this, 'register_menu' ) );
        add_action( 'admin_init',           array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts',array( $this, 'enqueue_assets' ) );
        add_action( 'admin_notices',        array( $this, 'maybe_welcome_notice' ) );
        add_action( 'admin_post_mos_run_import',         array( $this, 'handle_import_csv' ) );
        add_action( 'admin_post_mos_download_template',  array( $this, 'send_import_template' ) );
    }

    public function register_menu() {
        $cap = 'mos_view_dashboard';

        add_menu_page(
            __( 'MemberOS', MEMBEROS_TEXTDOMAIN ),
            __( 'MemberOS', MEMBEROS_TEXTDOMAIN ),
            $cap,
            'memberos',
            array( $this, 'render_dashboard' ),
            'dashicons-groups',
            25
        );
        add_submenu_page(
            'memberos',
            __( 'Dashboard', MEMBEROS_TEXTDOMAIN ),
            __( 'Dashboard', MEMBEROS_TEXTDOMAIN ),
            $cap,
            'memberos',
            array( $this, 'render_dashboard' )
        );
        add_submenu_page( 'memberos', 'MemberOS Access', 'Access check', 'manage_options', 'memberos-access', array( $this, 'render_access_check' ) );
        // Institutions / Resources / Events / Submission Templates auto-attach via CPT show_in_menu

        add_submenu_page(
            'memberos',
            __( 'Bulk Import', MEMBEROS_TEXTDOMAIN ),
            __( 'Bulk Import', MEMBEROS_TEXTDOMAIN ),
            'mos_manage_institutions',
            'memberos-import',
            array( $this, 'render_importer' )
        );
        add_submenu_page(
            'memberos',
            __( 'Payments', MEMBEROS_TEXTDOMAIN ),
            __( 'Payments', MEMBEROS_TEXTDOMAIN ),
            'mos_manage_payments',
            'memberos-payments',
            array( $this, 'render_payments' )
        );
        add_submenu_page(
            'memberos',
            __( 'Submissions', MEMBEROS_TEXTDOMAIN ),
            __( 'Submissions', MEMBEROS_TEXTDOMAIN ),
            'mos_manage_submissions',
            'memberos-submissions',
            array( $this, 'render_submissions' )
        );
        add_submenu_page(
            'memberos',
            __( 'Event Registrations', MEMBEROS_TEXTDOMAIN ),
            __( 'Event Registrations', MEMBEROS_TEXTDOMAIN ),
            'mos_manage_events',
            'memberos-events',
            array( $this, 'render_events_admin' )
        );
        add_submenu_page(
            'memberos',
            __( 'AGM Voting', MEMBEROS_TEXTDOMAIN ),
            __( 'AGM Voting', MEMBEROS_TEXTDOMAIN ),
            'mos_manage_events',
            'memberos-agm',
            array( $this, 'render_agm' )
        );
        add_submenu_page(
            'memberos',
            __( 'M-Pesa', MEMBEROS_TEXTDOMAIN ),
            __( 'M-Pesa', MEMBEROS_TEXTDOMAIN ),
            'manage_options',
            'memberos-mpesa',
            array( $this, 'render_mpesa' )
        );
        add_submenu_page(
            'memberos',
            __( 'Audit Log', MEMBEROS_TEXTDOMAIN ),
            __( 'Audit Log', MEMBEROS_TEXTDOMAIN ),
            'mos_view_audit_log',
            'memberos-audit',
            array( $this, 'render_audit_log' )
        );
        add_submenu_page(
            'memberos',
            __( 'White-Label', MEMBEROS_TEXTDOMAIN ),
            __( 'White-Label', MEMBEROS_TEXTDOMAIN ),
            'manage_options',
            'memberos-whitelabel',
            array( $this, 'render_whitelabel' )
        );
        add_submenu_page(
            'memberos',
            __( 'Settings', MEMBEROS_TEXTDOMAIN ),
            __( 'Settings', MEMBEROS_TEXTDOMAIN ),
            'manage_options',
            'memberos-settings',
            array( $this, 'render_settings' )
        );
    }

    public function render_access_check() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Administrator access required.' );
        $user = wp_get_current_user();
        $is_admin = in_array( 'administrator', (array) $user->roles, true );
        echo '<div class="wrap"><h1>MemberOS access check</h1>';
        echo '<p>Account: <strong>' . esc_html( $user->user_login ) . '</strong></p>';
        echo '<p>WordPress administrator role: <strong>' . ( $is_admin ? 'Yes' : 'No' ) . '</strong></p>';
        echo '<p>MemberOS institution-management permission: <strong>' . ( current_user_can( 'mos_manage_institutions' ) ? 'Available' : 'Missing' ) . '</strong></p>';
        echo '<p>This permission controls the institution editor and bulk importer. Restoring it allows this administrator to view, create, edit, publish and delete institution records. It does not change any membership application.</p>';
        if ( $is_admin && ! current_user_can( 'mos_manage_institutions' ) ) {
            echo '<form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post">';
            echo '<input type="hidden" name="action" value="mos_repair_admin_access">';
            wp_nonce_field( 'mos_repair_admin_access_' . $user->ID );
            submit_button( 'Restore this administrator’s MemberOS access' );
            echo '</form>';
        }
        echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=memberos-import' ) ) . '">Open bulk importer</a></p></div>';
    }

    public function repair_admin_access() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Administrator access required.' );
        $user = wp_get_current_user();
        if ( ! in_array( 'administrator', (array) $user->roles, true ) ) wp_die( 'Administrator role required.' );
        check_admin_referer( 'mos_repair_admin_access_' . $user->ID );
        $user->add_cap( 'mos_manage_institutions', true );
        MOS_Audit::log( 'administrator_institution_access_restored', null, array( 'user_id' => $user->ID ) );
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-access' ) );
        exit;
    }

    public function render_importer()  { MemberOS::instance()->importer->render_admin_page(); }
    public function render_payments()  { MemberOS::instance()->payments->render_admin_page(); }
    public function render_submissions(){MemberOS::instance()->submissions->render_admin_page(); }
    public function render_events_admin(){MemberOS::instance()->events->render_admin_page(); }
    public function render_agm()       { MemberOS::instance()->agm->render_admin_page(); }
    public function render_mpesa()     { MemberOS::instance()->mpesa->render_admin_page(); }
    public function render_whitelabel(){ MemberOS::instance()->whitelabel->render_admin_page(); }
    public function handle_import_csv(){ MemberOS::instance()->importer->handle_import(); }
    public function send_import_template(){ MemberOS::instance()->importer->send_template(); }

    public function enqueue_assets( $hook ) {
        if ( false === strpos( (string) $hook, 'memberos' ) && false === strpos( get_current_screen() ? get_current_screen()->post_type : '', 'mos_' ) ) {
            return;
        }
        wp_enqueue_style(
            'memberos-admin',
            MEMBEROS_URL . 'admin/assets/admin.css',
            array(),
            MEMBEROS_VERSION
        );
    }

    public function maybe_welcome_notice() {
        if ( ! get_option( 'memberos_welcome_dismissed' ) && current_user_can( 'manage_options' ) ) {
            $url_settings = admin_url( 'admin.php?page=memberos-settings' );
            $url_dismiss  = wp_nonce_url( admin_url( 'admin.php?page=memberos&memberos_dismiss=1' ), 'mos_dismiss_welcome' );
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>' . esc_html__( 'AppsValle MemberOS is installed.', MEMBEROS_TEXTDOMAIN ) . '</strong> ';
            printf(
                esc_html__( 'Visit %1$s to configure your organisation, tiers and branding. %2$s', MEMBEROS_TEXTDOMAIN ),
                '<a href="' . esc_url( $url_settings ) . '">' . esc_html__( 'Settings', MEMBEROS_TEXTDOMAIN ) . '</a>',
                '<a href="' . esc_url( $url_dismiss ) . '" style="float:right;">' . esc_html__( 'Dismiss', MEMBEROS_TEXTDOMAIN ) . '</a>'
            );
            echo '</p></div>';
        }
        if ( isset( $_GET['memberos_dismiss'] ) && check_admin_referer( 'mos_dismiss_welcome' ) ) {
            update_option( 'memberos_welcome_dismissed', 1 );
        }
    }

    // -----------------------------------------------------------------
    // Dashboard
    // -----------------------------------------------------------------
    public function render_dashboard() {
        global $wpdb;
        $total = wp_count_posts( 'mos_institution' );
        $stats = array(
            'total'      => (int) ( ( $total->publish ?? 0 ) + ( $total->draft ?? 0 ) + ( $total->pending ?? 0 ) ),
            'published'  => (int) ( $total->publish ?? 0 ),
            'pending'    => (int) ( $total->pending ?? 0 ) + (int) ( $total->draft ?? 0 ),
        );

        // Tier breakdown
        $tier_counts = array();
        foreach ( MOS_Helpers::tiers() as $k => $t ) {
            $tier_counts[ $k ] = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(p.ID) FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} m ON m.post_id=p.ID
                 WHERE p.post_type='mos_institution' AND p.post_status='publish'
                 AND m.meta_key='_mos_tier' AND m.meta_value=%s",
                $k
            ) );
        }

        $apps_open = (int) $wpdb->get_var(
            "SELECT COUNT(p.ID) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} m ON m.post_id=p.ID
             WHERE p.post_type='mos_institution'
             AND m.meta_key='_mos_status' AND m.meta_value IN ('submitted','review')"
        );

        $downloads_30d = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}mos_downloads_log WHERE downloaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );

        $recent_apps = $wpdb->get_results(
            "SELECT ID, post_title, post_date FROM {$wpdb->posts}
             WHERE post_type='mos_institution' AND post_status IN ('draft','pending')
             ORDER BY post_date DESC LIMIT 10"
        );

        $recent_audit = MOS_Audit::recent( 15 );
        $resources_total = (int) wp_count_posts( 'mos_resource' )->publish;
        $org = esc_html( MOS_Helpers::setting( 'org_name', get_bloginfo( 'name' ) ) );
        ?>
        <div class="wrap mos-admin-wrap">
          <h1 class="mos-admin-title">
            <span class="mos-admin-title__l"><?php esc_html_e( 'MemberOS', MEMBEROS_TEXTDOMAIN ); ?></span>
            <span class="mos-admin-title__s"><?php echo $org; ?></span>
          </h1>

          <div class="mos-admin-grid">
            <div class="mos-admin-card mos-admin-card--stat">
              <div class="mos-admin-card__label"><?php esc_html_e( 'Total members', MEMBEROS_TEXTDOMAIN ); ?></div>
              <div class="mos-admin-card__value"><?php echo esc_html( $stats['published'] ); ?></div>
              <div class="mos-admin-card__sub"><?php echo esc_html( $stats['pending'] ); ?> <?php esc_html_e( 'pending', MEMBEROS_TEXTDOMAIN ); ?></div>
            </div>
            <div class="mos-admin-card mos-admin-card--stat">
              <div class="mos-admin-card__label"><?php esc_html_e( 'Pending applications', MEMBEROS_TEXTDOMAIN ); ?></div>
              <div class="mos-admin-card__value"><?php echo esc_html( $apps_open ); ?></div>
              <div class="mos-admin-card__sub"><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=mos_institution&post_status=draft' ) ); ?>"><?php esc_html_e( 'Review →', MEMBEROS_TEXTDOMAIN ); ?></a></div>
            </div>
            <div class="mos-admin-card mos-admin-card--stat">
              <div class="mos-admin-card__label"><?php esc_html_e( 'Resources published', MEMBEROS_TEXTDOMAIN ); ?></div>
              <div class="mos-admin-card__value"><?php echo esc_html( $resources_total ); ?></div>
              <div class="mos-admin-card__sub"><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=mos_resource' ) ); ?>"><?php esc_html_e( 'Manage →', MEMBEROS_TEXTDOMAIN ); ?></a></div>
            </div>
            <div class="mos-admin-card mos-admin-card--stat">
              <div class="mos-admin-card__label"><?php esc_html_e( 'Downloads (30d)', MEMBEROS_TEXTDOMAIN ); ?></div>
              <div class="mos-admin-card__value"><?php echo esc_html( $downloads_30d ); ?></div>
              <div class="mos-admin-card__sub"><?php esc_html_e( 'last 30 days', MEMBEROS_TEXTDOMAIN ); ?></div>
            </div>
          </div>

          <div class="mos-admin-grid mos-admin-grid--2col">
            <div class="mos-admin-card">
              <h3 class="mos-admin-card__h"><?php esc_html_e( 'Tier breakdown', MEMBEROS_TEXTDOMAIN ); ?></h3>
              <table class="mos-admin-table">
                <tbody>
                <?php foreach ( MOS_Helpers::tiers() as $k => $t ) : ?>
                  <tr>
                    <td><?php echo MOS_Helpers::tier_badge( $k ); ?></td>
                    <td><?php echo esc_html( $t['label'] ); ?></td>
                    <td class="ar"><strong><?php echo esc_html( $tier_counts[ $k ] ); ?></strong></td>
                    <td class="ar mos-muted"><?php echo esc_html( MOS_Helpers::money( $t['fee'] ?? 0 ) ); ?> / yr</td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="mos-admin-card">
              <h3 class="mos-admin-card__h"><?php esc_html_e( 'Recent applications', MEMBEROS_TEXTDOMAIN ); ?></h3>
              <?php if ( $recent_apps ) : ?>
                <ul class="mos-admin-list">
                <?php foreach ( $recent_apps as $row ) : ?>
                  <li>
                    <a href="<?php echo esc_url( get_edit_post_link( $row->ID ) ); ?>"><?php echo esc_html( $row->post_title ); ?></a>
                    <span class="mos-muted"><?php echo esc_html( MOS_Helpers::fmt_date( $row->post_date ) ); ?></span>
                  </li>
                <?php endforeach; ?>
                </ul>
              <?php else : ?>
                <p class="mos-muted"><?php esc_html_e( 'No pending applications.', MEMBEROS_TEXTDOMAIN ); ?></p>
              <?php endif; ?>
            </div>
          </div>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Recent audit activity', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <?php if ( $recent_audit ) : ?>
              <table class="mos-admin-table widefat">
                <thead><tr>
                  <th><?php esc_html_e( 'Time', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <th><?php esc_html_e( 'Event', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <th><?php esc_html_e( 'Institution', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <th><?php esc_html_e( 'User', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <th><?php esc_html_e( 'IP', MEMBEROS_TEXTDOMAIN ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $recent_audit as $row ) :
                  $i = $row->institution_id ? get_post( $row->institution_id ) : null;
                  $u = $row->user_id ? get_userdata( $row->user_id ) : null;
                ?>
                  <tr>
                    <td><?php echo esc_html( $row->event_at ); ?></td>
                    <td><code><?php echo esc_html( $row->event_type ); ?></code></td>
                    <td><?php echo $i ? '<a href="' . esc_url( get_edit_post_link( $i->ID ) ) . '">' . esc_html( $i->post_title ) . '</a>' : '—'; ?></td>
                    <td><?php echo $u ? esc_html( $u->display_name ) : '—'; ?></td>
                    <td class="mos-muted"><?php echo esc_html( $row->ip_address ); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
              <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-audit' ) ); ?>"><?php esc_html_e( 'View full audit log →', MEMBEROS_TEXTDOMAIN ); ?></a></p>
            <?php else : ?>
              <p class="mos-muted"><?php esc_html_e( 'No activity logged yet.', MEMBEROS_TEXTDOMAIN ); ?></p>
            <?php endif; ?>
          </div>

          <div class="mos-admin-footer">
            <span><?php esc_html_e( 'AppsValle MemberOS', MEMBEROS_TEXTDOMAIN ); ?> v<?php echo esc_html( MEMBEROS_VERSION ); ?></span> ·
            <a href="https://appsvalle.com/memberos" target="_blank">appsvalle.com/memberos</a>
          </div>
        </div>
        <?php
    }

    // -----------------------------------------------------------------
    // Audit Log
    // -----------------------------------------------------------------
    public function render_audit_log() {
        $rows = MOS_Audit::recent( 200 );
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'Audit Log', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <p class="mos-muted"><?php esc_html_e( 'Append-only log of significant MemberOS events. Used for compliance and debugging. Showing most recent 200 entries.', MEMBEROS_TEXTDOMAIN ); ?></p>
          <table class="widefat striped mos-admin-table">
            <thead><tr>
              <th><?php esc_html_e( 'Time', MEMBEROS_TEXTDOMAIN ); ?></th>
              <th><?php esc_html_e( 'Event', MEMBEROS_TEXTDOMAIN ); ?></th>
              <th><?php esc_html_e( 'Institution', MEMBEROS_TEXTDOMAIN ); ?></th>
              <th><?php esc_html_e( 'User', MEMBEROS_TEXTDOMAIN ); ?></th>
              <th><?php esc_html_e( 'Detail', MEMBEROS_TEXTDOMAIN ); ?></th>
              <th><?php esc_html_e( 'IP', MEMBEROS_TEXTDOMAIN ); ?></th>
            </tr></thead>
            <tbody>
            <?php if ( $rows ) : foreach ( $rows as $row ) :
              $i = $row->institution_id ? get_post( $row->institution_id ) : null;
              $u = $row->user_id ? get_userdata( $row->user_id ) : null;
            ?>
              <tr>
                <td><?php echo esc_html( $row->event_at ); ?></td>
                <td><code><?php echo esc_html( $row->event_type ); ?></code></td>
                <td><?php echo $i ? '<a href="' . esc_url( get_edit_post_link( $i->ID ) ) . '">' . esc_html( $i->post_title ) . '</a>' : '—'; ?></td>
                <td><?php echo $u ? esc_html( $u->display_name ) : '—'; ?></td>
                <td class="mos-muted"><?php echo esc_html( wp_trim_words( (string) $row->event_detail, 16 ) ); ?></td>
                <td class="mos-muted"><?php echo esc_html( $row->ip_address ); ?></td>
              </tr>
            <?php endforeach; else : ?>
              <tr><td colspan="6" class="mos-muted"><?php esc_html_e( 'No log entries.', MEMBEROS_TEXTDOMAIN ); ?></td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php
    }

    // -----------------------------------------------------------------
    // Settings
    // -----------------------------------------------------------------
    public function register_settings() {
        register_setting( 'memberos_settings_group', 'memberos_settings', array( $this, 'sanitize_settings' ) );
    }

    public function sanitize_settings( $input ) {
        $clean = get_option( 'memberos_settings', array() );

        $string_keys = array(
            'org_name','org_sector','org_country','org_email','currency',
            'term_unit_singular','term_unit_plural','term_sector',
            'colour_primary','colour_accent','regions',
        );
        foreach ( $string_keys as $k ) {
            if ( isset( $input[ $k ] ) ) {
                if ( $k === 'org_email' )         { $clean[ $k ] = sanitize_email( $input[ $k ] ); }
                elseif ( $k === 'regions' )       { $clean[ $k ] = sanitize_textarea_field( $input[ $k ] ); }
                else                              { $clean[ $k ] = sanitize_text_field( $input[ $k ] ); }
            }
        }

        $bool_keys = array( 'directory_enabled', 'resources_enabled', 'applications_open' );
        foreach ( $bool_keys as $k ) {
            $clean[ $k ] = isset( $input[ $k ] ) ? 1 : 0;
        }

        if ( isset( $input['tiers'] ) && is_array( $input['tiers'] ) ) {
            $tiers_clean = array();
            foreach ( $input['tiers'] as $key => $t ) {
                $kk = sanitize_key( $key );
                if ( ! $kk ) continue;
                $tiers_clean[ $kk ] = array(
                    'label'       => sanitize_text_field( $t['label'] ?? '' ),
                    'fee'         => is_numeric( $t['fee'] ?? 0 ) ? (float) $t['fee'] : 0,
                    'description' => sanitize_textarea_field( $t['description'] ?? '' ),
                );
            }
            if ( $tiers_clean ) $clean['tiers'] = $tiers_clean;
        }

        return $clean;
    }

    public function render_settings() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die();
        $s = get_option( 'memberos_settings', array() );
        $tiers = isset( $s['tiers'] ) && is_array( $s['tiers'] ) ? $s['tiers'] : MOS_Helpers::tiers();
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'MemberOS Settings', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <p class="mos-muted"><?php esc_html_e( 'Configure your organisation. These settings make MemberOS work for any sector body — microfinance, renewable energy, banking, insurance, agriculture — by changing terminology, tiers, and branding.', MEMBEROS_TEXTDOMAIN ); ?></p>

          <form method="post" action="options.php">
            <?php settings_fields( 'memberos_settings_group' ); ?>

            <h2 class="title"><?php esc_html_e( 'Organisation', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <table class="form-table" role="presentation">
              <tr><th><label><?php esc_html_e( 'Organisation name', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[org_name]" value="<?php echo esc_attr( $s['org_name'] ?? '' ); ?>" class="regular-text"></td></tr>
              <tr><th><label><?php esc_html_e( 'Sector', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[org_sector]" value="<?php echo esc_attr( $s['org_sector'] ?? '' ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Microfinance / Renewable Energy / Banking …', MEMBEROS_TEXTDOMAIN ); ?>"></td></tr>
              <tr><th><label><?php esc_html_e( 'Country', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[org_country]" value="<?php echo esc_attr( $s['org_country'] ?? '' ); ?>" class="regular-text"></td></tr>
              <tr><th><label><?php esc_html_e( 'Secretariat email', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="email" name="memberos_settings[org_email]" value="<?php echo esc_attr( $s['org_email'] ?? '' ); ?>" class="regular-text"></td></tr>
              <tr><th><label><?php esc_html_e( 'Currency', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[currency]" value="<?php echo esc_attr( $s['currency'] ?? 'TZS' ); ?>" class="small-text" maxlength="6"></td></tr>
            </table>

            <h2 class="title"><?php esc_html_e( 'Terminology overrides', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <p class="mos-muted"><?php esc_html_e( 'Replace the word "Member Institution" with whatever your sector uses.', MEMBEROS_TEXTDOMAIN ); ?></p>
            <table class="form-table" role="presentation">
              <tr><th><label><?php esc_html_e( 'Member unit (singular)', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[term_unit_singular]" value="<?php echo esc_attr( $s['term_unit_singular'] ?? 'Member Institution' ); ?>" class="regular-text"></td></tr>
              <tr><th><label><?php esc_html_e( 'Member unit (plural)', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[term_unit_plural]" value="<?php echo esc_attr( $s['term_unit_plural'] ?? 'Member Institutions' ); ?>" class="regular-text"></td></tr>
              <tr><th><label><?php esc_html_e( 'Sector label', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[term_sector]" value="<?php echo esc_attr( $s['term_sector'] ?? 'Sector' ); ?>" class="regular-text"></td></tr>
            </table>

            <h2 class="title"><?php esc_html_e( 'Branding', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <table class="form-table" role="presentation">
              <tr><th><label><?php esc_html_e( 'Primary colour', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[colour_primary]" value="<?php echo esc_attr( $s['colour_primary'] ?? '#0a3d55' ); ?>" class="small-text" placeholder="#0a3d55"></td></tr>
              <tr><th><label><?php esc_html_e( 'Accent colour', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                <td><input type="text" name="memberos_settings[colour_accent]" value="<?php echo esc_attr( $s['colour_accent'] ?? '#c9a227' ); ?>" class="small-text" placeholder="#c9a227"></td></tr>
            </table>

            <h2 class="title"><?php esc_html_e( 'Membership tiers', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <p class="mos-muted"><?php esc_html_e( 'Define the membership tiers, annual fees, and brief descriptions.', MEMBEROS_TEXTDOMAIN ); ?></p>
            <table class="form-table mos-admin-tiers" role="presentation">
              <thead><tr>
                <th><?php esc_html_e( 'Key', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Label', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Annual fee', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Description', MEMBEROS_TEXTDOMAIN ); ?></th>
              </tr></thead>
              <tbody>
              <?php foreach ( $tiers as $key => $t ) : ?>
                <tr>
                  <td><code><?php echo esc_html( $key ); ?></code></td>
                  <td><input type="text" name="memberos_settings[tiers][<?php echo esc_attr( $key ); ?>][label]" value="<?php echo esc_attr( $t['label'] ?? '' ); ?>" class="regular-text"></td>
                  <td><input type="number" step="any" name="memberos_settings[tiers][<?php echo esc_attr( $key ); ?>][fee]" value="<?php echo esc_attr( $t['fee'] ?? 0 ); ?>" class="small-text"></td>
                  <td><textarea name="memberos_settings[tiers][<?php echo esc_attr( $key ); ?>][description]" rows="2" class="large-text"><?php echo esc_textarea( $t['description'] ?? '' ); ?></textarea></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>

            <h2 class="title"><?php esc_html_e( 'Regions (one per line)', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <table class="form-table" role="presentation">
              <tr><td>
                <textarea name="memberos_settings[regions]" rows="8" class="large-text code" placeholder="<?php esc_attr_e( 'Leave blank to use Tanzania defaults', MEMBEROS_TEXTDOMAIN ); ?>"><?php echo esc_textarea( $s['regions'] ?? '' ); ?></textarea>
              </td></tr>
            </table>

            <h2 class="title"><?php esc_html_e( 'Module toggles', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <table class="form-table" role="presentation">
              <tr><th><?php esc_html_e( 'Public directory', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><label><input type="checkbox" name="memberos_settings[directory_enabled]" value="1" <?php checked( $s['directory_enabled'] ?? 1, 1 ); ?>> <?php esc_html_e( 'Enabled', MEMBEROS_TEXTDOMAIN ); ?></label></td></tr>
              <tr><th><?php esc_html_e( 'Resource vault', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><label><input type="checkbox" name="memberos_settings[resources_enabled]" value="1" <?php checked( $s['resources_enabled'] ?? 1, 1 ); ?>> <?php esc_html_e( 'Enabled', MEMBEROS_TEXTDOMAIN ); ?></label></td></tr>
              <tr><th><?php esc_html_e( 'Applications open', MEMBEROS_TEXTDOMAIN ); ?></th>
                <td><label><input type="checkbox" name="memberos_settings[applications_open]" value="1" <?php checked( $s['applications_open'] ?? 1, 1 ); ?>> <?php esc_html_e( 'Accept new applications', MEMBEROS_TEXTDOMAIN ); ?></label></td></tr>
            </table>

            <h2 class="title"><?php esc_html_e( 'Public pages', MEMBEROS_TEXTDOMAIN ); ?></h2>
            <p class="mos-muted"><?php esc_html_e( 'These pages were auto-created on activation. You can edit them like any other WordPress page; the plugin links them via the page ID below.', MEMBEROS_TEXTDOMAIN ); ?></p>
            <table class="form-table mos-admin-table widefat" role="presentation">
              <thead><tr><th><?php esc_html_e( 'Page', MEMBEROS_TEXTDOMAIN ); ?></th><th><?php esc_html_e( 'Shortcode', MEMBEROS_TEXTDOMAIN ); ?></th><th><?php esc_html_e( 'URL', MEMBEROS_TEXTDOMAIN ); ?></th></tr></thead>
              <tbody>
              <?php
              $pages = array(
                  'directory' => array( 'Members Directory', '[memberos_directory]' ),
                  'dashboard' => array( 'Member Dashboard',  '[memberos_dashboard]' ),
                  'login'     => array( 'Member Login',      '[memberos_login]' ),
                  'resources' => array( 'Member Resources',  '[memberos_resources]' ),
                  'apply'     => array( 'Apply for Membership', '[memberos_apply]' ),
              );
              foreach ( $pages as $key => $info ) {
                  $pid = (int) MOS_Helpers::setting( "page_$key", 0 );
                  $url = $pid ? get_permalink( $pid ) : '—';
                  echo '<tr><td>' . esc_html( $info[0] ) . '</td><td><code>' . esc_html( $info[1] ) . '</code></td>';
                  echo '<td>' . ( $pid ? '<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $url ) . '</a>' : '—' ) . '</td></tr>';
              }
              ?>
              </tbody>
            </table>

            <?php submit_button( __( 'Save settings', MEMBEROS_TEXTDOMAIN ) ); ?>
          </form>
        </div>
        <?php
    }
}
