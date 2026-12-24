<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Fallback template for single mos_institution.
 *
 * Used when the active theme does not provide a single-mos_institution.php
 * Themes can override this entirely by adding their own single-mos_institution.php.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header(); ?>

<?php while ( have_posts() ) : the_post();
    $id      = get_the_ID();
    $tier    = get_post_meta( $id, '_mos_tier', true );
    $status  = get_post_meta( $id, '_mos_status', true );
    $region  = get_post_meta( $id, '_mos_hq_region', true );
    $district= get_post_meta( $id, '_mos_hq_district', true );
    $about   = get_post_meta( $id, '_mos_about', true );
    $website = get_post_meta( $id, '_mos_website', true );
    $email   = get_post_meta( $id, '_mos_main_email', true );
    $phone   = get_post_meta( $id, '_mos_main_phone', true );
    $ceo     = ''; // Private: available only in authorised dashboard.
    $ceo_t   = ''; // Private: available only in authorised dashboard.
    $founded = get_post_meta( $id, '_mos_year_established', true );
    $legal   = get_post_meta( $id, '_mos_legal_form', true );
    $reg_no  = ''; // Private: available only in authorised dashboard.
    $clients = ''; // Private: available only in authorised dashboard.
    $branches= get_post_meta( $id, '_mos_branches_count', true );
    $staff   = ''; // Private: available only in authorised dashboard.
    $loan    = ''; // Private: available only in authorised dashboard.
    $women   = ''; // Private: available only in authorised dashboard.
    $rural   = ''; // Private: available only in authorised dashboard.
    $regulator = get_post_meta( $id, '_mos_regulator', true );
    $licence = get_post_meta( $id, '_mos_licence_no', true );
    $member_since = get_post_meta( $id, '_mos_member_since', true );
    $logo    = get_the_post_thumbnail_url( $id, 'large' );
    $types   = wp_get_post_terms( $id, 'mos_institution_type', array( 'fields' => 'names' ) );
    $products= wp_get_post_terms( $id, 'mos_product', array( 'fields' => 'names' ) );
    $regions = wp_get_post_terms( $id, 'mos_region', array( 'fields' => 'names' ) );
    $legal_forms = MOS_Helpers::legal_forms();
?>

<main class="mos-single">

  <section class="mos-single__hero">
    <div class="mos-single__hero-inner">
      <div class="mos-single__hero-l">
        <div class="mos-eyebrow"><?php echo esc_html( MOS_Helpers::term( 'unit_singular' ) ); ?></div>
        <h1 class="mos-single__title"><?php the_title(); ?></h1>
        <div class="mos-single__meta">
          <?php if ( $tier ) echo MOS_Helpers::tier_badge( $tier ); ?>
          <?php if ( ! empty( $types ) ) echo '<span>· ' . esc_html( $types[0] ) . '</span>'; ?>
          <?php if ( $region ) echo '<span>📍 ' . esc_html( $region ) . ( $district ? ', ' . esc_html( $district ) : '' ) . '</span>'; ?>
        </div>
        <?php if ( $about ) : ?>
          <p class="mos-single__lede"><?php echo esc_html( $about ); ?></p>
        <?php endif; ?>
      </div>
      <?php if ( $logo ) : ?>
        <div class="mos-single__hero-r">
          <img src="<?php echo esc_url( $logo ); ?>" alt="" class="mos-single__logo">
        </div>
      <?php endif; ?>
    </div>
  </section>

  <div class="mos-single__body">

    <div class="mos-single__main">
      <article>
        <?php /* Raw imported editor content stays private; approved description appears above. */ ?>
      </article>

      <?php if ( $clients || $branches || $staff || $loan || $women || $rural ) : ?>
      <section class="mos-single__stats">
        <h2 class="mos-single__h2"><?php esc_html_e( 'Activity at a glance', MEMBEROS_TEXTDOMAIN ); ?></h2>
        <div class="mos-stat-grid">
          <?php if ( $clients ) : ?><div class="mos-stat-card"><div class="mos-stat-card__l"><?php esc_html_e( 'Active clients', MEMBEROS_TEXTDOMAIN ); ?></div><div class="mos-stat-card__v"><?php echo esc_html( number_format( (int) $clients ) ); ?></div></div><?php endif; ?>
          <?php if ( $branches ) : ?><div class="mos-stat-card"><div class="mos-stat-card__l"><?php esc_html_e( 'Branches', MEMBEROS_TEXTDOMAIN ); ?></div><div class="mos-stat-card__v"><?php echo esc_html( $branches ); ?></div></div><?php endif; ?>
          <?php if ( $staff ) : ?><div class="mos-stat-card"><div class="mos-stat-card__l"><?php esc_html_e( 'Staff', MEMBEROS_TEXTDOMAIN ); ?></div><div class="mos-stat-card__v"><?php echo esc_html( $staff ); ?></div></div><?php endif; ?>
          <?php if ( $loan ) : ?><div class="mos-stat-card"><div class="mos-stat-card__l"><?php esc_html_e( 'Loan book (TZS m)', MEMBEROS_TEXTDOMAIN ); ?></div><div class="mos-stat-card__v"><?php echo esc_html( number_format( (float) $loan, 0 ) ); ?></div></div><?php endif; ?>
          <?php if ( $women ) : ?><div class="mos-stat-card"><div class="mos-stat-card__l"><?php esc_html_e( 'Women borrowers', MEMBEROS_TEXTDOMAIN ); ?></div><div class="mos-stat-card__v"><?php echo esc_html( $women ); ?>%</div></div><?php endif; ?>
          <?php if ( $rural ) : ?><div class="mos-stat-card"><div class="mos-stat-card__l"><?php esc_html_e( 'Rural clients', MEMBEROS_TEXTDOMAIN ); ?></div><div class="mos-stat-card__v"><?php echo esc_html( $rural ); ?>%</div></div><?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <?php if ( ! empty( $products ) ) : ?>
      <section>
        <h2 class="mos-single__h2"><?php esc_html_e( 'Products & services', MEMBEROS_TEXTDOMAIN ); ?></h2>
        <ul class="mos-chip-list">
          <?php foreach ( $products as $p ) : ?><li class="mos-chip"><?php echo esc_html( $p ); ?></li><?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <?php if ( ! empty( $regions ) ) : ?>
      <section>
        <h2 class="mos-single__h2"><?php esc_html_e( 'Regions served', MEMBEROS_TEXTDOMAIN ); ?></h2>
        <ul class="mos-chip-list">
          <?php foreach ( $regions as $r ) : ?><li class="mos-chip mos-chip--soft"><?php echo esc_html( $r ); ?></li><?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
    </div>

    <aside class="mos-single__side">
      <div class="mos-side-card">
        <h3 class="mos-side-card__h"><?php esc_html_e( 'At a glance', MEMBEROS_TEXTDOMAIN ); ?></h3>
        <dl class="mos-side-dl">
          <?php if ( $founded ) : ?><dt><?php esc_html_e( 'Established', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( $founded ); ?></dd><?php endif; ?>
          <?php if ( $legal && isset( $legal_forms[ $legal ] ) ) : ?><dt><?php esc_html_e( 'Legal form', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( $legal_forms[ $legal ] ); ?></dd><?php endif; ?>
          <?php if ( $reg_no ) : ?><dt><?php esc_html_e( 'Reg. number', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( $reg_no ); ?></dd><?php endif; ?>
          <?php if ( $regulator ) : ?><dt><?php esc_html_e( 'Regulator', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( $regulator ); ?></dd><?php endif; ?>
          <?php if ( $licence ) : ?><dt><?php esc_html_e( 'Licence', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( $licence ); ?></dd><?php endif; ?>
          <?php if ( $member_since ) : ?><dt><?php esc_html_e( 'Member since', MEMBEROS_TEXTDOMAIN ); ?></dt><dd><?php echo esc_html( MOS_Helpers::fmt_date( $member_since ) ); ?></dd><?php endif; ?>
        </dl>
      </div>

      <div class="mos-side-card">
        <h3 class="mos-side-card__h"><?php esc_html_e( 'Contact', MEMBEROS_TEXTDOMAIN ); ?></h3>
        <ul class="mos-contact-list">
          <?php if ( $ceo ) : ?><li><strong><?php echo esc_html( $ceo ); ?></strong><?php if ( $ceo_t ) echo '<br><span class="mos-muted">' . esc_html( $ceo_t ) . '</span>'; ?></li><?php endif; ?>
          <?php if ( $email ) : ?><li>✉ <a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li><?php endif; ?>
          <?php if ( $phone ) : ?><li>☎ <?php echo esc_html( $phone ); ?></li><?php endif; ?>
          <?php if ( $website ) : ?><li>🌐 <a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $website ) ); ?></a></li><?php endif; ?>
        </ul>
        <?php if ( get_post_meta( $id, '_mos_contacts_authorized', true ) === '1' && get_post_meta( $id, '_mos_public_listing', true ) === '1' ) :
            $public_contacts = get_post_meta( $id, '_mos_public_contacts', true );
            if ( $public_contacts ) : ?>
            <p><?php echo nl2br( esc_html( $public_contacts ) ); ?></p>
            <?php endif; endif; ?>
      </div>

      <div class="mos-side-card mos-side-card--soft">
        <p class="mos-side-card__caption">
          <?php
          printf(
              esc_html__( 'Member of %s', MEMBEROS_TEXTDOMAIN ),
              '<strong>' . esc_html( MOS_Helpers::setting( 'org_name', get_bloginfo( 'name' ) ) ) . '</strong>'
          );
          ?>
        </p>
        <p><a href="<?php echo esc_url( MOS_Pages::url( 'directory' ) ); ?>" class="mos-btn mos-btn-outline">← <?php esc_html_e( 'Back to directory', MEMBEROS_TEXTDOMAIN ); ?></a></p>
      </div>
    </aside>

  </div>

</main>

<?php endwhile; ?>

<?php get_footer();
