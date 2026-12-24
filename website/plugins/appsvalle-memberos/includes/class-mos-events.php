<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Events module — events CPT, registration, attendance tracking, CPD.
 *
 * CPT: mos_event (public, single page renders details + register button)
 * Registrations table: wp_mos_event_registrations
 *
 * Shortcodes:
 *   [memberos_events]        — list upcoming events
 *   [memberos_event_register id="123"]  — registration form
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Events {

    public function __construct() {
        add_shortcode( 'memberos_events',          array( $this, 'render_list' ) );
        add_shortcode( 'memberos_event_register',  array( $this, 'render_register' ) );
        add_action( 'admin_post_mos_event_register',        array( $this, 'handle_register' ) );
        add_action( 'admin_post_nopriv_mos_event_register', array( $this, 'handle_register' ) );
        add_action( 'admin_post_mos_event_attend',          array( $this, 'handle_attend_toggle' ) );
        add_action( 'add_meta_boxes',                       array( $this, 'meta_box' ) );
        add_action( 'save_post_mos_event',                  array( $this, 'save_meta' ), 10, 2 );
    }

    public function register_cpt() {
        register_post_type( 'mos_event', array(
            'labels' => array(
                'name'          => __( 'Events', MEMBEROS_TEXTDOMAIN ),
                'singular_name' => __( 'Event',  MEMBEROS_TEXTDOMAIN ),
                'add_new_item'  => __( 'Add Event', MEMBEROS_TEXTDOMAIN ),
            ),
            'public'        => true,
            'show_ui'       => true,
            'show_in_menu'  => 'memberos',
            'show_in_rest'  => true,
            'has_archive'   => 'events',
            'rewrite'       => array( 'slug' => 'event', 'with_front' => false ),
            'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
            'capability_type' => 'post',
            'menu_icon'     => 'dashicons-calendar-alt',
        ) );
    }

    public function meta_box() {
        add_meta_box( 'mos_event_meta', __( 'Event Details', MEMBEROS_TEXTDOMAIN ), array( $this, 'render_meta' ), 'mos_event', 'normal', 'high' );
    }

    public function render_meta( $post ) {
        wp_nonce_field( 'mos_event_save_' . $post->ID, 'mos_event_nonce' );
        $fields = array(
            'start_at'      => array( 'label' => 'Start (date & time)', 'type' => 'datetime-local' ),
            'end_at'        => array( 'label' => 'End (date & time)',   'type' => 'datetime-local' ),
            'venue'         => array( 'label' => 'Venue',               'type' => 'text' ),
            'address'       => array( 'label' => 'Address',             'type' => 'text' ),
            'fee_member'    => array( 'label' => 'Member fee (TZS, 0 = free)',    'type' => 'number' ),
            'fee_nonmember' => array( 'label' => 'Non-member fee (TZS)',          'type' => 'number' ),
            'capacity'      => array( 'label' => 'Capacity (0 = unlimited)',      'type' => 'number' ),
            'cpd_points'    => array( 'label' => 'CPD points awarded',            'type' => 'number' ),
            'is_agm'        => array( 'label' => 'Is this an Annual General Meeting?', 'type' => 'checkbox' ),
            'registration_close_at' => array( 'label' => 'Registration closes',  'type' => 'datetime-local' ),
        );
        echo '<table class="form-table"><tbody>';
        foreach ( $fields as $key => $f ) {
            $val = get_post_meta( $post->ID, '_mos_event_' . $key, true );
            echo '<tr><th><label>' . esc_html( $f['label'] ) . '</label></th><td>';
            if ( $f['type'] === 'checkbox' ) {
                echo '<label><input type="checkbox" name="_mos_event_' . esc_attr( $key ) . '" value="1" ' . checked( $val, 1, false ) . '> Yes</label>';
            } else {
                echo '<input type="' . esc_attr( $f['type'] ) . '" name="_mos_event_' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" class="regular-text">';
            }
            echo '</td></tr>';
        }
        echo '</tbody></table>';

        // Registrations summary
        global $wpdb;
        $count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}mos_event_registrations WHERE event_id=%d", $post->ID ) );
        $attended = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}mos_event_registrations WHERE event_id=%d AND attended=1", $post->ID ) );
        echo '<p style="margin-top:1rem;"><strong>' . esc_html__( 'Registrations:', MEMBEROS_TEXTDOMAIN ) . '</strong> ' . esc_html( $count ) . ' &nbsp; <strong>' . esc_html__( 'Attended:', MEMBEROS_TEXTDOMAIN ) . '</strong> ' . esc_html( $attended );
        echo ' &nbsp; <a href="' . esc_url( admin_url( 'admin.php?page=memberos-events&event_id=' . $post->ID ) ) . '">' . esc_html__( 'Manage registrations →', MEMBEROS_TEXTDOMAIN ) . '</a></p>';
    }

    public function save_meta( $post_id ) {
        if ( ! isset( $_POST['mos_event_nonce'] ) ) return;
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_event_nonce'] ) ), 'mos_event_save_' . $post_id ) ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        $keys = array( 'start_at', 'end_at', 'venue', 'address', 'fee_member', 'fee_nonmember', 'capacity', 'cpd_points', 'registration_close_at' );
        foreach ( $keys as $k ) {
            $name = '_mos_event_' . $k;
            if ( ! isset( $_POST[ $name ] ) ) continue;
            update_post_meta( $post_id, $name, sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) );
        }
        update_post_meta( $post_id, '_mos_event_is_agm', isset( $_POST['_mos_event_is_agm'] ) ? 1 : 0 );
    }

    // ----------------------------------------------------------
    // Shortcodes
    // ----------------------------------------------------------
    public function render_list( $atts = array() ) {
        $atts = shortcode_atts( array( 'limit' => 12, 'past' => 0 ), $atts );

        $args = array(
            'post_type'      => 'mos_event',
            'post_status'    => 'publish',
            'posts_per_page' => (int) $atts['limit'],
            'meta_key'       => '_mos_event_start_at',
            'orderby'        => 'meta_value',
            'order'          => $atts['past'] ? 'DESC' : 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => '_mos_event_start_at',
                    'value'   => current_time( 'mysql' ),
                    'compare' => $atts['past'] ? '<' : '>=',
                    'type'    => 'DATETIME',
                ),
            ),
        );
        $q = new WP_Query( $args );

        ob_start(); ?>
        <div class="mos-events">
          <?php if ( $q->have_posts() ) : ?>
            <div class="mos-events-grid">
            <?php while ( $q->have_posts() ) : $q->the_post();
              $start = get_post_meta( get_the_ID(), '_mos_event_start_at', true );
              $venue = get_post_meta( get_the_ID(), '_mos_event_venue', true );
              $cpd   = get_post_meta( get_the_ID(), '_mos_event_cpd_points', true );
              $is_agm = get_post_meta( get_the_ID(), '_mos_event_is_agm', true );
            ?>
              <article class="mos-event-card">
                <?php if ( $is_agm ) : ?><div class="mos-event-card__tag">AGM</div><?php endif; ?>
                <div class="mos-event-card__date">
                  <?php if ( $start ) : $ts = strtotime( $start ); ?>
                    <strong><?php echo esc_html( date_i18n( 'd', $ts ) ); ?></strong>
                    <span><?php echo esc_html( date_i18n( 'M Y', $ts ) ); ?></span>
                    <em><?php echo esc_html( date_i18n( 'H:i', $ts ) ); ?></em>
                  <?php endif; ?>
                </div>
                <div class="mos-event-card__main">
                  <h3 class="mos-event-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                  <?php if ( $venue ) : ?><p class="mos-event-card__venue">📍 <?php echo esc_html( $venue ); ?></p><?php endif; ?>
                  <p class="mos-event-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
                  <?php if ( $cpd ) : ?><span class="mos-chip">🎓 <?php echo esc_html( $cpd ); ?> CPD points</span><?php endif; ?>
                  <p><a class="mos-btn mos-btn-primary" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Register →', MEMBEROS_TEXTDOMAIN ); ?></a></p>
                </div>
              </article>
            <?php endwhile; wp_reset_postdata(); ?>
            </div>
          <?php else : ?>
            <p class="mos-empty"><?php esc_html_e( 'No upcoming events.', MEMBEROS_TEXTDOMAIN ); ?></p>
          <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_register( $atts = array() ) {
        $atts = shortcode_atts( array( 'id' => 0 ), $atts );
        $event_id = (int) $atts['id'] ?: ( is_singular( 'mos_event' ) ? get_the_ID() : 0 );
        if ( ! $event_id ) return '';

        $event = get_post( $event_id );
        if ( ! $event ) return '';

        $close = get_post_meta( $event_id, '_mos_event_registration_close_at', true );
        if ( $close && strtotime( $close ) < time() ) {
            return '<div class="mos-notice">' . esc_html__( 'Registration is closed for this event.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }

        $capacity = (int) get_post_meta( $event_id, '_mos_event_capacity', true );
        global $wpdb;
        $reg_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}mos_event_registrations WHERE event_id=%d", $event_id ) );
        if ( $capacity && $reg_count >= $capacity ) {
            return '<div class="mos-notice">' . esc_html__( 'This event is full.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }

        $fee_m  = get_post_meta( $event_id, '_mos_event_fee_member', true );
        $fee_nm = get_post_meta( $event_id, '_mos_event_fee_nonmember', true );

        $user = is_user_logged_in() ? wp_get_current_user() : null;
        $inst = $user ? MOS_Helpers::user_institution( $user->ID ) : null;
        $is_member = (bool) $inst;

        ob_start();
        if ( isset( $_GET['registered'] ) ) {
            echo '<div class="mos-notice mos-notice--ok">✓ ' . esc_html__( 'Registered! Check your inbox for confirmation.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }
        ?>
        <div class="mos-event-register">
          <h3><?php esc_html_e( 'Register for this event', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <?php if ( $is_member ) : ?>
            <p class="mos-muted"><?php printf( esc_html__( 'You are registering on behalf of %s.', MEMBEROS_TEXTDOMAIN ), '<strong>' . esc_html( $inst->post_title ) . '</strong>' ); ?></p>
          <?php endif; ?>

          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mos-form">
            <input type="hidden" name="action" value="mos_event_register">
            <input type="hidden" name="event_id" value="<?php echo esc_attr( $event_id ); ?>">
            <?php wp_nonce_field( 'mos_event_register_' . $event_id, 'mos_event_nonce' ); ?>

            <div class="mos-form-grid">
              <label class="mos-field"><span><?php esc_html_e( 'Full name *', MEMBEROS_TEXTDOMAIN ); ?></span>
                <input type="text" name="attendee_name" value="<?php echo $user ? esc_attr( $user->display_name ) : ''; ?>" required></label>
              <label class="mos-field"><span><?php esc_html_e( 'Email *', MEMBEROS_TEXTDOMAIN ); ?></span>
                <input type="email" name="attendee_email" value="<?php echo $user ? esc_attr( $user->user_email ) : ''; ?>" required></label>
              <label class="mos-field"><span><?php esc_html_e( 'Phone', MEMBEROS_TEXTDOMAIN ); ?></span>
                <input type="text" name="attendee_phone"></label>
              <label class="mos-field"><span><?php esc_html_e( 'Job title', MEMBEROS_TEXTDOMAIN ); ?></span>
                <input type="text" name="attendee_role"></label>
            </div>

            <?php
            $ticket_options = array();
            if ( $is_member ) {
                $ticket_options['member'] = sprintf( __( 'Member rate — %s', MEMBEROS_TEXTDOMAIN ), $fee_m ? MOS_Helpers::money( $fee_m ) : __( 'Free', MEMBEROS_TEXTDOMAIN ) );
            }
            $ticket_options['nonmember'] = sprintf( __( 'Non-member rate — %s', MEMBEROS_TEXTDOMAIN ), $fee_nm ? MOS_Helpers::money( $fee_nm ) : __( 'Free', MEMBEROS_TEXTDOMAIN ) );
            ?>
            <label class="mos-field"><span><?php esc_html_e( 'Ticket', MEMBEROS_TEXTDOMAIN ); ?></span>
              <select name="ticket_type">
                <?php foreach ( $ticket_options as $k => $label ) : ?>
                  <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
              </select>
            </label>

            <p><button type="submit" class="mos-btn mos-btn-primary"><?php esc_html_e( 'Confirm registration →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
          </form>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_register() {
        $event_id = (int) ( $_POST['event_id'] ?? 0 );
        if ( ! $event_id || ! isset( $_POST['mos_event_nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_event_nonce'] ) ), 'mos_event_register_' . $event_id ) ) {
            wp_die( esc_html__( 'Invalid request.', MEMBEROS_TEXTDOMAIN ) );
        }

        $name  = sanitize_text_field( wp_unslash( $_POST['attendee_name']  ?? '' ) );
        $email = sanitize_email( wp_unslash( $_POST['attendee_email'] ?? '' ) );
        if ( ! $name || ! $email ) wp_die( esc_html__( 'Name and email are required.', MEMBEROS_TEXTDOMAIN ) );

        $ticket = sanitize_key( $_POST['ticket_type'] ?? 'nonmember' );
        $fee = (float) ( get_post_meta( $event_id, $ticket === 'member' ? '_mos_event_fee_member' : '_mos_event_fee_nonmember', true ) ?: 0 );

        $user = is_user_logged_in() ? wp_get_current_user() : null;
        $inst = $user ? MOS_Helpers::user_institution( $user->ID ) : null;

        global $wpdb;
        $ref_code = 'EV' . $event_id . '-' . strtoupper( substr( md5( uniqid( '', true ) ), 0, 6 ) );

        $wpdb->insert( $wpdb->prefix . 'mos_event_registrations', array(
            'registered_at'  => current_time( 'mysql' ),
            'event_id'       => $event_id,
            'institution_id' => $inst ? $inst->ID : null,
            'user_id'        => $user ? $user->ID : null,
            'attendee_name'  => $name,
            'attendee_email' => $email,
            'attendee_phone' => sanitize_text_field( wp_unslash( $_POST['attendee_phone'] ?? '' ) ),
            'attendee_role'  => sanitize_text_field( wp_unslash( $_POST['attendee_role']  ?? '' ) ),
            'ticket_type'    => $ticket,
            'amount'         => $fee,
            'payment_status' => $fee > 0 ? 'pending' : 'free',
            'ref_code'       => $ref_code,
        ) );
        $reg_id = (int) $wpdb->insert_id;

        // Email confirmation
        $event = get_post( $event_id );
        $start = get_post_meta( $event_id, '_mos_event_start_at', true );
        $venue = get_post_meta( $event_id, '_mos_event_venue', true );
        $body  = '<p>Asante, ' . esc_html( $name ) . '! You are registered for <strong>' . esc_html( $event->post_title ) . '</strong>.</p>';
        $body .= '<p><strong>Date:</strong> ' . esc_html( $start ) . '<br><strong>Venue:</strong> ' . esc_html( $venue ) . '</p>';
        $body .= '<p><strong>Your check-in reference:</strong> <code style="font-size:18px;padding:4px 10px;background:#f7f3ea;">' . esc_html( $ref_code ) . '</code></p>';
        if ( $fee > 0 ) {
            $body .= '<p>Ticket fee: <strong>' . esc_html( MOS_Helpers::money( $fee ) ) . '</strong>. Payment instructions will follow shortly.</p>';
        }
        MOS_Emails::send( $email, sprintf( 'Registered: %s', $event->post_title ), $body );

        MOS_Audit::log( 'event_registered', $inst ? $inst->ID : null, array( 'event_id' => $event_id, 'reg_id' => $reg_id, 'ref' => $ref_code ) );

        wp_safe_redirect( add_query_arg( 'registered', 1, get_permalink( $event_id ) ) );
        exit;
    }

    public function handle_attend_toggle() {
        if ( ! current_user_can( 'mos_manage_events' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_event_attend' );
        $reg_id = (int) ( $_GET['reg_id'] ?? 0 );
        if ( ! $reg_id ) wp_die();

        global $wpdb;
        $reg = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mos_event_registrations WHERE id=%d", $reg_id ) );
        if ( ! $reg ) wp_die();

        $cpd = (float) ( get_post_meta( $reg->event_id, '_mos_event_cpd_points', true ) ?: 0 );
        $now = current_time( 'mysql' );

        if ( $reg->attended ) {
            $wpdb->update( $wpdb->prefix . 'mos_event_registrations', array( 'attended' => 0, 'attended_at' => null, 'cpd_points' => 0 ), array( 'id' => $reg_id ) );
        } else {
            $wpdb->update( $wpdb->prefix . 'mos_event_registrations', array( 'attended' => 1, 'attended_at' => $now, 'cpd_points' => $cpd ), array( 'id' => $reg_id ) );
            // Auto-issue attendance certificate
            $cert_id = MOS_Certificates::issue( array(
                'kind'            => 'attendance',
                'recipient_name'  => $reg->attendee_name,
                'institution_id'  => $reg->institution_id,
                'event_id'        => $reg->event_id,
                'user_id'         => $reg->user_id,
                'cpd_points'      => $cpd,
            ) );
            if ( $cert_id ) {
                $wpdb->update( $wpdb->prefix . 'mos_event_registrations', array( 'certificate_id' => $cert_id ), array( 'id' => $reg_id ) );
                MOS_Certificates::email( $cert_id, $reg->attendee_email );
            }
        }
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-events&event_id=' . $reg->event_id ) );
        exit;
    }

    /**
     * Admin: events management page.
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'mos_manage_events' ) ) wp_die();
        $event_id = isset( $_GET['event_id'] ) ? (int) $_GET['event_id'] : 0;
        global $wpdb;

        if ( $event_id ) {
            $event = get_post( $event_id );
            if ( ! $event ) { echo '<p>Not found.</p>'; return; }
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mos_event_registrations WHERE event_id=%d ORDER BY registered_at DESC", $event_id ) );
            ?>
            <div class="wrap mos-admin-wrap">
              <h1><?php echo esc_html( $event->post_title ); ?> · <?php esc_html_e( 'Registrations', MEMBEROS_TEXTDOMAIN ); ?></h1>
              <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-events' ) ); ?>">← <?php esc_html_e( 'Back to events list', MEMBEROS_TEXTDOMAIN ); ?></a> · <a href="<?php echo esc_url( get_edit_post_link( $event_id ) ); ?>"><?php esc_html_e( 'Edit event', MEMBEROS_TEXTDOMAIN ); ?></a></p>

              <table class="widefat striped mos-admin-table">
                <thead><tr><th>Ref</th><th>Name</th><th>Email</th><th>Institution</th><th>Ticket</th><th>Paid</th><th>Attended</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ( $rows as $r ) :
                  $inst = $r->institution_id ? get_post( $r->institution_id ) : null;
                ?>
                  <tr>
                    <td><code><?php echo esc_html( $r->ref_code ); ?></code></td>
                    <td><?php echo esc_html( $r->attendee_name ); ?></td>
                    <td><?php echo esc_html( $r->attendee_email ); ?></td>
                    <td><?php echo $inst ? esc_html( $inst->post_title ) : '—'; ?></td>
                    <td><?php echo esc_html( $r->ticket_type ); ?></td>
                    <td><?php echo esc_html( $r->payment_status ); ?></td>
                    <td><?php echo $r->attended ? '✓ ' . esc_html( MOS_Helpers::fmt_date( $r->attended_at ) ) : '—'; ?></td>
                    <td><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mos_event_attend&reg_id=' . $r->id ), 'mos_event_attend' ) ); ?>"><?php echo $r->attended ? esc_html__( 'Mark absent', MEMBEROS_TEXTDOMAIN ) : esc_html__( 'Mark attended', MEMBEROS_TEXTDOMAIN ); ?></a></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php
            return;
        }

        $events = get_posts( array( 'post_type' => 'mos_event', 'numberposts' => 50, 'post_status' => 'any' ) );
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'Events', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <p><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=mos_event' ) ); ?>" class="button button-primary"><?php esc_html_e( '+ Add new event', MEMBEROS_TEXTDOMAIN ); ?></a></p>
          <table class="widefat striped mos-admin-table">
            <thead><tr><th>Title</th><th>Start</th><th>Venue</th><th>Registrations</th></tr></thead>
            <tbody>
            <?php foreach ( $events as $e ) :
              $start = get_post_meta( $e->ID, '_mos_event_start_at', true );
              $venue = get_post_meta( $e->ID, '_mos_event_venue', true );
              $count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}mos_event_registrations WHERE event_id=%d", $e->ID ) );
            ?>
              <tr>
                <td><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-events&event_id=' . $e->ID ) ); ?>"><?php echo esc_html( $e->post_title ); ?></a></td>
                <td><?php echo esc_html( $start ); ?></td>
                <td><?php echo esc_html( $venue ); ?></td>
                <td><?php echo esc_html( $count ); ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php
    }
}
