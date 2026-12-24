<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if ( ! defined( 'ABSPATH' ) ) exit;

$line2     = avtamfi_opt( 'hero_line2', 'the unbanked' );
$line2_em  = avtamfi_opt( 'hero_line2_em', 'unbanked' );
$line2_html = $line2;
if ( $line2_em && stripos( $line2, $line2_em ) !== false ) {
    $line2_html = str_ireplace( $line2_em, '<em>' . esc_html( $line2_em ) . '</em>', esc_html( $line2 ) );
} else {
    $line2_html = esc_html( $line2 );
}
?>
<section class="hero">
  <div class="container">
    <div class="hero-grid">

      <div class="hero-text reveal">
        <div class="hero-marker">
          <span><strong>EST. 2001</strong></span>
          <span class="pill"><?php avtamfi_e( 'hero_pill', '★ BoT-Recognised Self-Regulator' ); ?></span>
          <span>Limited by Guarantee</span>
        </div>

        <h1 class="hero-headline">
          <span class="br"><?php avtamfi_e( 'hero_line1', 'Financing' ); ?></span>
          <span class="br"><?php echo wp_kses_post( $line2_html ); ?></span>
          <span class="br"><?php avtamfi_e( 'hero_line3', 'backbone.' ); ?></span>
        </h1>

        <p class="hero-lede">
          <?php avtamfi_kses( 'hero_lede', "TAMFI is the not-for-profit umbrella body for Tanzania's microfinance industry — uniting commercial banks, MFIs, SACCOS, VICOBA apex bodies and service providers behind one credible voice. " ); ?>
        </p>

        <div class="hero-ctas">
          <a href="<?php echo esc_url( avtamfi_opt( 'hero_cta1_url', '/join-tanzanias-leading-microfinance-network-apply-for-tamfi-membership/' ) ); ?>" class="btn btn-primary"><?php avtamfi_e( 'hero_cta1', 'Apply for membership →' ); ?></a>
          <a href="<?php echo esc_url( avtamfi_opt( 'hero_cta2_url', '/members-directory/' ) ); ?>" class="btn btn-outline"><?php avtamfi_e( 'hero_cta2', 'View members directory' ); ?></a>
          <a href="<?php echo esc_url( home_url( '/downloads/TAMFI-1.0.0.apk' ) ); ?>" class="btn btn-outline" download="TAMFI-1.0.0.apk" type="application/vnd.android.package-archive" aria-describedby="tamfi-android-note"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3v12m-5-5 5 5 5-5M5 16v5h14v-5"/></svg>Download Android app</a>
        </div>
        <p id="tamfi-android-note" style="font-family:var(--sans);font-size:0.85rem;line-height:1.5;color:var(--ink-soft);margin:-1.5rem 0 2rem;max-width:34rem">Android 8 or newer. Internet required. Staff can sign in to manage the site.</p>

        <div class="hero-stats">
          <div>
            <div class="n"><?php if ( class_exists( 'MOS_Directory' ) && MOS_Helpers::setting( 'directory_enabled', 1 ) ) { $args = MOS_Directory::query_args(); $args['posts_per_page'] = 1; $query = new WP_Query( $args ); echo esc_html( $query->found_posts ); } else { echo '—'; } ?></div>
            <div class="l">Publicly listed institutions</div>
          </div>
          <div>
            <div class="n"><?php avtamfi_e( 'stat2_n', '1.2M' ); ?></div>
            <div class="l"><?php avtamfi_e( 'stat2_l', 'Clients reached' ); ?></div>
          </div>
          <div>
            <div class="n"><?php avtamfi_e( 'stat3_n', '25' ); ?></div>
            <div class="l"><?php avtamfi_e( 'stat3_l', 'Years of voice' ); ?></div>
          </div>
        </div>
      </div>

      <div class="hero-visual reveal" style="transition-delay: .15s">
        <div class="hv-tape">REG. 2001 · NON-PROFIT</div>
        <div class="hv-inner">
          <div class="hv-top">
            <div class="hv-mast">
              <?php avtamfi_e( 'hv_mast', 'The TAMFI Quarterly' ); ?>
              <strong><?php avtamfi_e( 'hv_mast_2', 'Voice of Microfinance · Tanzania' ); ?></strong>
            </div>
            <div class="hv-corner">
              <?php avtamfi_e( 'hv_corner', 'Q2' ); ?>
              <small><?php avtamfi_e( 'hv_corner_year', '2026' ); ?></small>
            </div>
          </div>

          <div class="hv-mid">
            <div class="hv-pull"><?php avtamfi_kses( 'hv_pull', 'TAMFI is the <em>Network and Voice</em> for Tanzania Microfinance Institutions — providing useful linkages and networking services to members, and promoting responsible financial services.' ); ?></div>
            <div class="hv-pull-attr"><?php avtamfi_e( 'hv_pull_attr', '— TAMFI Mission · Constitution Article 2 · Reaffirmed 2024' ); ?></div>
          </div>

          <div class="hv-foot">
            <div class="hv-stat">
              <div class="n"><?php avtamfi_e( 'hv_foot1_n', '120+' ); ?></div>
              <div class="l"><?php avtamfi_e( 'hv_foot1_l', 'Members at AGM 2026' ); ?></div>
            </div>
            <div class="hv-stat">
              <div class="n"><?php avtamfi_e( 'hv_foot2_n', '31/31' ); ?></div>
              <div class="l"><?php avtamfi_e( 'hv_foot2_l', 'Regions served' ); ?></div>
            </div>
          </div>
        </div>
        <div class="hv-stamp"><?php avtamfi_kses( 'hv_stamp', 'BoT · 2025<br>Guided<br>Self-Regulator' ); ?></div>
      </div>

    </div>
  </div>
</section>
