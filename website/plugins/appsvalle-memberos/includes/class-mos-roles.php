<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Roles & capabilities helpers.
 *
 * Activation creates the roles. This class provides runtime
 * capability checks for use in templates and shortcodes.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Roles {

    /**
     * Is the current user a member of any kind?
     */
    public static function is_member( $user_id = 0 ) {
        if ( ! $user_id ) { $user_id = get_current_user_id(); }
        if ( ! $user_id ) { return false; }
        $u = get_userdata( $user_id );
        if ( ! $u ) { return false; }
        return array_intersect( array( 'mos_institution_lead', 'mos_institution_staff' ), (array) $u->roles ) ? true : false;
    }

    /**
     * Get the tier of a user (via their institution).
     */
    public static function user_tier( $user_id = 0 ) {
        $inst = MOS_Helpers::user_institution( $user_id );
        if ( ! $inst ) { return null; }
        return get_post_meta( $inst->ID, '_mos_tier', true );
    }

    /**
     * Is the user from an Active institution?
     */
    public static function user_active( $user_id = 0 ) {
        $inst = MOS_Helpers::user_institution( $user_id );
        if ( ! $inst ) { return false; }
        $status = get_post_meta( $inst->ID, '_mos_status', true );
        return in_array( $status, array( 'active', 'approved' ), true );
    }
}
