<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if (!defined('ABSPATH')) exit;
if (wp_get_environment_type() !== 'local') return;
add_filter('pre_wp_mail',function(){return true;});
add_filter('pre_http_request',function(){return new WP_Error('demo_offline','External HTTP requests are disabled in this local demo.');});
add_action('wp_body_open',function(){echo '<div role="note" style="padding:12px;background:#fff2ba;color:#222;text-align:center">FICTIONAL DEMO — no real members, payments or contacts</div>';});

// Demo presentation only: never change or claim to show the live customer site.
add_action('wp_head',function(){echo '<style>.hero-ctas a[download],#tamfi-android-note{display:none!important}</style>';});
add_action('template_redirect',function(){ob_start(function($html){
 $html=str_replace(['★ BoT-Recognised Self-Regulator','EST. 2001','Limited by Guarantee','REG. 2001 · NON-PROFIT'],['Fictional membership platform','DEMO EDITION','Fictional organisation','SOURCE DEMO · FICTIONAL DATA'],$html);
 $html=preg_replace('#(<div class="ticker-rail">).*?(</div>)#s','$1<span><span class="lbl">DEMO ONLY</span> Three fictional institutions · No real customer records</span><span><span class="lbl">Staff tools</span> Preview changes · Keep private contacts private · Safe undo</span>$2',$html);
 return preg_replace('#(<p class="footer-tag">).*?(</p>)#s','$1Fictional demonstration website — no real member or financial records.$2',$html);
});});
