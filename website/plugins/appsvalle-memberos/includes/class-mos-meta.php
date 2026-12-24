<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Institution meta fields.
 *
 * Adds the meta box on the Member Institution edit screen for the
 * structured fields: legal form, registration number, tier, status,
 * HQ region, contact details, etc.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Meta {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
        add_action( 'save_post_mos_institution', array( $this, 'save_meta' ), 10, 2 );
        add_filter( 'manage_mos_institution_posts_columns',         array( $this, 'admin_columns' ) );
        add_action( 'manage_mos_institution_posts_custom_column',   array( $this, 'render_column' ), 10, 2 );
        add_action( 'admin_post_mos_create_lead',                   array( $this, 'handle_create_lead' ) );
        add_action( 'admin_notices',                                array( $this, 'lead_creation_notice' ) );
    }

    public function lead_creation_notice() {
        if ( empty( $_GET['mos_lead'] ) ) return;
        $status = sanitize_key( $_GET['mos_lead'] );
        $messages = array(
            'ok'      => array( 'success', __( '✓ Lead account created. Welcome email with password-set link has been sent.', MEMBEROS_TEXTDOMAIN ) ),
            'exists'  => array( 'warning', __( 'A user with that email already exists. Link them manually via the user\'s profile if appropriate.', MEMBEROS_TEXTDOMAIN ) ),
            'noemail' => array( 'error',   __( 'No CEO email is on file. Please add one in the institution profile and save before sending an invite.', MEMBEROS_TEXTDOMAIN ) ),
            'fail'    => array( 'error',   __( 'Could not create the user account. Check the email address and try again.', MEMBEROS_TEXTDOMAIN ) ),
        );
        if ( isset( $messages[ $status ] ) ) {
            list( $type, $msg ) = $messages[ $status ];
            echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        }
    }

    /**
     * Create a WordPress user from the CEO email on file, bind them to the
     * institution as the Institution Lead, and email a password-reset link.
     */
    public function handle_create_lead() {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        }
        $institution_id = isset( $_GET['institution_id'] ) ? (int) $_GET['institution_id'] : 0;
        if ( ! $institution_id ) wp_die( esc_html__( 'Missing institution.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_create_lead_' . $institution_id );

        $inst = get_post( $institution_id );
        if ( ! $inst || $inst->post_type !== 'mos_institution' ) {
            wp_die( esc_html__( 'Institution not found.', MEMBEROS_TEXTDOMAIN ) );
        }

        $email = sanitize_email( get_post_meta( $institution_id, '_mos_ceo_email', true ) );
        if ( ! $email || ! is_email( $email ) ) {
            wp_safe_redirect( add_query_arg( 'mos_lead', 'noemail', get_edit_post_link( $institution_id, 'url' ) ) );
            exit;
        }

        if ( email_exists( $email ) ) {
            wp_safe_redirect( add_query_arg( 'mos_lead', 'exists', get_edit_post_link( $institution_id, 'url' ) ) );
            exit;
        }

        $ceo_name = get_post_meta( $institution_id, '_mos_ceo_name', true ) ?: $inst->post_title;
        $username = $this->generate_unique_username( $email, $ceo_name );

        $user_id = wp_insert_user( array(
            'user_login'    => $username,
            'user_email'    => $email,
            'user_pass'     => wp_generate_password( 24 ),
            'display_name'  => $ceo_name,
            'first_name'    => $ceo_name,
            'role'          => 'mos_institution_lead',
        ) );
        if ( is_wp_error( $user_id ) ) {
            wp_safe_redirect( add_query_arg( 'mos_lead', 'fail', get_edit_post_link( $institution_id, 'url' ) ) );
            exit;
        }

        MOS_Helpers::bind_user_to_institution( $user_id, $institution_id, 'lead' );
        MOS_Audit::log( 'lead_account_created', $institution_id, array( 'user_id' => $user_id, 'email' => $email ) );

        // Send password-set email via WP's built-in flow
        $this->send_welcome_email( $user_id, $institution_id );

        wp_safe_redirect( add_query_arg( 'mos_lead', 'ok', get_edit_post_link( $institution_id, 'url' ) ) );
        exit;
    }

    private function generate_unique_username( $email, $name ) {
        $base = sanitize_user( current( explode( '@', $email ) ), true );
        if ( ! $base ) $base = sanitize_user( strtolower( str_replace( ' ', '', $name ) ), true ) ?: 'lead';
        $candidate = $base;
        $i = 1;
        while ( username_exists( $candidate ) ) {
            $candidate = $base . $i++;
            if ( $i > 50 ) { $candidate = $base . wp_generate_password( 4, false, false ); break; }
        }
        return $candidate;
    }

    private function send_welcome_email( $user_id, $institution_id ) {
        $user = get_userdata( $user_id );
        if ( ! $user ) return;

        // Generate the password-set link the same way WP does
        $key = get_password_reset_key( $user );
        if ( is_wp_error( $key ) ) return;

        $reset_link = network_site_url(
            'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $user->user_login ),
            'login'
        );

        $org = MOS_Helpers::setting( 'org_name' );
        $inst = get_post( $institution_id );
        $dashboard_url = MOS_Pages::url( 'dashboard' );

        $body  = '<p>Hujambo ' . esc_html( $user->display_name ) . ',</p>';
        $body .= '<p>' . sprintf(
            esc_html__( 'You have been registered as the Institution Lead for %1$s on the %2$s member portal.', MEMBEROS_TEXTDOMAIN ),
            '<strong>' . esc_html( $inst->post_title ) . '</strong>',
            '<strong>' . esc_html( $org ) . '</strong>'
        ) . '</p>';
        $body .= '<p>' . esc_html__( 'To set your password and access your member dashboard, click the link below:', MEMBEROS_TEXTDOMAIN ) . '</p>';
        $body .= '<p><a href="' . esc_url( $reset_link ) . '" style="display:inline-block;padding:12px 28px;background:#0a3d55;color:#fff;text-decoration:none;border-radius:3px;font-weight:700;">'
            . esc_html__( 'Set my password →', MEMBEROS_TEXTDOMAIN ) . '</a></p>';
        $body .= '<p>' . esc_html__( 'Your username:', MEMBEROS_TEXTDOMAIN ) . ' <code>' . esc_html( $user->user_login ) . '</code></p>';
        $body .= '<p>' . esc_html__( 'Once signed in, you can edit your institution profile, download member-only resources, submit quarterly reports, register for events, and (during AGM windows) cast your institution\'s vote.', MEMBEROS_TEXTDOMAIN ) . '</p>';
        $body .= '<p>' . esc_html__( 'Asante,', MEMBEROS_TEXTDOMAIN ) . '<br>' . esc_html( $org ) . ' ' . esc_html__( 'Secretariat', MEMBEROS_TEXTDOMAIN ) . '</p>';

        MOS_Emails::send( $user->user_email, sprintf( __( 'Welcome to %s — set your password', MEMBEROS_TEXTDOMAIN ), $org ), $body );
    }

    /**
     * Returns the schema of structured fields. Single source of truth.
     */
    public static function fields() {
        return array(
            'source_register' => array(
                'label' => 'Source register and publication',
                'fields' => array(
                    'source_id' => array( 'label' => 'Stable source ID (keep unchanged)', 'type' => 'text' ),
                    'source_period' => array( 'label' => 'Reporting month (YYYY-MM)', 'type' => 'text' ),
                    'regulatory_category' => array( 'label' => 'Source regulatory category (separate from membership class)', 'type' => 'text' ),
                    'source_rows' => array( 'label' => 'Source table rows', 'type' => 'text' ),
                    'source_notes' => array( 'label' => 'Internal source notes / unresolved conflicts', 'type' => 'textarea' ),
                    'public_contacts' => array( 'label' => 'Authorized public contact block', 'type' => 'textarea' ),
                    'contacts_authorized' => array( 'label' => 'Contact publication authorization', 'type' => 'checkbox', 'cb_label' => 'TAMFI has authorized publication of this contact block' ),
                ),
            ),
            'profile' => array(
                'label'  => __( 'Profile', MEMBEROS_TEXTDOMAIN ),
                'fields' => array(
                    'legal_name'        => array( 'label' => 'Legal name',        'type' => 'text' ),
                    'trading_name'      => array( 'label' => 'Trading / public name', 'type' => 'text' ),
                    'registration_no'   => array( 'label' => 'Registration number',  'type' => 'text' ),
                    'tax_id'            => array( 'label' => 'TIN / Tax ID',         'type' => 'text' ),
                    'year_established'  => array( 'label' => 'Year established',     'type' => 'number' ),
                    'legal_form'        => array( 'label' => 'Legal form',           'type' => 'select', 'options' => 'legal_forms' ),
                    'website'           => array( 'label' => 'Website',              'type' => 'url' ),
                    'about'             => array( 'label' => 'Short description (for directory card)', 'type' => 'textarea' ),
                ),
            ),
            'membership' => array(
                'label'  => __( 'Membership', MEMBEROS_TEXTDOMAIN ),
                'fields' => array(
                    'tier'              => array( 'label' => 'Tier',              'type' => 'select', 'options' => 'tiers' ),
                    'status'            => array( 'label' => 'Status',            'type' => 'select', 'options' => 'statuses' ),
                    'member_since'      => array( 'label' => 'Member since',      'type' => 'date' ),
                    'fee_amount'        => array( 'label' => 'Annual fee (auto from tier — override)', 'type' => 'number' ),
                    'fees_paid_until'   => array( 'label' => 'Fees paid until',   'type' => 'date' ),
                    'code_signed_at'    => array( 'label' => 'Code of Conduct signed at', 'type' => 'date' ),
                    'public_listing'    => array( 'label' => 'Public directory listing', 'type' => 'checkbox', 'cb_label' => 'Show this institution in the public directory' ),
                ),
            ),
            'hq' => array(
                'label'  => __( 'Headquarters', MEMBEROS_TEXTDOMAIN ),
                'fields' => array(
                    'hq_region'         => array( 'label' => 'HQ region',         'type' => 'select', 'options' => 'regions' ),
                    'hq_district'       => array( 'label' => 'HQ district',       'type' => 'text' ),
                    'hq_street'         => array( 'label' => 'HQ street / area',  'type' => 'text' ),
                    'hq_postal'         => array( 'label' => 'Postal address',    'type' => 'text' ),
                    'branches_count'    => array( 'label' => 'Branches (count)',  'type' => 'number' ),
                    'staff_count'       => array( 'label' => 'Staff (count)',     'type' => 'number' ),
                ),
            ),
            'contact' => array(
                'label'  => __( 'Primary contact', MEMBEROS_TEXTDOMAIN ),
                'fields' => array(
                    'ceo_name'          => array( 'label' => 'CEO / MD name',     'type' => 'text' ),
                    'ceo_title'         => array( 'label' => 'CEO / MD title',    'type' => 'text' ),
                    'ceo_email'         => array( 'label' => 'CEO / MD email',    'type' => 'email' ),
                    'ceo_phone'         => array( 'label' => 'CEO / MD phone',    'type' => 'text' ),
                    'compliance_name'   => array( 'label' => 'Compliance Officer name',  'type' => 'text' ),
                    'compliance_email'  => array( 'label' => 'Compliance Officer email', 'type' => 'email' ),
                    'main_email'        => array( 'label' => 'Main institutional email', 'type' => 'email' ),
                    'main_phone'        => array( 'label' => 'Main institutional phone', 'type' => 'text' ),
                ),
            ),
            'verified_balance' => array(
                'label' => 'Verified membership balance (staff only)',
                'fields' => array(
                    'balance_due' => array( 'label' => 'Verified amount owed (leave blank if unknown)', 'type' => 'number' ),
                    'balance_as_of' => array( 'label' => 'Balance verified as of', 'type' => 'date' ),
                    'balance_source' => array( 'label' => 'Approved billing record reference', 'type' => 'text' ),
                ),
            ),
            'sector' => array(
                'label'  => __( 'Sector activity', MEMBEROS_TEXTDOMAIN ),
                'fields' => array(
                    'clients_active'    => array( 'label' => 'Active clients (approx.)',  'type' => 'number' ),
                    'loan_book_tzs'     => array( 'label' => 'Loan book (TZS millions)',  'type' => 'number' ),
                    'women_borrowers_pct' => array( 'label' => 'Women borrowers (%)',     'type' => 'number' ),
                    'rural_pct'         => array( 'label' => 'Rural clients (%)',         'type' => 'number' ),
                    'regulator'         => array( 'label' => 'Primary regulator',         'type' => 'text', 'placeholder' => 'BoT / TIRA / TCDC' ),
                    'licence_no'        => array( 'label' => 'Licence number (if regulated)', 'type' => 'text' ),
                ),
            ),
        );
    }

    public function register_meta_boxes() {
        add_meta_box(
            'mos_institution_meta',
            __( 'Institution Details', MEMBEROS_TEXTDOMAIN ),
            array( $this, 'render_meta_box' ),
            'mos_institution',
            'normal',
            'high'
        );
        add_meta_box(
            'mos_institution_account',
            __( 'Linked User Account', MEMBEROS_TEXTDOMAIN ),
            array( $this, 'render_account_box' ),
            'mos_institution',
            'side',
            'default'
        );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'mos_meta_save_' . $post->ID, 'mos_meta_nonce' );
        $groups = self::fields();
        echo '<div class="mos-meta-wrap">';
        foreach ( $groups as $gkey => $group ) {
            echo '<div class="mos-meta-group">';
            echo '<h3 class="mos-meta-group__title">' . esc_html( $group['label'] ) . '</h3>';
            echo '<table class="form-table mos-meta-table"><tbody>';
            foreach ( $group['fields'] as $fkey => $field ) {
                $name  = "_mos_$fkey";
                $value = get_post_meta( $post->ID, $name, true );
                echo '<tr>';
                echo '<th scope="row"><label for="' . esc_attr( $name ) . '">' . esc_html( $field['label'] ) . '</label></th>';
                echo '<td>';
                $this->render_input( $name, $value, $field );
                echo '</td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '</div>';
        ?>
        <style>
        .mos-meta-wrap{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;}
        .mos-meta-group{border:1px solid #e0e0e0;background:#fff;padding:1rem 1.25rem;border-radius:4px;}
        .mos-meta-group__title{margin:0 0 .75rem;font-size:.85rem;letter-spacing:.08em;text-transform:uppercase;color:#8a6d10;border-bottom:1px solid #f0e8d0;padding-bottom:.5rem;}
        .mos-meta-table th{width:42%;padding:6px 8px 6px 0;font-weight:500;}
        .mos-meta-table td{padding:6px 0;}
        .mos-meta-table input[type=text],.mos-meta-table input[type=email],.mos-meta-table input[type=url],.mos-meta-table input[type=number],.mos-meta-table input[type=date],.mos-meta-table select,.mos-meta-table textarea{width:100%;}
        @media (max-width:1100px){.mos-meta-wrap{grid-template-columns:1fr;}}
        </style>
        <?php
    }

    public function render_account_box( $post ) {
        $users = get_users( array(
            'meta_key'   => 'mos_institution_id',
            'meta_value' => $post->ID,
            'number'     => 50,
        ) );
        echo '<p><strong>' . esc_html__( 'Users linked to this institution:', MEMBEROS_TEXTDOMAIN ) . '</strong></p>';
        if ( $users ) {
            echo '<ul style="margin:0;padding-left:1.2em;">';
            foreach ( $users as $u ) {
                $role_meta = get_user_meta( $u->ID, 'mos_institution_role', true );
                $url = get_edit_user_link( $u->ID );
                echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $u->display_name ) . '</a> · <code>' . esc_html( $role_meta ?: '—' ) . '</code></li>';
            }
            echo '</ul>';
        } else {
            echo '<p style="color:#777;">' . esc_html__( 'No users linked yet.', MEMBEROS_TEXTDOMAIN ) . '</p>';
        }

        // Create Lead Account button
        $ceo_email = get_post_meta( $post->ID, '_mos_ceo_email', true );
        $ceo_name  = get_post_meta( $post->ID, '_mos_ceo_name',  true );
        echo '<hr>';
        echo '<p><strong>' . esc_html__( 'Onboard the Institution Lead', MEMBEROS_TEXTDOMAIN ) . '</strong></p>';
        if ( $ceo_email ) {
            $existing_user = get_user_by( 'email', $ceo_email );
            if ( $existing_user ) {
                $linked_inst = (int) get_user_meta( $existing_user->ID, 'mos_institution_id', true );
                if ( $linked_inst === (int) $post->ID ) {
                    echo '<p style="color:#1f7a3a;">✓ ' . esc_html__( 'CEO already has an account linked to this institution.', MEMBEROS_TEXTDOMAIN ) . '</p>';
                } else {
                    echo '<p style="color:#c97a1a;">⚠ ' . esc_html__( 'A user with that email already exists but is linked elsewhere. Manual review required.', MEMBEROS_TEXTDOMAIN ) . '</p>';
                }
            } else {
                $action_url = wp_nonce_url(
                    admin_url( 'admin-post.php?action=mos_create_lead&institution_id=' . $post->ID ),
                    'mos_create_lead_' . $post->ID
                );
                echo '<p>' . esc_html__( 'CEO email on file:', MEMBEROS_TEXTDOMAIN ) . ' <code>' . esc_html( $ceo_email ) . '</code>';
                if ( $ceo_name ) echo ' (' . esc_html( $ceo_name ) . ')';
                echo '</p>';
                echo '<p><a href="' . esc_url( $action_url ) . '" class="button button-primary" onclick="return confirm(\'' .
                     esc_attr__( 'Create an Institution Lead account, link it, and email a password-set link?', MEMBEROS_TEXTDOMAIN ) .
                     '\');">✉ ' . esc_html__( 'Create Lead account + send invite', MEMBEROS_TEXTDOMAIN ) . '</a></p>';
                echo '<p class="description">' . esc_html__( 'Generates a WordPress user with the Institution Lead role, binds them to this institution, and emails a password-reset link from your Secretariat address.', MEMBEROS_TEXTDOMAIN ) . '</p>';
            }
        } else {
            echo '<p style="color:#777;">' . esc_html__( 'Fill in the CEO email above and save, then return to this box to send the invite.', MEMBEROS_TEXTDOMAIN ) . '</p>';
        }
    }

    /**
     * Render a single field input.
     */
    private function render_input( $name, $value, $field ) {
        $type = isset( $field['type'] ) ? $field['type'] : 'text';
        $placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';

        switch ( $type ) {
            case 'select':
                $options = $this->resolve_options( $field['options'] );
                echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
                echo '<option value="">' . esc_html__( '— Select —', MEMBEROS_TEXTDOMAIN ) . '</option>';
                foreach ( $options as $k => $label ) {
                    printf( '<option value="%s"%s>%s</option>',
                        esc_attr( $k ),
                        selected( $value, $k, false ),
                        esc_html( $label )
                    );
                }
                echo '</select>';
                break;
            case 'textarea':
                echo '<textarea id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" rows="3">' . esc_textarea( $value ) . '</textarea>';
                break;
            case 'checkbox':
                $cb_label = isset( $field['cb_label'] ) ? $field['cb_label'] : '';
                echo '<label><input type="checkbox" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $value, 1, false ) . '> ' . esc_html( $cb_label ) . '</label>';
                break;
            case 'number':
                echo '<input type="number" step="any" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
                break;
            case 'email':
                echo '<input type="email" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
                break;
            case 'url':
                echo '<input type="url" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="https://">';
                break;
            case 'date':
                echo '<input type="date" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
                break;
            default:
                echo '<input type="text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
        }
    }

    private function resolve_options( $key ) {
        switch ( $key ) {
            case 'legal_forms': return MOS_Helpers::legal_forms();
            case 'regions':
                $r = MOS_Helpers::regions();
                return array_combine( $r, $r );
            case 'tiers':
                $tiers = MOS_Helpers::tiers();
                $out = array();
                foreach ( $tiers as $k => $t ) { $out[ $k ] = $t['label']; }
                return $out;
            case 'statuses': return MOS_Helpers::statuses();
        }
        return array();
    }

    /**
     * Save meta on post save.
     */
    public function save_meta( $post_id, $post ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
        if ( ! isset( $_POST['mos_meta_nonce'] ) ) { return; }
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mos_meta_nonce'] ) ), 'mos_meta_save_' . $post_id ) ) { return; }
        if ( ! current_user_can( 'mos_manage_institutions' ) && ! current_user_can( 'edit_post', $post_id ) ) { return; }

        $groups = self::fields();
        foreach ( $groups as $gkey => $group ) {
            foreach ( $group['fields'] as $fkey => $field ) {
                $name = "_mos_$fkey";
                if ( $field['type'] === 'checkbox' ) {
                    update_post_meta( $post_id, $name, isset( $_POST[ $name ] ) ? 1 : 0 );
                    continue;
                }
                if ( ! isset( $_POST[ $name ] ) ) { continue; }
                $raw = wp_unslash( $_POST[ $name ] );
                switch ( $field['type'] ) {
                    case 'textarea': $val = sanitize_textarea_field( $raw ); break;
                    case 'email':    $val = sanitize_email( $raw ); break;
                    case 'url':      $val = esc_url_raw( $raw ); break;
                    case 'number':   $val = is_numeric( $raw ) ? $raw + 0 : ''; break;
                    case 'select':
                        $options = $this->resolve_options( $field['options'] );
                        $candidate = sanitize_text_field( $raw );
                        $val = array_key_exists( $candidate, $options ) ? $candidate : '';
                        break;
                    default:         $val = sanitize_text_field( $raw );
                }
                update_post_meta( $post_id, $name, $val );
            }
        }

        // Auto-fill fee_amount from tier if blank
        $tier = get_post_meta( $post_id, '_mos_tier', true );
        $fee_amount = get_post_meta( $post_id, '_mos_fee_amount', true );
        if ( ! $fee_amount && $tier ) {
            $t = MOS_Helpers::tier( $tier );
            if ( $t && isset( $t['fee'] ) ) {
                update_post_meta( $post_id, '_mos_fee_amount', $t['fee'] );
            }
        }

        // Audit log entry
        MOS_Audit::log( 'institution_saved', $post_id );
    }

    public function admin_columns( $cols ) {
        $new = array();
        foreach ( $cols as $k => $v ) {
            $new[ $k ] = $v;
            if ( $k === 'title' ) {
                $new['mos_tier']    = __( 'Tier', MEMBEROS_TEXTDOMAIN );
                $new['mos_status']  = __( 'Status', MEMBEROS_TEXTDOMAIN );
                $new['mos_region']  = __( 'HQ Region', MEMBEROS_TEXTDOMAIN );
            }
        }
        return $new;
    }

    public function render_column( $column, $post_id ) {
        switch ( $column ) {
            case 'mos_tier':
                $t = get_post_meta( $post_id, '_mos_tier', true );
                echo $t ? MOS_Helpers::tier_badge( $t ) : '—';
                break;
            case 'mos_status':
                $s = get_post_meta( $post_id, '_mos_status', true );
                $st = MOS_Helpers::statuses();
                echo $s && isset( $st[ $s ] ) ? '<span class="mos-status mos-status--' . esc_attr( $s ) . '">' . esc_html( $st[ $s ] ) . '</span>' : '—';
                break;
            case 'mos_region':
                echo esc_html( get_post_meta( $post_id, '_mos_hq_region', true ) ?: '—' );
                break;
        }
    }
}
