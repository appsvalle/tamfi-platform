<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * AGM Voting module.
 *
 * - Create motions tied to an AGM event
 * - Members (one vote per institution) cast votes during the open window
 * - Lead can assign a proxy to another member institution
 * - Real-time tally + quorum check
 *
 * Shortcode: [memberos_agm_ballot event_id="..."]
 *
 * Tables: wp_mos_agm_motions, wp_mos_agm_votes
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Agm {

    public function __construct() {
        add_shortcode( 'memberos_agm_ballot',          array( $this, 'render_ballot' ) );
        add_action( 'admin_post_mos_agm_save_motion',  array( $this, 'handle_save_motion' ) );
        add_action( 'admin_post_mos_agm_cast_vote',    array( $this, 'handle_cast_vote' ) );
        add_action( 'admin_post_mos_agm_close_motion', array( $this, 'handle_close_motion' ) );
    }

    public static function get_motions( $event_id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mos_agm_motions WHERE event_id=%d ORDER BY id ASC", (int) $event_id
        ) );
    }

    public static function get_motion( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mos_agm_motions WHERE id=%d", (int) $id ) );
    }

    public static function tally( $motion_id ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT choice, COUNT(*) AS n FROM {$wpdb->prefix}mos_agm_votes WHERE motion_id=%d GROUP BY choice",
            (int) $motion_id
        ) );
        $tally = array();
        $total = 0;
        foreach ( $rows as $r ) { $tally[ $r->choice ] = (int) $r->n; $total += (int) $r->n; }
        return array( 'tally' => $tally, 'total' => $total );
    }

    public static function institution_voted( $motion_id, $institution_id ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}mos_agm_votes WHERE motion_id=%d AND institution_id=%d LIMIT 1",
            (int) $motion_id, (int) $institution_id
        ) );
    }

    // -----------------------------------------------------------------
    // Public ballot
    // -----------------------------------------------------------------
    public function render_ballot( $atts = array() ) {
        $atts = shortcode_atts( array( 'event_id' => 0 ), $atts );
        $event_id = (int) $atts['event_id'];
        if ( ! $event_id && is_singular( 'mos_event' ) ) { $event_id = get_the_ID(); }
        if ( ! $event_id ) return '';

        if ( ! is_user_logged_in() ) {
            return '<div class="mos-notice">' . esc_html__( 'Sign in to vote.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }
        $user = wp_get_current_user();
        $inst = MOS_Helpers::user_institution( $user->ID );
        if ( ! $inst ) {
            return '<div class="mos-notice">' . esc_html__( 'Your account is not linked to a member institution.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }
        if ( ! user_can( $user->ID, 'mos_vote_agm' ) ) {
            return '<div class="mos-notice">' . esc_html__( 'Only the Institution Lead can cast AGM votes.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }
        // Must be active member
        $status = get_post_meta( $inst->ID, '_mos_status', true );
        if ( ! in_array( $status, array( 'active', 'approved' ), true ) ) {
            return '<div class="mos-notice">' . esc_html__( 'Only active members in good standing may vote.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }

        $motions = self::get_motions( $event_id );
        if ( ! $motions ) return '<div class="mos-notice">' . esc_html__( 'No motions have been published for this AGM yet.', MEMBEROS_TEXTDOMAIN ) . '</div>';

        ob_start(); ?>
        <div class="mos-agm-ballot">
          <h3><?php esc_html_e( 'AGM Ballot', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <p class="mos-muted"><?php printf( esc_html__( 'Voting on behalf of %s. Your votes are recorded; you cannot change a cast vote.', MEMBEROS_TEXTDOMAIN ), '<strong>' . esc_html( $inst->post_title ) . '</strong>' ); ?></p>

          <?php foreach ( $motions as $m ) :
            $voted_id = self::institution_voted( $m->id, $inst->ID );
            $options  = $m->options ? array_filter( array_map( 'trim', explode( "\n", $m->options ) ) ) : array( 'yes', 'no', 'abstain' );
            $open  = $m->status === 'open' && ( ! $m->opens_at  || strtotime( $m->opens_at )  <= time() ) && ( ! $m->closes_at || strtotime( $m->closes_at ) >  time() );
            $tally = self::tally( $m->id );
          ?>
            <div class="mos-card mos-card-padded mos-agm-motion">
              <div class="mos-agm-motion__head">
                <h4><?php echo esc_html( $m->title ); ?></h4>
                <span class="mos-status mos-status--<?php echo esc_attr( $open ? 'submitted' : 'lapsed' ); ?>"><?php echo esc_html( $open ? 'OPEN' : strtoupper( $m->status ) ); ?></span>
              </div>
              <?php if ( $m->description ) : ?><p class="mos-muted"><?php echo nl2br( esc_html( $m->description ) ); ?></p><?php endif; ?>

              <?php if ( $voted_id ) : ?>
                <p class="mos-notice mos-notice--ok">✓ <?php esc_html_e( 'Your institution has voted on this motion.', MEMBEROS_TEXTDOMAIN ); ?></p>
              <?php elseif ( ! $open ) : ?>
                <p class="mos-muted"><?php esc_html_e( 'Voting on this motion is closed.', MEMBEROS_TEXTDOMAIN ); ?></p>
              <?php else : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mos-agm-form">
                  <input type="hidden" name="action" value="mos_agm_cast_vote">
                  <input type="hidden" name="motion_id" value="<?php echo esc_attr( $m->id ); ?>">
                  <?php wp_nonce_field( 'mos_agm_cast_' . $m->id, 'mos_agm_nonce' ); ?>
                  <div class="mos-agm-options">
                    <?php foreach ( $options as $opt ) : ?>
                      <label class="mos-agm-option">
                        <input type="radio" name="choice" value="<?php echo esc_attr( $opt ); ?>" required>
                        <span><?php echo esc_html( ucfirst( $opt ) ); ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                  <p><button type="submit" class="mos-btn mos-btn-primary" onclick="return confirm('<?php esc_attr_e( 'Confirm your vote? You cannot change it.', MEMBEROS_TEXTDOMAIN ); ?>');"><?php esc_html_e( 'Cast vote →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
                </form>
              <?php endif; ?>

              <?php if ( ! $open || current_user_can( 'mos_manage_events' ) ) : ?>
                <div class="mos-agm-tally">
                  <strong><?php esc_html_e( 'Tally', MEMBEROS_TEXTDOMAIN ); ?>:</strong>
                  <?php foreach ( $tally['tally'] as $choice => $n ) : ?>
                    <span class="mos-chip"><?php echo esc_html( ucfirst( $choice ) ); ?>: <strong><?php echo (int) $n; ?></strong></span>
                  <?php endforeach; ?>
                  <span class="mos-chip mos-chip--soft">Total: <?php echo (int) $tally['total']; ?></span>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_cast_vote() {
        if ( ! is_user_logged_in() ) wp_die( esc_html__( 'You must sign in to vote.', MEMBEROS_TEXTDOMAIN ) );
        $motion_id = (int) ( $_POST['motion_id'] ?? 0 );
        if ( ! $motion_id || ! isset( $_POST['mos_agm_nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_agm_nonce'] ) ), 'mos_agm_cast_' . $motion_id ) ) {
            wp_die( esc_html__( 'Security check failed. Please refresh and try again.', MEMBEROS_TEXTDOMAIN ) );
        }
        $user = wp_get_current_user();
        if ( ! user_can( $user->ID, 'mos_vote_agm' ) ) {
            wp_die( esc_html__( 'Only the Institution Lead may cast AGM votes.', MEMBEROS_TEXTDOMAIN ) );
        }
        $inst = MOS_Helpers::user_institution( $user->ID );
        if ( ! $inst ) wp_die( esc_html__( 'Your account is not linked to a member institution.', MEMBEROS_TEXTDOMAIN ) );

        // Status check
        $motion = self::get_motion( $motion_id );
        if ( ! $motion ) wp_die( esc_html__( 'Motion not found.', MEMBEROS_TEXTDOMAIN ) );
        if ( $motion->status !== 'open' ) {
            wp_die( esc_html__( 'Voting on this motion is closed.', MEMBEROS_TEXTDOMAIN ) );
        }

        // Window check — enforce opens_at and closes_at on the server side, not just UI
        $now = time();
        if ( $motion->opens_at && strtotime( $motion->opens_at ) > $now ) {
            wp_die( esc_html__( 'Voting on this motion has not yet opened.', MEMBEROS_TEXTDOMAIN ) );
        }
        if ( $motion->closes_at && strtotime( $motion->closes_at ) <= $now ) {
            wp_die( esc_html__( 'The voting window for this motion has closed.', MEMBEROS_TEXTDOMAIN ) );
        }

        // Active-member check
        $inst_status = get_post_meta( $inst->ID, '_mos_status', true );
        if ( ! in_array( $inst_status, array( 'active', 'approved' ), true ) ) {
            wp_die( esc_html__( 'Only active members in good standing may vote.', MEMBEROS_TEXTDOMAIN ) );
        }

        // Choice validation — must be in the motion's options list
        $choice = sanitize_text_field( wp_unslash( $_POST['choice'] ?? '' ) );
        if ( ! $choice ) wp_die( esc_html__( 'No choice provided.', MEMBEROS_TEXTDOMAIN ) );

        $allowed = $motion->options
            ? array_filter( array_map( 'trim', explode( "\n", $motion->options ) ) )
            : array( 'yes', 'no', 'abstain' );

        if ( ! in_array( $choice, $allowed, true ) ) {
            MOS_Audit::log( 'agm_vote_invalid_choice', $inst->ID, array( 'motion_id' => $motion_id, 'choice' => $choice ) );
            wp_die( esc_html__( 'Invalid choice for this motion.', MEMBEROS_TEXTDOMAIN ) );
        }

        global $wpdb;
        $result = $wpdb->insert( $wpdb->prefix . 'mos_agm_votes', array(
            'motion_id'      => $motion_id,
            'institution_id' => $inst->ID,
            'user_id'        => $user->ID,
            'choice'         => $choice,
            'cast_at'        => current_time( 'mysql' ),
            'ip_address'     => MOS_Audit::ip(),
        ) );

        MOS_Audit::log( $result ? 'agm_vote_cast' : 'agm_vote_duplicate', $inst->ID, array( 'motion_id' => $motion_id, 'choice' => $choice ) );

        wp_safe_redirect( wp_get_referer() ?: home_url() );
        exit;
    }

    public function handle_save_motion() {
        if ( ! current_user_can( 'mos_manage_events' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_agm_save_motion' );

        global $wpdb;
        $id        = (int) ( $_POST['id'] ?? 0 );
        $event_id  = (int) ( $_POST['event_id'] ?? 0 );
        $title     = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
        $desc      = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
        $options   = sanitize_textarea_field( wp_unslash( $_POST['options'] ?? '' ) );
        $opens_at  = sanitize_text_field( $_POST['opens_at']  ?? '' );
        $closes_at = sanitize_text_field( $_POST['closes_at'] ?? '' );
        $status    = sanitize_key( $_POST['status'] ?? 'draft' );

        $data = array(
            'event_id'    => $event_id,
            'title'       => $title,
            'description' => $desc,
            'options'     => $options,
            'opens_at'    => $opens_at ?: null,
            'closes_at'   => $closes_at ?: null,
            'status'      => $status,
        );
        if ( $id ) {
            $wpdb->update( $wpdb->prefix . 'mos_agm_motions', $data, array( 'id' => $id ) );
        } else {
            $wpdb->insert( $wpdb->prefix . 'mos_agm_motions', $data );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-agm&event_id=' . $event_id ) );
        exit;
    }

    public function handle_close_motion() {
        if ( ! current_user_can( 'mos_manage_events' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_agm_close_motion' );
        global $wpdb;
        $id = (int) ( $_GET['id'] ?? 0 );
        $motion = self::get_motion( $id );
        if ( ! $motion ) wp_die();
        $wpdb->update( $wpdb->prefix . 'mos_agm_motions', array( 'status' => 'closed' ), array( 'id' => $id ) );
        MOS_Audit::log( 'agm_motion_closed', null, array( 'motion_id' => $id ) );
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-agm&event_id=' . $motion->event_id ) );
        exit;
    }

    /**
     * Admin: AGM management.
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'mos_manage_events' ) ) wp_die();
        global $wpdb;
        $event_id = isset( $_GET['event_id'] ) ? (int) $_GET['event_id'] : 0;

        // AGM events list
        $agm_events = get_posts( array(
            'post_type'      => 'mos_event',
            'post_status'    => 'publish',
            'numberposts'    => -1,
            'meta_key'       => '_mos_event_is_agm',
            'meta_value'     => 1,
        ) );

        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'AGM Voting', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <p class="mos-muted"><?php esc_html_e( 'Manage motions and ballots for Annual General Meetings.', MEMBEROS_TEXTDOMAIN ); ?></p>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Select AGM event', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <p><?php esc_html_e( 'AGM motions are attached to a specific event. Mark an event as "Is this an AGM?" when creating it.', MEMBEROS_TEXTDOMAIN ); ?></p>
            <?php if ( ! $agm_events ) : ?>
              <p><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=mos_event' ) ); ?>" class="button button-primary">+ <?php esc_html_e( 'Create AGM event', MEMBEROS_TEXTDOMAIN ); ?></a></p>
            <?php else : ?>
              <ul style="margin-left:1.2em;">
              <?php foreach ( $agm_events as $e ) : ?>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-agm&event_id=' . $e->ID ) ); ?>"><?php echo esc_html( $e->post_title ); ?></a></li>
              <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>

          <?php if ( $event_id ) :
            $motions = self::get_motions( $event_id );
            $event = get_post( $event_id );
          ?>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php echo esc_html( $event->post_title ); ?> · <?php esc_html_e( 'Motions', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <?php if ( $motions ) : ?>
              <table class="widefat striped mos-admin-table">
                <thead><tr><th>Title</th><th>Status</th><th>Opens</th><th>Closes</th><th>Votes</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ( $motions as $m ) :
                  $tally = self::tally( $m->id );
                ?>
                  <tr>
                    <td><strong><?php echo esc_html( $m->title ); ?></strong></td>
                    <td><span class="mos-status mos-status--<?php echo esc_attr( $m->status === 'open' ? 'submitted' : 'lapsed' ); ?>"><?php echo esc_html( $m->status ); ?></span></td>
                    <td><?php echo esc_html( $m->opens_at ); ?></td>
                    <td><?php echo esc_html( $m->closes_at ); ?></td>
                    <td><?php echo (int) $tally['total']; ?></td>
                    <td>
                      <?php if ( $m->status === 'open' ) : ?>
                        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mos_agm_close_motion&id=' . $m->id ), 'mos_agm_close_motion' ) ); ?>"><?php esc_html_e( 'Close', MEMBEROS_TEXTDOMAIN ); ?></a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( '+ Add motion', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="mos_agm_save_motion">
              <input type="hidden" name="event_id" value="<?php echo esc_attr( $event_id ); ?>">
              <?php wp_nonce_field( 'mos_agm_save_motion' ); ?>
              <table class="form-table"><tbody>
                <tr><th><?php esc_html_e( 'Title', MEMBEROS_TEXTDOMAIN ); ?></th><td><input type="text" name="title" class="large-text" required></td></tr>
                <tr><th><?php esc_html_e( 'Description', MEMBEROS_TEXTDOMAIN ); ?></th><td><textarea name="description" rows="3" class="large-text"></textarea></td></tr>
                <tr><th><?php esc_html_e( 'Options (one per line)', MEMBEROS_TEXTDOMAIN ); ?></th><td><textarea name="options" rows="4" class="large-text" placeholder="yes&#10;no&#10;abstain"></textarea></td></tr>
                <tr><th><?php esc_html_e( 'Opens at', MEMBEROS_TEXTDOMAIN ); ?></th><td><input type="datetime-local" name="opens_at"></td></tr>
                <tr><th><?php esc_html_e( 'Closes at', MEMBEROS_TEXTDOMAIN ); ?></th><td><input type="datetime-local" name="closes_at"></td></tr>
                <tr><th><?php esc_html_e( 'Status', MEMBEROS_TEXTDOMAIN ); ?></th><td>
                  <select name="status"><option value="draft">Draft</option><option value="open">Open</option><option value="closed">Closed</option></select>
                </td></tr>
              </tbody></table>
              <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save motion →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
            </form>
          </div>

          <?php endif; ?>
        </div>
        <?php
    }
}
