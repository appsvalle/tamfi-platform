<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if (!defined('ABSPATH')) exit;
if (wp_get_environment_type() !== 'local') return;
add_filter('pre_wp_mail',function(){return true;});
add_filter('pre_http_request',function(){return new WP_Error('demo_offline','External HTTP requests are disabled in this local demo.');});
add_action('wp_body_open',function(){echo '<div role="note" style="padding:12px;background:#fff2ba;color:#222;text-align:center">FICTIONAL DEMO — no real members, payments or contacts</div>';});
