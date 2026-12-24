<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/** Template Name: Membership standards */
if (!defined('ABSPATH')) exit;
get_header(); ?>
<main id="primary" class="site-main"><div class="tamfi-v2"><section class="coc-mast"><div class="container">
<h1><?php the_title(); ?></h1>
<p>Source demonstration: add your organisation’s approved standards using the WordPress editor. Customer policy documents and reports are not bundled.</p>
<?php while(have_posts()):the_post();the_content();endwhile; ?>
</div></section></div></main>
<?php get_footer(); ?>
