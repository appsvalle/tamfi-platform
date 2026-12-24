<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Members-only Resource Vault.
 *
 * - CPT: mos_resource
 * - Shortcode: [memberos_resources]
 * - Download endpoint: /?memberos_download=ID&nonce=...
 *
 * Access tiers: public, all_members, general_only, paid_only
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Resources {

    public function __construct() {
        add_shortcode( 'memberos_resources', array( $this, 'render' ) );
    }

    public function register_cpt() {
        register_post_type( 'mos_resource', array(
            'labels' => array(
                'name'          => __( 'Resources', MEMBEROS_TEXTDOMAIN ),
                'singular_name' => __( 'Resource',  MEMBEROS_TEXTDOMAIN ),
                'add_new_item'  => __( 'Add Resource', MEMBEROS_TEXTDOMAIN ),
            ),
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => 'memberos',
            'show_in_rest'        => false,
            'supports'            => array( 'title', 'editor', 'thumbnail' ),
            'capability_type'     => 'post',
            'menu_icon'           => 'dashicons-portfolio',
        ) );

        add_action( 'add_meta_boxes', array( $this, 'meta_box' ) );
        add_action( 'save_post_mos_resource', array( $this, 'save' ), 10, 2 );
    }

    public function register_download_handler() {
        add_action( 'init', array( $this, 'maybe_handle_download' ), 1 );
    }

    public function meta_box() {
        add_meta_box( 'mos_resource_meta', __( 'Resource Settings', MEMBEROS_TEXTDOMAIN ), array( $this, 'box_render' ), 'mos_resource', 'normal', 'high' );
    }

    public function box_render( $post ) {
        wp_nonce_field( 'mos_resource_save_' . $post->ID, 'mos_resource_nonce' );
        $access     = get_post_meta( $post->ID, '_mos_access',     true ) ?: 'all_members';
        $file_id    = (int) get_post_meta( $post->ID, '_mos_file_id',  true );
        $external   = get_post_meta( $post->ID, '_mos_external_url', true );
        $cat        = get_post_meta( $post->ID, '_mos_category',     true );
        $tier_lock  = get_post_meta( $post->ID, '_mos_tier_lock',    true );
        ?>
        <table class="form-table"><tbody>
        <tr><th><label><?php esc_html_e( 'Access', MEMBEROS_TEXTDOMAIN ); ?></label></th>
          <td>
            <select name="_mos_access">
              <option value="public"       <?php selected( $access, 'public' ); ?>><?php esc_html_e( 'Public — anyone can download', MEMBEROS_TEXTDOMAIN ); ?></option>
              <option value="all_members"  <?php selected( $access, 'all_members' ); ?>><?php esc_html_e( 'All members (logged in)', MEMBEROS_TEXTDOMAIN ); ?></option>
              <option value="tier_lock"    <?php selected( $access, 'tier_lock' ); ?>><?php esc_html_e( 'Specific tier(s) only', MEMBEROS_TEXTDOMAIN ); ?></option>
              <option value="paid_only"    <?php selected( $access, 'paid_only' ); ?>><?php esc_html_e( 'Paid-up members only', MEMBEROS_TEXTDOMAIN ); ?></option>
            </select>
          </td>
        </tr>
        <tr><th><label><?php esc_html_e( 'Tier(s) (comma-separated keys)', MEMBEROS_TEXTDOMAIN ); ?></label></th>
          <td><input type="text" name="_mos_tier_lock" value="<?php echo esc_attr( $tier_lock ); ?>" placeholder="general,associate" class="regular-text"></td>
        </tr>
        <tr><th><label><?php esc_html_e( 'File (Media Library ID)', MEMBEROS_TEXTDOMAIN ); ?></label></th>
          <td>
            <input type="number" name="_mos_file_id" value="<?php echo esc_attr( $file_id ); ?>" min="0" class="small-text">
            <p class="description"><?php esc_html_e( 'Upload to Media Library and paste the attachment ID here.', MEMBEROS_TEXTDOMAIN ); ?></p>
            <?php if ( $file_id ) :
                $att = get_post( $file_id );
                if ( $att ) : ?>
                  <p>✓ <code><?php echo esc_html( basename( get_attached_file( $file_id ) ) ); ?></code></p>
                <?php endif;
            endif; ?>
          </td>
        </tr>
        <tr><th><label><?php esc_html_e( 'OR external URL', MEMBEROS_TEXTDOMAIN ); ?></label></th>
          <td><input type="url" name="_mos_external_url" value="<?php echo esc_attr( $external ); ?>" class="regular-text" placeholder="https://"></td>
        </tr>
        <tr><th><label><?php esc_html_e( 'Category', MEMBEROS_TEXTDOMAIN ); ?></label></th>
          <td><input type="text" name="_mos_category" value="<?php echo esc_attr( $cat ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Regulatory · AGM · Policy', MEMBEROS_TEXTDOMAIN ); ?>"></td>
        </tr>
        </tbody></table>
        <?php
    }

    public function save( $post_id, $post ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! isset( $_POST['mos_resource_nonce'] ) ) return;
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_resource_nonce'] ) ), 'mos_resource_save_' . $post_id ) ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        $fields = array(
            '_mos_access'       => 'sanitize_key',
            '_mos_file_id'      => 'absint',
            '_mos_external_url' => 'esc_url_raw',
            '_mos_category'     => 'sanitize_text_field',
            '_mos_tier_lock'    => 'sanitize_text_field',
        );
        foreach ( $fields as $k => $cb ) {
            if ( isset( $_POST[ $k ] ) ) {
                update_post_meta( $post_id, $k, call_user_func( $cb, wp_unslash( $_POST[ $k ] ) ) );
            }
        }
    }

    public function render( $atts = array() ) {
        $atts = shortcode_atts( array(
            'category' => '',
            'limit'    => 30,
        ), $atts, 'memberos_resources' );

        if ( ! MOS_Helpers::setting( 'resources_enabled', 1 ) ) {
            return '<p class="mos-notice">' . esc_html__( 'Resources are not available right now.', MEMBEROS_TEXTDOMAIN ) . '</p>';
        }

        $q = new WP_Query( array(
            'post_type'      => 'mos_resource',
            'post_status'    => 'publish',
            'posts_per_page' => (int) $atts['limit'],
            'orderby'        => 'date', 'order' => 'DESC',
            'meta_query'     => $atts['category'] ? array( array( 'key' => '_mos_category', 'value' => sanitize_text_field( $atts['category'] ) ) ) : array(),
        ) );

        ob_start();
        ?>
        <div class="mos-resources">
          <?php if ( ! is_user_logged_in() ) : ?>
            <div class="mos-notice mos-notice--gold">
              <strong><?php esc_html_e( 'Members-only resources', MEMBEROS_TEXTDOMAIN ); ?></strong><br>
              <?php
              $login = MOS_Pages::url( 'login' );
              echo wp_kses_post( sprintf(
                  /* translators: %s: login URL */
                  __( 'Sign in to download specialised reports, AGM minutes, regulatory templates and member contact lists. <a href="%s">Member login →</a>', MEMBEROS_TEXTDOMAIN ),
                  esc_url( $login )
              ) );
              ?>
            </div>
          <?php endif; ?>

          <?php if ( $q->have_posts() ) : ?>
            <ul class="mos-resource-list">
              <?php while ( $q->have_posts() ) : $q->the_post();
                $id       = get_the_ID();
                $access   = get_post_meta( $id, '_mos_access', true ) ?: 'all_members';
                $cat      = get_post_meta( $id, '_mos_category', true );
                $can      = $this->can_download( $id );
                $size_lbl = $this->size_label( $id );
                $url      = $can ? $this->download_url( $id ) : '';
              ?>
                <li class="mos-resource <?php echo $can ? 'mos-resource--open' : 'mos-resource--locked'; ?>">
                  <div class="mos-resource__main">
                    <h4 class="mos-resource__title"><?php the_title(); ?></h4>
                    <?php if ( get_the_excerpt() || get_the_content() ) : ?>
                      <p class="mos-resource__desc"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_content() ), 28 ) ); ?></p>
                    <?php endif; ?>
                    <div class="mos-resource__meta">
                      <?php if ( $cat ) : ?><span><?php echo esc_html( $cat ); ?></span><?php endif; ?>
                      <?php if ( $size_lbl ) : ?><span><?php echo esc_html( $size_lbl ); ?></span><?php endif; ?>
                      <span class="mos-resource__access mos-resource__access--<?php echo esc_attr( $access ); ?>"><?php echo esc_html( $this->access_label( $access ) ); ?></span>
                    </div>
                  </div>
                  <div class="mos-resource__action">
                    <?php if ( $can && $url ) : ?>
                      <a href="<?php echo esc_url( $url ); ?>" class="mos-btn mos-btn-primary"><?php esc_html_e( 'Download', MEMBEROS_TEXTDOMAIN ); ?> ↓</a>
                    <?php elseif ( ! is_user_logged_in() ) : ?>
                      <a href="<?php echo esc_url( MOS_Pages::url( 'login' ) ); ?>" class="mos-btn mos-btn-outline">🔒 <?php esc_html_e( 'Sign in', MEMBEROS_TEXTDOMAIN ); ?></a>
                    <?php else : ?>
                      <span class="mos-btn mos-btn-disabled" title="<?php esc_attr_e( 'Your tier or status does not include this resource.', MEMBEROS_TEXTDOMAIN ); ?>">🔒 <?php esc_html_e( 'Restricted', MEMBEROS_TEXTDOMAIN ); ?></span>
                    <?php endif; ?>
                  </div>
                </li>
              <?php endwhile; wp_reset_postdata(); ?>
            </ul>
          <?php else : ?>
            <p class="mos-empty"><?php esc_html_e( 'No resources published yet.', MEMBEROS_TEXTDOMAIN ); ?></p>
          <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function access_label( $access ) {
        switch ( $access ) {
            case 'public':      return __( 'Public', MEMBEROS_TEXTDOMAIN );
            case 'all_members': return __( 'Members only', MEMBEROS_TEXTDOMAIN );
            case 'tier_lock':   return __( 'Tier-restricted', MEMBEROS_TEXTDOMAIN );
            case 'paid_only':   return __( 'Paid-up members only', MEMBEROS_TEXTDOMAIN );
        }
        return $access;
    }

    private function size_label( $id ) {
        $file_id = (int) get_post_meta( $id, '_mos_file_id', true );
        if ( ! $file_id ) { return ''; }
        $path = get_attached_file( $file_id );
        if ( ! $path || ! file_exists( $path ) ) { return ''; }
        $bytes = filesize( $path );
        return size_format( $bytes );
    }

    /**
     * Can the current user download this resource?
     */
    public function can_download( $resource_id ) {
        $access = get_post_meta( $resource_id, '_mos_access', true ) ?: 'all_members';
        if ( $access === 'public' ) return true;
        if ( ! is_user_logged_in() ) return false;
        if ( current_user_can( 'mos_manage_resources' ) ) return true;

        if ( ! MOS_Roles::is_member() ) return false;

        if ( $access === 'all_members' ) return true;
        if ( $access === 'paid_only' )   return MOS_Roles::user_active();

        if ( $access === 'tier_lock' ) {
            $allowed = array_filter( array_map( 'trim', explode( ',', get_post_meta( $resource_id, '_mos_tier_lock', true ) ) ) );
            return in_array( MOS_Roles::user_tier(), $allowed, true );
        }
        return false;
    }

    public function download_url( $resource_id ) {
        return add_query_arg( array(
            'memberos_download' => (int) $resource_id,
            '_nonce'            => wp_create_nonce( 'memberos_download_' . $resource_id ),
        ), home_url( '/' ) );
    }

    /**
     * Stream the file when /?memberos_download=ID&_nonce=...
     */
    public function maybe_handle_download() {
        if ( empty( $_GET['memberos_download'] ) ) return;
        $id = (int) $_GET['memberos_download'];
        $nonce = isset( $_GET['_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_nonce'] ) ) : '';

        if ( ! wp_verify_nonce( $nonce, 'memberos_download_' . $id ) ) {
            wp_die( esc_html__( 'Download link expired. Please refresh and try again.', MEMBEROS_TEXTDOMAIN ), '', array( 'response' => 403 ) );
        }
        if ( ! $this->can_download( $id ) ) {
            wp_die( esc_html__( 'You do not have access to this resource.', MEMBEROS_TEXTDOMAIN ), '', array( 'response' => 403 ) );
        }

        $external = get_post_meta( $id, '_mos_external_url', true );
        if ( $external ) {
            $this->log_download( $id );
            wp_safe_redirect( esc_url_raw( $external ), 302 );
            exit;
        }
        $file_id = (int) get_post_meta( $id, '_mos_file_id', true );
        if ( ! $file_id ) {
            wp_die( esc_html__( 'No file is attached to this resource.', MEMBEROS_TEXTDOMAIN ), '', array( 'response' => 404 ) );
        }
        $path = get_attached_file( $file_id );
        if ( ! $path || ! file_exists( $path ) ) {
            wp_die( esc_html__( 'The file is missing on the server.', MEMBEROS_TEXTDOMAIN ), '', array( 'response' => 404 ) );
        }

        $this->log_download( $id );

        $mime = get_post_mime_type( $file_id ) ?: 'application/octet-stream';
        $name = basename( $path );

        // Stream
        if ( ob_get_level() ) { ob_end_clean(); }
        nocache_headers();
        header( 'Content-Type: ' . $mime );
        header( 'Content-Disposition: attachment; filename="' . $name . '"' );
        header( 'Content-Length: ' . filesize( $path ) );
        readfile( $path );
        exit;
    }

    private function log_download( $resource_id ) {
        global $wpdb;
        $user = get_current_user_id() ?: null;
        $inst = MOS_Helpers::user_institution();
        $wpdb->insert( $wpdb->prefix . 'mos_downloads_log', array(
            'downloaded_at'  => current_time( 'mysql' ),
            'user_id'        => $user,
            'institution_id' => $inst ? $inst->ID : null,
            'resource_id'    => (int) $resource_id,
            'ip_address'     => MOS_Audit::ip(),
        ), array( '%s', '%d', '%d', '%d', '%s' ) );
        MOS_Audit::log( 'resource_downloaded', $inst ? $inst->ID : null, array( 'resource_id' => (int) $resource_id ) );
    }
}
