<?php
// SPDX-License-Identifier: GPL-2.0-or-later if ( ! defined( 'ABSPATH' ) ) exit;

$default_partners = array( 'DEMO — Example Foundation', 'DEMO — Example Cooperative Network' );
?>
<section class="partners">
  <div class="container">
    <h3><?php esc_html_e( 'Partners · Funders · Affiliations', 'appsvalle-tamfi' ); ?></h3>
    <p>The institutions whose <em>credibility, capital and conviction</em> stand behind ours.</p>
    <div class="partner-wall">
      <?php foreach ( $default_partners as $p ) : ?>
        <div class="partner"><?php echo esc_html( $p ); ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
