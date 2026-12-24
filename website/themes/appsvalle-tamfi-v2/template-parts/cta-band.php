<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if ( ! defined( 'ABSPATH' ) ) exit; ?>
<section class="cta-band" id="apply">
  <div class="container">
    <div class="cta-grid">
      <div class="reveal">
        <span class="eyebrow" style="color: var(--gold);">Join the Voice</span>
        <span class="rule"></span>
        <h2>Speak with <em>one voice</em>. Access what only members access.</h2>
        <p>MFIs, SACCOS, VICOBA apex bodies, insurers, BDS providers — if you work in Tanzanian microfinance, TAMFI is your platform. General members, Associate members and Honoraria membership categories available.</p>
        <ul class="cta-checklist">
          <li>Networking with local &amp; international microfinance players</li>
          <li>Subsidised capacity-building trainings via TAMFI &amp; partners</li>
          <li>Advertising through newsletters, forums &amp; international partners (SEEP, AFRACA)</li>
          <li>Voting rights at the Annual General Meeting</li>
          <li>Direct access to the BoT-recognised self-regulator's secretariat</li>
        </ul>
        <div style="display: flex; gap: 0.8rem; flex-wrap: wrap; margin-top: 1rem;">
          <a href="<?php echo esc_url( home_url( '/join-tanzanias-leading-microfinance-network-apply-for-tamfi-membership/' ) ); ?>" class="btn btn-primary"><?php esc_html_e( 'Download membership form →', 'appsvalle-tamfi' ); ?></a>
          <a href="<?php echo esc_url( home_url( '/tamfi-membership/' ) ); ?>" class="btn btn-ghost-light"><?php esc_html_e( 'View membership tiers', 'appsvalle-tamfi' ); ?></a>
        </div>
      </div>

      <div id="newsletter" class="cta-form reveal" style="transition-delay: .1s">
        <h3><?php esc_html_e( 'The TAMFI Monthly Brief', 'appsvalle-tamfi' ); ?></h3>
        <div class="sub"><?php esc_html_e( 'Sector updates, member spotlights and policy briefs from TAMFI.', 'appsvalle-tamfi' ); ?></div>
        <?php $signup_status = isset( $_GET['subscribe'] ) ? sanitize_key( wp_unslash( $_GET['subscribe'] ) ) : ''; ?>
        <?php if ( $signup_status === 'ok' ) : ?>
        <p role="status">Thank you. Your newsletter signup has been recorded.</p>
        <?php elseif ( $signup_status === 'bademail' ) : ?>
        <p role="alert">Please enter a valid email address.</p>
        <?php endif; ?>
        <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
          <input type="hidden" name="action" value="avtamfi_subscribe" />
          <?php wp_nonce_field( 'avtamfi_subscribe', 'avtamfi_nonce' ); ?>
          <input type="text" name="full_name" placeholder="<?php esc_attr_e( 'Full name', 'appsvalle-tamfi' ); ?>" required />
          <input type="email" name="email" placeholder="<?php esc_attr_e( 'Work email', 'appsvalle-tamfi' ); ?>" required />
          <input type="text" name="institution" placeholder="<?php esc_attr_e( 'Institution (optional)', 'appsvalle-tamfi' ); ?>" />
          <div style="position:absolute;left:-5000px" aria-hidden="true"><input type="text" name="company_website" tabindex="-1" autocomplete="off" /></div>
          <button type="submit"><?php esc_html_e( 'Subscribe →', 'appsvalle-tamfi' ); ?></button>
        </form>
        <div class="legal"><?php esc_html_e( 'By subscribing, you request newsletter updates from TAMFI. To stop updates, email secretariat@example.invalid.', 'appsvalle-tamfi' ); ?></div>
      </div>
    </div>
  </div>
</section>
