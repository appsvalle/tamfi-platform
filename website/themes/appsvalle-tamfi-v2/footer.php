<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Theme footer
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$phone1  = trim( (string) avtamfi_opt( 'contact_phone1', '' ) );
$phone2  = trim( (string) avtamfi_opt( 'contact_phone2', '' ) );
$email   = trim( (string) avtamfi_opt( 'contact_email',  'secretariat@example.invalid' ) );
$address = trim( (string) avtamfi_opt( 'contact_address', "TAMFI Secretariat\nDar es Salaam, Tanzania" ) );
$phone1_tel = preg_replace( '/[^0-9+]/', '', $phone1 );
$phone2_tel = preg_replace( '/[^0-9+]/', '', $phone2 );
?>

<footer class="site-footer" role="contentinfo">
  <div class="tamfi-v2">
    <div class="container footer-grid">

      <div class="footer-col footer-brand">
        <img src="<?php echo esc_url( AVTAMFI_URI . 'assets/images/demo-mark.svg' ); ?>"
             alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" class="footer-logo" />
        <p class="footer-tag"><?php esc_html_e( "The Network and Voice for Tanzania's microfinance sector — Bank of Tanzania-recognised Guided Self-Regulator since August 2025.", 'appsvalle-tamfi' ); ?></p>
      </div>

      <div class="footer-col">
        <h4><?php esc_html_e( 'Contact', 'appsvalle-tamfi' ); ?></h4>
        <address class="footer-contact">
          <?php if ( $address ) : ?>
            <div class="fc-addr"><?php echo nl2br( esc_html( $address ) ); ?></div>
          <?php endif; ?>
          <?php if ( $phone1 ) : ?>
            <div><a href="tel:<?php echo esc_attr( $phone1_tel ); ?>"><span aria-hidden="true">✆</span> <?php echo esc_html( $phone1 ); ?></a></div>
          <?php endif; ?>
          <?php if ( $phone2 ) : ?>
            <div><a href="tel:<?php echo esc_attr( $phone2_tel ); ?>"><span aria-hidden="true">✆</span> <?php echo esc_html( $phone2 ); ?></a></div>
          <?php endif; ?>
          <?php if ( $email ) : ?>
            <div><a href="mailto:<?php echo esc_attr( $email ); ?>"><span aria-hidden="true">✉</span> <?php echo esc_html( $email ); ?></a></div>
          <?php endif; ?>
        </address>
      </div>

      <div class="footer-col">
        <h4><?php esc_html_e( 'The Organisation', 'appsvalle-tamfi' ); ?></h4>
        <?php wp_nav_menu( array(
          'theme_location' => 'footer_org',
          'container'      => false,
          'menu_class'     => 'footer-menu',
          'fallback_cb'    => false,
          'depth'          => 1,
        ) ); ?>
      </div>

      <div class="footer-col">
        <h4><?php esc_html_e( 'For Members', 'appsvalle-tamfi' ); ?></h4>
        <?php wp_nav_menu( array(
          'theme_location' => 'footer_members',
          'container'      => false,
          'menu_class'     => 'footer-menu',
          'fallback_cb'    => false,
          'depth'          => 1,
        ) ); ?>
      </div>

    </div>

    <div class="container footer-legal">
      <div>© <?php echo esc_html( date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( '', 'appsvalle-tamfi' ); ?></div>
      <div class="credit-line">
        <?php avtamfi_kses( 'credit', 'Designed &amp; built by <a href="https://vallesites.com" target="_blank" rel="noopener">ValleSites.com</a> &nbsp;·&nbsp; An <a href="https://appsvalle.com" target="_blank" rel="noopener">AppsValle</a> product' ); ?>
      </div>
    </div>
  </div>
</footer>

<?php get_template_part( 'template-parts/popups' ); ?>

<?php wp_footer(); ?>
</body>
</html>
