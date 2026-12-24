<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Non-invasive notifications:
 *   - Announcement bar (sticky top band with countdown) — default
 *   - Newsletter slide-in card (bottom-right, non-blocking)   — default
 *
 * Both can be switched to modal mode via Customizer if maximum
 * attention is required (e.g. AGM week). Both are session-dismissible.
 * Neither renders a dark backdrop by default — content remains readable.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$news_enabled  = (int) avtamfi_opt( 'popup_news_enabled', 1 );
$news_mode     = (string) avtamfi_opt( 'popup_news_mode', 'slidein' ); // slidein | modal
$news_delay    = (int) avtamfi_opt( 'popup_news_delay', 30 );

$anno_enabled     = (int) avtamfi_opt( 'popup_anno_enabled', 1 );
$anno_mode        = (string) avtamfi_opt( 'popup_anno_mode', 'bar' ); // bar | modal
$anno_title       = (string) avtamfi_opt( 'popup_anno_title',    'Upcoming event' );
$anno_headline    = (string) avtamfi_opt( 'popup_anno_headline', 'TAMFI Annual General Meeting 2027' );
$anno_body        = (string) avtamfi_opt( 'popup_anno_body',     'Join the TAMFI Annual General Meeting at the Peacock Hotel, Dar es Salaam — voting on accounts, electing the board, and setting the strategic agenda for the year ahead.' );
$anno_date        = (string) avtamfi_opt( 'popup_anno_date',     '2027-02-26T09:00:00' );
$anno_cta_label   = (string) avtamfi_opt( 'popup_anno_cta_label', 'Register your attendance' );
$anno_cta_url     = (string) avtamfi_opt( 'popup_anno_cta_url',   '/events-list/' );


if ( ! $news_enabled && ! $anno_enabled ) return;
?>

<?php // -------------- ANNOUNCEMENT -------------- ?>
<?php if ( $anno_enabled ) : ?>

  <?php if ( $anno_mode === 'bar' ) : ?>
    <div class="mos-bar" data-notif="anno-bar" data-delay="1200" hidden>
      <div class="container mos-bar-inner">
        <span class="mos-bar-tag"><?php echo esc_html( $anno_title ); ?></span>
        <span class="mos-bar-sep" aria-hidden="true">·</span>
        <span class="mos-bar-headline"><?php echo esc_html( $anno_headline ); ?></span>

        <?php if ( $anno_date ) : ?>
          <div class="mos-bar-cd mos-countdown mos-countdown--inline" data-target="<?php echo esc_attr( $anno_date ); ?>">
            <span class="cd-slot"><span class="cd-n" data-cd="days">--</span><small><?php esc_html_e( 'd', 'appsvalle-tamfi' ); ?></small></span>
            <span class="cd-slot"><span class="cd-n" data-cd="hours">--</span><small><?php esc_html_e( 'h', 'appsvalle-tamfi' ); ?></small></span>
            <span class="cd-slot"><span class="cd-n" data-cd="minutes">--</span><small><?php esc_html_e( 'm', 'appsvalle-tamfi' ); ?></small></span>
            <span class="cd-slot"><span class="cd-n" data-cd="seconds">--</span><small><?php esc_html_e( 's', 'appsvalle-tamfi' ); ?></small></span>
          </div>
        <?php endif; ?>

        <a href="<?php echo esc_url( $anno_cta_url ); ?>" class="mos-bar-cta"><?php echo esc_html( $anno_cta_label ); ?> →</a>
        <button class="mos-bar-x" data-close="1" aria-label="<?php esc_attr_e( 'Dismiss announcement', 'appsvalle-tamfi' ); ?>" title="<?php esc_attr_e( 'Dismiss', 'appsvalle-tamfi' ); ?>">×</button>
      </div>
    </div>

  <?php else : /* modal mode — kept as an option */ ?>
    <div class="mos-popup mos-popup-anno" data-notif="anno" data-delay="1500" hidden>
      <div class="mos-popup-scrim" data-close="1"></div>
      <div class="mos-popup-card mos-popup-card--anno" role="dialog" aria-modal="true" aria-labelledby="mos-anno-title">
        <button class="mos-popup-x" data-close="1" aria-label="<?php esc_attr_e( 'Close', 'appsvalle-tamfi' ); ?>" title="<?php esc_attr_e( 'Close', 'appsvalle-tamfi' ); ?>">×</button>
        <div class="mos-popup-tag"><?php echo esc_html( $anno_title ); ?></div>
        <h3 id="mos-anno-title" class="mos-popup-h"><?php echo esc_html( $anno_headline ); ?></h3>
        <p class="mos-popup-p"><?php echo esc_html( $anno_body ); ?></p>
        <?php if ( $anno_date ) : ?>
          <div class="mos-countdown" data-target="<?php echo esc_attr( $anno_date ); ?>">
            <div class="cd-unit"><span class="cd-n" data-cd="days">--</span><span class="cd-l"><?php esc_html_e( 'days', 'appsvalle-tamfi' ); ?></span></div>
            <div class="cd-sep">:</div>
            <div class="cd-unit"><span class="cd-n" data-cd="hours">--</span><span class="cd-l"><?php esc_html_e( 'hrs', 'appsvalle-tamfi' ); ?></span></div>
            <div class="cd-sep">:</div>
            <div class="cd-unit"><span class="cd-n" data-cd="minutes">--</span><span class="cd-l"><?php esc_html_e( 'min', 'appsvalle-tamfi' ); ?></span></div>
            <div class="cd-sep">:</div>
            <div class="cd-unit"><span class="cd-n" data-cd="seconds">--</span><span class="cd-l"><?php esc_html_e( 'sec', 'appsvalle-tamfi' ); ?></span></div>
          </div>
        <?php endif; ?>
        <div class="mos-popup-actions">
          <a href="<?php echo esc_url( $anno_cta_url ); ?>" class="btn btn-primary"><?php echo esc_html( $anno_cta_label ); ?> →</a>
          <button type="button" class="btn btn-outline" data-close="1"><?php esc_html_e( 'Later', 'appsvalle-tamfi' ); ?></button>
        </div>
      </div>
    </div>
  <?php endif; ?>

<?php endif; ?>

<?php // Newsletter signups are stored by TAMFI and sent to the Secretariat. ?>
<?php if ( $news_enabled ) : ?>
<?php if ( $news_mode === 'slidein' ) : ?>
<aside class="mos-slidein" data-notif="news-slidein" data-delay="<?php echo esc_attr( $news_delay * 1000 ); ?>" role="complementary" aria-labelledby="mos-news-title-si" hidden>
<button class="mos-slidein-x" data-close="1" aria-label="Dismiss newsletter card">×</button>
<div class="mos-slidein-tag">TAMFI Newsletter</div>
<h3 id="mos-news-title-si" class="mos-slidein-h">Sector news, delivered.</h3>
<p class="mos-slidein-p">Subscribe for regulatory updates, member stories and event notices from TAMFI.</p>
<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="mos-slidein-form">
<input type="hidden" name="action" value="avtamfi_subscribe" />
<?php wp_nonce_field( 'avtamfi_subscribe', 'avtamfi_nonce' ); ?>
<input type="email" name="email" placeholder="Work email" aria-label="Work email" required />
<div style="position:absolute;left:-5000px" aria-hidden="true"><input type="text" name="company_website" tabindex="-1" autocomplete="off" /></div>
<button type="submit" class="btn btn-primary btn-sm">Subscribe →</button>
</form>
<p class="mos-slidein-p" style="font-size:12px">To stop updates, email <a href="mailto:secretariat@example.invalid?subject=Unsubscribe%20from%20TAMFI%20newsletter">secretariat@example.invalid</a>.</p>
</aside>
<?php else : ?>
<div class="mos-popup mos-popup-news" data-notif="news" data-delay="<?php echo esc_attr( $news_delay * 1000 ); ?>" hidden>
<div class="mos-popup-scrim" data-close="1"></div>
<div class="mos-popup-card mos-popup-card--news" role="dialog" aria-modal="true" aria-labelledby="mos-news-title">
<button class="mos-popup-x" data-close="1" aria-label="Close">×</button>
<div class="mos-popup-tag">TAMFI Newsletter</div>
<h3 id="mos-news-title" class="mos-popup-h">Sector news, delivered.</h3>
<p class="mos-popup-p">Subscribe for regulatory updates, member stories and event notices from TAMFI.</p>
<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="mos-popup-form">
<input type="hidden" name="action" value="avtamfi_subscribe" />
<?php wp_nonce_field( 'avtamfi_subscribe', 'avtamfi_nonce' ); ?>
<input type="text" name="full_name" placeholder="Full name" aria-label="Full name" required />
<input type="email" name="email" placeholder="Work email" aria-label="Work email" required />
<input type="text" name="institution" placeholder="Institution (optional)" aria-label="Institution (optional)" />
<div style="position:absolute;left:-5000px" aria-hidden="true"><input type="text" name="company_website" tabindex="-1" autocomplete="off" /></div>
<button type="submit" class="btn btn-primary btn-block">Subscribe →</button>
</form>
<p class="mos-popup-legal">To stop updates, email <a href="mailto:secretariat@example.invalid?subject=Unsubscribe%20from%20TAMFI%20newsletter">secretariat@example.invalid</a>.</p>
</div></div>
<?php endif; ?>
<?php endif; ?>
