<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Archive template — categories, tags, CPT archives
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header(); ?>

<main id="primary" class="site-main">
  <div class="tamfi-v2">
    <div class="container" style="padding: 4rem 0 5rem;">
      <header style="margin-bottom: 3rem;">
        <span class="eyebrow">★ <?php echo esc_html( get_the_archive_title() ); ?></span>
        <span class="rule"></span>
        <h2 style="font-size: clamp(2rem, 4vw, 3.4rem); font-weight: 500; letter-spacing: -0.025em; margin-top: 1rem;"><?php the_archive_title(); ?></h2>
        <?php $d = get_the_archive_description(); if ( $d ) echo '<p style="color: var(--ink-soft); margin-top: 1rem; max-width: 640px;">' . wp_kses_post( $d ) . '</p>'; ?>
      </header>

      <?php if ( have_posts() ) : ?>
        <div class="stories-grid">
          <?php $i = 0; while ( have_posts() ) : the_post(); $cls = ( $i === 0 ? 'lead s1' : 's' . ( ( $i % 4 ) + 1 ) ); $variant = 's' . ( ( $i % 4 ) + 1 ); ?>
            <article <?php post_class( 'story ' . $cls ); ?>>
              <a href="<?php the_permalink(); ?>" class="story-img" style="display:block; position:relative; aspect-ratio: 16/10;">
                <?php avtamfi_story_thumb( $variant, 'avtamfi-card' ); ?>
              </a>
              <div class="story-body">
                <div class="date"><?php echo esc_html( get_the_date() ); ?></div>
                <h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
                <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
                <a href="<?php the_permalink(); ?>" class="story-more"><?php esc_html_e( 'Read more', 'appsvalle-tamfi' ); ?> →</a>
              </div>
            </article>
          <?php $i++; endwhile; ?>
        </div>
        <div style="margin-top: 3rem; text-align: center;">
          <?php the_posts_pagination(); ?>
        </div>
      <?php else : ?>
        <p><?php esc_html_e( 'Nothing here yet.', 'appsvalle-tamfi' ); ?></p>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php get_footer(); ?>
