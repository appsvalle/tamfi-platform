<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * MemberOS — Main plugin orchestrator (singleton).
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class MemberOS {

    private static $instance = null;

    /** @var MOS_CPT */          public $cpt;
    /** @var MOS_Meta */         public $meta;
    /** @var MOS_Directory */    public $directory;
    /** @var MOS_Resources */    public $resources;
    /** @var MOS_Dashboard */    public $dashboard;
    /** @var MOS_Auth */         public $auth;
    /** @var MOS_Application */  public $application;
    /** @var MOS_Submissions */  public $submissions;
    /** @var MOS_Importer */     public $importer;
    /** @var MOS_Payments */     public $payments;
    /** @var MOS_Mpesa */        public $mpesa;
    /** @var MOS_Events */       public $events;
    /** @var MOS_Agm */          public $agm;
    /** @var MOS_Certificates */ public $certificates;
    /** @var MOS_WhiteLabel */   public $whitelabel;
    /** @var MOS_Admin */        public $admin;

    public static function instance() {
        if ( null === self::$instance ) { self::$instance = new self(); }
        return self::$instance;
    }

    private function __construct() {
        $this->load_textdomain();
        $this->init_modules();
        $this->register_hooks();
    }

    private function load_textdomain() {
        load_plugin_textdomain( MEMBEROS_TEXTDOMAIN, false, dirname( MEMBEROS_BASENAME ) . '/languages' );
    }

    private function init_modules() {
        $this->cpt          = new MOS_CPT();
        new MOS_Improvements();
        new MOS_Cases();
        $this->meta         = new MOS_Meta();
        $this->directory    = new MOS_Directory();
        $this->resources    = new MOS_Resources();
        $this->dashboard    = new MOS_Dashboard();
        $this->auth         = new MOS_Auth();
        $this->application  = new MOS_Application();
        $this->submissions  = new MOS_Submissions();
        $this->importer     = new MOS_Importer();
        $this->payments     = new MOS_Payments();
        $this->mpesa        = new MOS_Mpesa();
        $this->events       = new MOS_Events();
        $this->agm          = new MOS_Agm();
        $this->certificates = new MOS_Certificates();
        $this->whitelabel   = new MOS_WhiteLabel();
        if ( is_admin() ) {
            $this->admin = new MOS_Admin();
        }
    }

    private function register_hooks() {
        add_action( 'init',                  array( $this, 'init' ), 0 );
        add_action( 'wp_enqueue_scripts',    array( $this, 'enqueue_public_assets' ) );
        add_filter( 'template_include',      array( $this, 'maybe_template_redirect' ) );
        add_filter( 'plugin_action_links_' . MEMBEROS_BASENAME, array( $this, 'plugin_action_links' ) );
    }

    public function init() {
        $this->cpt->register();
        $this->resources->register_cpt();
        $this->events->register_cpt();
        $this->submissions->register_cpt();
        $this->auth->register_hooks();
        $this->resources->register_download_handler();
        $this->certificates->register_verify_endpoint();
        $this->mpesa->register_callback_endpoint();
    }

    public function enqueue_public_assets() {
        wp_register_style(
            'memberos-public',
            MEMBEROS_URL . 'public/assets/memberos.css',
            array(),
            MEMBEROS_VERSION
        );
        wp_register_script(
            'memberos-public',
            MEMBEROS_URL . 'public/assets/memberos.js',
            array(),
            MEMBEROS_VERSION,
            true
        );
        wp_localize_script( 'memberos-public', 'MemberOS', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'memberos_public' ),
            'i18n'     => array(
                'searching'   => __( 'Searching…', MEMBEROS_TEXTDOMAIN ),
                'no_results'  => __( 'No member institutions match those filters.', MEMBEROS_TEXTDOMAIN ),
                'voted'       => __( 'Vote recorded. Asante!', MEMBEROS_TEXTDOMAIN ),
                'vote_error'  => __( 'Could not record vote. Please refresh and try again.', MEMBEROS_TEXTDOMAIN ),
                'confirm_vote'=> __( 'Confirm your vote? You cannot change it after submission.', MEMBEROS_TEXTDOMAIN ),
            ),
        ) );

        if ( ! is_admin() ) {
            wp_enqueue_style( 'memberos-public' );
            wp_enqueue_script( 'memberos-public' );
        }
    }

    public function maybe_template_redirect( $template ) {
        if ( is_singular( 'mos_institution' ) ) {
            $theme_template = locate_template( array( 'single-mos_institution.php' ) );
            if ( ! $theme_template ) {
                $candidate = MEMBEROS_DIR . 'public/views/single-institution.php';
                if ( file_exists( $candidate ) ) { return $candidate; }
            }
        }
        if ( is_singular( 'mos_event' ) ) {
            $theme_template = locate_template( array( 'single-mos_event.php' ) );
            if ( ! $theme_template ) {
                $candidate = MEMBEROS_DIR . 'public/views/single-event.php';
                if ( file_exists( $candidate ) ) { return $candidate; }
            }
        }
        return $template;
    }

    public function plugin_action_links( $links ) {
        $settings  = '<a href="' . esc_url( admin_url( 'admin.php?page=memberos-settings' ) ) . '">' . esc_html__( 'Settings', MEMBEROS_TEXTDOMAIN ) . '</a>';
        $dashboard = '<a href="' . esc_url( admin_url( 'admin.php?page=memberos' ) ) . '">' . esc_html__( 'Dashboard', MEMBEROS_TEXTDOMAIN ) . '</a>';
        array_unshift( $links, $dashboard, $settings );
        return $links;
    }
}
