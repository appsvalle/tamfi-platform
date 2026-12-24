<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/** Private cases. Public complaints stay disabled until TAMFI appoints an owner. */
if ( ! defined( 'ABSPATH' ) ) exit;
class MOS_Cases {
    public function __construct() {
        add_action( 'init', array( $this, 'register' ) );
        add_shortcode( 'memberos_complaint', array( $this, 'form' ) );
        add_shortcode( 'memberos_feedback', array( $this, 'feedback' ) );
        add_action( 'admin_post_mos_submit_case', array( $this, 'submit' ) );
        add_action( 'admin_post_nopriv_mos_submit_case', array( $this, 'submit' ) );
        add_action( 'add_meta_boxes', array( $this, 'boxes' ) );
        add_action( 'save_post_mos_case', array( $this, 'save' ) );
    }
    public function register() {
        register_post_type( 'mos_case', array( 'labels' => array( 'name' => 'Private cases', 'singular_name' => 'Private case' ), 'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'show_in_menu' => 'memberos', 'supports' => array( 'title','editor','revisions' ), 'capability_type' => 'post', 'map_meta_cap' => false, 'capabilities' => array( 'edit_posts' => 'manage_options', 'edit_post' => 'manage_options', 'read_post' => 'manage_options', 'delete_post' => 'manage_options', 'publish_posts' => 'manage_options', 'edit_others_posts' => 'manage_options', 'read_private_posts' => 'manage_options', 'create_posts' => 'do_not_allow' ) ) );
    }
    public function feedback() {
        if ( ! is_user_logged_in() || ! MOS_Helpers::user_institution() ) return '<p>Sign in to your linked institution account to send private feedback.</p>';
        return $this->form( array( 'kind' => 'feedback' ) );
    }
    public function form( $atts = array() ) {
        $kind = ( $atts['kind'] ?? '' ) === 'feedback' ? 'feedback' : 'complaint';
        if ( $kind === 'complaint' && ! get_option( 'mos_complaints_enabled', false ) ) return '<p>Online complaints are not yet open. Please contact the TAMFI Secretariat.</p>';
        if ( isset( $_GET['case_received'] ) ) return '<p>Your request was received. Reference: ' . esc_html( sanitize_text_field( wp_unslash( $_GET['case_received'] ) ) ) . '. Keep this reference when contacting the Secretariat.</p>';
        ob_start(); ?>
        <form class="mos-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="mos_submit_case"><input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>"><?php wp_nonce_field( 'mos_submit_case' ); ?>
        <p>Your submission is private to authorised TAMFI officers. Do not include passwords, PINs or unnecessary account details. Attachments are not accepted here.</p>
        <p><label>Institution name<br><input name="institution" maxlength="200" required></label></p>
        <p><label>Issue category<br><select name="category"><option>Service</option><option>Membership</option><option>Responsible finance</option><option>Other</option></select></label></p>
        <p><label>Describe the issue<br><textarea name="description" rows="6" maxlength="10000" required></textarea></label></p>
        <p><label>Email for a reply (optional)<br><input name="reply_email" type="email"></label></p>
        <p><label><input type="checkbox" name="consent" value="1" required> I agree that authorised TAMFI officers may review this submission and contact me about it.</label></p>
        <p hidden><label>Leave blank<input name="fax"></label></p><button class="mos-btn mos-btn-primary">Submit privately</button></form>
        <?php return ob_get_clean();
    }
    public function submit() {
        check_admin_referer( 'mos_submit_case' );
        $kind = ( $_POST['kind'] ?? '' ) === 'feedback' ? 'feedback' : 'complaint';
        if ( $kind === 'feedback' && ( ! is_user_logged_in() || ! MOS_Helpers::user_institution() ) ) wp_die( 'Sign in to your institution account.' );
        if ( $kind === 'complaint' && ! get_option( 'mos_complaints_enabled', false ) ) wp_die( 'Complaints are not open.' );
        if ( ! empty( $_POST['fax'] ) || empty( $_POST['consent'] ) ) wp_die( 'Unable to submit. Please check the form.' );
        $key = 'mos_case_rate_' . hash( 'sha256', MOS_Audit::ip() ); $count = (int) get_transient( $key );
        if ( $count >= 3 ) wp_die( 'Please contact the Secretariat for further assistance.' );
        $description = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
        $institution = sanitize_text_field( wp_unslash( $_POST['institution'] ?? '' ) );
        if ( ! $description || ! $institution || strlen( $description ) > 10000 ) wp_die( 'Check the institution and description.' );
        $ref = 'TAMFI-' . strtoupper( bin2hex( random_bytes( 6 ) ) );
        $id = wp_insert_post( array( 'post_type' => 'mos_case', 'post_status' => 'private', 'post_title' => $ref . ' ' . $kind, 'post_content' => $description, 'post_author' => get_current_user_id() ), true );
        if ( is_wp_error( $id ) ) wp_die( 'Could not save. Please try again.' );
        update_post_meta( $id, '_mos_case_institution', $institution );
        update_post_meta( $id, '_mos_case_email', sanitize_email( wp_unslash( $_POST['reply_email'] ?? '' ) ) );
        update_post_meta( $id, '_mos_case_status', 'new' );
        $category = sanitize_text_field( wp_unslash( $_POST['category'] ?? 'Other' ) );
        update_post_meta( $id, '_mos_case_category', in_array( $category, array( 'Service','Membership','Responsible finance','Other' ), true ) ? $category : 'Other' );
        set_transient( $key, $count + 1, HOUR_IN_SECONDS ); MOS_Audit::log( 'private_case_received', $id );
        // Only notify the designated owner; never send allegations or a body by email.
        $owner = absint( get_option( 'mos_case_owner', 0 ) ); $user = $owner ? get_userdata( $owner ) : false;
        if ( $user && user_can( $user, 'manage_options' ) ) wp_mail( $user->user_email, 'TAMFI private case ' . $ref, 'A private case requires review. Sign in to the TAMFI dashboard. Reference: ' . $ref );
        wp_safe_redirect( add_query_arg( 'case_received', $ref, wp_get_referer() ?: home_url( '/' ) ) ); exit;
    }
    public function boxes() { add_meta_box( 'mos_case_controls', 'Private case handling', array( $this, 'box' ), 'mos_case' ); }
    public function box( $post ) {
        if ( ! current_user_can( 'manage_options' ) ) return;
        wp_nonce_field( 'mos_case_save', 'mos_case_nonce' );
        echo '<p>Institution: ' . esc_html( get_post_meta( $post->ID, '_mos_case_institution', true ) ) . '</p><p>Reply email: ' . esc_html( get_post_meta( $post->ID, '_mos_case_email', true ) ) . '</p><p><label>Status <select name="mos_case_status">';
        foreach ( array( 'new','review','awaiting_response','resolved','closed' ) as $value ) echo '<option value="' . esc_attr( $value ) . '" ' . selected( get_post_meta( $post->ID, '_mos_case_status', true ), $value, false ) . '>' . esc_html( str_replace( '_',' ', $value ) ) . '</option>';
        echo '</select></label></p><p><label>Internal action note<br><textarea name="mos_case_note" rows="4" class="widefat"></textarea></label></p><p>Use Update to save. Notes are added to the private audit log.</p>';
    }
    public function save( $id ) {
        if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['mos_case_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_case_nonce'] ) ), 'mos_case_save' ) || wp_is_post_revision( $id ) ) return;
        $status = sanitize_key( $_POST['mos_case_status'] ?? 'new' );
        if ( ! in_array( $status, array( 'new','review','awaiting_response','resolved','closed' ), true ) ) return;
        update_post_meta( $id, '_mos_case_status', $status );
        MOS_Audit::log( 'case_action', $id, array( 'status' => $status, 'note' => sanitize_textarea_field( wp_unslash( $_POST['mos_case_note'] ?? '' ) ) ) );
    }
}
