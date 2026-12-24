<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * AppsValle TAMFI v2 — functions
 *
 * @package AppsValleTAMFI
 * @author  AppsValle / ValleSites.com
 * @version 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'AVTAMFI_VERSION', '2.4.0' );
define( 'AVTAMFI_DIR', trailingslashit( get_template_directory() ) );
define( 'AVTAMFI_URI', trailingslashit( get_template_directory_uri() ) );

// ---------------------------------------------------------------------
// 1. Theme setup
// ---------------------------------------------------------------------
function avtamfi_setup() {
    load_theme_textdomain( 'appsvalle-tamfi', AVTAMFI_DIR . 'languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'editor-styles' );
    add_theme_support( 'align-wide' );
    add_theme_support( 'custom-logo', array(
        'height'      => 80,
        'width'       => 240,
        'flex-height' => true,
        'flex-width'  => true,
    ) );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

    add_theme_support( 'editor-color-palette', array(
        array( 'name' => 'Navy',   'slug' => 'navy',   'color' => '#0a3d55' ),
        array( 'name' => 'Ink',    'slug' => 'ink',    'color' => '#0d1b25' ),
        array( 'name' => 'Gold',   'slug' => 'gold',   'color' => '#c9a227' ),
        array( 'name' => 'Forest', 'slug' => 'forest', 'color' => '#2e7d32' ),
        array( 'name' => 'Cream',  'slug' => 'cream',  'color' => '#f7f3ea' ),
        array( 'name' => 'Paper',  'slug' => 'paper',  'color' => '#fbf8f1' ),
        array( 'name' => 'Slate',  'slug' => 'slate',  'color' => '#6b7b85' ),
    ) );

    register_nav_menus( array(
        'primary'         => __( 'Primary (public header)', 'appsvalle-tamfi' ),
        'footer_org'      => __( 'Footer — The organisation', 'appsvalle-tamfi' ),
        'footer_members'  => __( 'Footer — For members', 'appsvalle-tamfi' ),
        'footer_public'   => __( 'Footer — For the public', 'appsvalle-tamfi' ),
    ) );

    add_image_size( 'avtamfi-hero',    1600, 1000, true );
    add_image_size( 'avtamfi-card',     800,  600, true );
    add_image_size( 'avtamfi-partner',  320,  180, false );
}
add_action( 'after_setup_theme', 'avtamfi_setup' );

// ---------------------------------------------------------------------
// 2. Asset enqueue
// ---------------------------------------------------------------------
function avtamfi_assets() {
    wp_enqueue_style(
        'avtamfi-fonts',
        'https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;0,9..144,800;1,9..144,400;1,9..144,500&family=IBM+Plex+Sans:wght@300;400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap',
        array(),
        null
    );
    wp_enqueue_style( 'avtamfi-style', get_stylesheet_uri(), array(), AVTAMFI_VERSION );
    wp_enqueue_style( 'avtamfi-main',  AVTAMFI_URI . 'assets/css/main.css', array( 'avtamfi-style' ), AVTAMFI_VERSION );
    wp_enqueue_script( 'avtamfi-main', AVTAMFI_URI . 'assets/js/main.js', array(), AVTAMFI_VERSION, true );

    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'avtamfi_assets' );

// ---------------------------------------------------------------------
// 3. Includes
// ---------------------------------------------------------------------
require_once AVTAMFI_DIR . 'inc/helpers.php';
require_once AVTAMFI_DIR . 'inc/customizer.php';

// ---------------------------------------------------------------------
// 4. Body classes
// ---------------------------------------------------------------------
function avtamfi_body_classes( $classes ) {
    if ( is_front_page() ) { $classes[] = 'tamfi-home-v2'; }
    return $classes;
}
add_filter( 'body_class', 'avtamfi_body_classes' );

// ---------------------------------------------------------------------
// 5. Excerpt length
// ---------------------------------------------------------------------
function avtamfi_excerpt_length( $length ) { return 22; }
add_filter( 'excerpt_length', 'avtamfi_excerpt_length', 999 );

function avtamfi_excerpt_more( $more ) { return '…'; }
add_filter( 'excerpt_more', 'avtamfi_excerpt_more' );

// ---------------------------------------------------------------------
// 6. Byline (protects sensitive author emails; consistent brand voice)
// ---------------------------------------------------------------------

/**
 * The consistent byline name used on all public post cards / bylines.
 */
function avtamfi_byline_name() {
    return trim( (string) get_theme_mod( 'avtamfi_byline_name', 'TAMFI Communications' ) );
}

/**
 * Two-letter avatar initials for the byline.
 */
function avtamfi_byline_initials() {
    $ini = trim( (string) get_theme_mod( 'avtamfi_byline_initials', 'TC' ) );
    return $ini ? substr( $ini, 0, 3 ) : 'TC';
}

/**
 * Kill author archive URLs — closes the door on WP surfacing author emails
 * or exposing the individual user account behind posts.
 */
function avtamfi_no_author_archives( $link ) { return home_url( '/' ); }
add_filter( 'author_link', 'avtamfi_no_author_archives' );

function avtamfi_redirect_author_archives() {
    if ( is_author() ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; }
}
add_action( 'template_redirect', 'avtamfi_redirect_author_archives' );

/**
 * Strip author info from REST + oEmbed so scrapers can't harvest user emails.
 */
function avtamfi_strip_rest_author( $response, $post ) {
    if ( isset( $response->data['author'] ) ) $response->data['author'] = 0;
    return $response;
}
add_filter( 'rest_prepare_post', 'avtamfi_strip_rest_author', 10, 2 );

// ---------------------------------------------------------------------
// 7. Featured image fallback
// ---------------------------------------------------------------------

/**
 * Render a story-card image. Order of preference:
 *   1. Post's featured image
 *   2. First <img> found in post content
 *   3. Branded gradient placeholder (respects the $variant slug)
 *
 * @param string $variant One of s1|s2|s3|s4 — controls the fallback gradient.
 * @param string $size    Registered image size.
 */
function avtamfi_story_thumb( $variant = 's1', $size = 'avtamfi-card' ) {
    if ( has_post_thumbnail() ) {
        the_post_thumbnail( $size, array(
            'style'   => 'position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;',
            'loading' => 'lazy',
        ) );
        return;
    }
    // 2. First image in the content
    $content = get_the_content();
    if ( $content && preg_match( '/<img[^>]+src=([\'"])([^\'"]+)\1/i', $content, $m ) ) {
        printf(
            '<img src="%s" alt="" loading="lazy" style="position:absolute;inset:0;width:100%%;height:100%%;object-fit:cover;z-index:0;" />',
            esc_url( $m[2] )
        );
        return;
    }
    // 3. Branded gradient fallback — mark the wrapper so CSS can style
    echo '<span class="story-fallback story-fallback-' . esc_attr( $variant ) . '" aria-hidden="true"></span>';
}

// ---------------------------------------------------------------------
// 8. Nav menu fallback (until a site administrator configures the menu)
// ---------------------------------------------------------------------
function avtamfi_nav_fallback() {
    $items = array(
        __( 'About',            'appsvalle-tamfi' ) => '/about/',
        __( 'Members',          'appsvalle-tamfi' ) => '/members-directory/',
        __( 'Resources',        'appsvalle-tamfi' ) => '/member-resources/',
        __( 'Code of Conduct',  'appsvalle-tamfi' ) => '/code-of-conduct/',
        __( 'Events',           'appsvalle-tamfi' ) => '/events-list/',
        __( 'News',             'appsvalle-tamfi' ) => '/category/news/',
        __( 'Contact',          'appsvalle-tamfi' ) => '/contact/',
    );
    echo '<ul class="nav-menu">';
    foreach ( $items as $label => $slug ) {
        printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( $slug ) ), esc_html( $label ) );
    }
    echo '</ul>';
}

// ---------------------------------------------------------------------
// 9. TAMFI-hosted newsletter signup endpoint
// ---------------------------------------------------------------------
/**
 * Local capture — logs subscription intent to a hidden option, sends
 * a notification to the Secretariat email, then bounces back with a
 * thank-you flag. No external newsletter subscription is required.
 */
function avtamfi_handle_subscribe() {
    if ( empty( $_POST['avtamfi_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['avtamfi_nonce'] ) ), 'avtamfi_subscribe' ) ) {
        wp_die( esc_html__( 'Security check failed.', 'appsvalle-tamfi' ) );
    }
    if ( ! empty( $_POST['company_website'] ) ) {
        wp_safe_redirect( add_query_arg( 'subscribe', 'ok', home_url( '/' ) ) );
        exit;
    }
    $name        = sanitize_text_field( wp_unslash( $_POST['full_name']   ?? '' ) );
    $email       = sanitize_email(     wp_unslash( $_POST['email']        ?? '' ) );
    $institution = sanitize_text_field( wp_unslash( $_POST['institution'] ?? '' ) );

    if ( ! is_email( $email ) ) {
        wp_safe_redirect( add_query_arg( 'subscribe', 'bademail', wp_get_referer() ?: home_url() ) );
        exit;
    }

    // Append to hidden option
    $log = get_option( 'avtamfi_subscribers', array() );
    if ( ! is_array( $log ) ) $log = array();
    foreach ( $log as $subscriber ) {
        if ( isset( $subscriber['email'] ) && strcasecmp( $subscriber['email'], $email ) === 0 ) {
            wp_safe_redirect( add_query_arg( 'subscribe', 'ok', wp_get_referer() ?: home_url() ) );
            exit;
        }
    }
    $log[] = array(
        'name'        => $name,
        'email'       => $email,
        'institution' => $institution,
        'at'          => current_time( 'mysql' ),
        'ip'          => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
    );
    update_option( 'avtamfi_subscribers', $log );

    // Notify Secretariat
    $to = sanitize_email( get_theme_mod( 'avtamfi_newsletter_alert_email', 'secretariat@example.invalid' ) );
    if ( ! is_email( $to ) ) {
        $to = 'secretariat@example.invalid';
    }
    if ( $to ) {
        wp_mail(
            $to,
            'New TAMFI newsletter signup',
            "Name: $name\nEmail: $email\nInstitution: $institution\nAt: " . current_time( 'mysql' )
        );
    }

    wp_safe_redirect( add_query_arg( 'subscribe', 'ok', wp_get_referer() ?: home_url() ) );
    exit;
}
add_action( 'admin_post_nopriv_avtamfi_subscribe', 'avtamfi_handle_subscribe' );
add_action( 'admin_post_avtamfi_subscribe',        'avtamfi_handle_subscribe' );

// Keep newsletter alerts separate from the public contact address.
function avtamfi_newsletter_alert_settings( $wp_customize ) {
    $wp_customize->add_setting( 'avtamfi_newsletter_alert_email', array(
        'default' => 'secretariat@example.invalid',
        'sanitize_callback' => 'sanitize_email',
    ) );
    $wp_customize->add_control( 'avtamfi_newsletter_alert_email', array(
        'label' => 'Newsletter alert email',
        'description' => 'New-subscriber notifications are sent here. TAMFI stores signups on this website; no external newsletter subscription is required.',
        'section' => 'avtamfi_popups',
        'type' => 'email',
        'priority' => 45,
    ) );
}
add_action( 'customize_register', 'avtamfi_newsletter_alert_settings', 20 );

// Retire the external signup URL control; all forms submit to TAMFI.
function avtamfi_retire_external_newsletter_setting( $wp_customize ) {
    $wp_customize->remove_control( 'avtamfi_popup_news_mc_url' );
    $wp_customize->remove_setting( 'avtamfi_popup_news_mc_url' );
}
add_action( 'customize_register', 'avtamfi_retire_external_newsletter_setting', 30 );
