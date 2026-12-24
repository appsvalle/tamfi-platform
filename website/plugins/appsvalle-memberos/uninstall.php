<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * AppsValle MemberOS — Uninstall handler.
 *
 * Runs only when the plugin is DELETED from the WordPress admin
 * (Plugins → Delete). Deactivation does NOT trigger this.
 *
 * Behaviour is gated by the memberos_settings['preserve_on_uninstall']
 * flag — set to 1 from the settings page to keep all data on uninstall.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }

global $wpdb;

$settings = get_option( 'memberos_settings', array() );
$preserve = ! empty( $settings['preserve_on_uninstall'] );

if ( $preserve ) {
    return; // user opted to keep their data
}

// 1. Drop custom tables
$tables = array(
    $wpdb->prefix . 'mos_audit_log',
    $wpdb->prefix . 'mos_downloads_log',
    $wpdb->prefix . 'mos_payments_log',
    $wpdb->prefix . 'mos_submissions',
    $wpdb->prefix . 'mos_invoices',
    $wpdb->prefix . 'mos_event_registrations',
    $wpdb->prefix . 'mos_agm_motions',
    $wpdb->prefix . 'mos_agm_votes',
    $wpdb->prefix . 'mos_certificates',
);
foreach ( $tables as $t ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $wpdb->query( "DROP TABLE IF EXISTS $t" );
}

// 2. Remove custom roles
foreach ( array( 'mos_institution_lead', 'mos_institution_staff', 'mos_admin' ) as $role ) {
    remove_role( $role );
}

// Strip MemberOS caps from administrator
$admin = get_role( 'administrator' );
if ( $admin ) {
    $caps = array(
        'mos_view_dashboard','mos_edit_own_institution','mos_invite_staff','mos_download_resources',
        'mos_submit_reports','mos_attend_events','mos_vote_agm','mos_view_own_institution',
        'mos_manage_institutions','mos_manage_resources','mos_manage_applications','mos_manage_submissions',
        'mos_manage_events','mos_manage_payments','mos_view_audit_log','mos_export_data',
    );
    foreach ( $caps as $c ) { $admin->remove_cap( $c ); }
}

// 3. Delete posts (institutions, resources, events, submission templates)
foreach ( array( 'mos_institution', 'mos_resource', 'mos_event', 'mos_subm_tpl' ) as $pt ) {
    $ids = get_posts( array(
        'post_type'      => $pt,
        'post_status'    => 'any',
        'numberposts'    => -1,
        'fields'         => 'ids',
        'suppress_filters' => true,
    ) );
    foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
}

// 4. Delete auto-created pages (only if not edited away from MemberOS shortcodes)
foreach ( array( 'directory', 'dashboard', 'login', 'resources', 'apply', 'submissions', 'events', 'verify' ) as $key ) {
    $pid = isset( $settings[ "page_$key" ] ) ? (int) $settings[ "page_$key" ] : 0;
    if ( $pid ) {
        $p = get_post( $pid );
        if ( $p && strpos( (string) $p->post_content, 'memberos_' ) !== false ) {
            wp_delete_post( $pid, true );
        }
    }
}

// 5. Delete options
$options = array(
    'memberos_settings',
    'memberos_db_version',
    'memberos_activated_at',
    'memberos_welcome_dismissed',
    'memberos_terms_seeded',
    'memberos_subm_seeded',
);
foreach ( $options as $o ) { delete_option( $o ); }

// 6. Delete user meta linking users to institutions
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'mos_institution_id' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'mos_institution_role' ) );
