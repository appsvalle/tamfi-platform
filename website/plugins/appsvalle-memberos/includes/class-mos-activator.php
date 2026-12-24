<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Activator — runs on plugin activation.
 *
 * Creates database tables, user roles, capabilities, default settings,
 * and required public pages.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Activator {

    public static function activate() {
        // Permission check
        if ( ! current_user_can( 'activate_plugins' ) ) { return; }

        self::create_tables();
        self::add_roles_and_caps();
        self::seed_default_settings();
        self::create_pages();

        flush_rewrite_rules();
        update_option( 'memberos_db_version', MEMBEROS_DB_VERSION );
        update_option( 'memberos_activated_at', current_time( 'mysql' ) );
    }

    /**
     * Runs on every plugins_loaded. If the stored DB version is behind
     * the code version, run create_tables() to add any new tables and
     * (idempotently via dbDelta) ensure schema is current.
     *
     * This is what makes upgrades from v0.1 → v0.5.x not destroy production.
     */
    public static function maybe_upgrade() {
        $current = get_option( 'memberos_db_version', '0' );
        if ( version_compare( $current, MEMBEROS_DB_VERSION, '<' ) ) {
            self::create_tables();
            self::add_roles_and_caps();
            update_option( 'memberos_db_version', MEMBEROS_DB_VERSION );
            update_option( 'memberos_upgraded_at', current_time( 'mysql' ) );
            do_action( 'memberos_upgraded', $current, MEMBEROS_DB_VERSION );
        }
    }

    /**
     * Public so MemberOS singleton can call on plugins_loaded.
     */
    public static function create_tables() {
        self::_create_tables();
    }

    public static function add_roles_and_caps() {
        self::_add_roles_and_caps();
    }

    private static function _create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Audit log
        $audit = $wpdb->prefix . 'mos_audit_log';
        $sql_audit = "CREATE TABLE $audit (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            user_id BIGINT(20) UNSIGNED DEFAULT NULL,
            institution_id BIGINT(20) UNSIGNED DEFAULT NULL,
            event_type VARCHAR(80) NOT NULL,
            event_detail TEXT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY institution_id (institution_id),
            KEY event_type (event_type),
            KEY event_at (event_at)
        ) $charset;";
        dbDelta( $sql_audit );

        // Downloads log
        $downloads = $wpdb->prefix . 'mos_downloads_log';
        $sql_dl = "CREATE TABLE $downloads (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            downloaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            user_id BIGINT(20) UNSIGNED DEFAULT NULL,
            institution_id BIGINT(20) UNSIGNED DEFAULT NULL,
            resource_id BIGINT(20) UNSIGNED NOT NULL,
            ip_address VARCHAR(45) NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY resource_id (resource_id)
        ) $charset;";
        dbDelta( $sql_dl );

        // Payments / fees ledger
        $payments = $wpdb->prefix . 'mos_payments_log';
        $sql_pay = "CREATE TABLE $payments (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            institution_id BIGINT(20) UNSIGNED NOT NULL,
            tier VARCHAR(40) NOT NULL,
            currency VARCHAR(8) NOT NULL DEFAULT 'TZS',
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            period_start DATE NULL,
            period_end DATE NULL,
            method VARCHAR(40) NULL,
            reference VARCHAR(120) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            notes TEXT NULL,
            PRIMARY KEY (id),
            KEY institution_id (institution_id),
            KEY status (status)
        ) $charset;";
        dbDelta( $sql_pay );

        // Submissions (regulatory reports — Phase 3)
        $subs = $wpdb->prefix . 'mos_submissions';
        $sql_subs = "CREATE TABLE $subs (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            institution_id BIGINT(20) UNSIGNED NOT NULL,
            user_id BIGINT(20) UNSIGNED NOT NULL,
            submission_type VARCHAR(80) NOT NULL,
            period VARCHAR(32) NULL,
            payload LONGTEXT NULL,
            attachment_id BIGINT(20) UNSIGNED DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'received',
            review_notes TEXT NULL,
            reviewed_at DATETIME NULL,
            reviewer_id BIGINT(20) UNSIGNED NULL,
            PRIMARY KEY (id),
            KEY institution_id (institution_id),
            KEY submission_type (submission_type),
            KEY status (status)
        ) $charset;";
        dbDelta( $sql_subs );

        // Invoices
        $inv = $wpdb->prefix . 'mos_invoices';
        $sql_inv = "CREATE TABLE $inv (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            institution_id BIGINT(20) UNSIGNED NOT NULL,
            invoice_no VARCHAR(40) NOT NULL,
            tier VARCHAR(40) NULL,
            description TEXT NULL,
            currency VARCHAR(8) NOT NULL DEFAULT 'TZS',
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            total DECIMAL(14,2) NOT NULL DEFAULT 0,
            period_start DATE NULL,
            period_end DATE NULL,
            due_date DATE NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
            sent_at DATETIME NULL,
            paid_at DATETIME NULL,
            notes TEXT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY invoice_no (invoice_no),
            KEY institution_id (institution_id),
            KEY status (status)
        ) $charset;";
        dbDelta( $sql_inv );

        // Event registrations
        $evr = $wpdb->prefix . 'mos_event_registrations';
        $sql_evr = "CREATE TABLE $evr (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            event_id BIGINT(20) UNSIGNED NOT NULL,
            institution_id BIGINT(20) UNSIGNED NULL,
            user_id BIGINT(20) UNSIGNED NULL,
            attendee_name VARCHAR(190) NOT NULL,
            attendee_email VARCHAR(190) NOT NULL,
            attendee_phone VARCHAR(60) NULL,
            attendee_role VARCHAR(120) NULL,
            ticket_type VARCHAR(40) NOT NULL DEFAULT 'member',
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            payment_status VARCHAR(20) NOT NULL DEFAULT 'free',
            attended TINYINT(1) NOT NULL DEFAULT 0,
            attended_at DATETIME NULL,
            cpd_points DECIMAL(4,1) NOT NULL DEFAULT 0,
            certificate_id BIGINT(20) UNSIGNED NULL,
            ref_code VARCHAR(40) NULL,
            PRIMARY KEY (id),
            KEY event_id (event_id),
            KEY institution_id (institution_id),
            UNIQUE KEY ref_code (ref_code)
        ) $charset;";
        dbDelta( $sql_evr );

        // AGM motions and votes
        $motions = $wpdb->prefix . 'mos_agm_motions';
        $sql_motions = "CREATE TABLE $motions (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id BIGINT(20) UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            motion_type VARCHAR(40) NOT NULL DEFAULT 'resolution',
            options LONGTEXT NULL,
            opens_at DATETIME NULL,
            closes_at DATETIME NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY event_id (event_id),
            KEY status (status)
        ) $charset;";
        dbDelta( $sql_motions );

        $votes = $wpdb->prefix . 'mos_agm_votes';
        $sql_votes = "CREATE TABLE $votes (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            motion_id BIGINT(20) UNSIGNED NOT NULL,
            institution_id BIGINT(20) UNSIGNED NOT NULL,
            user_id BIGINT(20) UNSIGNED NOT NULL,
            choice VARCHAR(120) NOT NULL,
            cast_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45) NULL,
            proxy_for BIGINT(20) UNSIGNED NULL,
            PRIMARY KEY (id),
            UNIQUE KEY motion_institution (motion_id, institution_id),
            KEY motion_id (motion_id)
        ) $charset;";
        dbDelta( $sql_votes );

        // Certificates
        $certs = $wpdb->prefix . 'mos_certificates';
        $sql_certs = "CREATE TABLE $certs (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            certificate_no VARCHAR(40) NOT NULL,
            kind VARCHAR(40) NOT NULL,
            recipient_name VARCHAR(190) NOT NULL,
            institution_id BIGINT(20) UNSIGNED NULL,
            event_id BIGINT(20) UNSIGNED NULL,
            user_id BIGINT(20) UNSIGNED NULL,
            cpd_points DECIMAL(4,1) NOT NULL DEFAULT 0,
            verify_hash VARCHAR(64) NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY certificate_no (certificate_no),
            UNIQUE KEY verify_hash (verify_hash)
        ) $charset;";
        dbDelta( $sql_certs );
    }

    /**
     * Define and add custom user roles & capabilities.
     */
    private static function _add_roles_and_caps() {
        // Role: Institution Lead — represents an institution's main account holder
        add_role( 'mos_institution_lead', __( 'Institution Lead', MEMBEROS_TEXTDOMAIN ), array(
            'read'                       => true,
            'upload_files'               => true,  // needed for submission attachments
            'mos_view_dashboard'         => true,
            'mos_edit_own_institution'   => true,
            'mos_invite_staff'           => true,
            'mos_download_resources'     => true,
            'mos_submit_reports'         => true,
            'mos_attend_events'          => true,
            'mos_vote_agm'               => true,
        ) );

        // Role: Institution Staff — limited
        add_role( 'mos_institution_staff', __( 'Institution Staff', MEMBEROS_TEXTDOMAIN ), array(
            'read'                       => true,
            'mos_view_dashboard'         => true,
            'mos_view_own_institution'   => true,
            'mos_download_resources'     => true,
            'mos_attend_events'          => true,
        ) );

        // Role: MemberOS Admin — secretariat
        add_role( 'mos_admin', __( 'MemberOS Admin (Secretariat)', MEMBEROS_TEXTDOMAIN ), array(
            'read'                       => true,
            'mos_view_dashboard'         => true,
            'mos_manage_institutions'    => true,
            'mos_manage_resources'       => true,
            'mos_manage_applications'    => true,
            'mos_manage_submissions'     => true,
            'mos_manage_events'          => true,
            'mos_manage_payments'        => true,
            'mos_view_audit_log'         => true,
            'mos_export_data'            => true,
        ) );

        // Grant administrators all MemberOS caps
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $caps = array(
                'mos_view_dashboard',
                'mos_edit_own_institution',
                'mos_invite_staff',
                'mos_download_resources',
                'mos_submit_reports',
                'mos_attend_events',
                'mos_vote_agm',
                'mos_view_own_institution',
                'mos_manage_institutions',
                'mos_manage_resources',
                'mos_manage_applications',
                'mos_manage_submissions',
                'mos_manage_events',
                'mos_manage_payments',
                'mos_view_audit_log',
                'mos_export_data',
            );
            foreach ( $caps as $c ) { $admin->add_cap( $c ); }
        }
    }

    /**
     * Seed default settings — TAMFI defaults (the founding customer).
     */
    private static function seed_default_settings() {
        $existing = get_option( 'memberos_settings', false );
        if ( $existing ) { return; }

        $defaults = array(
            'org_name'           => get_bloginfo( 'name' ),
            'org_sector'         => 'Microfinance',
            'org_country'        => 'Tanzania',
            'org_email'          => get_bloginfo( 'admin_email' ),
            'currency'           => 'TZS',
            'term_unit_singular' => 'Member Institution',
            'term_unit_plural'   => 'Member Institutions',
            'term_sector'        => 'Sector',
            'tiers' => array(
                'general'   => array( 'label' => 'General Member',   'fee' => 800000,  'description' => 'MFIs legally registered in Tanzania, directly involved in the provision of savings and credit instruments to micro and small enterprises.' ),
                'associate' => array( 'label' => 'Associate Member', 'fee' => 500000,  'description' => 'Organisations involved in micro-finance as donors, direct providers of products/services to MFIs, or providers of technical assistance.' ),
                'honoraria' => array( 'label' => 'Honoraria',        'fee' => 0,       'description' => 'Individuals who have exemplarily contributed to the growth of the microfinance industry, honoured by the Board.' ),
            ),
            'colour_primary'     => '#0a3d55',
            'colour_accent'      => '#c9a227',
            'directory_enabled'  => 1,
            'resources_enabled'  => 1,
            'applications_open'  => 1,
            'show_appsvalle_brand' => 1,
            'mpesa_enabled'      => 0,
            'mpesa_env'          => 'sandbox',
            'bank_details'           => '',
            'mobile_money_instructions' => '',
            'ceo_signature_name' => '',
        );
        update_option( 'memberos_settings', $defaults );
    }

    /**
     * Auto-create the public pages MemberOS expects.
     */
    private static function create_pages() {
        $pages = array(
            'directory' => array(
                'title'   => 'Members Directory',
                'slug'    => 'members-directory',
                'content' => '<!-- wp:shortcode -->[memberos_directory]<!-- /wp:shortcode -->',
            ),
            'dashboard' => array(
                'title'   => 'Member Dashboard',
                'slug'    => 'member-dashboard',
                'content' => '<!-- wp:shortcode -->[memberos_dashboard]<!-- /wp:shortcode -->',
            ),
            'login' => array(
                'title'   => 'Member Login',
                'slug'    => 'member-login',
                'content' => '<!-- wp:shortcode -->[memberos_login]<!-- /wp:shortcode -->',
            ),
            'resources' => array(
                'title'   => 'Member Resources',
                'slug'    => 'member-resources',
                'content' => '<!-- wp:shortcode -->[memberos_resources]<!-- /wp:shortcode -->',
            ),
            'apply' => array(
                'title'   => 'Apply for Membership',
                'slug'    => 'apply-membership',
                'content' => '<!-- wp:shortcode -->[memberos_apply]<!-- /wp:shortcode -->',
            ),
            'submissions' => array(
                'title'   => 'Regulatory Submissions',
                'slug'    => 'submissions',
                'content' => '<!-- wp:shortcode -->[memberos_submissions]<!-- /wp:shortcode -->',
            ),
            'events' => array(
                'title'   => 'Events',
                'slug'    => 'events-list',
                'content' => '<!-- wp:shortcode -->[memberos_events]<!-- /wp:shortcode -->',
            ),
            'verify' => array(
                'title'   => 'Verify Certificate',
                'slug'    => 'verify',
                'content' => '<!-- wp:shortcode -->[memberos_certificate_verify]<!-- /wp:shortcode -->',
            ),
        );

        $settings = get_option( 'memberos_settings', array() );
        foreach ( $pages as $key => $page ) {
            // If a page with this slug already exists, link it.
            $existing = get_page_by_path( $page['slug'] );
            if ( $existing ) {
                $settings[ "page_$key" ] = (int) $existing->ID;
                continue;
            }
            $page_id = wp_insert_post( array(
                'post_title'   => $page['title'],
                'post_name'    => $page['slug'],
                'post_content' => $page['content'],
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_author'  => get_current_user_id() ?: 1,
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
            ) );
            if ( $page_id && ! is_wp_error( $page_id ) ) {
                $settings[ "page_$key" ] = (int) $page_id;
            }
        }
        update_option( 'memberos_settings', $settings );
    }
}
