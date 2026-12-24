<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Theme header
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="profile" href="https://gmpg.org/xfn/11" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
$phone1 = trim( (string) avtamfi_opt( 'contact_phone1', '' ) );
$phone2 = trim( (string) avtamfi_opt( 'contact_phone2', '' ) );
$email  = trim( (string) avtamfi_opt( 'contact_email',  'secretariat@example.invalid' ) );
$phone1_tel = preg_replace( '/[^0-9+]/', '', $phone1 );
$phone2_tel = preg_replace( '/[^0-9+]/', '', $phone2 );
?>


<style id="tamfi-header-layout">
/* Header only. WordPress menus and every existing destination are retained. */
.tamfi-v2.tamfi-header-shell{overflow:visible;z-index:50;isolation:isolate;background:#fff}
.tamfi-header-shell::before{display:none}
.tamfi-header-shell .topbar-inner{padding:8px var(--pad);min-height:36px;gap:12px}
.tamfi-header-shell .topbar-contact{gap:22px;align-items:center}
.tamfi-header-shell .site-topbar{font-size:11px;letter-spacing:.025em}
.tamfi-header-shell .pill-mini{font-size:10px;letter-spacing:.08em;padding:4px 9px}
.tamfi-header-shell .site-masthead{overflow:visible;box-shadow:0 3px 14px rgba(6,38,58,.035)}
.tamfi-header-shell .masthead-inner{grid-template-columns:116px minmax(0,1fr) auto;gap:24px;padding:14px var(--pad);min-height:92px}
.tamfi-header-shell .masthead-logo{width:116px;min-width:0;align-self:center}
.tamfi-header-shell .masthead-logo a{display:block;line-height:0;width:100%}
.tamfi-header-shell .masthead-logo img{width:auto;max-width:116px;height:auto;max-height:60px;object-fit:contain}
.tamfi-header-shell .masthead-nav{justify-self:center;min-width:0}
.tamfi-header-shell .nav-menu{display:flex;align-items:center;gap:17px;margin:0;padding:0}
.tamfi-header-shell .nav-menu>li{position:relative;display:flex;align-items:center;gap:3px;margin:0;padding:14px 0}
.tamfi-header-shell .nav-menu a{font-family:var(--sans);font-size:14px;line-height:1.35;white-space:nowrap;font-weight:500;padding:7px 0}
.tamfi-header-shell .masthead-cta{gap:9px;align-items:center;justify-self:end;white-space:nowrap}
.tamfi-header-shell .masthead-cta .btn{font-size:12px;line-height:1.3;padding:11px 13px;border-radius:4px;min-height:40px}
.tamfi-header-shell .masthead-cta .btn-outline{border:1px solid #0a3d55}
.tamfi-header-shell .nav-menu .sub-menu{display:none;position:absolute;top:100%;left:-18px;margin:0;padding:9px;min-width:244px;max-width:310px;list-style:none;background:#fff;border:1px solid #e6e9e8;border-top:3px solid #c9a227;border-radius:0 0 6px 6px;box-shadow:0 14px 30px rgba(6,38,58,.13);z-index:100}
.tamfi-header-shell .nav-menu>li:last-child>.sub-menu{left:auto;right:0}
.tamfi-header-shell .nav-menu .sub-menu li{margin:0;padding:0;display:block}
.tamfi-header-shell .nav-menu .sub-menu a{display:block;white-space:normal;font-size:13px;line-height:1.5;border:0;padding:9px 11px;border-radius:3px}
.tamfi-header-shell .nav-menu .sub-menu a:hover,.tamfi-header-shell .nav-menu .sub-menu a:focus{background:#f3f6f5;color:#0a3d55}
.tamfi-header-shell .nav-submenu-toggle{display:inline-flex;align-items:center;justify-content:center;width:23px;height:32px;padding:0;border:0;background:transparent;color:#0a3d55;cursor:pointer;border-radius:3px}
.tamfi-header-shell .nav-submenu-toggle:after{content:'';width:5px;height:5px;border-right:1.5px solid currentColor;border-bottom:1.5px solid currentColor;transform:rotate(45deg) translateY(-2px)}
.tamfi-header-shell :is(a,button):focus-visible{outline:2px solid #0a3d55;outline-offset:4px}
@media(min-width:1121px){
 .tamfi-header-shell .nav-menu>li:hover>.sub-menu,.tamfi-header-shell .nav-menu>li:focus-within>.sub-menu,.tamfi-header-shell .nav-menu>li.submenu-open>.sub-menu{display:block}
 .tamfi-header-shell .nav-menu>li.submenu-dismissed>.sub-menu{display:none}
 .tamfi-header-shell .masthead-toggle{display:none}
}
@media(max-width:1120px){
 .tamfi-header-shell .masthead-inner{grid-template-columns:1fr auto;gap:0;padding:12px var(--pad);min-height:80px}
 .tamfi-header-shell .masthead-logo,.tamfi-header-shell .masthead-logo img{max-width:104px}
 .tamfi-header-shell .masthead-logo img{max-height:54px}
 .tamfi-header-shell .masthead-toggle{display:block;grid-column:2;grid-row:1;width:44px;height:44px;border:1px solid #dde4e5;border-radius:4px}
 .tamfi-header-shell .masthead-toggle span{width:22px;margin:5px auto}
 .tamfi-header-shell .masthead-nav,.tamfi-header-shell .masthead-cta{display:none}
 .tamfi-header-shell .masthead-inner.is-open .masthead-nav{display:block;grid-column:1/-1;justify-self:stretch;width:100%;margin-top:12px;border-top:1px solid #e5e9e8;padding-top:10px}
 .tamfi-header-shell .masthead-inner.is-open .nav-menu{display:flex;flex-direction:column;align-items:stretch;gap:0;width:100%}
 .tamfi-header-shell .nav-menu>li{display:block;position:relative;padding:0;border-bottom:1px solid #eef0ef}
 .tamfi-header-shell .nav-menu>li>a{display:block;padding:13px 42px 13px 0;border:0;font-size:15px}
 .tamfi-header-shell .nav-submenu-toggle{position:absolute;right:0;top:3px;width:40px;height:40px}
 .tamfi-header-shell .nav-menu .sub-menu{position:static;min-width:0;max-width:none;width:100%;box-shadow:none;border:0;border-left:2px solid #c9a227;border-radius:0;background:#f5f7f6;margin:0 0 10px;padding:5px 8px}
 .tamfi-header-shell .nav-menu>li.submenu-open>.sub-menu{display:block}
 .tamfi-header-shell .masthead-inner.is-open .masthead-cta{display:flex;grid-column:1/-1;justify-self:stretch;gap:10px;padding:16px 0 4px;margin-top:0}
 .tamfi-header-shell .masthead-cta .btn{justify-content:center;flex:1;padding:12px 10px}
 .tamfi-header-shell .topbar-inner{padding:8px var(--pad)}
}
@media(max-width:700px){.tamfi-header-shell .topbar-cred{display:none}.tamfi-header-shell .topbar-inner{justify-content:center}.tamfi-header-shell .topbar-contact{justify-content:center;gap:8px 16px}.tamfi-header-shell .site-topbar{font-size:10px}}
</style>

<div class="tamfi-v2 tamfi-header-shell">
  <?php if ( $phone1 || $phone2 || $email ) : ?>
    <div class="site-topbar">
      <div class="container topbar-inner">
        <div class="topbar-contact">
          <?php if ( $phone1 ) : ?>
            <a href="tel:<?php echo esc_attr( $phone1_tel ); ?>"><span aria-hidden="true">✆</span> <?php echo esc_html( $phone1 ); ?></a>
          <?php endif; ?>
          <?php if ( $phone2 ) : ?>
            <a href="tel:<?php echo esc_attr( $phone2_tel ); ?>"><span aria-hidden="true">✆</span> <?php echo esc_html( $phone2 ); ?></a>
          <?php endif; ?>
          <?php if ( $email ) : ?>
            <a href="mailto:<?php echo esc_attr( $email ); ?>"><span aria-hidden="true">✉</span> <?php echo esc_html( $email ); ?></a>
          <?php endif; ?>
        </div>
        <div class="topbar-cred">
          <span class="pill-mini">★ BoT-Recognised Self-Regulator</span>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <header class="site-masthead" role="banner">
    <div class="container masthead-inner">
      <div class="masthead-logo">
        <?php if ( has_custom_logo() ) {
          the_custom_logo();
        } else { ?>
          <a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
            <img src="<?php echo esc_url( AVTAMFI_URI . 'assets/images/demo-mark.svg' ); ?>"
                 alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
          </a>
        <?php } ?>
      </div>

      <nav id="tamfi-primary-navigation" class="masthead-nav" aria-label="<?php esc_attr_e( 'Primary', 'appsvalle-tamfi' ); ?>">
        <?php
        $compact_titles = static function ( $title, $item, $args ) {
          if ( isset( $args->theme_location ) && $args->theme_location === 'primary' ) {
            $labels = array( 'About Tamfi' => 'About', 'About TAMFI' => 'About', 'Member Dashboard' => 'Members', 'TAMFI Code of Conduct' => 'Code of Conduct' );
            return isset( $labels[$title] ) ? $labels[$title] : $title;
          }
          return $title;
        };
        add_filter( 'nav_menu_item_title', $compact_titles, 10, 3 );
        wp_nav_menu( array(
          'theme_location' => 'primary',
          'container'      => false,
          'menu_class'     => 'nav-menu',
          'fallback_cb'    => 'avtamfi_nav_fallback',
          'depth'          => 2,
        ) );
        remove_filter( 'nav_menu_item_title', $compact_titles, 10 );
        ?>
      </nav>

      <div class="masthead-cta">
        <a href="<?php echo esc_url( home_url( '/member-login/' ) ); ?>" class="btn btn-outline btn-sm"><?php esc_html_e( 'Member login', 'appsvalle-tamfi' ); ?></a>
        <a href="<?php echo esc_url( home_url( '/apply-membership/' ) ); ?>" class="btn btn-primary btn-sm"><?php esc_html_e( 'Join TAMFI →', 'appsvalle-tamfi' ); ?></a>
      </div>

      <button type="button" class="masthead-toggle" aria-controls="tamfi-primary-navigation" aria-label="<?php esc_attr_e( 'Menu', 'appsvalle-tamfi' ); ?>" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </header>
</div>

<script id="tamfi-header-dropdowns">
document.addEventListener('DOMContentLoaded', function () {
  var shell = document.querySelector('.tamfi-header-shell');
  if (!shell) return;
  var nav = shell.querySelector('.masthead-nav');
  var masthead = shell.querySelector('.masthead-inner');
  var menuButton = shell.querySelector('.masthead-toggle');
  var parents = [];
  if (!nav) return;
  function closeSubmenus(except) {
    parents.forEach(function (item) {
      if (item === except) return;
      item.classList.remove('submenu-open');
      item.classList.add('submenu-dismissed');
      item.querySelector('.nav-submenu-toggle').setAttribute('aria-expanded', 'false');
    });
  }
  nav.querySelectorAll('.nav-menu > li').forEach(function (item, i) {
    var submenu = item.querySelector('.sub-menu');
    var link = item.querySelector('a');
    if (!submenu || !link) return;
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'nav-submenu-toggle';
    button.setAttribute('aria-label', link.textContent.trim() + ' submenu');
    button.setAttribute('aria-expanded', 'false');
    submenu.id = 'tamfi-header-submenu-' + i;
    button.setAttribute('aria-controls', submenu.id);
    item.insertBefore(button, submenu);
    parents.push(item);
    button.addEventListener('click', function () {
      var open = !item.classList.contains('submenu-open');
      closeSubmenus(item);
      item.classList.toggle('submenu-dismissed', !open);
      item.classList.toggle('submenu-open', open);
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open && window.matchMedia('(min-width:1121px)').matches) button.blur();
    });
    item.addEventListener('mouseenter', function () {
      item.classList.remove('submenu-dismissed');
      if (window.matchMedia('(min-width:1121px)').matches) button.setAttribute('aria-expanded', 'true');
    });
    item.addEventListener('mouseleave', function () {
      if (!item.classList.contains('submenu-open') && !item.contains(document.activeElement)) button.setAttribute('aria-expanded', 'false');
    });
    item.addEventListener('focusin', function () {
      item.classList.remove('submenu-dismissed');
      if (window.matchMedia('(min-width:1121px)').matches) button.setAttribute('aria-expanded', 'true');
    });
    item.addEventListener('focusout', function () {
      window.setTimeout(function () {
        if (!item.contains(document.activeElement)) {
          item.classList.remove('submenu-open');
          button.setAttribute('aria-expanded', 'false');
        }
      }, 0);
    });
  });
  document.addEventListener('click', function (event) {
    if (!shell.contains(event.target)) closeSubmenus();
  });
  shell.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var item = event.target.closest('.nav-menu > li');
    closeSubmenus();
    if (item && item.querySelector('.nav-submenu-toggle')) item.querySelector('.nav-submenu-toggle').focus();
    closeSubmenus();
    if (window.matchMedia('(max-width:1120px)').matches && masthead.classList.contains('is-open')) {
      masthead.classList.remove('is-open');
      menuButton.setAttribute('aria-expanded', 'false');
      menuButton.focus();
    }
  });
});
</script>
