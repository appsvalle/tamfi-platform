<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Member Dashboard.
 *
 * Shortcode: [memberos_dashboard]
 *
 * Logged-in members see: institution summary, edit-profile form,
 * recent downloads, status & tier, fee status, quick actions.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Dashboard {

    public function __construct() {
        add_shortcode( 'memberos_dashboard', array( $this, 'render' ) );
        add_action( 'admin_post_mos_update_profile',        array( $this, 'handle_profile_update' ) );
        add_action( 'admin_post_nopriv_mos_update_profile', array( $this, 'handle_profile_update' ) );
    }

    public function render( $atts = array() ) {
        if ( ! is_user_logged_in() ) {
            $login = MOS_Pages::url( 'login' );
            return '<div class="mos-card mos-card-padded"><p>' .
                sprintf(
                    esc_html__( 'You need to sign in to view your member dashboard. %s', MEMBEROS_TEXTDOMAIN ),
                    '<a href="' . esc_url( $login ) . '" class="mos-btn mos-btn-primary">' . esc_html__( 'Sign in →', MEMBEROS_TEXTDOMAIN ) . '</a>'
                ) . '</p></div>';
        }

        $user = wp_get_current_user();
        $inst = MOS_Helpers::user_institution( $user->ID );

        if ( ! $inst ) {
            return '<div class="mos-card mos-card-padded">
                <h3>' . esc_html__( 'No institution linked', MEMBEROS_TEXTDOMAIN ) . '</h3>
                <p>' . esc_html__( 'Your account is not linked to a member institution yet. Please contact the Secretariat to complete onboarding.', MEMBEROS_TEXTDOMAIN ) . '</p>
                <p><strong>' . esc_html__( 'Org email:', MEMBEROS_TEXTDOMAIN ) . '</strong> <a href="mailto:' . esc_attr( MOS_Helpers::setting( 'org_email' ) ) . '">' . esc_html( MOS_Helpers::setting( 'org_email' ) ) . '</a></p>
            </div>';
        }

        ob_start();

        $tier    = get_post_meta( $inst->ID, '_mos_tier', true );
        $status  = get_post_meta( $inst->ID, '_mos_status', true );
        $st_lbls = MOS_Helpers::statuses();
        $region  = get_post_meta( $inst->ID, '_mos_hq_region', true );
        $fees    = get_post_meta( $inst->ID, '_mos_fees_paid_until', true );
        $code    = get_post_meta( $inst->ID, '_mos_code_signed_at', true );
        $member_since = get_post_meta( $inst->ID, '_mos_member_since', true );

        $tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'overview';
        ?>
        <div class="mos-dashboard">

          <header class="mos-dash-head">
            <div>
              <span class="mos-eyebrow"><?php esc_html_e( 'Member Dashboard', MEMBEROS_TEXTDOMAIN ); ?></span>
              <h1 class="mos-dash-title"><?php echo esc_html( $inst->post_title ); ?></h1>
              <div class="mos-dash-meta">
                <?php if ( $tier ) echo MOS_Helpers::tier_badge( $tier ); ?>
                <?php if ( $status && isset( $st_lbls[ $status ] ) ) : ?>
                  <span class="mos-status mos-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $st_lbls[ $status ] ); ?></span>
                <?php endif; ?>
                <?php if ( $region ) echo '<span>📍 ' . esc_html( $region ) . '</span>'; ?>
                <?php if ( $member_since ) echo '<span>' . esc_html__( 'Member since', MEMBEROS_TEXTDOMAIN ) . ' ' . esc_html( MOS_Helpers::fmt_date( $member_since ) ) . '</span>'; ?>
              </div>
            </div>
            <div>
              <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="mos-btn mos-btn-ghost"><?php esc_html_e( 'Sign out', MEMBEROS_TEXTDOMAIN ); ?></a>
            </div>
          </header>

          <nav class="mos-dash-tabs">
            <?php
            $tabs = array(
                'overview' => __( 'Overview',  MEMBEROS_TEXTDOMAIN ),
                'profile'  => __( 'Profile',   MEMBEROS_TEXTDOMAIN ),
                'downloads'=> __( 'Downloads', MEMBEROS_TEXTDOMAIN ),
                'fees'     => __( 'Fees & status', MEMBEROS_TEXTDOMAIN ),
            );
            foreach ( $tabs as $k => $label ) {
                $url = esc_url( add_query_arg( 'tab', $k, get_permalink() ) );
                $class = $tab === $k ? 'mos-dash-tab is-active' : 'mos-dash-tab';
                echo '<a href="' . $url . '" class="' . $class . '">' . esc_html( $label ) . '</a>';
            }
            ?>
          </nav>

          <div class="mos-dash-body">
            <?php
            switch ( $tab ) {
                case 'profile':   $this->view_profile( $inst, $user ); break;
                case 'downloads': $this->view_downloads( $inst, $user ); break;
                case 'fees':      $this->view_fees( $inst, $user ); break;
                case 'overview':
                default:          $this->view_overview( $inst, $user ); break;
            }
            ?>
          </div>

        </div>
        <?php
        return ob_get_clean();
    }

    private function view_overview( $inst, $user ) {
        $tier  = get_post_meta( $inst->ID, '_mos_tier', true );
        $tier_obj = $tier ? MOS_Helpers::tier( $tier ) : null;
        $tier_label = $tier_obj ? $tier_obj['label'] : '—';
        $fees  = get_post_meta( $inst->ID, '_mos_fees_paid_until', true );
        $code  = get_post_meta( $inst->ID, '_mos_code_signed_at', true );
        ?>
        <div class="mos-stat-grid">
          <div class="mos-stat-card">
            <div class="mos-stat-card__l"><?php esc_html_e( 'Tier', MEMBEROS_TEXTDOMAIN ); ?></div>
            <div class="mos-stat-card__v"><?php echo esc_html( $tier_label ); ?></div>
          </div>
          <div class="mos-stat-card">
            <div class="mos-stat-card__l"><?php esc_html_e( 'Fees paid until', MEMBEROS_TEXTDOMAIN ); ?></div>
            <div class="mos-stat-card__v"><?php echo $fees ? esc_html( MOS_Helpers::fmt_date( $fees ) ) : '—'; ?></div>
          </div>
          <div class="mos-stat-card">
            <div class="mos-stat-card__l"><?php esc_html_e( 'Code of Conduct', MEMBEROS_TEXTDOMAIN ); ?></div>
            <div class="mos-stat-card__v"><?php echo $code ? '✓ ' . esc_html__( 'Signed', MEMBEROS_TEXTDOMAIN ) : esc_html__( 'Pending', MEMBEROS_TEXTDOMAIN ); ?></div>
          </div>
          <div class="mos-stat-card">
            <div class="mos-stat-card__l"><?php esc_html_e( 'Public listing', MEMBEROS_TEXTDOMAIN ); ?></div>
            <div class="mos-stat-card__v"><?php echo get_post_meta( $inst->ID, '_mos_public_listing', true ) ? '✓ ' . esc_html__( 'Live', MEMBEROS_TEXTDOMAIN ) : esc_html__( 'Off', MEMBEROS_TEXTDOMAIN ); ?></div>
          </div>
        </div>

        <div class="mos-card mos-card-padded"><h3>Membership balance</h3>
        <?php $balance = get_post_meta( $inst->ID, '_mos_balance_due', true ); $asof = get_post_meta( $inst->ID, '_mos_balance_as_of', true ); $source = get_post_meta( $inst->ID, '_mos_balance_source', true ); ?>
        <p><?php echo $balance !== '' && $asof && $source ? esc_html( MOS_Helpers::money( (float) $balance ) . ' owed as of ' . $asof . '. Billing reference: ' . $source ) : 'Awaiting Secretariat verification. A blank balance does not mean nothing is owed.'; ?></p></div>
        <div class="mos-card mos-card-padded">
          <h3><?php esc_html_e( 'Quick actions', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <ul class="mos-actions">
            <li><a class="mos-btn mos-btn-outline" href="<?php echo esc_url( add_query_arg( 'tab', 'profile', get_permalink() ) ); ?>">📝 <?php esc_html_e( 'Edit institution profile', MEMBEROS_TEXTDOMAIN ); ?></a></li>
            <li><a class="mos-btn mos-btn-outline" href="<?php echo esc_url( MOS_Pages::url( 'resources' ) ); ?>">📁 <?php esc_html_e( 'Resource vault', MEMBEROS_TEXTDOMAIN ); ?></a></li>
            <li><a class="mos-btn mos-btn-outline" href="<?php echo esc_url( get_permalink( $inst->ID ) ); ?>" target="_blank">🔗 <?php esc_html_e( 'View public profile', MEMBEROS_TEXTDOMAIN ); ?></a></li>
          </ul>
        </div>

        <div class="mos-card mos-card-padded">
          <h3>Private feedback to the Secretariat</h3><?php echo do_shortcode( '[memberos_feedback]' ); ?></div><div class="mos-card mos-card-padded"><h3><?php esc_html_e( 'Recent activity', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <?php
          $log = MOS_Audit::recent( 10, array( 'institution_id' => $inst->ID ) );
          if ( $log ) {
              echo '<ul class="mos-log-list">';
              foreach ( $log as $row ) {
                  echo '<li><span class="mos-log-date">' . esc_html( MOS_Helpers::fmt_date( $row->event_at ) ) . '</span> · <span class="mos-log-type">' . esc_html( $row->event_type ) . '</span></li>';
              }
              echo '</ul>';
          } else {
              echo '<p>' . esc_html__( 'No activity yet.', MEMBEROS_TEXTDOMAIN ) . '</p>';
          }
          ?>
        </div>
        <?php
    }

    private function view_profile( $inst, $user ) {
        // Build a minimal but useful profile edit form
        $fields = MOS_Meta::fields();
        $allowed_keys = array( 'trading_name','website','about','main_email','main_phone','ceo_name','ceo_title','ceo_email','ceo_phone','compliance_name','compliance_email','hq_district','hq_street','hq_postal','branches_count','staff_count','clients_active' );
        $can_edit = current_user_can( 'mos_edit_own_institution' );
        ?>
        <div class="mos-card mos-card-padded">
          <h3><?php esc_html_e( 'Institution profile', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <p class="mos-muted"><?php esc_html_e( 'Submit profile changes for Secretariat review. Legal name, tier and status remain staff-controlled. Personal contact details stay private.', MEMBEROS_TEXTDOMAIN ); ?></p>

          <?php if ( isset( $_GET['updated'] ) ) : ?>
            <div class="mos-notice mos-notice--ok"><?php esc_html_e( 'Changes submitted for Secretariat review.', MEMBEROS_TEXTDOMAIN ); ?></div>
          <?php endif; ?>

          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mos-form">
            <input type="hidden" name="action" value="mos_update_profile">
            <input type="hidden" name="institution_id" value="<?php echo esc_attr( $inst->ID ); ?>">
            <?php wp_nonce_field( 'mos_update_profile_' . $inst->ID, 'mos_nonce' ); ?>

            <div class="mos-form-grid">
              <?php
              foreach ( $fields as $gkey => $group ) {
                  foreach ( $group['fields'] as $fkey => $field ) {
                      if ( ! in_array( $fkey, $allowed_keys, true ) ) continue;
                      $name = "_mos_$fkey";
                      $val  = get_post_meta( $inst->ID, $name, true );
                      $req  = ( $fkey === 'main_email' ) ? 'required' : '';
                      echo '<label class="mos-field"><span>' . esc_html( $field['label'] ) . '</span>';
                      if ( $field['type'] === 'textarea' ) {
                          echo '<textarea name="' . esc_attr( $name ) . '" ' . ( $can_edit ? '' : 'readonly' ) . '>' . esc_textarea( $val ) . '</textarea>';
                      } else {
                          $type = in_array( $field['type'], array( 'email', 'url', 'number' ), true ) ? $field['type'] : 'text';
                          echo '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" ' . esc_attr( $req ) . ' ' . ( $can_edit ? '' : 'readonly' ) . '>';
                      }
                      echo '</label>';
                  }
              }
              ?>
            </div>

            <?php foreach ( array( 'mos_product' => 'Products and services', 'mos_region' => 'Regions served (not headquarters)' ) as $tax => $label ) : ?>
            <fieldset><legend><?php echo esc_html( $label ); ?></legend>
            <?php $selected_terms = wp_get_post_terms( $inst->ID, $tax, array( 'fields' => 'ids' ) ); $all = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
            if ( ! is_wp_error( $all ) ) foreach ( $all as $term ) : ?>
            <label style="display:inline-block;margin:8px"><input type="checkbox" name="<?php echo esc_attr( $tax ); ?>[]" value="<?php echo (int) $term->term_id; ?>" <?php checked( ! is_wp_error( $selected_terms ) && in_array( $term->term_id, $selected_terms, true ) ); ?> <?php disabled( ! $can_edit ); ?>> <?php echo esc_html( $term->name ); ?></label>
            <?php endforeach; ?></fieldset><?php endforeach; ?>
            <?php if ( $can_edit ) : ?>
              <p><button type="submit" class="mos-btn mos-btn-primary"><?php esc_html_e( 'Save changes', MEMBEROS_TEXTDOMAIN ); ?> →</button></p>
            <?php endif; ?>
          </form>
        </div>
        <?php
    }

    private function view_downloads( $inst, $user ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mos_downloads_log WHERE institution_id = %d ORDER BY downloaded_at DESC LIMIT 100",
            $inst->ID
        ) );
        ?>
        <div class="mos-card mos-card-padded">
          <h3><?php esc_html_e( 'Your downloads', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <?php if ( $rows ) : ?>
            <table class="mos-table">
              <thead><tr>
                <th><?php esc_html_e( 'Date', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Resource', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'By user', MEMBEROS_TEXTDOMAIN ); ?></th>
              </tr></thead>
              <tbody>
              <?php foreach ( $rows as $r ) :
                $r_post = get_post( $r->resource_id );
                $u = $r->user_id ? get_userdata( $r->user_id ) : null;
              ?>
                <tr>
                  <td><?php echo esc_html( MOS_Helpers::fmt_date( $r->downloaded_at ) ); ?></td>
                  <td><?php echo $r_post ? esc_html( $r_post->post_title ) : '—'; ?></td>
                  <td><?php echo $u ? esc_html( $u->display_name ) : '—'; ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          <?php else : ?>
            <p><?php esc_html_e( 'No downloads yet.', MEMBEROS_TEXTDOMAIN ); ?></p>
          <?php endif; ?>
        </div>
        <?php
    }

    private function view_fees( $inst, $user ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mos_payments_log WHERE institution_id = %d ORDER BY created_at DESC LIMIT 30",
            $inst->ID
        ) );
        $tier = get_post_meta( $inst->ID, '_mos_tier', true );
        $fee_amount = get_post_meta( $inst->ID, '_mos_fee_amount', true );
        ?>
        <div class="mos-card mos-card-padded">
          <h3><?php esc_html_e( 'Fees & status', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <p><?php
            $tier_obj = $tier ? MOS_Helpers::tier( $tier ) : null;
            printf(
                esc_html__( 'Your tier is %1$s. Annual fee: %2$s.', MEMBEROS_TEXTDOMAIN ),
                '<strong>' . esc_html( $tier_obj ? $tier_obj['label'] : '—' ) . '</strong>',
                '<strong>' . esc_html( MOS_Helpers::money( $fee_amount ?: 0 ) ) . '</strong>'
            );
          ?></p>
          <p class="mos-muted">
            <?php esc_html_e( 'To pay your annual fee, contact the Secretariat for an invoice. Online payments (M-Pesa, bank transfer, card) launching in MemberOS v0.2.', MEMBEROS_TEXTDOMAIN ); ?>
          </p>

          <?php if ( $rows ) : ?>
            <h4><?php esc_html_e( 'Payment history', MEMBEROS_TEXTDOMAIN ); ?></h4>
            <table class="mos-table">
              <thead><tr>
                <th><?php esc_html_e( 'Date', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Tier', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Amount', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Method', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Status', MEMBEROS_TEXTDOMAIN ); ?></th>
              </tr></thead>
              <tbody>
              <?php foreach ( $rows as $r ) : ?>
                <tr>
                  <td><?php echo esc_html( MOS_Helpers::fmt_date( $r->created_at ) ); ?></td>
                  <td><?php echo esc_html( $r->tier ); ?></td>
                  <td><?php echo esc_html( $r->currency . ' ' . number_format( (float) $r->amount, 0 ) ); ?></td>
                  <td><?php echo esc_html( $r->method ?: '—' ); ?></td>
                  <td><span class="mos-status mos-status--<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( ucfirst( $r->status ) ); ?></span></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Handle profile edit form submission.
     */
    public function handle_profile_update() {
        if ( ! is_user_logged_in() ) wp_die( esc_html__( 'You must sign in to do this.', MEMBEROS_TEXTDOMAIN ) );
        $institution_id = isset( $_POST['institution_id'] ) ? (int) $_POST['institution_id'] : 0;
        if ( ! $institution_id ) wp_die( esc_html__( 'Invalid request.', MEMBEROS_TEXTDOMAIN ) );
        if ( ! isset( $_POST['mos_nonce'] ) ) wp_die( esc_html__( 'Security check failed. Please refresh and try again.', MEMBEROS_TEXTDOMAIN ) );
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_nonce'] ) ), 'mos_update_profile_' . $institution_id ) ) wp_die( esc_html__( 'Security check failed. Please refresh and try again.', MEMBEROS_TEXTDOMAIN ) );

        $user_inst = MOS_Helpers::user_institution();
        if ( ! $user_inst || (int) $user_inst->ID !== $institution_id ) {
            if ( ! current_user_can( 'mos_manage_institutions' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        }
        if ( ! current_user_can( 'mos_edit_own_institution' ) && ! current_user_can( 'mos_manage_institutions' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );

        $allowed = array( '_mos_trading_name','_mos_website','_mos_about','_mos_main_email','_mos_main_phone','_mos_ceo_name','_mos_ceo_title','_mos_ceo_email','_mos_ceo_phone','_mos_compliance_name','_mos_compliance_email','_mos_hq_district','_mos_hq_street','_mos_hq_postal','_mos_branches_count','_mos_staff_count','_mos_clients_active' );
        $pending = array();
        foreach ( $allowed as $k ) {
            if ( ! isset( $_POST[ $k ] ) ) continue;
            $raw = wp_unslash( $_POST[ $k ] );
            if ( in_array( $k, array( '_mos_main_email', '_mos_ceo_email', '_mos_compliance_email' ), true ) ) {
                $val = sanitize_email( $raw );
            } elseif ( $k === '_mos_website' ) {
                $val = esc_url_raw( $raw );
            } elseif ( $k === '_mos_about' ) {
                $val = sanitize_textarea_field( $raw );
            } elseif ( in_array( $k, array( '_mos_branches_count', '_mos_staff_count', '_mos_clients_active' ), true ) ) {
                $val = is_numeric( $raw ) ? $raw + 0 : '';
            } else {
                $val = sanitize_text_field( $raw );
            }
            $pending[$k] = $val;
        }

        foreach ( array( 'mos_product', 'mos_region' ) as $tax ) {
            $ids = array_map( 'absint', (array) ( $_POST[$tax] ?? array() ) ); $valid = array();
            foreach ( $ids as $id ) if ( term_exists( $id, $tax ) ) $valid[] = $id;
            $pending[$tax] = array_unique( $valid );
        }
        update_post_meta( $institution_id, '_mos_pending_profile', $pending );
        MOS_Audit::log( 'profile_change_requested', $institution_id );

        wp_safe_redirect( add_query_arg( array( 'tab' => 'profile', 'updated' => 1 ), MOS_Pages::url( 'dashboard' ) ) );
        exit;
    }
}
