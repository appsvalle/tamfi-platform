<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if ( ! defined( 'ABSPATH' ) ) exit;

// Pull 3 most recent published posts from the site (real content when available)
$q = new WP_Query( array(
    'post_type'      => 'post',
    'posts_per_page' => 3,
    'post_status'    => 'publish',
    'ignore_sticky_posts' => true,
) );
?>
<section class="stories" id="news">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <span class="eyebrow">Newsroom &amp; Field Stories</span>
        <span class="rule"></span>
        <h2>Voices from <em>the field</em>.</h2>
      </div>
      <div class="meta">
        <strong>Updated regularly</strong>
        Edited by the TAMFI Secretariat<br>
        Field correspondents · 9 regions
      </div>
    </div>

    <div class="stories-grid">
    <?php if ( $q->have_posts() ) : $i = 0; ?>
      <?php while ( $q->have_posts() ) : $q->the_post();
        $cls = ( $i === 0 ? 'lead s3' : ( $i === 1 ? 's1' : 's2' ) );
        $variant = ( $i === 0 ? 's3' : ( $i === 1 ? 's1' : 's2' ) );
        $cats = get_the_category();
        $cat_label = $cats ? $cats[0]->name : __( 'News', 'appsvalle-tamfi' );
        $byline = avtamfi_byline_name();
        $byline_initials = avtamfi_byline_initials();
      ?>
        <article class="story <?php echo esc_attr( $cls ); ?> reveal" style="transition-delay: <?php echo esc_attr( $i * 0.08 ); ?>s">
          <a href="<?php the_permalink(); ?>" class="story-img" style="display:block; position:relative; aspect-ratio: 16/<?php echo $i === 0 ? '11' : '10'; ?>;">
            <span class="story-tag"><?php echo esc_html( $cat_label ); ?></span>
            <?php avtamfi_story_thumb( $variant, 'avtamfi-card' ); ?>
          </a>
          <div class="story-body">
            <div class="date"><?php echo esc_html( get_the_date() ); ?> · <?php echo esc_html( $byline ); ?></div>
            <h3><a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a></h3>
            <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28 ) ); ?></p>
            <a href="<?php the_permalink(); ?>" class="story-more"><?php esc_html_e( 'Read more', 'appsvalle-tamfi' ); ?> →</a>
            <div class="author">
              <div class="av"><?php echo esc_html( $byline_initials ); ?></div>
              <div><strong><?php echo esc_html( $byline ); ?></strong></div>
            </div>
          </div>
        </article>
      <?php $i++; endwhile; wp_reset_postdata(); ?>
    <?php else : // Fallback content — TAMFI real defaults ?>
        <article class="story lead s3 reveal">
          <div class="story-img" style="background: linear-gradient(135deg, #1e6091, #0a3d55 80%);">
            <span class="story-tag">Sector Landmark</span>
          </div>
          <div class="story-body">
            <div class="date">14 August 2025 · TAMFI Communications</div>
            <h3>BoT Elevates TAMFI to Guided Self-Regulatory Status — Charting a Bold New Course for Tanzania's Microfinance Sector.</h3>
            <p>In a decisive move that will redefine the governance of Tanzania's microfinance industry, the Bank of Tanzania has officially recognised TAMFI as the sector's Guided Self-Regulator.</p>
            <div class="author"><div class="av">TC</div><div><strong>TAMFI Communications</strong></div></div>
          </div>
        </article>
        <article class="story s1 reveal" style="transition-delay:.08s">
          <div class="story-img" style="background: linear-gradient(135deg, #2e7d32, #0a3d55 80%);">
            <span class="story-tag">AGM 2026</span>
          </div>
          <div class="story-body">
            <div class="date">31 March 2026</div>
            <h3>Strengthening Sector Governance: TAMFI 2026 AGM Sets Strategic Direction.</h3>
            <p>On 26th February 2026, over 120 member institutions convened at the Peacock Hotel in Dar es Salaam — voting on accounts, electing the board, and charting the strategic agenda for the year ahead.</p>
            <div class="author"><div class="av">TC</div><div><strong>TAMFI Communications</strong></div></div>
          </div>
        </article>
        <article class="story s2 reveal" style="transition-delay:.16s">
          <div class="story-img" style="background: linear-gradient(135deg, #c9a227, #8a6d10 80%);">
            <span class="story-tag">Partnership</span>
          </div>
          <div class="story-body">
            <div class="date">31 March 2026</div>
            <h3>Empowering Women Builders: TAWAH and TAMFI Forge Strategic Partnership.</h3>
            <p>On 19 March 2026, the Tanzania Women Architects for Humanity (TAWAH) and TAMFI formalized a strategic collaboration opening housing microfinance to women-led construction SMEs.</p>
            <div class="author"><div class="av">TC</div><div><strong>TAMFI Communications</strong></div></div>
          </div>
        </article>
    <?php endif; ?>
    </div>

    <?php if ( $q->have_posts() || $q->found_posts > 3 ) : ?>
      <div style="text-align:center; margin-top: 2.5rem;">
        <a href="<?php echo esc_url( home_url( '/category/news/' ) ); ?>" class="btn btn-outline">Browse all stories →</a>
      </div>
    <?php endif; ?>
  </div>
</section>
