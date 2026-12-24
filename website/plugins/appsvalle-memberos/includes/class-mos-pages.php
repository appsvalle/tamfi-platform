<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Page helpers — convenience wrappers for the auto-created
 * MemberOS public pages.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Pages {
    public static function url( $key ) {
        return MOS_Helpers::page_url( $key );
    }
}
