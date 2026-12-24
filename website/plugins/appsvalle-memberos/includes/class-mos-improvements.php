<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/** TAMFI administration improvements. No automatic migration or external messages. */
if ( ! defined( 'ABSPATH' ) ) exit;
class MOS_Improvements {
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'review_box' ) );
        add_action( 'admin_post_mos_review_profile', array( $this, 'review_profile' ) );
        add_action( 'pre_get_posts', array( $this, 'public_visibility' ) );
        add_action( 'template_redirect', array( $this, 'protect_profile' ) );
        add_filter( 'rest_pre_dispatch', array( $this, 'protect_rest_profile' ), 10, 3 );
        add_filter( 'rest_mos_institution_query', array( $this, 'rest_visibility' ), 10, 2 );
        add_filter( 'rest_prepare_mos_institution', array( $this, 'public_response' ), 10, 3 );
        // Register after MOS_Admin creates the MemberOS parent, so WordPress builds the correct admin.php route.
        add_action( 'admin_menu', array( $this, 'menu' ), 20 );
        add_action( 'admin_post_mos_content_save', array( $this, 'save' ) );
        add_filter( 'posts_where', array( $this, 'exclude_hidden' ), 10, 2 );
        add_filter( 'posts_search', array( $this, 'search' ), 10, 2 );
    }
    public function review_box() {
        add_meta_box( 'mos_profile_review', 'Member profile changes awaiting review', array( $this, 'render_review' ), 'mos_institution', 'normal', 'high' );
    }
    public function render_review( $post ) {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) return;
        $changes = get_post_meta( $post->ID, '_mos_pending_profile', true );
        if ( ! is_array( $changes ) || ! $changes ) { echo '<p>No changes awaiting review.</p>'; return; }
        echo '<p>Review these proposed changes. Nothing is public until approved.</p><dl>';
        foreach ( $changes as $key => $value ) {
            if ( in_array( $key, array( 'mos_product', 'mos_region' ), true ) ) { $labels = array(); foreach ( (array) $value as $id ) { $t = get_term( $id, $key ); if ( $t && ! is_wp_error( $t ) ) $labels[] = $t->name; } $value = implode( ', ', $labels ); }
            echo '<dt><strong>' . esc_html( str_replace( '_', ' ', $key ) ) . '</strong></dt><dd>' . esc_html( is_array( $value ) ? implode( ', ', $value ) : $value ) . '</dd>';
        }
        echo '</dl>';
        foreach ( array( 'approve' => 'Approve changes', 'reject' => 'Reject changes' ) as $decision => $label ) {
            $url = wp_nonce_url( admin_url( 'admin-post.php?action=mos_review_profile&id=' . $post->ID . '&decision=' . $decision ), 'mos_review_' . $post->ID );
            echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
        }
    }
    public function review_profile() {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) wp_die( 'Not authorised', '', array( 'response' => 403 ) );
        $id = absint( $_GET['id'] ?? 0 ); check_admin_referer( 'mos_review_' . $id );
        if ( get_post_type( $id ) !== 'mos_institution' ) wp_die( 'Invalid institution.' );
        $changes = get_post_meta( $id, '_mos_pending_profile', true );
        if ( is_array( $changes ) && ( $_GET['decision'] ?? '' ) === 'approve' ) {
            $allowed = array( '_mos_trading_name','_mos_website','_mos_about','_mos_main_email','_mos_main_phone','_mos_ceo_name','_mos_ceo_title','_mos_ceo_email','_mos_ceo_phone','_mos_compliance_name','_mos_compliance_email','_mos_hq_district','_mos_hq_street','_mos_hq_postal','_mos_branches_count','_mos_staff_count','_mos_clients_active' );
            foreach ( $changes as $key => $value ) {
                if ( in_array( $key, $allowed, true ) && is_scalar( $value ) ) update_post_meta( $id, $key, $value );
                if ( in_array( $key, array( 'mos_product', 'mos_region' ), true ) ) wp_set_object_terms( $id, array_map( 'absint', (array) $value ), $key );
            }
        }
        // Audit a private snapshot before clearing the pending request.
        MOS_Audit::log( 'profile_review_' . sanitize_key( $_GET['decision'] ?? 'reject' ), $id, array( 'fields' => is_array( $changes ) ? array_keys( $changes ) : array() ) );
        delete_post_meta( $id, '_mos_pending_profile' );
        wp_safe_redirect( get_edit_post_link( $id, 'raw' ) ); exit;
    }
    public function public_visibility( $q ) {
        if ( is_admin() || current_user_can( 'mos_manage_institutions' ) ) return;
        if ( $q->get( 'post_type' ) === 'mos_institution' ) {
            $meta = $q->get( 'meta_query' ) ?: array();
            $q->set( 'meta_query', array( 'relation' => 'AND', $meta, array( 'key' => '_mos_public_listing', 'value' => 1 ) ) );
        }
    }
    public function rest_visibility( $args, $request ) {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) {
            $args['meta_query'] = array( 'relation' => 'AND', $args['meta_query'] ?? array(), array( 'key' => '_mos_public_listing', 'value' => 1 ) );
        }
        return $args;
    }
    public function protect_rest_profile( $result, $server, $request ) {
        if ( current_user_can( 'mos_manage_institutions' ) || ! in_array( $request->get_method(), array( 'GET', 'HEAD' ), true ) ) return $result;
        if ( ! preg_match( '#^/wp/v2/institutions/([0-9]+)/?$#', $request->get_route(), $match ) ) return $result;
        $post = get_post( (int) $match[1] );
        // Stop before the posts controller attaches links to the response. Returning
        // WP_Error from rest_prepare alone is too late in the single-item controller.
        if ( ! $post || $post->post_type !== 'mos_institution' || $post->post_status !== 'publish' || $post->post_password || (int) get_post_meta( $post->ID, '_mos_public_listing', true ) !== 1 ) {
            return new WP_Error( 'rest_post_invalid_id', 'Not found.', array( 'status' => 404 ) );
        }
        return $result;
    }
    public function public_response( $response, $post, $request ) {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) {
            if ( (int) get_post_meta( $post->ID, '_mos_public_listing', true ) !== 1 || $post->post_status !== 'publish' || $post->post_password ) return new WP_Error( 'rest_post_invalid_id', 'Not found.', array( 'status' => 404 ) );
            // Raw editor content and custom fields can contain imported private details.
            unset( $response->data['meta'], $response->data['content'], $response->data['excerpt'] );
        }
        return $response;
    }
    public function protect_profile() {
        if ( ! is_singular( 'mos_institution' ) || current_user_can( 'mos_manage_institutions' ) ) return;
        if ( (int) get_post_meta( get_queried_object_id(), '_mos_public_listing', true ) !== 1 ) {
            global $wp_query; $wp_query->set_404(); status_header( 404 ); nocache_headers();
            include get_404_template(); exit;
        }
    }
    public function exclude_hidden( $where, $query ) {
        if ( is_admin() || current_user_can( 'mos_manage_institutions' ) ) return $where;
        global $wpdb;
        // Also protect general site search, taxonomy archives and feeds.
        return $where . " AND ({$wpdb->posts}.post_type != 'mos_institution' OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} pub WHERE pub.post_id={$wpdb->posts}.ID AND pub.meta_key='_mos_public_listing' AND pub.meta_value='1'))";
    }
    public function search( $search, $q ) {
        if ( $q->get( 'post_type' ) !== 'mos_institution' || ! $q->get( 's' ) ) return $search;
        global $wpdb;
        $like = '%' . $wpdb->esc_like( $q->get( 's' ) ) . '%';
        // Explicit allow-list: never search contact names, private emails or financial fields.
        $sql = $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id={$wpdb->posts}.ID AND m.meta_key IN ('_mos_hq_region','_mos_hq_district','_mos_about','_mos_trading_name') AND m.meta_value LIKE %s) OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=tr.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id=tt.term_id WHERE tr.object_id={$wpdb->posts}.ID AND tt.taxonomy IN ('mos_product','mos_region') AND t.name LIKE %s))", $like, $like, $like );
        if ( ! is_user_logged_in() ) $sql .= " AND ({$wpdb->posts}.post_password = '')";
        return $sql;
    }
    public function menu() {
        add_submenu_page( 'memberos', 'Website content and help', 'Website content & help', 'manage_options', 'memberos-content', array( $this, 'page' ) );
    }
    public function save() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not authorised', '', array( 'response' => 403 ) );
        check_admin_referer( 'mos_content_save' );
        $raw = wp_unslash( $_POST['content'] ?? array() ); $clean = array();
        foreach ( array( 'energy', 'water', 'policy' ) as $key ) {
            $clean[$key] = array( 'title' => sanitize_text_field( $raw[$key]['title'] ?? '' ), 'summary' => sanitize_textarea_field( $raw[$key]['summary'] ?? '' ), 'url' => esc_url_raw( $raw[$key]['url'] ?? '' ) );
        }
        $owner = absint( $_POST['case_owner'] ?? 0 ); $user = $owner ? get_userdata( $owner ) : false;
        $slides = array(); $raw_slides = wp_unslash( $_POST['slides'] ?? array() );
        for ( $i = 0; $i < 3; $i++ ) {
            $url = esc_url_raw( $raw_slides[$i]['url'] ?? '' );
            if ( $url ) $slides[] = array( 'url' => $url, 'caption' => sanitize_text_field( $raw_slides[$i]['caption'] ?? '' ), 'alt' => sanitize_text_field( $raw_slides[$i]['alt'] ?? '' ) );
        }
        update_option( 'mos_home_slides', $slides, false );
        update_option( 'mos_case_owner', $user && user_can( $user, 'manage_options' ) ? $owner : 0, false );
        update_option( 'mos_complaints_enabled', ! empty( $_POST['complaints_enabled'] ) && ! empty( $_POST['case_policy_confirmed'] ) && $user && user_can( $user, 'manage_options' ), false );
        update_option( 'mos_programme_content', $clean, false );
        update_option( 'mos_application_pdf', esc_url_raw( wp_unslash( $_POST['application_pdf'] ?? '' ) ), false );
        MOS_Audit::log( 'website_content_updated', null );
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-content&saved=1' ) ); exit;
    }
    public function page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        $content = get_option( 'mos_programme_content', array() ); ?>
        <div class="wrap"><h1>Website content and help</h1>
        <?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success"><p>Saved. Check the homepage in a signed-out window.</p></div><?php endif; ?>
        <p>Use these fields without writing code. Keep personal contact details and financial figures out of public summaries. Only enter approved programme-wide claims.</p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="mos_content_save"><?php wp_nonce_field( 'mos_content_save' ); ?>
        <p><label>Approved blank membership PDF URL<br><input class="large-text" type="url" name="application_pdf" value="<?php echo esc_attr( get_option( 'mos_application_pdf', '' ) ); ?>"></label></p>
        <p>Upload the blank form in Media → Add New, then copy its File URL here. Never upload a completed private application.</p>
        <?php foreach ( array( 'energy' => 'Renewable energy', 'water' => 'Water and sanitation', 'policy' => 'Advocacy and self-regulation' ) as $key => $label ) : $item = $content[$key] ?? array(); ?>
        <h2><?php echo esc_html( $label ); ?></h2>
        <p><label>Title<br><input class="large-text" name="content[<?php echo esc_attr( $key ); ?>][title]" value="<?php echo esc_attr( $item['title'] ?? '' ); ?>"></label></p>
        <p><label>Approved summary<br><textarea class="large-text" rows="4" name="content[<?php echo esc_attr( $key ); ?>][summary]"><?php echo esc_textarea( $item['summary'] ?? '' ); ?></textarea></label></p>
        <p><label>Stories page URL<br><input class="large-text" type="url" name="content[<?php echo esc_attr( $key ); ?>][url]" value="<?php echo esc_attr( $item['url'] ?? '' ); ?>"></label></p>
        <?php endforeach; ?>
        <h2>Homepage photographs</h2><p>Upload approved photographs in Media. Copy each File URL below. Use a short caption and describe the photograph for visitors who cannot see it. Leave unused rows blank.</p>
        <?php $slides = get_option( 'mos_home_slides', array() ); for ( $i = 0; $i < 3; $i++ ) : $slide = $slides[$i] ?? array(); ?>
        <h3>Photograph <?php echo (int) ( $i + 1 ); ?></h3><p><label>Image File URL<br><input class="large-text" type="url" name="slides[<?php echo (int) $i; ?>][url]" value="<?php echo esc_attr( $slide['url'] ?? '' ); ?>"></label></p>
        <p><label>Description for accessibility<br><input class="large-text" name="slides[<?php echo (int) $i; ?>][alt]" value="<?php echo esc_attr( $slide['alt'] ?? '' ); ?>"></label></p><p><label>Caption<br><input class="large-text" name="slides[<?php echo (int) $i; ?>][caption]" value="<?php echo esc_attr( $slide['caption'] ?? '' ); ?>"></label></p><?php endfor; ?>
        <h2>Private complaints (keep disabled until approved)</h2><p>Confirm the responsible officer, retention policy, response process and public wording with TAMFI first. Only site administrators can read cases in this release.</p>
        <p><label>Responsible officer <?php wp_dropdown_users( array( 'name' => 'case_owner', 'role' => 'administrator', 'show_option_none' => 'Select an officer', 'option_none_value' => 0, 'selected' => get_option( 'mos_case_owner', 0 ) ) ); ?></label></p>
        <p><label><input type="checkbox" name="case_policy_confirmed" value="1"> TAMFI has approved the handling and retention policy.</label></p>
        <p><label><input type="checkbox" name="complaints_enabled" value="1" <?php checked( get_option( 'mos_complaints_enabled', false ) ); ?>> Open online complaints</label></p>
        <?php submit_button( 'Save website content' ); ?></form>
        <h2>Quick help for staff</h2><ol><li>Member missing? Check its publication status and Public directory listing checkbox. Both are required.</li><li>HQ region means the main office. Regions Served means everywhere the institution operates. Tick existing products and regions rather than inventing spellings.</li><li>Bulk import: download the CSV template, run Dry run first, review warnings, then Commit. Conflicting identities are skipped.</li><li>Member login: open the institution, check its CEO email, save, then use Create Lead account + send invite. Never ask for a member’s password.</li><li>Articles: Posts → All Posts → Edit. Set a Featured image and preview before Update.</li><li>Do not change fees, receiving accounts, regulatory status or private information without authorisation.</li></ol></div>
        <?php
    }
}
