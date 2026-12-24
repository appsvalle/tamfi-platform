<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Payments & Invoicing.
 *
 * Manages the annual fees lifecycle:
 *   - Create invoices (manual or auto from tier)
 *   - Record payments (bank transfer, M-Pesa, Tigo Pesa, Airtel Money, card)
 *   - Mark invoice paid → update institution fees_paid_until
 *   - Send invoice + receipt emails
 *   - Printable HTML receipt
 *
 * Admin pages: MemberOS → Payments
 * Public: invoice view at /?memberos_invoice=ID&token=...
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Payments {

    public function __construct() {
        add_action( 'admin_post_mos_create_invoice',  array( $this, 'handle_create_invoice' ) );
        add_action( 'admin_post_mos_record_payment',  array( $this, 'handle_record_payment' ) );
        add_action( 'admin_post_mos_send_invoice',    array( $this, 'handle_send_invoice' ) );
        add_action( 'init',                           array( $this, 'maybe_render_invoice' ), 2 );
    }

    /**
     * Generate a sequential invoice number with org prefix.
     *
     * Uses MAX(seq)+1 (not COUNT()+1) so deleted invoices do not cause
     * the next number to collide with an existing one.
     */
    public static function next_invoice_no() {
        global $wpdb;
        $prefix = strtoupper( substr( MOS_Helpers::setting( 'org_name', 'MEM' ), 0, 4 ) );
        $prefix = preg_replace( '/[^A-Z0-9]/', '', $prefix ) ?: 'MEM';
        $year   = date( 'Y' );

        // Find the highest sequence number for this year and prefix
        $like = $wpdb->esc_like( "$prefix-$year-" ) . '%';
        $max_no = $wpdb->get_var( $wpdb->prepare(
            "SELECT invoice_no FROM {$wpdb->prefix}mos_invoices
             WHERE invoice_no LIKE %s
             ORDER BY id DESC LIMIT 1",
            $like
        ) );
        $next = 1;
        if ( $max_no && preg_match( '/-(\d+)$/', $max_no, $m ) ) {
            $next = ( (int) $m[1] ) + 1;
        }
        $seq = str_pad( $next, 4, '0', STR_PAD_LEFT );
        return "$prefix-$year-$seq";
    }

    /**
     * Create an invoice row.
     */
    public static function create( $institution_id, $args = array() ) {
        global $wpdb;

        $defaults = array(
            'tier'         => '',
            'description'  => '',
            'amount'       => 0,
            'tax_amount'   => 0,
            'period_start' => date( 'Y-01-01' ),
            'period_end'   => date( 'Y-12-31' ),
            'due_date'     => date( 'Y-m-d', strtotime( '+30 days' ) ),
        );
        $a = wp_parse_args( $args, $defaults );

        if ( ! $a['tier'] ) {
            $a['tier'] = get_post_meta( $institution_id, '_mos_tier', true );
        }
        if ( ! $a['amount'] ) {
            $a['amount'] = (float) ( get_post_meta( $institution_id, '_mos_fee_amount', true ) ?: 0 );
            if ( ! $a['amount'] && $a['tier'] ) {
                $t = MOS_Helpers::tier( $a['tier'] );
                if ( $t ) { $a['amount'] = (float) ( $t['fee'] ?? 0 ); }
            }
        }
        if ( ! $a['description'] ) {
            $tier_obj = $a['tier'] ? MOS_Helpers::tier( $a['tier'] ) : null;
            $tier_label = $tier_obj ? $tier_obj['label'] : '';
            $a['description'] = sprintf( __( 'Annual membership subscription — %1$s (%2$s–%3$s)', MEMBEROS_TEXTDOMAIN ),
                $tier_label, $a['period_start'], $a['period_end'] );
        }

        $total = (float) $a['amount'] + (float) $a['tax_amount'];

        $invoice_no = self::next_invoice_no();
        $wpdb->insert( $wpdb->prefix . 'mos_invoices', array(
            'created_at'     => current_time( 'mysql' ),
            'institution_id' => (int) $institution_id,
            'invoice_no'     => $invoice_no,
            'tier'           => sanitize_key( $a['tier'] ),
            'description'    => sanitize_textarea_field( $a['description'] ),
            'currency'       => MOS_Helpers::currency(),
            'amount'         => $a['amount'],
            'tax_amount'     => $a['tax_amount'],
            'total'          => $total,
            'period_start'   => $a['period_start'],
            'period_end'     => $a['period_end'],
            'due_date'       => $a['due_date'],
            'status'         => 'unpaid',
        ) );
        $id = (int) $wpdb->insert_id;
        MOS_Audit::log( 'invoice_created', $institution_id, array( 'invoice_id' => $id, 'invoice_no' => $invoice_no, 'amount' => $total ) );
        return $id;
    }

    /**
     * Record a payment against an invoice.
     */
    public static function record_payment( $invoice_id, $args = array() ) {
        global $wpdb;
        $invoice = self::get( $invoice_id );
        if ( ! $invoice ) return false;

        $a = wp_parse_args( $args, array(
            'amount'    => $invoice->total,
            'method'    => 'bank_transfer',
            'reference' => '',
            'paid_at'   => current_time( 'mysql' ),
            'notes'     => '',
        ) );

        // Insert into payments log
        $wpdb->insert( $wpdb->prefix . 'mos_payments_log', array(
            'created_at'     => current_time( 'mysql' ),
            'institution_id' => $invoice->institution_id,
            'tier'           => $invoice->tier,
            'currency'       => $invoice->currency,
            'amount'         => $a['amount'],
            'period_start'   => $invoice->period_start,
            'period_end'     => $invoice->period_end,
            'method'         => sanitize_key( $a['method'] ),
            'reference'      => sanitize_text_field( $a['reference'] ),
            'status'         => 'paid',
            'notes'          => sanitize_textarea_field( $a['notes'] ),
        ) );

        // Mark invoice paid
        $wpdb->update( $wpdb->prefix . 'mos_invoices', array(
            'status'  => 'paid',
            'paid_at' => $a['paid_at'],
            'notes'   => sanitize_textarea_field( $a['notes'] ),
        ), array( 'id' => $invoice->id ) );

        // Update institution's fees_paid_until
        if ( $invoice->period_end ) {
            update_post_meta( $invoice->institution_id, '_mos_fees_paid_until', $invoice->period_end );
            // Auto-activate if currently submitted/approved
            $status = get_post_meta( $invoice->institution_id, '_mos_status', true );
            if ( in_array( $status, array( 'submitted', 'approved', 'review' ), true ) ) {
                update_post_meta( $invoice->institution_id, '_mos_status', 'active' );
            }
        }

        MOS_Audit::log( 'payment_received', $invoice->institution_id, array(
            'invoice_id' => $invoice->id,
            'amount'     => $a['amount'],
            'method'     => $a['method'],
            'reference'  => $a['reference'],
        ) );

        // Email receipt
        self::send_receipt_email( $invoice->id );

        return true;
    }

    public static function get( $invoice_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mos_invoices WHERE id=%d", (int) $invoice_id
        ) );
    }

    public static function list_for_institution( $institution_id, $limit = 30 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}mos_invoices WHERE institution_id=%d ORDER BY created_at DESC LIMIT %d",
            (int) $institution_id, (int) $limit
        ) );
    }

    public static function list_recent( $status = '', $limit = 100 ) {
        global $wpdb;
        if ( $status ) {
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}mos_invoices WHERE status=%s ORDER BY created_at DESC LIMIT %d",
                $status, (int) $limit
            ) );
        }
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}mos_invoices ORDER BY created_at DESC LIMIT " . (int) $limit );
    }

    /**
     * Token for public invoice link.
     */
    public static function invoice_token( $invoice_no, $institution_id ) {
        return substr( hash_hmac( 'sha256', $invoice_no . '|' . $institution_id, wp_salt() ), 0, 16 );
    }

    public static function invoice_url( $invoice ) {
        return add_query_arg( array(
            'memberos_invoice' => (int) $invoice->id,
            'token'            => self::invoice_token( $invoice->invoice_no, $invoice->institution_id ),
        ), home_url( '/' ) );
    }

    /**
     * Render the public/print invoice when the query var matches.
     */
    public function maybe_render_invoice() {
        if ( empty( $_GET['memberos_invoice'] ) ) return;
        $id    = (int) $_GET['memberos_invoice'];
        $token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
        $invoice = self::get( $id );
        if ( ! $invoice ) wp_die( 'Invoice not found', '', array( 'response' => 404 ) );
        if ( ! hash_equals( self::invoice_token( $invoice->invoice_no, $invoice->institution_id ), $token ) ) {
            wp_die( 'Invalid invoice link', '', array( 'response' => 403 ) );
        }
        self::render_html( $invoice );
        exit;
    }

    /**
     * Render invoice HTML (printable / public link).
     */
    public static function render_html( $invoice, $exit_after = false ) {
        $inst    = get_post( $invoice->institution_id );
        $org     = esc_html( MOS_Helpers::setting( 'org_name' ) );
        $org_email = esc_html( MOS_Helpers::setting( 'org_email' ) );
        $primary = esc_attr( MOS_Helpers::setting( 'colour_primary', '#0a3d55' ) );
        $accent  = esc_attr( MOS_Helpers::setting( 'colour_accent',  '#c9a227' ) );
        $is_paid = $invoice->status === 'paid';

        $ceo_name  = $inst ? get_post_meta( $inst->ID, '_mos_ceo_name', true ) : '';
        $main_addr = $inst ? trim( implode( ', ', array_filter( array(
            get_post_meta( $inst->ID, '_mos_hq_street', true ),
            get_post_meta( $inst->ID, '_mos_hq_district', true ),
            get_post_meta( $inst->ID, '_mos_hq_region', true ),
        ) ) ) ) : '';
        $main_email = $inst ? get_post_meta( $inst->ID, '_mos_main_email', true ) : '';

        nocache_headers();
        header( 'Content-Type: text/html; charset=UTF-8' );
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo esc_html( $invoice->status === 'paid' ? 'Receipt' : 'Invoice' ); ?> <?php echo esc_html( $invoice->invoice_no ); ?></title>
<style>
  *{box-sizing:border-box;}
  body{font-family:Georgia,serif;color:#0d1b25;background:#f7f3ea;margin:0;padding:24px;}
  .doc{max-width:780px;margin:0 auto;background:#fff;border-top:6px solid <?php echo $accent; ?>;padding:36px 44px;box-shadow:0 1px 12px rgba(0,0,0,.05);}
  .head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid <?php echo $primary; ?>;padding-bottom:20px;margin-bottom:20px;}
  .head h1{margin:0 0 4px;color:<?php echo $primary; ?>;font-size:26px;letter-spacing:-.01em;}
  .head .sub{font-size:14px;color:#6b7b85;}
  .stamp{padding:6px 18px;border:2px solid <?php echo $is_paid ? '#1f7a3a' : $accent; ?>;color:<?php echo $is_paid ? '#1f7a3a' : '#8a6d10'; ?>;font-weight:700;text-transform:uppercase;letter-spacing:.08em;font-family:-apple-system,sans-serif;font-size:12px;border-radius:3px;}
  .meta{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;font-size:14px;}
  .meta h4{margin:0 0 6px;font-size:11px;text-transform:uppercase;color:#8a6d10;letter-spacing:.06em;font-family:-apple-system,sans-serif;}
  .meta p{margin:0;line-height:1.5;font-family:-apple-system,sans-serif;}
  table{width:100%;border-collapse:collapse;margin:18px 0;}
  th,td{padding:10px 8px;text-align:left;font-size:14px;font-family:-apple-system,sans-serif;}
  th{background:#f7f3ea;color:#8a6d10;text-transform:uppercase;letter-spacing:.06em;font-size:11px;border-bottom:1px solid #e0d8c2;}
  td{border-bottom:1px solid #f0e8d0;}
  .totals{margin-left:auto;width:300px;font-family:-apple-system,sans-serif;font-size:14px;}
  .totals tr td{border:0;padding:4px 8px;}
  .totals .grand td{font-weight:700;font-size:18px;border-top:2px solid <?php echo $primary; ?>;padding-top:12px;color:<?php echo $primary; ?>;}
  .pay{background:#fbf2d6;border:1px solid <?php echo $accent; ?>;padding:14px 18px;border-radius:3px;margin:20px 0;font-family:-apple-system,sans-serif;font-size:14px;}
  .pay h4{margin:0 0 6px;color:#8a6d10;}
  .foot{margin-top:30px;padding-top:18px;border-top:1px solid #e0d8c2;font-size:12px;color:#6b7b85;font-family:-apple-system,sans-serif;}
  @media print { body{background:#fff;padding:0;} .doc{box-shadow:none;} .noprint{display:none;} }
  .noprint{margin:18px 0;text-align:center;}
  .btn{display:inline-block;padding:8px 18px;background:<?php echo $primary; ?>;color:#fff;text-decoration:none;font-family:-apple-system,sans-serif;font-size:13px;border-radius:3px;font-weight:600;}
</style>
</head>
<body>
<div class="doc">

  <div class="head">
    <div>
      <h1><?php echo $org; ?></h1>
      <div class="sub"><?php echo esc_html( MOS_Helpers::setting( 'org_country', '' ) ); ?> · <?php echo $org_email; ?></div>
    </div>
    <div style="text-align:right;">
      <div class="stamp"><?php echo esc_html( $invoice->status === 'paid' ? 'PAID' : strtoupper( $invoice->status ) ); ?></div>
      <div style="margin-top:8px;font-size:22px;color:<?php echo $primary; ?>;font-weight:700;"><?php echo esc_html( $invoice->status === 'paid' ? 'RECEIPT' : 'INVOICE' ); ?></div>
      <div style="font-family:ui-monospace,monospace;font-size:14px;"><?php echo esc_html( $invoice->invoice_no ); ?></div>
    </div>
  </div>

  <div class="meta">
    <div>
      <h4>Billed to</h4>
      <p><strong><?php echo $inst ? esc_html( $inst->post_title ) : '—'; ?></strong><br>
        <?php if ( $ceo_name ) echo esc_html( $ceo_name ) . '<br>'; ?>
        <?php if ( $main_addr ) echo esc_html( $main_addr ) . '<br>'; ?>
        <?php if ( $main_email ) echo esc_html( $main_email ); ?>
      </p>
    </div>
    <div style="text-align:right;">
      <h4>Issued</h4>
      <p><?php echo esc_html( MOS_Helpers::fmt_date( $invoice->created_at ) ); ?></p>
      <h4 style="margin-top:10px;">Due</h4>
      <p><?php echo esc_html( $invoice->due_date ? MOS_Helpers::fmt_date( $invoice->due_date ) : '—' ); ?></p>
      <?php if ( $invoice->paid_at ) : ?>
        <h4 style="margin-top:10px;">Paid</h4>
        <p><?php echo esc_html( MOS_Helpers::fmt_date( $invoice->paid_at ) ); ?></p>
      <?php endif; ?>
    </div>
  </div>

  <table>
    <thead><tr><th>Description</th><th style="text-align:right;width:140px;">Amount</th></tr></thead>
    <tbody>
      <tr><td><?php echo esc_html( $invoice->description ); ?>
        <?php if ( $invoice->period_start && $invoice->period_end ) : ?>
          <br><small style="color:#6b7b85;">Period: <?php echo esc_html( MOS_Helpers::fmt_date( $invoice->period_start ) ); ?> – <?php echo esc_html( MOS_Helpers::fmt_date( $invoice->period_end ) ); ?></small>
        <?php endif; ?>
      </td><td style="text-align:right;"><?php echo esc_html( $invoice->currency . ' ' . number_format( (float) $invoice->amount, 0 ) ); ?></td></tr>
    </tbody>
  </table>

  <table class="totals">
    <tbody>
      <tr><td>Subtotal</td><td style="text-align:right;"><?php echo esc_html( $invoice->currency . ' ' . number_format( (float) $invoice->amount, 0 ) ); ?></td></tr>
      <?php if ( (float) $invoice->tax_amount ) : ?>
        <tr><td>VAT</td><td style="text-align:right;"><?php echo esc_html( $invoice->currency . ' ' . number_format( (float) $invoice->tax_amount, 0 ) ); ?></td></tr>
      <?php endif; ?>
      <tr class="grand"><td>Total</td><td style="text-align:right;"><?php echo esc_html( $invoice->currency . ' ' . number_format( (float) $invoice->total, 0 ) ); ?></td></tr>
    </tbody>
  </table>

  <?php if ( ! $is_paid ) : ?>
    <div class="pay">
      <h4>Payment instructions</h4>
      <p><strong>Bank transfer:</strong> <?php echo esc_html( MOS_Helpers::setting( 'bank_details', 'Contact the Secretariat for bank details: ' . MOS_Helpers::setting( 'org_email' ) ) ); ?></p>
      <p style="margin-top:8px;"><strong>M-Pesa Tanzania / Tigo Pesa / Airtel Money:</strong> <?php echo esc_html( MOS_Helpers::setting( 'mobile_money_instructions', 'Contact the Secretariat for the paybill number.' ) ); ?></p>
      <p style="margin-top:8px;font-size:12px;color:#6b7b85;">Please quote invoice reference <strong><?php echo esc_html( $invoice->invoice_no ); ?></strong> on payment.</p>
    </div>
  <?php endif; ?>

  <div class="foot">
    Issued by <?php echo $org; ?> via AppsValle MemberOS. For queries, email <?php echo $org_email; ?>.
  </div>

</div>

<div class="noprint">
  <button onclick="window.print()" class="btn">Print / Save as PDF</button>
</div>

</body>
</html>
        <?php
        if ( $exit_after ) exit;
    }

    public static function send_invoice_email( $invoice_id ) {
        $invoice = self::get( $invoice_id );
        if ( ! $invoice ) return false;
        $inst = get_post( $invoice->institution_id );
        if ( ! $inst ) return false;

        $email = get_post_meta( $inst->ID, '_mos_main_email', true );
        if ( ! $email ) { $email = get_post_meta( $inst->ID, '_mos_ceo_email', true ); }
        if ( ! $email ) return false;

        $org = MOS_Helpers::setting( 'org_name' );
        $url = self::invoice_url( $invoice );

        $body  = '<p>Dear ' . esc_html( $inst->post_title ) . ',</p>';
        $body .= '<p>Please find your invoice <code>' . esc_html( $invoice->invoice_no ) . '</code> for ' . esc_html( MOS_Helpers::money( $invoice->total ) ) . '.</p>';
        $body .= '<p><strong>' . esc_html( $invoice->description ) . '</strong></p>';
        $body .= '<p>Due date: <strong>' . esc_html( MOS_Helpers::fmt_date( $invoice->due_date ) ) . '</strong></p>';
        $body .= '<p><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:10px 22px;background:#0a3d55;color:#fff;text-decoration:none;border-radius:3px;font-weight:700;">View & print invoice →</a></p>';
        $body .= '<p>Asante,<br>' . esc_html( $org ) . ' Secretariat</p>';

        MOS_Emails::send( $email, sprintf( 'Invoice %s — %s', $invoice->invoice_no, $org ), $body );

        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'mos_invoices', array( 'sent_at' => current_time( 'mysql' ) ), array( 'id' => $invoice_id ) );

        MOS_Audit::log( 'invoice_sent', $invoice->institution_id, array( 'invoice_id' => $invoice_id ) );
        return true;
    }

    public static function send_receipt_email( $invoice_id ) {
        $invoice = self::get( $invoice_id );
        if ( ! $invoice ) return false;
        $inst = get_post( $invoice->institution_id );
        if ( ! $inst ) return false;
        $email = get_post_meta( $inst->ID, '_mos_main_email', true ) ?: get_post_meta( $inst->ID, '_mos_ceo_email', true );
        if ( ! $email ) return false;

        $org = MOS_Helpers::setting( 'org_name' );
        $url = self::invoice_url( $invoice );

        $body  = '<p>Dear ' . esc_html( $inst->post_title ) . ',</p>';
        $body .= '<p>We have received your payment of <strong>' . esc_html( MOS_Helpers::money( $invoice->total ) ) . '</strong> against invoice <code>' . esc_html( $invoice->invoice_no ) . '</code>. Asante sana.</p>';
        $body .= '<p>Your membership is paid up until <strong>' . esc_html( MOS_Helpers::fmt_date( $invoice->period_end ) ) . '</strong>.</p>';
        $body .= '<p><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:10px 22px;background:#0a3d55;color:#fff;text-decoration:none;border-radius:3px;font-weight:700;">View & print receipt →</a></p>';
        $body .= '<p>Asante,<br>' . esc_html( $org ) . ' Secretariat</p>';

        MOS_Emails::send( $email, sprintf( 'Payment received — %s · %s', $invoice->invoice_no, $org ), $body );
        return true;
    }

    // -----------------------------------------------------------------
    // Admin handlers
    // -----------------------------------------------------------------
    public function handle_create_invoice() {
        if ( ! current_user_can( 'mos_manage_payments' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_create_invoice' );

        $institution_id = (int) ( $_POST['institution_id'] ?? 0 );
        if ( ! $institution_id ) wp_die( esc_html__( 'No institution specified.', MEMBEROS_TEXTDOMAIN ) );

        $amount = isset( $_POST['amount'] ) && is_numeric( $_POST['amount'] ) ? (float) $_POST['amount'] : 0;
        $tax    = isset( $_POST['tax_amount'] ) && is_numeric( $_POST['tax_amount'] ) ? (float) $_POST['tax_amount'] : 0;

        $id = self::create( $institution_id, array(
            'amount'       => $amount,
            'tax_amount'   => $tax,
            'description'  => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
            'period_start' => sanitize_text_field( $_POST['period_start'] ?? '' ),
            'period_end'   => sanitize_text_field( $_POST['period_end'] ?? '' ),
            'due_date'     => sanitize_text_field( $_POST['due_date'] ?? '' ),
        ) );

        if ( ! empty( $_POST['send_now'] ) ) { self::send_invoice_email( $id ); }

        wp_safe_redirect( admin_url( 'admin.php?page=memberos-payments&created=' . $id ) );
        exit;
    }

    public function handle_record_payment() {
        if ( ! current_user_can( 'mos_manage_payments' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_record_payment' );

        $invoice_id = (int) ( $_POST['invoice_id'] ?? 0 );
        $ok = self::record_payment( $invoice_id, array(
            'amount'    => isset( $_POST['amount'] ) && is_numeric( $_POST['amount'] ) ? (float) $_POST['amount'] : 0,
            'method'    => sanitize_key( $_POST['method'] ?? 'bank_transfer' ),
            'reference' => sanitize_text_field( $_POST['reference'] ?? '' ),
            'paid_at'   => sanitize_text_field( $_POST['paid_at'] ?? current_time( 'mysql' ) ),
            'notes'     => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
        ) );
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-payments&recorded=' . ( $ok ? '1' : '0' ) ) );
        exit;
    }

    public function handle_send_invoice() {
        if ( ! current_user_can( 'mos_manage_payments' ) ) wp_die( esc_html__( 'You are not allowed to do this.', MEMBEROS_TEXTDOMAIN ) );
        check_admin_referer( 'mos_send_invoice' );
        $id = (int) ( $_GET['invoice_id'] ?? 0 );
        self::send_invoice_email( $id );
        wp_safe_redirect( admin_url( 'admin.php?page=memberos-payments&sent=1' ) );
        exit;
    }

    /**
     * Render the admin Payments page (called from MOS_Admin).
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'mos_manage_payments' ) ) wp_die();
        $status_filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
        $invoices = self::list_recent( $status_filter, 200 );
        ?>
        <div class="wrap mos-admin-wrap">
          <h1><?php esc_html_e( 'Payments & Invoices', MEMBEROS_TEXTDOMAIN ); ?></h1>
          <?php if ( isset( $_GET['created'] ) ) echo '<div class="notice notice-success"><p>✓ Invoice created.</p></div>'; ?>
          <?php if ( isset( $_GET['recorded'] ) ) echo '<div class="notice notice-success"><p>✓ Payment recorded.</p></div>'; ?>
          <?php if ( isset( $_GET['sent'] ) ) echo '<div class="notice notice-success"><p>✓ Invoice email sent.</p></div>'; ?>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Create new invoice', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="mos_create_invoice">
              <?php wp_nonce_field( 'mos_create_invoice' ); ?>
              <table class="form-table"><tbody>
                <tr><th><label><?php esc_html_e( 'Institution', MEMBEROS_TEXTDOMAIN ); ?></label></th>
                  <td>
                    <select name="institution_id" required>
                      <option value=""><?php esc_html_e( '— Select —', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <?php
                      $insts = get_posts( array( 'post_type' => 'mos_institution', 'numberposts' => -1, 'post_status' => array( 'publish', 'draft' ), 'orderby' => 'title', 'order' => 'ASC' ) );
                      foreach ( $insts as $i ) {
                          $tier = get_post_meta( $i->ID, '_mos_tier', true );
                          echo '<option value="' . esc_attr( $i->ID ) . '">' . esc_html( $i->post_title ) . ( $tier ? ' (' . esc_html( $tier ) . ')' : '' ) . '</option>';
                      }
                      ?>
                    </select>
                  </td></tr>
                <tr><th><?php esc_html_e( 'Amount', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><input type="number" step="any" name="amount" placeholder="<?php esc_attr_e( 'Leave blank to use tier fee', MEMBEROS_TEXTDOMAIN ); ?>" class="regular-text"></td></tr>
                <tr><th><?php esc_html_e( 'Tax / VAT', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><input type="number" step="any" name="tax_amount" value="0" class="small-text"></td></tr>
                <tr><th><?php esc_html_e( 'Description', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><textarea name="description" rows="2" class="large-text" placeholder="<?php esc_attr_e( 'Leave blank to auto-fill', MEMBEROS_TEXTDOMAIN ); ?>"></textarea></td></tr>
                <tr><th><?php esc_html_e( 'Period', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td>
                    <input type="date" name="period_start" value="<?php echo esc_attr( date( 'Y-01-01' ) ); ?>">
                    <input type="date" name="period_end" value="<?php echo esc_attr( date( 'Y-12-31' ) ); ?>">
                  </td></tr>
                <tr><th><?php esc_html_e( 'Due date', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><input type="date" name="due_date" value="<?php echo esc_attr( date( 'Y-m-d', strtotime( '+30 days' ) ) ); ?>"></td></tr>
                <tr><th><?php esc_html_e( 'Email', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><label><input type="checkbox" name="send_now" value="1" checked> <?php esc_html_e( 'Email invoice to member immediately', MEMBEROS_TEXTDOMAIN ); ?></label></td></tr>
              </tbody></table>
              <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Create invoice →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
            </form>
          </div>

          <div class="mos-admin-card">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Recent invoices', MEMBEROS_TEXTDOMAIN ); ?>
              <span style="float:right;font-size:.85rem;font-weight:400;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-payments' ) ); ?>"><?php esc_html_e( 'All', MEMBEROS_TEXTDOMAIN ); ?></a> ·
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-payments&status=unpaid' ) ); ?>"><?php esc_html_e( 'Unpaid', MEMBEROS_TEXTDOMAIN ); ?></a> ·
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=memberos-payments&status=paid' ) ); ?>"><?php esc_html_e( 'Paid', MEMBEROS_TEXTDOMAIN ); ?></a>
              </span>
            </h3>
            <table class="widefat striped mos-admin-table">
              <thead><tr>
                <th><?php esc_html_e( 'Invoice no.', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Institution', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Amount', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Status', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Created', MEMBEROS_TEXTDOMAIN ); ?></th>
                <th><?php esc_html_e( 'Actions', MEMBEROS_TEXTDOMAIN ); ?></th>
              </tr></thead>
              <tbody>
              <?php if ( $invoices ) : foreach ( $invoices as $inv ) :
                $inst = get_post( $inv->institution_id );
                $url  = self::invoice_url( $inv );
              ?>
                <tr>
                  <td><code><?php echo esc_html( $inv->invoice_no ); ?></code></td>
                  <td><?php echo $inst ? '<a href="' . esc_url( get_edit_post_link( $inst->ID ) ) . '">' . esc_html( $inst->post_title ) . '</a>' : '—'; ?></td>
                  <td><?php echo esc_html( $inv->currency . ' ' . number_format( (float) $inv->total, 0 ) ); ?></td>
                  <td><span class="mos-status mos-status--<?php echo esc_attr( $inv->status === 'paid' ? 'active' : 'submitted' ); ?>"><?php echo esc_html( ucfirst( $inv->status ) ); ?></span></td>
                  <td><?php echo esc_html( MOS_Helpers::fmt_date( $inv->created_at ) ); ?></td>
                  <td>
                    <a href="<?php echo esc_url( $url ); ?>" target="_blank">View</a>
                    <?php if ( $inv->status !== 'paid' ) : ?>
                      · <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mos_send_invoice&invoice_id=' . $inv->id ), 'mos_send_invoice' ) ); ?>">Email</a>
                      · <a href="#" class="mos-record-pay" data-invoice="<?php echo esc_attr( $inv->id ); ?>" data-total="<?php echo esc_attr( $inv->total ); ?>">Record payment</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; else : ?>
                <tr><td colspan="6" class="mos-muted"><?php esc_html_e( 'No invoices yet.', MEMBEROS_TEXTDOMAIN ); ?></td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Record payment modal (inline form) -->
          <div class="mos-admin-card" id="mos-record-pay-card" style="display:none;">
            <h3 class="mos-admin-card__h"><?php esc_html_e( 'Record payment', MEMBEROS_TEXTDOMAIN ); ?></h3>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="mos_record_payment">
              <input type="hidden" name="invoice_id" id="mos-pay-invoice" value="">
              <?php wp_nonce_field( 'mos_record_payment' ); ?>
              <table class="form-table"><tbody>
                <tr><th><?php esc_html_e( 'Amount received', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><input type="number" step="any" name="amount" id="mos-pay-amount" required></td></tr>
                <tr><th><?php esc_html_e( 'Method', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td>
                    <select name="method">
                      <option value="bank_transfer"><?php esc_html_e( 'Bank transfer', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <option value="mpesa"><?php esc_html_e( 'M-Pesa Tanzania', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <option value="tigopesa"><?php esc_html_e( 'Tigo Pesa', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <option value="airtelmoney"><?php esc_html_e( 'Airtel Money', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <option value="cheque"><?php esc_html_e( 'Cheque', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <option value="cash"><?php esc_html_e( 'Cash', MEMBEROS_TEXTDOMAIN ); ?></option>
                      <option value="card"><?php esc_html_e( 'Card', MEMBEROS_TEXTDOMAIN ); ?></option>
                    </select>
                  </td></tr>
                <tr><th><?php esc_html_e( 'Reference', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><input type="text" name="reference" class="regular-text" placeholder="<?php esc_attr_e( 'Bank transfer ID, M-Pesa reference, etc.', MEMBEROS_TEXTDOMAIN ); ?>"></td></tr>
                <tr><th><?php esc_html_e( 'Notes', MEMBEROS_TEXTDOMAIN ); ?></th>
                  <td><textarea name="notes" rows="2" class="large-text"></textarea></td></tr>
              </tbody></table>
              <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Record & send receipt →', MEMBEROS_TEXTDOMAIN ); ?></button></p>
            </form>
          </div>
        </div>

        <script>
        document.addEventListener('click', function (e) {
          var t = e.target.closest('.mos-record-pay');
          if (!t) return;
          e.preventDefault();
          document.getElementById('mos-pay-invoice').value = t.getAttribute('data-invoice');
          document.getElementById('mos-pay-amount').value  = t.getAttribute('data-total');
          var card = document.getElementById('mos-record-pay-card');
          card.style.display = '';
          card.scrollIntoView({ behavior: 'smooth' });
        });
        </script>
        <?php
    }
}
