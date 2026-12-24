<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Customizer — TAMFI v2 site options
 * All editable from Appearance → Customize → "TAMFI — v2 Content"
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function avtamfi_customize_register( $wp_customize ) {

    // ==================== CONTACT ====================
    $wp_customize->add_section( 'avtamfi_contact', array(
        'title'    => __( 'TAMFI — Contact', 'appsvalle-tamfi' ),
        'priority' => 30,
    ) );
    $contact = array(
        array( 'contact_phone1',  'Primary phone (e.g. Secretariat)',   '',                                              'text' ),
        array( 'contact_phone2',  'Secondary phone',                    '',                              'text' ),
        array( 'contact_email',   'Public email',                       'secretariat@example.invalid',                                'text' ),
        array( 'contact_address', 'Address (Secretariat)',              "TAMFI Secretariat\nDar es Salaam, Tanzania",    'textarea' ),
        array( 'byline_name',     'Byline name shown on posts',         'TAMFI Communications',                          'text' ),
        array( 'byline_initials', 'Byline avatar initials',             'TC',                                            'text' ),
    );
    foreach ( $contact as $f ) {
        list( $k, $l, $d, $t ) = $f;
        $wp_customize->add_setting( 'avtamfi_' . $k, array( 'default' => $d, 'sanitize_callback' => 'sanitize_text_field' ) );
        $wp_customize->add_control( 'avtamfi_' . $k, array( 'label' => $l, 'section' => 'avtamfi_contact', 'type' => $t ) );
    }

    // ==================== HERO ====================
    $wp_customize->add_section( 'avtamfi_hero', array(
        'title'    => __( 'TAMFI — Hero', 'appsvalle-tamfi' ),
        'priority' => 31,
    ) );
    $hero = array(
        array( 'hero_pill',     'Pill badge',           '★ BoT-Recognised Self-Regulator' ),
        array( 'hero_line1',    'Headline line 1',      'Financing' ),
        array( 'hero_line2',    'Headline line 2',      'the unbanked' ),
        array( 'hero_line2_em', 'Italic word in line 2', 'unbanked' ),
        array( 'hero_line3',    'Headline line 3',      'backbone.' ),
        array( 'hero_lede',     'Hero lede paragraph',  "TAMFI is the not-for-profit umbrella body for Tanzania's microfinance industry — uniting commercial banks, MFIs, SACCOS, VICOBA apex bodies and service providers behind one credible voice. <strong>469 institutions. 1.2 million micro-entrepreneurs. The Bank of Tanzania's recognised self-regulator.</strong>" ),
        array( 'hero_cta1',     'Primary CTA label',    'Apply for membership →' ),
        array( 'hero_cta1_url', 'Primary CTA URL',      '/join-tanzanias-leading-microfinance-network-apply-for-tamfi-membership/' ),
        array( 'hero_cta2',     'Secondary CTA label',  'View members directory' ),
        array( 'hero_cta2_url', 'Secondary CTA URL',    '/members-directory/' ),

        array( 'stat1_n', 'Stat 1 — number', '469' ),
        array( 'stat1_l', 'Stat 1 — label',  'Member institutions' ),
        array( 'stat2_n', 'Stat 2 — number', '1.2M' ),
        array( 'stat2_l', 'Stat 2 — label',  'Clients reached' ),
        array( 'stat3_n', 'Stat 3 — number', '25' ),
        array( 'stat3_l', 'Stat 3 — label',  'Years of voice' ),

        array( 'hv_mast',   'Visual masthead',     'The TAMFI Quarterly' ),
        array( 'hv_mast_2', 'Visual sub-mast',     'Voice of Microfinance · Tanzania' ),
        array( 'hv_corner', 'Visual corner top',   'Q2' ),
        array( 'hv_corner_year', 'Visual corner year', '2026' ),
        array( 'hv_pull',   'Pull-quote',          'TAMFI is the <em>Network and Voice</em> for Tanzania Microfinance Institutions — providing useful linkages and networking services to members, and promoting responsible financial services.' ),
        array( 'hv_pull_attr', 'Pull-quote attribution', '— TAMFI Mission · Constitution Article 2 · Reaffirmed 2024' ),
        array( 'hv_foot1_n', 'Visual footer stat 1 number', '120+' ),
        array( 'hv_foot1_l', 'Visual footer stat 1 label',  'Members at AGM 2026' ),
        array( 'hv_foot2_n', 'Visual footer stat 2 number', '31/31' ),
        array( 'hv_foot2_l', 'Visual footer stat 2 label',  'Regions served' ),
        array( 'hv_stamp',   'Stamp text (3 lines, <br>)',  'BoT · 2025<br>Guided<br>Self-Regulator' ),
    );
    foreach ( $hero as $f ) {
        list( $k, $l, $d ) = $f;
        $type = ( strlen( $d ) > 70 ) ? 'textarea' : 'text';
        $wp_customize->add_setting( 'avtamfi_' . $k, array( 'default' => $d, 'sanitize_callback' => 'wp_kses_post' ) );
        $wp_customize->add_control( 'avtamfi_' . $k, array( 'label' => $l, 'section' => 'avtamfi_hero', 'type' => $type ) );
    }

    // ==================== MISSION ====================
    $wp_customize->add_section( 'avtamfi_mission', array(
        'title'    => __( 'TAMFI — Mission Section', 'appsvalle-tamfi' ),
        'priority' => 32,
    ) );
    $mission = array(
        array( 'mission_heading', 'Heading',         'The voice of Tanzanian <em>microfinance</em>.' ),
        array( 'mission_p1', 'Paragraph 1', "For <strong>twenty-five years</strong> TAMFI has been the platform where every microfinance stakeholder — institution, regulator, donor, client — meets, dialogues, voices concerns, networks and collaborates to develop the sector." ),
        array( 'mission_p2', 'Paragraph 2', "Our mission is to act as <em>Network and Voice</em> for Tanzania Microfinance Institutions, providing useful linkages and networking services to members and <em>promoting responsible financial services</em>." ),
        array( 'mission_p3', 'Paragraph 3', "In August 2025 the Bank of Tanzania formally elevated us to <strong>Guided Self-Regulator</strong> for the microfinance sector — recognition of two decades of advocacy, code-of-conduct stewardship, and institutional capacity-building. When you join TAMFI, you do not buy a service. You join a <strong>voice</strong>." ),
        array( 'ceo_initials', 'CEO initials (signature mark)', 'WT' ),
        array( 'ceo_name',     'CEO full name',                 'Demo Director' ),
        array( 'ceo_title',    'CEO title line',                'Chief Executive Officer · TAMFI Secretariat · Dar es Salaam' ),
    );
    foreach ( $mission as $f ) {
        list( $k, $l, $d ) = $f;
        $type = ( strlen( $d ) > 70 ) ? 'textarea' : 'text';
        $wp_customize->add_setting( 'avtamfi_' . $k, array( 'default' => $d, 'sanitize_callback' => 'wp_kses_post' ) );
        $wp_customize->add_control( 'avtamfi_' . $k, array( 'label' => $l, 'section' => 'avtamfi_mission', 'type' => $type ) );
    }

    // ==================== CTA / FOOTER CREDIT ====================
    $wp_customize->add_section( 'avtamfi_footer', array(
        'title'    => __( 'TAMFI — Credit Line', 'appsvalle-tamfi' ),
        'priority' => 38,
    ) );
    $wp_customize->add_setting( 'avtamfi_credit', array(
        'default'           => 'Designed &amp; built by <a href="https://vallesites.com" target="_blank" rel="noopener">ValleSites.com</a> &nbsp;·&nbsp; An <a href="https://appsvalle.com" target="_blank" rel="noopener">AppsValle</a> product',
        'sanitize_callback' => 'wp_kses_post',
    ) );
    $wp_customize->add_control( 'avtamfi_credit', array(
        'label' => 'Credit line HTML', 'section' => 'avtamfi_footer', 'type' => 'textarea',
    ) );

    // ==================== POPUPS ====================
    $wp_customize->add_section( 'avtamfi_popups', array(
        'title'    => __( 'TAMFI — Popups (Newsletter + Announcements)', 'appsvalle-tamfi' ),
        'priority' => 34,
    ) );

    // -- Newsletter popup --
    $popups_news = array(
        array( 'popup_news_enabled', 'Show newsletter card?', '1',   'checkbox' ),
        array( 'popup_news_mode',    'Display style — slidein (bottom-right, non-blocking) or modal (blocks page)', 'slidein', 'select', array( 'slidein' => 'Slide-in card (recommended)', 'modal' => 'Modal (blocks page)' ) ),
        array( 'popup_news_mc_url',  'Mailchimp form action URL (from Audience → Signup forms → Embedded forms → copy the <form action="..."> URL)', '', 'text' ),
        array( 'popup_news_delay',   'Delay before appearing (seconds)', '30', 'number' ),
    );
    foreach ( $popups_news as $f ) {
        $k = $f[0]; $l = $f[1]; $d = $f[2]; $t = $f[3];
        $choices = isset( $f[4] ) ? $f[4] : null;
        $sanitize = ( $t === 'number' || $t === 'checkbox' ) ? 'absint' : 'sanitize_text_field';
        $wp_customize->add_setting( 'avtamfi_' . $k, array( 'default' => $d, 'sanitize_callback' => $sanitize ) );
        $args = array( 'label' => $l, 'section' => 'avtamfi_popups', 'type' => $t );
        if ( $choices ) $args['choices'] = $choices;
        $wp_customize->add_control( 'avtamfi_' . $k, $args );
    }

    // -- Announcement popup --
    $popups_anno = array(
        array( 'popup_anno_enabled',    'Show announcement?',        '1',                             'checkbox' ),
        array( 'popup_anno_mode',       'Display style — bar (sticky top, non-blocking) or modal (blocks page)', 'bar', 'select', array( 'bar' => 'Sticky top bar (recommended)', 'modal' => 'Modal (blocks page)' ) ),
        array( 'popup_anno_title',      'Tag / label',              'Upcoming event',                'text' ),
        array( 'popup_anno_headline',   'Headline',                 'TAMFI Annual General Meeting 2027', 'text' ),
        array( 'popup_anno_body',       'Body (only shown in modal mode)', "Join the TAMFI Annual General Meeting at the Peacock Hotel, Dar es Salaam — voting on accounts, electing the board, and setting the strategic agenda for the year ahead.", 'textarea' ),
        array( 'popup_anno_date',       'Target date/time for countdown (YYYY-MM-DDThh:mm:ss)', '2027-02-26T09:00:00', 'text' ),
        array( 'popup_anno_cta_label',  'Button label',             'Register your attendance',      'text' ),
        array( 'popup_anno_cta_url',    'Button URL',               '/events-list/',                 'text' ),
    );
    foreach ( $popups_anno as $f ) {
        $k = $f[0]; $l = $f[1]; $d = $f[2]; $t = $f[3];
        $choices = isset( $f[4] ) ? $f[4] : null;
        $sanitize = ( $t === 'checkbox' ) ? 'absint' : ( $t === 'textarea' ? 'wp_kses_post' : 'sanitize_text_field' );
        $wp_customize->add_setting( 'avtamfi_' . $k, array( 'default' => $d, 'sanitize_callback' => $sanitize ) );
        $args = array( 'label' => $l, 'section' => 'avtamfi_popups', 'type' => $t );
        if ( $choices ) $args['choices'] = $choices;
        $wp_customize->add_control( 'avtamfi_' . $k, $args );
    }

    // ==================== YOUTUBE ====================
    $wp_customize->add_section( 'avtamfi_youtube', array(
        'title'    => __( 'TAMFI — YouTube Testimonials', 'appsvalle-tamfi' ),
        'priority' => 35,
    ) );
    $yt = array(
        array( 'yt_channel',    'TAMFI YouTube channel URL',      'https://www.youtube.com/@tamfi', 'text' ),
        array( 'yt_video_ids',  'Video IDs (comma-separated). Format: VIDEOID or VIDEOID:Title|Caption. Get the VIDEOID from the youtube.com/watch?v=VIDEOID URL.', '', 'textarea' ),
    );
    foreach ( $yt as $f ) {
        list( $k, $l, $d, $t ) = $f;
        $wp_customize->add_setting( 'avtamfi_' . $k, array( 'default' => $d, 'sanitize_callback' => 'sanitize_textarea_field' ) );
        $wp_customize->add_control( 'avtamfi_' . $k, array( 'label' => $l, 'section' => 'avtamfi_youtube', 'type' => $t ) );
    }
}
add_action( 'customize_register', 'avtamfi_customize_register' );
