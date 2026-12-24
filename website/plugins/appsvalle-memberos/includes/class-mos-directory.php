<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Public Members Directory.
 *
 * Shortcode: [memberos_directory]
 *
 * Renders a filterable, searchable list of all institutions
 * with public_listing enabled.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Directory {

    public function __construct() {
        add_shortcode( 'memberos_directory', array( $this, 'render' ) );
        add_action( 'wp_ajax_mos_directory_search',        array( $this, 'ajax_search' ) );
        add_action( 'wp_ajax_nopriv_mos_directory_search', array( $this, 'ajax_search' ) );
    }

    public function render( $atts = array() ) {
        $atts = shortcode_atts( array(
            'per_page' => 12,
            'show_map' => 1,
        ), $atts, 'memberos_directory' );

        if ( ! MOS_Helpers::setting( 'directory_enabled', 1 ) ) {
            return '<p class="mos-notice">' . esc_html__( 'The members directory is currently unavailable.', MEMBEROS_TEXTDOMAIN ) . '</p>';
        }

        ob_start();

        $types    = get_terms( array( 'taxonomy' => 'mos_institution_type', 'hide_empty' => false ) );
        $products = get_terms( array( 'taxonomy' => 'mos_product',          'hide_empty' => false ) );
        $regions  = MOS_Helpers::regions();

        ?>
        <div class="mos-directory" data-per-page="<?php echo esc_attr( $atts['per_page'] ); ?>">

          <div class="mos-dir-toolbar">
            <div class="mos-dir-search-wrap">
              <input type="search" aria-label="Search member institutions" id="mos-dir-q" placeholder="<?php esc_attr_e( 'Search by name, region, district, product…', MEMBEROS_TEXTDOMAIN ); ?>" autocomplete="off">
              <button type="button" id="mos-dir-go" class="mos-btn mos-btn-primary"><?php esc_html_e( 'Search', MEMBEROS_TEXTDOMAIN ); ?></button>
            </div>

            <div class="mos-dir-filters">
              <div class="mos-dir-filter">
                <label><?php esc_html_e( 'Type', MEMBEROS_TEXTDOMAIN ); ?></label>
                <select aria-label="Type" id="mos-dir-type">
                  <option value=""><?php esc_html_e( 'All types', MEMBEROS_TEXTDOMAIN ); ?></option>
                  <?php foreach ( (array) $types as $t ) : if ( is_wp_error( $t ) ) continue; ?>
                    <option value="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name ); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mos-dir-filter">
                <label><?php esc_html_e( 'Regions served', MEMBEROS_TEXTDOMAIN ); ?></label>
                <select aria-label="Regions served" id="mos-dir-region">
                  <option value=""><?php esc_html_e( 'All regions', MEMBEROS_TEXTDOMAIN ); ?></option>
                  <?php foreach ( $regions as $r ) : ?>
                    <option value="<?php echo esc_attr( $r ); ?>"><?php echo esc_html( $r ); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mos-dir-filter">
                <label><?php esc_html_e( 'Product', MEMBEROS_TEXTDOMAIN ); ?></label>
                <select aria-label="Product" id="mos-dir-product">
                  <option value=""><?php esc_html_e( 'All products', MEMBEROS_TEXTDOMAIN ); ?></option>
                  <?php foreach ( (array) $products as $p ) : if ( is_wp_error( $p ) ) continue; ?>
                    <option value="<?php echo esc_attr( $p->slug ); ?>"><?php echo esc_html( $p->name ); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mos-dir-filter">
                <label><?php esc_html_e( 'Tier', MEMBEROS_TEXTDOMAIN ); ?></label>
                <select aria-label="Tier" id="mos-dir-tier">
                  <option value=""><?php esc_html_e( 'All tiers', MEMBEROS_TEXTDOMAIN ); ?></option>
                  <?php foreach ( MOS_Helpers::tiers() as $k => $t ) : ?>
                    <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t['label'] ); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>

          <div class="mos-dir-counts">
            <span id="mos-dir-count">0</span> <?php esc_html_e( 'members shown', MEMBEROS_TEXTDOMAIN ); ?>
          </div>

          <div id="mos-dir-results" class="mos-dir-grid">
            <?php echo $this->query_results( array() ); ?>
          </div>

          <div class="mos-dir-loadmore-wrap">
            <button type="button" id="mos-dir-loadmore" class="mos-btn mos-btn-outline" style="display:none;"><?php esc_html_e( 'Load more', MEMBEROS_TEXTDOMAIN ); ?></button>
          </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Query and render cards.
     */
    public function query_results( $filters ) {
        $args = self::query_args( $filters );

        $q = new WP_Query( $args );
        ob_start();
        if ( $q->have_posts() ) {
            while ( $q->have_posts() ) { $q->the_post();
                $this->render_card( get_post() );
            }
            wp_reset_postdata();
        } else {
            echo '<div class="mos-dir-empty"><p>' . esc_html__( 'No member institutions match those filters.', MEMBEROS_TEXTDOMAIN ) . '</p></div>';
        }
        $html = ob_get_clean();
        return $html;
    }

    /** One public eligibility rule for cards, counts and homepage. */
    public static function query_args( $filters = array() ) {
        $args = array(
            'post_type' => 'mos_institution', 'post_status' => 'publish', 'has_password' => false,
            'posts_per_page' => max( 1, min( 100, (int) ( $filters['per_page'] ?? 12 ) ) ),
            'paged' => max( 1, (int) ( $filters['page'] ?? 1 ) ),
            'meta_query' => array( array( 'key' => '_mos_public_listing', 'value' => 1 ) ),
            'tax_query' => array( 'relation' => 'AND' ),
            'orderby' => 'title', 'order' => 'ASC',
        );
        foreach ( array( 'type' => 'mos_institution_type', 'product' => 'mos_product' ) as $key => $tax ) {
            if ( ! empty( $filters[$key] ) ) $args['tax_query'][] = array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => sanitize_title( $filters[$key] ) );
        }
        if ( ! empty( $filters['region'] ) ) $args['tax_query'][] = array( 'taxonomy' => 'mos_region', 'field' => 'name', 'terms' => sanitize_text_field( $filters['region'] ) );
        if ( ! empty( $filters['hq_region'] ) ) $args['meta_query'][] = array( 'key' => '_mos_hq_region', 'value' => sanitize_text_field( $filters['hq_region'] ) );
        if ( ! empty( $filters['tier'] ) ) $args['meta_query'][] = array( 'key' => '_mos_tier', 'value' => sanitize_key( $filters['tier'] ) );
        if ( ! empty( $filters['q'] ) ) $args['s'] = sanitize_text_field( $filters['q'] );
        return $args;
    }

    public function render_card( $post ) {
        $tier   = get_post_meta( $post->ID, '_mos_tier', true );
        $region = get_post_meta( $post->ID, '_mos_hq_region', true );
        $about  = get_post_meta( $post->ID, '_mos_about', true );
        $logo   = get_the_post_thumbnail_url( $post, 'medium' );
        $types  = wp_get_post_terms( $post->ID, 'mos_institution_type', array( 'fields' => 'names' ) );
        ?>
        <article class="mos-card">
          <header class="mos-card__head">
            <?php if ( $logo ) : ?>
              <div class="mos-card__logo"><img src="<?php echo esc_url( $logo ); ?>" alt=""></div>
            <?php else : ?>
              <div class="mos-card__logo mos-card__logo--placeholder"><?php echo esc_html( substr( $post->post_title, 0, 2 ) ); ?></div>
            <?php endif; ?>
            <?php if ( $tier ) echo MOS_Helpers::tier_badge( $tier ); ?>
          </header>
          <h3 class="mos-card__title"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>
          <?php if ( $about ) : ?><p class="mos-card__desc"><?php echo esc_html( wp_trim_words( $about, 22 ) ); ?></p><?php endif; ?>
          <footer class="mos-card__foot">
            <?php if ( $region ) : ?><span class="mos-card__region">📍 <?php echo esc_html( $region ); ?></span><?php endif; ?>
            <?php if ( ! empty( $types ) ) : ?><span class="mos-card__type"><?php echo esc_html( $types[0] ); ?></span><?php endif; ?>
          </footer>
        </article>
        <?php
    }

    public function ajax_search() {
        check_ajax_referer( 'memberos_public', 'nonce' );
        if ( ! MOS_Helpers::setting( 'directory_enabled', 1 ) ) wp_send_json_error( array( 'message' => 'The directory is unavailable.' ), 403 );
        $filters = array(
            'hq_region' => isset( $_POST['hq_region'] ) ? wp_unslash( $_POST['hq_region'] ) : '',
            'q'        => isset( $_POST['q'] )        ? wp_unslash( $_POST['q'] )        : '',
            'type'     => isset( $_POST['type'] )     ? wp_unslash( $_POST['type'] )     : '',
            'product'  => isset( $_POST['product'] )  ? wp_unslash( $_POST['product'] )  : '',
            'region'   => isset( $_POST['region'] )   ? wp_unslash( $_POST['region'] )   : '',
            'tier'     => isset( $_POST['tier'] )     ? wp_unslash( $_POST['tier'] )     : '',
            'per_page' => isset( $_POST['per_page'] ) ? (int) $_POST['per_page']         : 12,
            'page'     => isset( $_POST['page'] )     ? (int) $_POST['page']             : 1,
        );

        $args = self::query_args( $filters );

        $q = new WP_Query( $args );
        ob_start();
        if ( $q->have_posts() ) {
            while ( $q->have_posts() ) { $q->the_post();
                $this->render_card( get_post() );
            }
            wp_reset_postdata();
        }
        $html = ob_get_clean();

        wp_send_json_success( array(
            'html'  => $html,
            'found' => (int) $q->found_posts,
            'max_page' => (int) $q->max_num_pages,
        ) );
    }
}
