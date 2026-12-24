<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Helpers — small utilities used throughout MemberOS.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Helpers {

    /**
     * Get a setting from MemberOS settings array.
     */
    public static function setting( $key, $default = '' ) {
        $settings = get_option( 'memberos_settings', array() );
        return isset( $settings[ $key ] ) && '' !== $settings[ $key ] ? $settings[ $key ] : $default;
    }

    /**
     * Update one setting.
     */
    public static function set_setting( $key, $value ) {
        $settings = get_option( 'memberos_settings', array() );
        $settings[ $key ] = $value;
        update_option( 'memberos_settings', $settings );
    }

    /**
     * Return all tier definitions.
     * Default: TAMFI's three (General, Associate, Honoraria).
     */
    public static function tiers() {
        $tiers = self::setting( 'tiers', array() );
        if ( empty( $tiers ) || ! is_array( $tiers ) ) {
            return array(
                'general'   => array( 'label' => 'General Member',   'fee' => 0,    'description' => 'MFIs legally registered, directly involved in micro-finance.' ),
                'associate' => array( 'label' => 'Associate Member', 'fee' => 0,    'description' => 'Organisations involved in micro-finance as donors, service providers, BDS.' ),
                'honoraria' => array( 'label' => 'Honoraria',        'fee' => 0,    'description' => 'Individuals honoured by the board for sector contribution.' ),
            );
        }
        return $tiers;
    }

    /**
     * Get a single tier definition.
     */
    public static function tier( $key ) {
        $tiers = self::tiers();
        return isset( $tiers[ $key ] ) ? $tiers[ $key ] : null;
    }

    /**
     * Membership statuses (workflow states).
     */
    public static function statuses() {
        return array(
            'draft'       => __( 'Draft', MEMBEROS_TEXTDOMAIN ),
            'submitted'   => __( 'Submitted', MEMBEROS_TEXTDOMAIN ),
            'review'      => __( 'Under Review', MEMBEROS_TEXTDOMAIN ),
            'approved'    => __( 'Approved', MEMBEROS_TEXTDOMAIN ),
            'active'      => __( 'Active', MEMBEROS_TEXTDOMAIN ),
            'suspended'   => __( 'Suspended', MEMBEROS_TEXTDOMAIN ),
            'lapsed'      => __( 'Lapsed', MEMBEROS_TEXTDOMAIN ),
            'expelled'    => __( 'Expelled', MEMBEROS_TEXTDOMAIN ),
        );
    }

    /**
     * Returns sector terminology ("Members" vs "Institutions" vs "Affiliates").
     */
    public static function term( $key ) {
        $defaults = array(
            'unit_singular' => __( 'Member Institution', MEMBEROS_TEXTDOMAIN ),
            'unit_plural'   => __( 'Member Institutions', MEMBEROS_TEXTDOMAIN ),
            'org_name'      => get_bloginfo( 'name' ),
            'sector'        => __( 'Sector', MEMBEROS_TEXTDOMAIN ),
        );
        return self::setting( "term_$key", isset( $defaults[ $key ] ) ? $defaults[ $key ] : $key );
    }

    /**
     * Get an institution post associated with a user.
     */
    public static function user_institution( $user_id = 0 ) {
        if ( ! $user_id ) { $user_id = get_current_user_id(); }
        if ( ! $user_id ) { return null; }

        $institution_id = (int) get_user_meta( $user_id, 'mos_institution_id', true );
        if ( $institution_id && get_post_status( $institution_id ) ) {
            return get_post( $institution_id );
        }
        return null;
    }

    /**
     * Bind a user to an institution.
     */
    public static function bind_user_to_institution( $user_id, $institution_id, $role = 'lead' ) {
        update_user_meta( $user_id, 'mos_institution_id',    (int) $institution_id );
        update_user_meta( $user_id, 'mos_institution_role',  sanitize_key( $role ) );
    }

    /**
     * Tanzania region list (default — overridable from settings).
     */
    public static function regions() {
        $custom = self::setting( 'regions', '' );
        if ( $custom ) {
            $arr = array_map( 'trim', explode( "\n", str_replace( "\r", '', $custom ) ) );
            return array_values( array_filter( $arr ) );
        }
        return array(
            'Arusha','Dar es Salaam','Dodoma','Geita','Iringa','Kagera','Katavi','Kigoma','Kilimanjaro','Lindi',
            'Manyara','Mara','Mbeya','Morogoro','Mtwara','Mwanza','Njombe','Pemba North','Pemba South','Pwani',
            'Rukwa','Ruvuma','Shinyanga','Simiyu','Singida','Songwe','Tabora','Tanga','Unguja North','Unguja South','Zanzibar Urban/West',
        );
    }

    /**
     * Legal forms (overridable).
     */
    public static function legal_forms() {
        return array(
            'company_ltd'    => __( 'Company Limited by Shares',    MEMBEROS_TEXTDOMAIN ),
            'company_guar'   => __( 'Company Limited by Guarantee', MEMBEROS_TEXTDOMAIN ),
            'sacco'          => __( 'SACCOS / Cooperative',         MEMBEROS_TEXTDOMAIN ),
            'ngo'            => __( 'NGO',                          MEMBEROS_TEXTDOMAIN ),
            'cbo'            => __( 'Community-Based Organisation', MEMBEROS_TEXTDOMAIN ),
            'apex'           => __( 'Apex Body',                    MEMBEROS_TEXTDOMAIN ),
            'bank'           => __( 'Bank',                         MEMBEROS_TEXTDOMAIN ),
            'insurer'        => __( 'Insurance / Micro-insurance',  MEMBEROS_TEXTDOMAIN ),
            'bds'            => __( 'BDS / Service Provider',       MEMBEROS_TEXTDOMAIN ),
            'other'          => __( 'Other',                        MEMBEROS_TEXTDOMAIN ),
        );
    }

    /**
     * Escape and join an array for display.
     */
    public static function join_safe( $arr, $sep = ', ' ) {
        if ( ! is_array( $arr ) ) { return ''; }
        return implode( $sep, array_map( 'esc_html', $arr ) );
    }

    /**
     * Build a tier badge HTML.
     */
    public static function tier_badge( $tier_key ) {
        $tier = self::tier( $tier_key );
        if ( ! $tier ) { return ''; }
        $class = 'mos-tier mos-tier--' . sanitize_html_class( $tier_key );
        return '<span class="' . esc_attr( $class ) . '">' . esc_html( $tier['label'] ) . '</span>';
    }

    /**
     * Get current locale-aware date format.
     */
    public static function fmt_date( $timestamp ) {
        if ( ! $timestamp ) { return ''; }
        if ( ! is_numeric( $timestamp ) ) { $timestamp = strtotime( $timestamp ); }
        return date_i18n( get_option( 'date_format', 'd M Y' ), $timestamp );
    }

    /**
     * Resolve a page set in settings to its permalink.
     */
    public static function page_url( $key, $fallback = '/' ) {
        $page_id = (int) self::setting( "page_$key", 0 );
        if ( $page_id && get_post_status( $page_id ) === 'publish' ) {
            return get_permalink( $page_id );
        }
        return home_url( $fallback );
    }

    /**
     * Get the slug-friendly currency label.
     */
    public static function currency() {
        return self::setting( 'currency', 'TZS' );
    }

    /**
     * Format an amount.
     */
    public static function money( $amount ) {
        $amount = (float) $amount;
        return self::currency() . ' ' . number_format( $amount, 0 );
    }
}
