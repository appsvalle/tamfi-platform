<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Self-Regulator Submissions (Phase 3 — full implementation).
 *
 * This is the killer module — no off-the-shelf membership plugin in the
 * world has this. It lets a sector body act as a Self-Regulator:
 *
 *   - Configure regulatory submission templates (quarterly returns,
 *     AML/KYC attestations, NPL declarations, Code-of-Conduct violations)
 *   - Members submit reports through their dashboard
 *   - Files are uploaded and indexed
 *   - Secretariat reviews and marks each submission
 *   - Anonymised sector aggregate ready for export to regulator (BoT, TIRA, etc.)
 *
 * Submissions stored in wp_mos_submissions table.
 * Templates stored as mos_subm_tpl CPT.
 *
 * Shortcode: [memberos_submissions]  (renders in member dashboard area)
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Submissions {

    public function __construct() {
        add_shortcode( 'memberos_submissions', array( $this, 'render' ) );
        add_action( 'admin_post_mos_submit_report',  array( $this, 'handle_submit' ) );
        add_action( 'admin_post_mos_review_submission', array( $this, 'handle_review' ) );
        add_action( 'admin_post_mos_export_submissions', array( $this, 'handle_export' ) );
        add_action( 'add_meta_boxes',                array( $this, 'template_meta_box' ) );
        add_action( 'save_post_mos_subm_tpl',        array( $this, 'save_template' ), 10, 2 );
    }

    /**
     * Export anonymised aggregate data as CSV — for regulator reporting.
     */
    public function handle_export() {
        if ( ! current_user_can( 'mos_export_data' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_export_submissions' );

        $type   = isset( $_GET['type'] )   ? sanitize_text_field( wp_unslash( $_GET['type'] ) )   : '';
        $period = isset( $_GET['period'] ) ? sanitize_text_field( wp_unslash( $_GET['period'] ) ) : '';
        $mode   = isset( $_GET['mode'] )   ? sanitize_key( $_GET['mode'] ) : 'rows';

        global $wpdb;
        $where = '1=1';
        $params = array();
        if ( $type )   { $where .= ' AND submission_type=%s'; $params[] = $type; }
        if ( $period ) { $where .= ' AND period=%s'; $params[] = $period; }
        $sql = "SELECT * FROM {$wpdb->prefix}mos_submissions WHERE $where ORDER BY submitted_at DESC";
        $rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, ...$params ) ) : $wpdb->get_results( $sql );

        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        $fname = 'memberos-submissions-' . ( $type ?: 'all' ) . '-' . ( $period ?: 'all' ) . '-' . date( 'Ymd' ) . '.csv';
        header( 'Content-Disposition: attachment; filename="' . $fname . '"' );

        $fh = fopen( 'php://output', 'w' );

        if ( $mode === 'aggregate' ) {
            // Aggregate rollup — anonymised totals + averages, no per-institution identifiers
            $agg = self::aggregate( $type, $period );
            fputcsv( $fh, array( 'Aggregate report — ' . ( $type ?: 'all types' ) . ' / ' . ( $period ?: 'all periods' ) ) );
            fputcsv( $fh, array( 'Submission count', $agg['submission_count'] ) );
            fputcsv( $fh, array() );
            fputcsv( $fh, array( 'Field', 'Total', 'Average' ) );
            foreach ( $agg['totals'] as $k => $sum ) {
                fputcsv( $fh, array( $k, $sum, $agg['averages'][ $k ] ?? '' ) );
            }
        } else {
            // Row-level export — includes institution name (for Secretariat review)
            // For external regulator export, use aggregate mode instead.
            $headers = array( 'id', 'submitted_at', 'institution', 'institution_id', 'type', 'period', 'status' );
            // Collect every payload key seen
            $payload_keys = array();
            foreach ( $rows as $r ) {
                $p = json_decode( $r->payload, true );
                if ( is_array( $p ) ) $payload_keys = array_unique( array_merge( $payload_keys, array_keys( $p ) ) );
            }
            $headers = array_merge( $headers, $payload_keys );
            fputcsv( $fh, $headers );

            foreach ( $rows as $r ) {
                $inst = $r->institution_id ? get_post( $r->institution_id ) : null;
                $p = json_decode( $r->payload, true ) ?: array();
                $row = array(
                    $r->id, $r->submitted_at,
                    $inst ? $inst->post_title : '',
                    $r->institution_id, $r->submission_type, $r->period, $r->status,
                );
                foreach ( $payload_keys as $k ) {
                    $v = $p[ $k ] ?? '';
                    $row[] = is_array( $v ) ? wp_json_encode( $v ) : $v;
                }
                fputcsv( $fh, $row );
            }
        }
        fclose( $fh );
        MOS_Audit::log( 'submissions_exported', null, array( 'type' => $type, 'period' => $period, 'mode' => $mode, 'rows' => count( $rows ) ) );
        exit;
    }

    public function register_cpt() {
        register_post_type( 'mos_subm_tpl', array(
            'labels' => array(
                'name'          => __( 'Submission Templates', MEMBEROS_TEXTDOMAIN ),
                'singular_name' => __( 'Submission Template',  MEMBEROS_TEXTDOMAIN ),
                'add_new_item'  => __( 'Add Template', MEMBEROS_TEXTDOMAIN ),
            ),
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => 'memberos',
            'show_in_rest'        => false,
            'supports'            => array( 'title', 'editor' ),
            'capability_type'     => 'post',
            'menu_icon'           => 'dashicons-clipboard',
        ) );

        if ( ! get_option( 'memberos_subm_seeded' ) ) {
            $this->seed_default_templates();
            update_option( 'memberos_subm_seeded', 1 );
        }
    }

    private function seed_default_templates() {
        $defaults = array(
            array(
                'title'  => 'Quarterly Operations Return',
                'frequency' => 'quarterly',
                'fields' => array(
                    array( 'key' => 'gross_loan_portfolio', 'label' => 'Gross loan portfolio (TZS)', 'type' => 'number', 'required' => 1 ),
                    array( 'key' => 'active_borrowers',     'label' => 'Active borrowers',           'type' => 'number', 'required' => 1 ),
                    array( 'key' => 'women_borrowers',      'label' => 'Women borrowers',            'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'rural_borrowers',      'label' => 'Rural borrowers',            'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'par_30',               'label' => 'PAR > 30 days (%)',          'type' => 'number', 'required' => 1 ),
                    array( 'key' => 'npl_ratio',            'label' => 'NPL ratio (%)',              'type' => 'number', 'required' => 1 ),
                    array( 'key' => 'total_savings',        'label' => 'Total client savings (TZS)', 'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'staff_count',          'label' => 'Total staff',                'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'branches_count',       'label' => 'Active branches',            'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'attestation',          'label' => 'I attest the above is accurate to the best of my knowledge.', 'type' => 'checkbox', 'required' => 1 ),
                ),
            ),
            array(
                'title' => 'AML / KYC Annual Attestation',
                'frequency' => 'annual',
                'fields' => array(
                    array( 'key' => 'kyc_policy_date',     'label' => 'Date current KYC policy was approved', 'type' => 'date', 'required' => 1 ),
                    array( 'key' => 'aml_officer_name',    'label' => 'Designated AML officer name', 'type' => 'text', 'required' => 1 ),
                    array( 'key' => 'aml_training_count',  'label' => 'Staff trained on AML in this period', 'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'sars_filed',          'label' => 'Suspicious Activity Reports filed', 'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'attestation_aml',     'label' => 'I attest the institution complies with the Anti-Money-Laundering Act, 2006 (revised).', 'type' => 'checkbox', 'required' => 1 ),
                ),
            ),
            array(
                'title' => 'Code of Conduct — Annual Re-attestation',
                'frequency' => 'annual',
                'fields' => array(
                    array( 'key' => 'incidents_count',     'label' => 'Number of Code-of-Conduct incidents in period', 'type' => 'number', 'required' => 1 ),
                    array( 'key' => 'incidents_resolved',  'label' => 'Of those, how many were resolved internally',   'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'customer_complaints', 'label' => 'Customer complaints received',                  'type' => 'number', 'required' => 0 ),
                    array( 'key' => 'attestation_coc',     'label' => 'I re-affirm our commitment to the Sector Code of Conduct.', 'type' => 'checkbox', 'required' => 1 ),
                ),
            ),
        );

        foreach ( $defaults as $tpl ) {
            // Replacement for deprecated get_page_by_title()
            global $wpdb;
            $existing_id = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type='mos_subm_tpl' AND post_title=%s LIMIT 1",
                $tpl['title']
            ) );
            if ( $existing_id ) continue;
            $id = wp_insert_post( array(
                'post_type'   => 'mos_subm_tpl',
                'post_status' => 'publish',
                'post_title'  => $tpl['title'],
            ) );
            if ( $id && ! is_wp_error( $id ) ) {
                update_post_meta( $id, '_mos_frequency', $tpl['frequency'] );
                update_post_meta( $id, '_mos_fields', $tpl['fields'] );
            }
        }
    }

    public function template_meta_box() {
        add_meta_box( 'mos_subm_tpl_meta', __( 'Template Configuration', MEMBEROS_TEXTDOMAIN ), array( $this, 'render_template_meta' ), 'mos_subm_tpl', 'normal', 'high' );
    }

    public function render_template_meta( $post ) {
        wp_nonce_field( 'mos_subm_tpl_' . $post->ID, 'mos_subm_tpl_nonce' );
        $freq   = get_post_meta( $post->ID, '_mos_frequency', true ) ?: 'quarterly';
        $fields = get_post_meta( $post->ID, '_mos_fields', true );
        if ( ! is_array( $fields ) ) $fields = array();
        ?>
        <table class="form-table"><tbody>
        <tr><th><?php esc_html_e( 'Frequency', MEMBEROS_TEXTDOMAIN ); ?></th>
          <td>
            <select name="frequency">
              <option value="monthly"   <?php selected( $freq, 'monthly' ); ?>>Monthly</option>
              <option value="quarterly" <?php selected( $freq, 'quarterly' ); ?>>Quarterly</option>
              <option value="annual"    <?php selected( $freq, 'annual' ); ?>>Annual</option>
              <option value="ad_hoc"    <?php selected( $freq, 'ad_hoc' ); ?>>Ad hoc</option>
            </select>
          </td></tr>
        </tbody></table>

        <h4><?php esc_html_e( 'Fields (one per line, JSON array of {key,label,type,required})', MEMBEROS_TEXTDOMAIN ); ?></h4>
        <textarea name="fields_json" rows="14" class="large-text code"><?php echo esc_textarea( wp_json_encode( $fields, JSON_PRETTY_PRINT ) ); ?></textarea>
        <p class="description">type: text, number, date, checkbox, textarea, select(options:a;b;c). required: 0 or 1.</p>
        <?php
    }

    public function save_template( $post_id ) {
        if ( ! isset( $_POST['mos_subm_tpl_nonce'] ) ) return;
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_subm_tpl_nonce'] ) ), 'mos_subm_tpl_' . $post_id ) ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        if ( isset( $_POST['frequency'] ) ) {
            update_post_meta( $post_id, '_mos_frequency', sanitize_key( $_POST['frequency'] ) );
        }
        if ( isset( $_POST['fields_json'] ) ) {
            $arr = json_decode( wp_unslash( $_POST['fields_json'] ), true );
            if ( is_array( $arr ) ) {
                update_post_meta( $post_id, '_mos_fields', $arr );
            }
        }
    }

    public static function record( $institution_id, $type, $payload = array(), $period = '', $attachment_id = null ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'mos_submissions', array(
            'submitted_at'    => current_time( 'mysql' ),
            'institution_id'  => (int) $institution_id,
            'user_id'         => get_current_user_id(),
            'submission_type' => sanitize_key( $type ),
            'period'          => sanitize_text_field( $period ),
            'payload'         => wp_json_encode( $payload ),
            'attachment_id'   => $attachment_id ? (int) $attachment_id : null,
            'status'          => 'received',
        ) );
        $id = (int) $wpdb->insert_id;
        MOS_Audit::log( 'submission_recorded', $institution_id, array( 'submission_id' => $id, 'type' => $type ) );
        return $id;
    }

    /**
     * Shortcode: list templates + show submission form + show member's submission history.
     */
    public function render( $atts = array() ) {
        if ( ! is_user_logged_in() ) {
            return '<div class="mos-notice">' . esc_html__( 'Sign in to submit reports.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }
        $inst = MOS_Helpers::user_institution();
        if ( ! $inst ) {
            return '<div class="mos-notice">' . esc_html__( 'Your account is not linked to a member institution.', MEMBEROS_TEXTDOMAIN ) . '</div>';
        }

        $tpl_id = isset( $_GET['mos_tpl'] ) ? (int) $_GET['mos_tpl'] : 0;
        if ( $tpl_id ) {
            return $this->render_form( $tpl_id, $inst );
        }

        return $this->render_list( $inst );
    }

    private function render_list( $inst ) {
        $templates = get_posts( array( 'post_type' => 'mos_subm_tpl', 'numberposts' => -1, 'post_status' => 'publish' ) );
        global $wpdb;
        $past = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mos_submissions WHERE institution_id=%d ORDER BY submitted_at DESC LIMIT 30",
            $inst->ID
        ) );

        ob_start(); ?>
        <div class="mos-submissions">
          <h3><?php esc_html_e( 'Regulatory submissions', MEMBEROS_TEXTDOMAIN ); ?></h3>
          <p class="mos-muted"><?php esc_html_e( 'Submit your periodic reports to the Secretariat.', MEMBEROS_TEXTDOMAIN ); ?></p>

          <?php if ( isset( $_GET['submitted'] ) ) : ?>
            <div class="mos-notice mos-notice--ok">✓ <?php esc_html_e( 'Submission received. Asante.', MEMBEROS_TEXTDOMAIN ); ?></div>
          <?php endif; ?>

          <div class="mos-subm-grid">
            <?php foreach ( $templates as $t ) :
              $freq = get_post_meta( $t->ID, '_mos_frequency', true );
              $url  = add_query_arg( 'mos_tpl', $t->ID );
            ?>
              <div class="mos-card mos-card-padded">
                <h4><?php echo esc_html( $t->post_title ); ?></h4>
                <p class="mos-muted"><?php echo esc_html( ucfirst( $freq ) ); ?></p>
                <p><a class="mos-btn mos-btn-primary" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Submit now →', MEMBEROS_TEXTDOMAIN ); ?></a></p>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ( $past ) : ?>
            <h4 style="margin-top:2rem;"><?php esc_html_e( 'Past submissions', MEMBEROS_TEXTDOMAIN ); ?></h4>
            <table class="mos-table">
              <thead><tr>
                <th><?php esc_html_e( 'Date', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Type', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Period', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Status', MEMBEROS_TEXTDOMAIN ); ?></th>
              </tr></thead>
              <tbody>
                <?php foreach ( $past as $row ) : ?>
                  <tr>
                    <td><?php echo esc_html( MOS_Helpers::fmt_date( $row->submitted_at ) ); ?></td>
                    <td><?php echo esc_html( $row->submission_type ); ?></td>
                    <td><?php echo esc_html( $row->period ); ?></td>
                    <td><span class="mos-status mos-status--<?php echo esc_attr( $row->status === 'reviewed' ? 'active' : 'submitted' ); ?>"><?php echo esc_html( ucfirst( $row->status ) ); ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_form( $tpl_id, $inst ) {
        $tpl = get_post( $tpl_id );
        if ( ! $tpl || $tpl->post_type !== 'mos_subm_tpl' ) return '<p>Template not found.</p>';
        $fields = get_post_meta( $tpl_id, '_mos_fields', true );
        if ( ! is_array( $fields ) ) $fields = array();
        $freq = get_post_meta( $tpl_id, '_mos_frequency', true );

        ob_start(); ?>
        <div class="mos-subm-form">
          <p><a href="<?php echo esc_url( remove_query_arg( 'mos_tpl' ) ); ?>">← <?php esc_html_e( 'Back to submissions', MEMBEROS_TEXTDOMAIN ); ?></a></p>
          <h3><?php echo esc_html( $tpl->post_title ); ?></h3>
          <p class="mos-muted"><?php echo esc_html( ucfirst( $freq ) ); ?> · <?php echo esc_html( $inst->post_title ); ?></p>

          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="mos-form">
            <input type="hidden" name="action" value="mos_submit_report">
            <input type="hidden" name="tpl_id" value="<?php echo esc_attr( $tpl_id ); ?>">
            <?php wp_nonce_field( 'mos_submit_report_' . $tpl_id, 'mos_subm_nonce' ); ?>

            <label class="mos-field">
              <span><?php esc_html_e( 'Reporting period', MEMBEROS_TEXTDOMAIN ); ?></span>
              <input type="text" name="period" placeholder="<?php
                if ( $freq === 'quarterly' ) echo esc_attr( 'Q' . ceil( date( 'n' ) / 3 ) . ' ' . date( 'Y' ) );
                elseif ( $freq === 'annual' ) echo esc_attr( date( 'Y' ) );
                elseif ( $freq === 'monthly' ) echo esc_attr( date( 'F Y' ) );
                ?>" required>
            </label>

            <div class="mos-form-grid">
              <?php foreach ( $fields as $f ) :
                $key   = $f['key'] ?? '';
                $label = $f['label'] ?? '';
                $type  = $f['type'] ?? 'text';
                $req   = ! empty( $f['required'] ) ? 'required' : '';
                if ( ! $key ) continue;
                $name = 'data[' . esc_attr( $key ) . ']';
              ?>
                <?php if ( $type === 'checkbox' ) : ?>
                  <label class="mos-checkbox mos-field--full">
                    <input type="checkbox" name="<?php echo $name; ?>" value="1" <?php echo $req; ?>>
                    <span><?php echo esc_html( $label ); ?><?php echo $req ? ' *' : ''; ?></span>
                  </label>
                <?php elseif ( $type === 'textarea' ) : ?>
                  <label class="mos-field mos-field--full">
                    <span><?php echo esc_html( $label ); ?><?php echo $req ? ' *' : ''; ?></span>
                    <textarea name="<?php echo $name; ?>" rows="3" <?php echo $req; ?>></textarea>
                  </label>
                <?php else : ?>
                  <label class="mos-field">
                    <span><?php echo esc_html( $label ); ?><?php echo $req ? ' *' : ''; ?></span>
                    <input type="<?php echo esc_attr( in_array( $type, array( 'number', 'date', 'email' ), true ) ? $type : 'text' ); ?>" name="<?php echo $name; ?>" <?php echo $req; ?>>
                  </label>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>

            <label class="mos-field mos-field--full">
              <span><?php esc_html_e( 'Optional supporting document (PDF, XLSX)', MEMBEROS_TEXTDOMAIN ); ?></span>
              <input type="file" name="attachment" accept=".pdf,.xlsx,.xls,.docx,.doc,.csv">
            </label>

            <p>
              <button type="submit" class="mos-btn mos-btn-primary"><?php esc_html_e( 'Submit report →', MEMBEROS_TEXTDOMAIN ); ?></button>
            </p>
          </form>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_submit() {
        if ( ! is_user_logged_in() ) wp_die( esc_html__( 'You must sign in to do this.', MEMBEROS_TEXTDOMAIN ) );
        $tpl_id = (int) ( $_POST['tpl_id'] ?? 0 );
        if ( ! $tpl_id ) wp_die( esc_html__( 'Invalid request.', MEMBEROS_TEXTDOMAIN ) );
        if ( ! isset( $_POST['mos_subm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_subm_nonce'] ) ), 'mos_submit_report_' . $tpl_id ) ) {
            wp_die( esc_html__( 'Security check failed. Please refresh and try again.', MEMBEROS_TEXTDOMAIN ) );
        }

        $inst = MOS_Helpers::user_institution();
        if ( ! $inst ) wp_die( esc_html__( 'Your account is not linked to a member institution.', MEMBEROS_TEXTDOMAIN ) );

        $tpl = get_post( $tpl_id );
        if ( ! $tpl ) wp_die( esc_html__( 'Submission template not found.', MEMBEROS_TEXTDOMAIN ) );

        // Collect data
        $payload = array();
        if ( isset( $_POST['data'] ) && is_array( $_POST['data'] ) ) {
            foreach ( $_POST['data'] as $k => $v ) {
                $key = sanitize_key( $k );
                $payload[ $key ] = is_array( $v ) ? array_map( 'sanitize_text_field', wp_unslash( $v ) ) : sanitize_text_field( wp_unslash( $v ) );
            }
        }

        // Handle attachment
        $attachment_id = null;
        if ( ! empty( $_FILES['attachment']['name'] ) ) {
            if ( ! function_exists( 'media_handle_upload' ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';
                require_once ABSPATH . 'wp-admin/includes/image.php';
            }
            $upload_id = media_handle_upload( 'attachment', 0 );
            if ( ! is_wp_error( $upload_id ) ) { $attachment_id = (int) $upload_id; }
        }

        $period = sanitize_text_field( wp_unslash( $_POST['period'] ?? '' ) );

        $id = self::record( $inst->ID, sanitize_title( $tpl->post_title ), $payload, $period, $attachment_id );

        // Email Secretariat
        $org_email = MOS_Helpers::setting( 'org_email' );
        MOS_Emails::send( $org_email, sprintf( 'New submission: %s — %s', $tpl->post_title, $inst->post_title ),
            '<p>A new <strong>' . esc_html( $tpl->post_title ) . '</strong> report was submitted by <strong>' . esc_html( $inst->post_title ) . '</strong> for period <code>' . esc_html( $period ) . '</code>.</p>' .
            '<p><a href="' . esc_url( admin_url( 'admin.php?page=memberos-submissions&id=' . $id ) ) . '">Review in admin →</a></p>'
        );

        wp_safe_redirect( add_query_arg( 'submitted', 1, MOS_Pages::url( 'dashboard' ) ) );
        exit;
    }

    public function handle_review() {
        if ( ! current_user_can( 'mos_manage_submissions' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_review_submission' );
        global $wpdb;
        $id = (int) ( $_POST['id'] ?? 0 );
        $wpdb->update( $wpdb->prefix . 'mos_submissions', array(
            'status'       => sanitize_key( $_POST['status'] ?? 'reviewed' ),
            'review_notes' => sanitize_textarea_field( wp_unslash( $_POST['review_notes'] ?? '' ) ),
            'reviewed_at'  => current_time( 'mysql' ),
            'reviewer_id'  => get_current_user_id(),
        ), array( 'id' => $id ) );
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-submissions&reviewed=' . $id ) );
        exit;
    }

    /**
     * Admin page: list & review submissions.
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'mos_manage_submissions' ) ) wp_die();
        $id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
        global $wpdb;

        if ( $id ) {
            $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mos_submissions WHERE id=%d", $id ) );
            if ( ! $row ) { echo '<p>Not found.</p>'; return; }
            $inst = get_post( $row->institution_id );
            $payload = json_decode( $row->payload, true ) ?: array();
            ?>
            <div class="wrap mos-admin-wrap">
              <h1><?php esc_html_e( 'Submission Detail', MEMBEROS_TEXTDOMAIN ); ?></h1>
              <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-submissions' ) ); ?>">← <?php esc_html_e( 'Back to list', MEMBEROS_TEXTDOMAIN ); ?></a></p>

              <div class="mos-admin-card">
                <h3 class="mos-admin-card__h"><?php echo esc_html( $row->submission_type ); ?></h3>
                <p><strong><?php echo $inst ? esc_html( $inst->post_title ) : '—'; ?></strong> · Period: <code><?php echo esc_html( $row->period ); ?></code> · Submitted: <?php echo esc_html( $row->submitted_at ); ?></p>
                <table class="widefat striped">
                  <tbody>
                  <?php foreach ( $payload as $k => $v ) : ?>
                    <tr><th><?php echo esc_html( $k ); ?></th><td><?php echo esc_html( is_array( $v ) ? wp_json_encode( $v ) : $v ); ?></td></tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
                <?php if ( $row->attachment_id ) :
                  $url = wp_get_attachment_url( $row->attachment_id ); ?>
                  <p><strong>Attachment:</strong> <a href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( basename( get_attached_file( $row->attachment_id ) ) ); ?></a></p>
                <?php endif; ?>
              </div>

              <div class="mos-admin-card">
                <h3 class="mos-admin-card__h"><?php esc_html_e( 'Review', MEMBEROS_TEXTDOMAIN ); ?></h3>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                  <input type="hidden" name="action" value="mos_review_submission">
                  <input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
                  <?php wp_nonce_field( 'mos_review_submission' ); ?>
                  <p><label><?php esc_html_e( 'Status:', MEMBEROS_TEXTDOMAIN ); ?>
                    <select name="status">
                      <option value="received"  <?php selected( $row->status, 'received' ); ?>>Received</option>
                      <option value="reviewed"  <?php selected( $row->status, 'reviewed' ); ?>>Reviewed</option>
                      <option value="follow_up" <?php selected( $row->status, 'follow_up' ); ?>>Follow-up needed</option>
                      <option value="flagged"   <?php selected( $row->status, 'flagged' ); ?>>Flagged for action</option>
                    </select>
                  </label></p>
                  <p><label><?php esc_html_e( 'Review notes:', MEMBEROS_TEXTDOMAIN ); ?><br>
                    <textarea name="review_notes" rows="4" class="large-text"><?php echo esc_textarea( $row->review_notes ); ?></textarea>
                  </label></p>
                  <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save review', MEMBEROS_TEXTDOMAIN ); ?></button></p>
                </form>
              </div>
            </div>
            <?php
            return;
        }

        // List view
        $rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}mos_submissions ORDER BY submitted_at DESC LIMIT 200" );
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'Self-Regulator Submissions', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <p class="mos-muted"><?php esc_html_e( 'All regulatory reports submitted by member institutions.', MEMBEROS_TEXTDOMAIN ); ?></p>
          <?php if ( isset( $_GET['reviewed'] ) ) echo '<div class="notice notice-success"><p>✓ Review saved.</p></div>'; ?>

          <p>
            <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mos_export_submissions&mode=rows' ), 'mos_export_submissions' ) ); ?>">⬇ <?php esc_html_e( 'Export all (row-level CSV)', MEMBEROS_TEXTDOMAIN ); ?></a>
            <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mos_export_submissions&mode=aggregate' ), 'mos_export_submissions' ) ); ?>">⬇ <?php esc_html_e( 'Export anonymised aggregate (regulator-safe)', MEMBEROS_TEXTDOMAIN ); ?></a>
          </p>
          <table class="widefat striped mos-admin-table">
            <thead><tr>
              <th>ID</th>
              <th>Submitted</th>
              <th>Institution</th>
              <th>Type</th>
              <th>Period</th>
              <th>Status</th>
              <th>Action</th>
            </tr></thead>
            <tbody>
            <?php if ( $rows ) : foreach ( $rows as $r ) :
              $inst = get_post( $r->institution_id );
            ?>
              <tr>
                <td>#<?php echo esc_html( $r->id ); ?></td>
                <td><?php echo esc_html( $r->submitted_at ); ?></td>
                <td><?php echo $inst ? esc_html( $inst->post_title ) : '—'; ?></td>
                <td><?php echo esc_html( $r->submission_type ); ?></td>
                <td><?php echo esc_html( $r->period ); ?></td>
                <td><span class="mos-status mos-status--<?php echo esc_attr( $r->status === 'reviewed' ? 'active' : ( $r->status === 'flagged' ? 'suspended' : 'submitted' ) ); ?>"><?php echo esc_html( ucfirst( $r->status ) ); ?></span></td>
                <td><a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-submissions&id=' . $r->id ) ); ?>">Review →</a></td>
              </tr>
            <?php endforeach; else : ?>
              <tr><td colspan="7" class="mos-muted">No submissions yet.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php
    }

    /**
     * Aggregate stats across all submissions of one type for a period.
     * Used for sector-level dashboards / regulator exports.
     */
    public static function aggregate( $type, $period = '' ) {
        global $wpdb;
        $where = $wpdb->prepare( "submission_type=%s", $type );
        if ( $period ) $where .= $wpdb->prepare( " AND period=%s", $period );
        $rows = $wpdb->get_results( "SELECT payload FROM {$wpdb->prefix}mos_submissions WHERE $where" );
        $totals = array();
        $counts = array();
        foreach ( $rows as $r ) {
            $p = json_decode( $r->payload, true );
            if ( ! is_array( $p ) ) continue;
            foreach ( $p as $k => $v ) {
                if ( is_numeric( $v ) ) {
                    $totals[ $k ] = ( $totals[ $k ] ?? 0 ) + (float) $v;
                    $counts[ $k ] = ( $counts[ $k ] ?? 0 ) + 1;
                }
            }
        }
        $averages = array();
        foreach ( $totals as $k => $sum ) {
            $averages[ $k ] = $counts[ $k ] ? round( $sum / $counts[ $k ], 2 ) : 0;
        }
        return array(
            'submission_count' => count( $rows ),
            'totals'           => $totals,
            'averages'         => $averages,
        );
    }
}
