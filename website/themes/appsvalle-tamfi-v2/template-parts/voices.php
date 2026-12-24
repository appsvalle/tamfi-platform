<?php
// SPDX-License-Identifier: GPL-2.0-or-later if ( ! defined( 'ABSPATH' ) ) exit;

$yt_channel = trim( (string) avtamfi_opt( 'yt_channel', 'https://www.youtube.com/@tamfi' ) );
$yt_ids     = trim( (string) avtamfi_opt( 'yt_video_ids', '' ) );
$yt_list    = $yt_ids ? array_filter( array_map( 'trim', explode( ',', $yt_ids ) ) ) : array();
?>
<section class="voices">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <span class="eyebrow">In Their Own Words</span>
        <span class="rule"></span>
        <h2>What our <em>members &amp; clients</em> say.</h2>
      </div>
      <div class="meta">
        <strong>Field stories from across Tanzania</strong>
        Drawn from member case studies<br>
        Rukwa · Coast · Mara · Zanzibar
      </div>
    </div>

    <div class="voice-grid">
      <div class="voice reveal">
        <div class="mark">"</div>
        <blockquote>
          In Misengeleni village, where we are not connected to the main electricity grid, I used a kerosene lamp for lighting at night… My entire family is overjoyed; my children can now do their homework <em>peacefully and on time</em>.
        </blockquote>
        <cite>
          <div class="av">AK</div>
          <div class="who">
            <strong>Agripina Kiyogoma</strong>
            <span>Client · Enokwe Finance · Mpanda District, Rukwa</span>
          </div>
        </cite>
      </div>

      <div class="voice reveal" style="transition-delay: .1s">
        <div class="mark">"</div>
        <blockquote>
          Victoria Finance remains committed to advancing women's economic empowerment — supporting enterprises that actively contribute to <em>value addition and income growth</em> through our Inuka Malkia and Fahari Malkia programmes.
        </blockquote>
        <cite>
          <div class="av">VF</div>
          <div class="who">
            <strong>Victoria Finance</strong>
            <span>TAMFI Member Institution · Tanzania</span>
          </div>
        </cite>
      </div>
    </div>

    <?php if ( $yt_list ) : ?>
      <div class="voices-video-block reveal" style="margin-top: 3rem;">
        <div class="section-head" style="margin-bottom: 1.4rem;">
          <div>
            <span class="eyebrow">Video Testimonials</span>
            <span class="rule"></span>
            <h3 style="font-family: var(--serif); font-size: 1.8rem; font-weight: 500; margin: 0.5rem 0 0; letter-spacing: -0.015em;">Watch our members <em>tell their story</em>.</h3>
          </div>
        </div>

        <div class="voices-yt-grid">
          <?php foreach ( $yt_list as $idx => $vid ) :
            // Optional title|caption per video: "VIDEOID:Title|Caption"
            $parts = explode( ':', $vid, 2 );
            $video_id = sanitize_text_field( $parts[0] );
            $meta_parts = isset( $parts[1] ) ? explode( '|', $parts[1], 2 ) : array( '', '' );
            $title = trim( $meta_parts[0] ?? '' );
            $caption = trim( $meta_parts[1] ?? '' );
            if ( ! $video_id ) continue;
          ?>
            <div class="voices-yt-card">
              <div class="voices-yt-embed">
                <iframe
                  src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $video_id ); ?>?rel=0&modestbranding=1"
                  title="<?php echo esc_attr( $title ?: 'TAMFI testimonial' ); ?>"
                  loading="lazy"
                  allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                  allowfullscreen
                  referrerpolicy="strict-origin-when-cross-origin"></iframe>
              </div>
              <?php if ( $title || $caption ) : ?>
                <div class="voices-yt-body">
                  <?php if ( $title ) : ?>
                    <h4 class="voices-yt-title"><?php echo esc_html( $title ); ?></h4>
                  <?php endif; ?>
                  <?php if ( $caption ) : ?>
                    <div class="voices-yt-meta"><?php echo esc_html( $caption ); ?></div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ( $yt_channel ) : ?>
          <div class="voices-channel-cta">
            <a href="<?php echo esc_url( $yt_channel ); ?>" target="_blank" rel="noopener">
              <span class="yt-mark" aria-hidden="true">▶</span>
              <?php esc_html_e( 'Watch more on the TAMFI YouTube channel', 'appsvalle-tamfi' ); ?> →
            </a>
          </div>
        <?php endif; ?>
      </div>
    <?php elseif ( $yt_channel ) : ?>
      <div class="voices-channel-cta reveal" style="margin-top: 2.5rem;">
        <a href="<?php echo esc_url( $yt_channel ); ?>" target="_blank" rel="noopener">
          <span class="yt-mark" aria-hidden="true">▶</span>
          <?php esc_html_e( 'Watch member testimonials on the TAMFI YouTube channel', 'appsvalle-tamfi' ); ?> →
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>
