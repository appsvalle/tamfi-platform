<?php
// SPDX-License-Identifier: GPL-2.0-or-later if ( ! defined( 'ABSPATH' ) ) exit;
$events = new WP_Query( array( 'post_type' => 'mos_event', 'post_status' => 'publish', 'posts_per_page' => 8, 'meta_key' => '_mos_event_start_at', 'orderby' => 'meta_value', 'order' => 'DESC' ) ); ?>
<section class="events" id="events"><div class="container"><span class="eyebrow">The diary</span><h2>Convenings &amp; <em>opportunities.</em></h2><p>Event times are shown in Tanzania time (EAT).</p><div class="event-list">
<?php if ( ! $events->have_posts() ) : ?><p>Event announcements will appear here when published.</p><?php endif; ?>
<?php while ( $events->have_posts() ) : $events->the_post();
$start = get_post_meta( get_the_ID(), '_mos_event_start_at', true ); $end = get_post_meta( get_the_ID(), '_mos_event_end_at', true );
try { $tz = new DateTimeZone( 'Africa/Dar_es_Salaam' ); $date = new DateTimeImmutable( $start, $tz ); $finish = $end ? new DateTimeImmutable( $end, $tz ) : null; } catch ( Exception $e ) { continue; }
$now = time(); $state = $finish && $finish->getTimestamp() < $now ? 'Event ended' : ( $date->getTimestamp() > $now ? 'Upcoming' : ( $finish ? 'In progress' : 'Started — see details' ) ); ?>
<article class="event-row"><div class="event-date"><div class="d"><?php echo esc_html( $date->format( 'd' ) ); ?></div><div class="m"><?php echo esc_html( $date->format( 'M Y' ) ); ?></div></div><div class="event-info"><h3><?php the_title(); ?></h3><p><?php echo esc_html( get_post_meta( get_the_ID(), '_mos_event_venue', true ) ); ?></p><time datetime="<?php echo esc_attr( $date->format( DATE_ATOM ) ); ?>"><?php echo esc_html( $date->format( 'j F Y, H:i' ) ); ?> EAT</time><p><?php echo esc_html( $state ); ?></p><?php if ( $date->getTimestamp() > $now ) : ?><p class="tamfi-countdown" data-start="<?php echo (int) $date->getTimestamp(); ?>"></p><?php endif; ?></div><a class="btn btn-outline" href="<?php the_permalink(); ?>">Event details</a></article>
<?php endwhile; wp_reset_postdata(); ?>
<?php $coverage = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'category_name' => 'events', 'posts_per_page' => 4 ) ); ?>
<?php if ( $coverage->have_posts() ) : ?><h3 class="event-coverage-title">Event reports and announcements</h3>
<?php while ( $coverage->have_posts() ) : $coverage->the_post(); ?>
<article class="event-row"><div class="event-info"><h3><?php the_title(); ?></h3><p>Published <?php echo esc_html( get_the_date( 'j F Y' ) ); ?> · Read the article for the event date and details.</p></div><a class="btn btn-outline" href="<?php the_permalink(); ?>">Read article</a></article>
<?php endwhile; wp_reset_postdata(); endif; ?></div></div></section>
<script>document.querySelectorAll('.tamfi-countdown').forEach(function(el){function update(){var s=Math.max(0,Number(el.dataset.start)-Date.now()/1000);el.textContent=s>0?Math.floor(s/86400)+' days '+Math.floor(s%86400/3600)+' hours until start':'Event has started — see details';}update();setInterval(update,60000);});</script>
