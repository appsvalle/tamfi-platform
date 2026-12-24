<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Deactivator — runs on plugin deactivation.
 *
 * Note: We do NOT drop tables or remove data on deactivation.
 * Full cleanup belongs in uninstall.php only.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Deactivator {
    public static function deactivate() {
        flush_rewrite_rules();
        do_action( 'memberos_deactivated' );
    }
}
