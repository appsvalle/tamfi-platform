<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Front Page — v2 homepage
 * Renders all 12 sections of the Kilimanjaro Editorial design.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header(); ?>

<main id="primary" class="site-main">
  <div class="tamfi-v2">

    <?php get_template_part( 'template-parts/hero' ); ?>
    <?php get_template_part( 'template-parts/photo-slides' ); ?>
    <?php get_template_part( 'template-parts/ticker' ); ?>
    <?php get_template_part( 'template-parts/mission' ); ?>
    <?php get_template_part( 'template-parts/pillars' ); ?>
    <?php get_template_part( 'template-parts/directory' ); ?>
    <?php get_template_part( 'template-parts/stories' ); ?>
    <?php get_template_part( 'template-parts/events' ); ?>
    <?php get_template_part( 'template-parts/voices' ); ?>
    <?php get_template_part( 'template-parts/members-show' ); ?>
    <?php get_template_part( 'template-parts/partners' ); ?>
    <?php get_template_part( 'template-parts/cta-band' ); ?>

  </div>
</main>

<?php get_footer(); ?>
