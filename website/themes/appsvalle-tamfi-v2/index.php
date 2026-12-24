<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Default fallback template
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header(); ?>

<main id="primary" class="site-main">
  <div class="tamfi-v2">
    <div class="container" style="padding: 5rem 0;">

      <header style="margin-bottom: 3rem; max-width: 720px;">
        <span class="eyebrow">★ <?php esc_html_e( 'Newsroom', 'appsvalle-tamfi' ); ?></span>
        <span class="rule"></span>
        <h2 style="font-size: clamp(2.2rem, 4vw, 3.4rem); font-weight: 500; letter-spacing: -0.025em; margin-top: 1rem;"><?php
          if ( is_home() && ! is_front_page() ) { single_post_title(); }
          else { esc_html_e( 'From the newsroom', 'appsvalle-tamfi' ); }
        ?></h2>
      </header>

      <?php if ( have_posts() ) : ?>
        <div class="stories-grid">
          <?php $i = 0; while ( have_posts() ) : the_post(); $cls = ( $i === 0 ? 'lead s1' : ( $i === 1 ? 's2' : ( $i === 2 ? 's3' : 's4' ) ) ); $variant = 's' . ( ( $i % 4 ) + 1 ); ?>
            <article <?php post_class( 'story ' . $cls ); ?>>
              <a href="<?php the_permalink(); ?>" class="story-img" style="display:block; position:relative; aspect-ratio: 16/10;">
                <?php avtamfi_story_thumb( $variant, 'avtamfi-card' ); ?>
                <?php $cats = get_the_category(); if ( $cats ) : ?>
                  <span class="story-tag"><?php echo esc_html( $cats[0]->name ); ?></span>
                <?php endif; ?>
              </a>
              <div class="story-body">
                <div class="date"><?php echo esc_html( get_the_date() ); ?></div>
                <h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
                <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
                <a href="<?php the_permalink(); ?>" class="story-more"><?php esc_html_e( 'Read more', 'appsvalle-tamfi' ); ?> →</a>
                <div class="author">
                  <div class="av"><?php echo esc_html( avtamfi_byline_initials() ); ?></div>
                  <div><strong><?php echo esc_html( avtamfi_byline_name() ); ?></strong></div>
                </div>
              </div>
            </article>
          <?php $i++; endwhile; ?>
        </div>
        <div style="margin-top: 3rem; text-align: center;">
          <?php the_posts_pagination( array( 'prev_text' => '← ' . __( 'Newer', 'appsvalle-tamfi' ), 'next_text' => __( 'Older', 'appsvalle-tamfi' ) . ' →' ) ); ?>
        </div>
      <?php else : ?>
        <p><?php esc_html_e( 'No posts yet.', 'appsvalle-tamfi' ); ?></p>
      <?php endif; ?>

    </div>
  </div>
</main>

<?php get_footer(); ?>
