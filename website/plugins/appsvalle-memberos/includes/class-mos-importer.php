<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * CSV Bulk Importer.
 *
 * Bulk-onboard member institutions from a CSV file via the
 * Secretariat admin console. Critical for TAMFI go-live since they
 * have 160+ existing members to migrate from spreadsheets.
 *
 * Admin page: MemberOS → Import
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Importer {

    /** Recognised CSV column headers → meta key (without _mos_ prefix). */
    public static function column_map() {
        return array(
            'legal_name'        => 'legal_name',
            'source_id' => 'source_id',
            'source_period' => 'source_period',
            'regulatory_category' => 'regulatory_category',
            'source_rows' => 'source_rows',
            'source_notes' => 'source_notes',
            'public_contacts' => 'public_contacts',
            'contacts_authorized' => 'contacts_authorized',

            'name'              => 'legal_name',
            'trading_name'      => 'trading_name',
            'trading'           => 'trading_name',
            'registration_no'   => 'registration_no',
            'registration_number' => 'registration_no',
            'tin'               => 'tax_id',
            'tax_id'            => 'tax_id',
            'year_established'  => 'year_established',
            'established'       => 'year_established',
            'legal_form'        => 'legal_form',
            'website'           => 'website',
            'about'             => 'about',
            'description'       => 'about',
            'tier'              => 'tier',
            'status'            => 'status',
            'member_since'      => 'member_since',
            'hq_region'         => 'hq_region',
            'region'            => 'hq_region',
            'hq_district'       => 'hq_district',
            'district'          => 'hq_district',
            'hq_street'         => 'hq_street',
            'address'           => 'hq_street',
            'hq_postal'         => 'hq_postal',
            'ceo_name'          => 'ceo_name',
            'ceo'               => 'ceo_name',
            'ceo_title'         => 'ceo_title',
            'ceo_email'         => 'ceo_email',
            'ceo_phone'         => 'ceo_phone',
            'compliance_name'   => 'compliance_name',
            'compliance_email'  => 'compliance_email',
            'main_email'        => 'main_email',
            'email'             => 'main_email',
            'main_phone'        => 'main_phone',
            'phone'             => 'main_phone',
            'branches_count'    => 'branches_count',
            'branches'          => 'branches_count',
            'staff_count'       => 'staff_count',
            'staff'             => 'staff_count',
            'clients_active'    => 'clients_active',
            'clients'           => 'clients_active',
            'regulator'         => 'regulator',
            'licence_no'        => 'licence_no',
            'license_no'        => 'licence_no',
            'public_listing'    => 'public_listing',
            'products'          => '__products__',  // taxonomy
            'regions_served'    => '__regions__',   // taxonomy
            'institution_type'  => '__type__',      // taxonomy
            'type'              => '__type__',
        );
    }

    /**
     * Render the import admin page.
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) wp_die();
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'Bulk Import Members', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <p class="mos-muted"><?php esc_html_e( 'Upload a CSV file to bulk-create or update member institutions. Institutions are matched by stable source ID, registration number or exact legal name. Ambiguous matches and unrelated pending applications are skipped. Blank fields preserve existing values.', MEMBEROS_TEXTDOMAIN ); ?></p>

          <?php $this->maybe_show_result(); ?>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Step 1 · Download template', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <p><?php esc_html_e( 'Use this CSV template to format your member list correctly:', MEMBEROS_TEXTDOMAIN ); ?></p>
            <p><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mos_download_template' ), 'mos_template' ) ); ?>" class="button button-primary">⬇ <?php esc_html_e( 'Download CSV template', MEMBEROS_TEXTDOMAIN ); ?></a></p>
            <p class="description"><?php esc_html_e( 'Required column: legal_name. All other columns are optional. tier values: general, associate, honoraria. status values: active, submitted, review, approved, suspended.', MEMBEROS_TEXTDOMAIN ); ?></p>
          </div>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Step 2 · Upload CSV', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
              <input type="hidden" name="action" value="mos_run_import">
              <?php wp_nonce_field( 'mos_run_import', 'mos_import_nonce' ); ?>
              <table class="form-table"><tbody>
                <tr><th><label for="mos_csv"><?php esc_html_e( 'CSV file', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                  <td><input type="file" name="mos_csv" id="mos_csv" accept=".csv,text/csv" required></td></tr>
                <tr><th><?php esc_html_e( 'Default tier', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td>
                    <select name="default_tier">
                      <option value=""><?php esc_html_e( '— Leave blank —', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <?php foreach ( MOS_Helpers::tiers() as $k => $t ) : ?>
                        <option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t['label'] ); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Applied to rows where the "tier" column is empty.', MEMBEROS_TEXTDOMAIN ); ?></p>
                  </td></tr>
                <tr><th><?php esc_html_e( 'Default status', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td>
                    <select name="default_status">
                      <?php foreach ( MOS_Helpers::statuses() as $k => $label ) : ?>
                        <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, 'review' ); ?>><?php echo esc_html( $label ); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Applied to rows where the "status" column is empty.', MEMBEROS_TEXTDOMAIN ); ?></p>
                  </td></tr>
                <tr><th><?php esc_html_e( 'Publish to public directory?', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><label><input type="checkbox" name="publish_listings" value="1"> <?php esc_html_e( 'Set "Public listing" ON by default (rows can override with public_listing=0)', MEMBEROS_TEXTDOMAIN ); ?></label></td></tr>
                <tr><th><?php esc_html_e( 'Mode', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td>
                    <label><input type="radio" name="mode" value="dry_run" checked> <?php esc_html_e( 'Dry run (preview only — no database changes)', MEMBEROS_TEXTDOMAIN ); ?></label><br>
                    <label><input type="radio" name="mode" value="commit"> <?php esc_html_e( 'Commit (create / update institutions)', MEMBEROS_TEXTDOMAIN ); ?></label>
                  </td></tr>
              </tbody></table>
              <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Run import →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
            </form>
          </div>
        </div>
        <?php
    }

    private function maybe_show_result() {
        $result = get_transient( 'memberos_import_result_' . get_current_user_id() );
        if ( ! $result ) return;
        delete_transient( 'memberos_import_result_' . get_current_user_id() );

        $color = $result['mode'] === 'commit' ? 'mos-notice--ok' : 'mos-notice--gold';
        ?>
        <div class="notice notice-info">
          <p>
            <strong><?php
              echo $result['mode'] === 'commit'
                ? esc_html__( '✓ Import committed.', MEMBEROS_TEXTDOMAIN )
                : esc_html__( 'Dry run complete (nothing saved).', MEMBEROS_TEXTDOMAIN );
            ?></strong>
          </p>
          <ul style="margin-left:1.2em;">
            <li><?php printf( esc_html__( 'Rows processed: %d', MEMBEROS_TEXTDOMAIN ), (int) $result['total'] ); ?></li>
            <li><?php printf( esc_html__( 'New institutions: %d', MEMBEROS_TEXTDOMAIN ), (int) $result['created'] ); ?></li>
            <li><?php printf( esc_html__( 'Updated existing: %d', MEMBEROS_TEXTDOMAIN ), (int) $result['updated'] ); ?></li>
            <li><?php printf( esc_html__( 'Skipped: %d', MEMBEROS_TEXTDOMAIN ), (int) $result['skipped'] ); ?></li>
          </ul>
          <?php if ( ! empty( $result['errors'] ) ) : ?>
            <p><strong><?php esc_html_e( 'Errors / warnings:', MEMBEROS_TEXTDOMAIN ); ?></strong></p>
            <ul style="margin-left:1.2em;color:#7a2418;">
              <?php foreach ( array_slice( $result['errors'], 0, 25 ) as $e ) : ?>
                <li><?php echo esc_html( $e ); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Handle CSV upload + import.
     */
    public function handle_import() {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_run_import', 'mos_import_nonce' );

        if ( empty( $_FILES['mos_csv']['tmp_name'] ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=memberos-import' ) ); exit;
        }
        $path = $_FILES['mos_csv']['tmp_name'];
        if ( ! is_uploaded_file( $path ) ) wp_die( esc_html__( 'Bad upload.', MEMBEROS_TEXTDOMAIN ) );

        // File size limit (5 MB) — guards against DoS via huge uploads
        $size = isset( $_FILES['mos_csv']['size'] ) ? (int) $_FILES['mos_csv']['size'] : 0;
        if ( $size > 5 * MB_IN_BYTES ) {
            set_transient( 'memberos_import_result_' . get_current_user_id(), array(
                'mode' => 'error', 'total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0,
                'errors' => array( __( 'CSV exceeds 5 MB. Split into smaller batches.', MEMBEROS_TEXTDOMAIN ) ),
            ), 5 * MINUTE_IN_SECONDS );
            wp_safe_redirect( admin_url( 'admin.php?page=memberos-import' ) ); exit;
        }

        // Extension check
        $name = isset( $_FILES['mos_csv']['name'] ) ? strtolower( $_FILES['mos_csv']['name'] ) : '';
        if ( ! preg_match( '/\.csv$/i', $name ) ) {
            set_transient( 'memberos_import_result_' . get_current_user_id(), array(
                'mode' => 'error', 'total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0,
                'errors' => array( __( 'Only .csv files are accepted.', MEMBEROS_TEXTDOMAIN ) ),
            ), 5 * MINUTE_IN_SECONDS );
            wp_safe_redirect( admin_url( 'admin.php?page=memberos-import' ) ); exit;
        }

        $mode             = isset( $_POST['mode'] ) ? sanitize_key( $_POST['mode'] ) : 'dry_run';
        $default_tier     = isset( $_POST['default_tier'] ) ? sanitize_key( $_POST['default_tier'] ) : '';
        $default_status   = isset( $_POST['default_status'] ) ? sanitize_key( $_POST['default_status'] ) : 'review';
        $publish_listings = ! empty( $_POST['publish_listings'] );

        $result = $this->parse_and_import( $path, array(
            'mode'             => $mode,
            'default_tier'     => $default_tier,
            'default_status'   => $default_status,
            'publish_listings' => $publish_listings,
        ) );

        set_transient( 'memberos_import_result_' . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS );
        if ( $mode === 'commit' ) { MOS_Audit::log( 'csv_import', null, array( 'mode' => $mode, 'created' => $result['created'], 'updated' => $result['updated'] ) ); }

        wp_safe_redirect( admin_url( 'admin.php?page=memberos-import' ) );
        exit;
    }

    /**
     * Parse CSV and create/update institutions.
     */
    public function parse_and_import( $file_path, $opts ) {
        $opts = array_merge( array( 'mode' => 'dry_run', 'default_tier' => '', 'default_status' => 'review', 'publish_listings' => false ), $opts );
        $opts['mode'] = $opts['mode'] === 'commit' ? 'commit' : 'dry_run';
        $result = array(
            'mode'    => $opts['mode'],
            'total'   => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors'  => array(),
        );

        $fh = fopen( $file_path, 'r' );
        if ( ! $fh ) { $result['errors'][] = 'Could not open file'; return $result; }

        // Read header
        $headers = fgetcsv( $fh );
        if ( ! $headers ) { fclose( $fh ); $result['errors'][] = 'Empty file'; return $result; }
        $headers = array_map( function( $h ) {
            return strtolower( trim( str_replace( array( ' ', '-' ), '_', preg_replace( '/^\xEF\xBB\xBF/', '', $h ) ) ) );
        }, $headers );

        $map = self::column_map();

        // Find column indexes
        $col_index = array();
        foreach ( $headers as $i => $h ) {
            if ( isset( $map[ $h ] ) ) { $col_index[ $map[ $h ] ][] = $i; }
        }
        if ( empty( $col_index['legal_name'] ) ) {
            fclose( $fh );
            $result['errors'][] = 'CSV must have a "legal_name" or "name" column';
            return $result;
        }

        $seen_names = array();
        $seen_ids = array(); $seen_registrations = array();
        $row_num = 1;
        while ( ( $row = fgetcsv( $fh ) ) !== false ) {
            $row_num++;
            if ( count( array_filter( $row, 'strlen' ) ) === 0 ) continue;

            $get = function( $key ) use ( $col_index, $row ) {
                if ( empty( $col_index[ $key ] ) ) return '';
                $i = $col_index[ $key ][0];
                return isset( $row[ $i ] ) ? trim( $row[ $i ] ) : '';
            };

            $legal_name = $get( 'legal_name' );
            if ( ! $legal_name ) {
                $result['skipped']++;
                $result['errors'][] = "Row $row_num: missing legal_name";
                continue;
            }
            $result['total']++;

            // Try match by registration number first, then by legal name
            $source_id = $get( 'source_id' );
            $name_key = strtolower( preg_replace( '/[^a-z0-9]/i', '', $legal_name ) );
            $reg_key = strtolower( trim( $get( 'registration_no' ) ) );
            if ( isset( $seen_names[$name_key] ) || ( $source_id && isset( $seen_ids[$source_id] ) ) || ( $reg_key && isset( $seen_registrations[$reg_key] ) ) ) {
                $result['skipped']++; $result['errors'][] = "Row $row_num: duplicate name or source ID in file"; continue;
            }
            $seen_names[$name_key] = true; if ( $reg_key ) $seen_registrations[$reg_key] = true;
            if ( $source_id ) $seen_ids[$source_id] = true;
            $existing_id = $this->find_existing( $get( 'registration_no' ), $legal_name, $source_id );
            if ( $existing_id < 0 ) {
                $result['skipped']++; $result['errors'][] = "Row $row_num: conflicting institution matches"; continue;
            }
            if ( $existing_id && get_post_status( $existing_id ) !== 'publish' &&
                 ( ! $source_id || get_post_meta( $existing_id, '_mos_source_id', true ) !== $source_id ) ) {
                $result['skipped']++; $result['errors'][] = "Row $row_num: existing application left untouched"; continue;
            }
            $incoming_date = $get( 'member_since' );
            if ( $incoming_date && ! $this->normalise_date( $incoming_date ) ) {
                $result['skipped']++; $result['errors'][] = "Row $row_num: invalid admission date; use YYYY-MM-DD"; continue;
            }
            $incoming_status = $get( 'status' );
            $effective_status = $incoming_status ?: ( $existing_id ? get_post_meta( $existing_id, '_mos_status', true ) : $opts['default_status'] );
            $effective_status = $effective_status ?: 'review';
            $effective_tier = $get( 'tier' ) ?: ( $existing_id ? get_post_meta( $existing_id, '_mos_tier', true ) : $opts['default_tier'] );
            if ( ! isset( MOS_Helpers::statuses()[$effective_status] ) || ( $effective_tier && ! isset( MOS_Helpers::tiers()[$effective_tier] ) ) ) {
                $result['skipped']++; $result['errors'][] = "Row $row_num: invalid membership status or class"; continue;
            }

            $meta = array(
                'legal_name'        => $legal_name,
                'trading_name'      => $get( 'trading_name' ),
                'registration_no'   => $get( 'registration_no' ),
                'tax_id'            => $get( 'tax_id' ),
                'year_established'  => $get( 'year_established' ),
                'legal_form'        => $get( 'legal_form' ),
                'website'           => $get( 'website' ),
                'about'             => $get( 'about' ),
                'tier'              => $effective_tier,
                'status'            => $effective_status,
                'member_since'      => $this->normalise_date( $get( 'member_since' ) ),
                'hq_region'         => $get( 'hq_region' ),
                'hq_district'       => $get( 'hq_district' ),
                'hq_street'         => $get( 'hq_street' ),
                'hq_postal'         => $get( 'hq_postal' ),
                'ceo_name'          => $get( 'ceo_name' ),
                'ceo_title'         => $get( 'ceo_title' ),
                'ceo_email'         => $get( 'ceo_email' ),
                'ceo_phone'         => $get( 'ceo_phone' ),
                'compliance_name'   => $get( 'compliance_name' ),
                'compliance_email'  => $get( 'compliance_email' ),
                'main_email'        => $get( 'main_email' ),
                'main_phone'        => $get( 'main_phone' ),
                'branches_count'    => $get( 'branches_count' ),
                'staff_count'       => $get( 'staff_count' ),
                'clients_active'    => $get( 'clients_active' ),
                'regulator'         => $get( 'regulator' ),
                'licence_no'        => $get( 'licence_no' ),
            );

            foreach ( array( 'source_id', 'source_period', 'regulatory_category', 'source_rows', 'source_notes', 'public_contacts', 'contacts_authorized' ) as $field ) {
                $meta[$field] = $get( $field );
            }
            $meta['contacts_authorized'] = $meta['contacts_authorized'] === '' ? '' : ( in_array( strtolower( $meta['contacts_authorized'] ), array( '1','true','yes' ), true ) ? 1 : 0 );
            foreach ( $meta as $field => $value ) {
                if ( in_array( $field, array( 'public_contacts','source_notes' ), true ) ) $meta[$field] = sanitize_textarea_field( $value );
                elseif ( $field === 'website' ) $meta[$field] = esc_url_raw( $value );
                elseif ( substr( $field, -6 ) === '_email' ) $meta[$field] = sanitize_email( $value );
                else $meta[$field] = sanitize_text_field( $value );
            }
            $public_listing = $get( 'public_listing' );
            if ( $public_listing === '' ) {
                $meta['public_listing'] = $existing_id ? get_post_meta( $existing_id, '_mos_public_listing', true ) : ( $opts['publish_listings'] ? 1 : 0 );
            } else {
                $meta['public_listing'] = ( in_array( strtolower( $public_listing ), array( '1', 'true', 'yes', 'y' ), true ) ) ? 1 : 0;
            }

            // Fee amount from tier
            if ( $meta['tier'] && ! $existing_id ) {
                $t = MOS_Helpers::tier( $meta['tier'] );
                if ( $t && isset( $t['fee'] ) ) { $meta['fee_amount'] = $t['fee']; }
            }

            $taxonomies = array(
                'mos_institution_type' => $get( '__type__' ),
                'mos_product'          => $get( '__products__' ),
                'mos_region'           => $get( '__regions__' ),
            );

            if ( $opts['mode'] !== 'commit' ) {
                if ( $existing_id ) { $result['updated']++; } else { $result['created']++; }
                continue;
            }

            // COMMIT
            if ( $existing_id ) {
                $saved_id = wp_update_post( array(
                    'ID'           => $existing_id,
                    'post_title'   => $legal_name,
                    'post_content' => $meta['about'] !== '' ? $meta['about'] : get_post_field( 'post_content', $existing_id ),
                    'post_status'  => ( in_array( $meta['status'], array( 'active', 'approved' ), true ) ) ? 'publish' : 'draft',
                ), true );
                if ( is_wp_error( $saved_id ) || ! $saved_id ) { $result['skipped']++; $result['errors'][] = "Row $row_num: update failed"; continue; }
                $post_id = $existing_id;
                $result['updated']++;
            } else {
                $post_id = wp_insert_post( array(
                    'post_type'   => 'mos_institution',
                    'post_title'  => $legal_name,
                    'post_content'=> $meta['about'],
                    'post_status' => ( in_array( $meta['status'], array( 'active', 'approved' ), true ) ) ? 'publish' : 'draft',
                ) );
                if ( is_wp_error( $post_id ) || ! $post_id ) {
                    $result['skipped']++;
                    $result['errors'][] = "Row $row_num: failed to create post";
                    continue;
                }
                $result['created']++;
            }

            foreach ( $meta as $k => $v ) {
                if ( $v === '' || $v === null ) continue;
                update_post_meta( $post_id, '_mos_' . $k, $v );
            }

            // Set taxonomies
            foreach ( $taxonomies as $tax => $terms_csv ) {
                if ( ! $terms_csv ) continue;
                $terms = array_map( 'trim', explode( ',', $terms_csv ) );
                wp_set_object_terms( $post_id, $terms, $tax );
            }

            MOS_Audit::log( 'institution_imported', $post_id );
        }
        fclose( $fh );
        return $result;
    }

    private function find_existing( $registration_no, $legal_name, $source_id = '' ) {
        $matches = array();
        $base = array( 'post_type' => 'mos_institution', 'post_status' => array( 'publish','draft','pending','private','future' ), 'numberposts' => -1, 'fields' => 'ids' );
        foreach ( array( 'source_id' => $source_id, 'registration_no' => $registration_no ) as $key => $value ) {
            if ( $value === '' ) continue;
            $ids = get_posts( array_merge( $base, array( 'meta_key' => '_mos_' . $key, 'meta_value' => $value ) ) );
            $matches = array_merge( $matches, $ids );
        }
        $matches = array_merge( $matches, get_posts( array_merge( $base, array( 'title' => $legal_name ) ) ) );
        $matches = array_values( array_unique( $matches ) );
        if ( count( $matches ) > 1 ) return -1;
        if ( ! $matches ) return 0;
        $id = (int) $matches[0];
        $saved_reg = get_post_meta( $id, '_mos_registration_no', true );
        if ( $registration_no && $saved_reg && $saved_reg !== $registration_no ) return -1;
        $old_source = get_post_meta( $id, '_mos_source_id', true );
        if ( $source_id && $old_source && $old_source !== $source_id ) return -1;
        return $id;
    }

    private function normalise_date( $value ) {
        if ( ! $value ) return '';
        if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) return '';
        return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
    }

    /**
     * Send a downloadable CSV template.
     */
    public function send_template() {
        if ( ! current_user_can( 'mos_manage_institutions' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_template' );

        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="memberos-import-template.csv"' );

        $cols = array(
            'source_id','source_period','regulatory_category','source_rows','source_notes','public_contacts','contacts_authorized',
            'legal_name','trading_name','registration_no','tax_id','year_established',
            'legal_form','website','about','tier','status','member_since',
            'hq_region','hq_district','hq_street','hq_postal',
            'ceo_name','ceo_title','ceo_email','ceo_phone',
            'compliance_name','compliance_email','main_email','main_phone',
            'branches_count','staff_count','clients_active',
            'regulator','licence_no','public_listing',
            'institution_type','products','regions_served',
        );
        $fh = fopen( 'php://output', 'w' );
        fputcsv( $fh, $cols );
        // Two example rows
        fputcsv( $fh, array(
            '', '', '', '', '', '', '0',
            'Example Microfinance Ltd', 'ExampleMF', 'C-12345', '123-456-789', '2010',
            'company_ltd', 'https://institution.example.invalid', 'Provides micro-loans to women entrepreneurs in Mwanza and Mara.',
            'general', 'active', '2015-03-15',
            'Mwanza', 'Ilemela', 'Plot 12, Kenyatta Road', 'P.O. Box 234',
            'Demo Director', 'Chief Executive Officer', 'secretariat@example.invalid', '',
            'Demo Compliance Officer', 'secretariat@example.invalid', 'secretariat@example.invalid', '',
            '12', '85', '23000',
            'BoT', 'BoT/MF/123', '1',
            'MFI Company', 'Microloans, Group Loans, Savings', 'Mwanza, Mara, Geita',
        ) );
        fputcsv( $fh, array(
            '', '', '', '', '', '', '0',
            'Sample Donor Foundation Tz', '', '', '', '2018',
            'ngo', 'https://donor.example.invalid', 'International donor supporting microfinance capacity building.',
            'associate', 'active', '2020-01-01',
            'Dar es Salaam', 'Kinondoni', 'Sample House', '',
            'Mary Donor', 'Country Director', 'secretariat@example.invalid', '',
            '', '', 'secretariat@example.invalid', '',
            '', '8', '',
            '', '', '1',
            'NGO / CBO', '', '',
        ) );
        fclose( $fh );
        exit;
    }
}
