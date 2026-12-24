<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Audit log — append-only record of significant events.
 *
 * Used for compliance, debugging, and member-facing
 * activity history.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Audit {

    /**
     * Insert one log row.
     */
    public static function log( $event_type, $institution_id = null, $detail = '', $user_id = null ) {
        global $wpdb;
        if ( null === $user_id ) { $user_id = get_current_user_id() ?: null; }

        $table = $wpdb->prefix . 'mos_audit_log';
        $wpdb->insert( $table, array(
            'event_at'       => current_time( 'mysql' ),
            'user_id'        => $user_id,
            'institution_id' => $institution_id ? (int) $institution_id : null,
            'event_type'     => sanitize_key( $event_type ),
            'event_detail'   => is_array( $detail ) ? wp_json_encode( $detail ) : (string) $detail,
            'ip_address'     => self::ip(),
            'user_agent'     => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : null,
        ), array( '%s', '%d', '%d', '%s', '%s', '%s', '%s' ) );
    }

    public static function ip() {
        if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $parts = explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] );
            return substr( trim( $parts[0] ), 0, 45 );
        }
        return isset( $_SERVER['REMOTE_ADDR'] ) ? substr( $_SERVER['REMOTE_ADDR'], 0, 45 ) : '';
    }

    /**
     * Fetch recent log rows.
     */
    public static function recent( $limit = 50, $filters = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . 'mos_audit_log';
        $where = '1=1';
        $params = array();
        if ( ! empty( $filters['institution_id'] ) ) {
            $where .= ' AND institution_id = %d';
            $params[] = (int) $filters['institution_id'];
        }
        if ( ! empty( $filters['event_type'] ) ) {
            $where .= ' AND event_type = %s';
            $params[] = sanitize_key( $filters['event_type'] );
        }
        $sql = "SELECT * FROM $table WHERE $where ORDER BY event_at DESC LIMIT %d";
        $params[] = (int) $limit;
        return $wpdb->get_results( $wpdb->prepare( $sql, ...$params ) );
    }
}
