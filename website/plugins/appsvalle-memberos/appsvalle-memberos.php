<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Plugin Name:       AppsValle MemberOS
 * Plugin URI:        https://appsvalle.com/memberos
 * Description:       The operating system for membership organisations, professional associations, and sector regulators. Institutional member directory, public profile pages, members-only resource vault, member dashboard, secretariat console, and a roadmap to self-regulator submissions, AGM voting, and event ticketing. Sector-agnostic, multi-tenant-ready.
 * Version:           0.6.2
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            AppsValle Limited
 * Author URI:        https://appsvalle.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       appsvalle-memberos
 * Domain Path:       /languages
 *
 * @package AppsValleMemberOS
 *
 * Copyright (C) 2026 AppsValle Limited.
 *
 * Public source edition: fictional data is supplied separately under demo/.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// ---------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------
define( 'MEMBEROS_VERSION',     '0.6.2' );
define( 'MEMBEROS_DB_VERSION',  '2.1' );
define( 'MEMBEROS_FILE',        __FILE__ );
define( 'MEMBEROS_DIR',         plugin_dir_path( __FILE__ ) );
define( 'MEMBEROS_URL',         plugin_dir_url( __FILE__ ) );
define( 'MEMBEROS_BASENAME',    plugin_basename( __FILE__ ) );
define( 'MEMBEROS_PREFIX',      'mos_' );
define( 'MEMBEROS_TEXTDOMAIN',  'appsvalle-memberos' );

// ---------------------------------------------------------------------
// Composer-free autoload — straightforward require_once chain
// ---------------------------------------------------------------------
require_once MEMBEROS_DIR . 'includes/class-mos-helpers.php';
require_once MEMBEROS_DIR . 'includes/class-mos-activator.php';
require_once MEMBEROS_DIR . 'includes/class-mos-deactivator.php';
require_once MEMBEROS_DIR . 'includes/class-mos-roles.php';
require_once MEMBEROS_DIR . 'includes/class-mos-cpt.php';
require_once MEMBEROS_DIR . 'includes/class-mos-meta.php';
require_once MEMBEROS_DIR . 'includes/class-mos-pages.php';
require_once MEMBEROS_DIR . 'includes/class-mos-audit.php';
require_once MEMBEROS_DIR . 'includes/class-mos-emails.php';
require_once MEMBEROS_DIR . 'includes/class-mos-directory.php';
require_once MEMBEROS_DIR . 'includes/class-mos-resources.php';
require_once MEMBEROS_DIR . 'includes/class-mos-dashboard.php';
require_once MEMBEROS_DIR . 'includes/class-mos-auth.php';
require_once MEMBEROS_DIR . 'includes/class-mos-application.php';
require_once MEMBEROS_DIR . 'includes/class-mos-submissions.php';
require_once MEMBEROS_DIR . 'includes/class-mos-importer.php';
require_once MEMBEROS_DIR . 'includes/class-mos-payments.php';
require_once MEMBEROS_DIR . 'includes/class-mos-mpesa.php';
require_once MEMBEROS_DIR . 'includes/class-mos-events.php';
require_once MEMBEROS_DIR . 'includes/class-mos-agm.php';
require_once MEMBEROS_DIR . 'includes/class-mos-certificates.php';
require_once MEMBEROS_DIR . 'includes/class-mos-whitelabel.php';
require_once MEMBEROS_DIR . 'admin/class-mos-admin.php';
require_once MEMBEROS_DIR . 'includes/class-mos-improvements.php';
require_once MEMBEROS_DIR . 'includes/class-mos-cases.php';
require_once MEMBEROS_DIR . 'includes/class-memberos.php';

// ---------------------------------------------------------------------
// Lifecycle hooks
// ---------------------------------------------------------------------
register_activation_hook(   __FILE__, array( 'MOS_Activator',   'activate'   ) );
register_deactivation_hook( __FILE__, array( 'MOS_Deactivator', 'deactivate' ) );

// ---------------------------------------------------------------------
// Boot
// ---------------------------------------------------------------------
add_action( 'plugins_loaded', function () {
    MOS_Activator::maybe_upgrade();
    MemberOS::instance();
}, 5 );
