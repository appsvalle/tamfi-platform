<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Single post template
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header(); ?>

<main id="primary" class="site-main">
  <div class="tamfi-v2">
    <?php while ( have_posts() ) : the_post(); ?>
      <article <?php post_class(); ?>>
        <header style="background: var(--cream); padding: 4rem 0 3rem; border-bottom: 1px solid var(--line);">
          <div class="container" style="max-width: 860px;">
            <span class="eyebrow">★ <?php
              $cats = get_the_category();
              echo esc_html( $cats ? $cats[0]->name : __( 'Newsroom', 'appsvalle-tamfi' ) );
            ?></span>
            <span class="rule"></span>
            <h1 style="font-size: clamp(2rem, 4.5vw, 4rem); font-weight: 500; letter-spacing: -0.03em; margin: 1rem 0 1.5rem; line-height: 1.04;"><?php the_title(); ?></h1>
            <div style="font-family: var(--mono); font-size: 0.82rem; color: var(--slate); letter-spacing: 0.1em; text-transform: uppercase;">
              <?php echo esc_html( get_the_date() ); ?> · <?php echo esc_html( avtamfi_byline_name() ); ?>
            </div>
          </div>
        </header>

        <div class="container" style="padding-top: 2rem; max-width: 1100px;">
          <div class="single-hero-img" style="position:relative; aspect-ratio: 16/9; overflow:hidden; border-radius: 2px;">
            <?php avtamfi_story_thumb( 's3', 'avtamfi-hero' ); ?>
          </div>
        </div>

        <div class="container" style="max-width: 760px; padding: 3rem 0;">
          <div class="entry-content page-content">
            <?php the_content(); ?>
          </div>
        </div>
      </article>
    <?php endwhile; ?>
  </div>
</main>

<?php get_footer(); ?>
