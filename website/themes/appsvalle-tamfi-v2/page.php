<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Default page template
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header(); ?>

<main id="primary" class="site-main">
  <div class="tamfi-v2">
    <div class="container" style="padding: 4rem 0 5rem; max-width: 860px;">
      <?php while ( have_posts() ) : the_post(); ?>
        <article <?php post_class(); ?>>
          <header style="margin-bottom: 2.5rem;">
            <span class="eyebrow">★ <?php bloginfo( 'name' ); ?></span>
            <span class="rule"></span>
            <h1 style="font-size: clamp(2rem, 4.5vw, 3.6rem); font-weight: 500; letter-spacing: -0.028em; margin-top: 1rem; line-height: 1.04;"><?php the_title(); ?></h1>
          </header>
          <?php if ( has_post_thumbnail() ) : ?>
            <div style="margin-bottom: 2.5rem;"><?php the_post_thumbnail( 'avtamfi-hero' ); ?></div>
          <?php endif; ?>
          <div class="entry-content page-content">
            <?php the_content(); ?>
          </div>
        </article>
      <?php endwhile; ?>
    </div>
  </div>
</main>

<?php get_footer(); ?>
