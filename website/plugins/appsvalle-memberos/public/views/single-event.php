<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Fallback template for single mos_event.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header(); ?>

<?php while ( have_posts() ) : the_post();
    $id      = get_the_ID();
    $start   = get_post_meta( $id, '_mos_event_start_at', true );
    $end     = get_post_meta( $id, '_mos_event_end_at', true );
    $venue   = get_post_meta( $id, '_mos_event_venue', true );
    $address = get_post_meta( $id, '_mos_event_address', true );
    $cpd     = get_post_meta( $id, '_mos_event_cpd_points', true );
    $is_agm  = get_post_meta( $id, '_mos_event_is_agm', true );
?>

<main class="mos-single">
  <section class="mos-single__hero">
    <div class="mos-single__hero-inner">
      <div class="mos-single__hero-l">
        <div class="mos-eyebrow"><?php echo $is_agm ? esc_html__( 'Annual General Meeting', MEMBEROS_TEXTDOMAIN ) : esc_html__( 'Event', MEMBEROS_TEXTDOMAIN ); ?></div>
        <h1 class="mos-single__title"><?php the_title(); ?></h1>
        <div class="mos-single__meta">
          <?php if ( $start ) echo '<span>📅 ' . esc_html( date_i18n( 'l, d F Y · H:i', strtotime( $start ) ) ) . '</span>'; ?>
          <?php if ( $venue ) echo '<span>📍 ' . esc_html( $venue ) . '</span>'; ?>
          <?php if ( $cpd ) echo '<span>🎓 ' . esc_html( $cpd ) . ' CPD points</span>'; ?>
        </div>
      </div>
    </div>
  </section>

  <div class="mos-single__body">
    <div class="mos-single__main">
      <article><?php the_content(); ?></article>
      <?php echo do_shortcode( '[memberos_event_register id="' . $id . '"]' ); ?>
      <?php if ( $is_agm ) echo do_shortcode( '[memberos_agm_ballot event_id="' . $id . '"]' ); ?>
    </div>
    <aside class="mos-single__side">
      <div class="mos-side-card">
        <h3 class="mos-side-card__h"><?php esc_html_e( 'Event details', MEMBEROS_TEXTDOMAIN ); ?></h3>
        <dl class="mos-side-dl">
          <?php if ( $start ) : ?><dt><?php esc_html_e( 'Starts', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( date_i18n( 'd M Y · H:i', strtotime( $start ) ) ); ?></dd><?php endif; ?>
          <?php if ( $end )   : ?><dt><?php esc_html_e( 'Ends',   MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( date_i18n( 'd M Y · H:i', strtotime( $end ) ) ); ?></dd><?php endif; ?>
          <?php if ( $venue ) : ?><dt><?php esc_html_e( 'Venue',  MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( $venue ); ?></dd><?php endif; ?>
          <?php if ( $address ): ?><dt><?php esc_html_e( 'Address', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( $address ); ?></dd><?php endif; ?>
        </dl>
      </div>
    </aside>
  </div>
</main>

<?php endwhile; ?>

<?php get_footer();
