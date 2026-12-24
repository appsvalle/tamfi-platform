<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Custom Post Types & Taxonomies.
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_CPT {

    public function register() {
        $this->register_institution();
        $this->register_taxonomies();
    }

    private function register_institution() {
        $singular = MOS_Helpers::term( 'unit_singular' );
        $plural   = MOS_Helpers::term( 'unit_plural' );

        $labels = array(
            'name'                  => $plural,
            'singular_name'         => $singular,
            'menu_name'             => $plural,
            'name_admin_bar'        => $singular,
            'add_new'               => __( 'Add New', MEMBEROS_TEXTDOMAIN ),
            'add_new_item'          => sprintf( __( 'Add New %s', MEMBEROS_TEXTDOMAIN ), $singular ),
            'new_item'              => sprintf( __( 'New %s', MEMBEROS_TEXTDOMAIN ), $singular ),
            'edit_item'             => sprintf( __( 'Edit %s', MEMBEROS_TEXTDOMAIN ), $singular ),
            'view_item'             => sprintf( __( 'View %s', MEMBEROS_TEXTDOMAIN ), $singular ),
            'all_items'             => sprintf( __( 'All %s', MEMBEROS_TEXTDOMAIN ), $plural ),
            'search_items'          => sprintf( __( 'Search %s', MEMBEROS_TEXTDOMAIN ), $plural ),
            'not_found'             => sprintf( __( 'No %s found.', MEMBEROS_TEXTDOMAIN ), strtolower( $plural ) ),
            'featured_image'        => __( 'Logo / Crest', MEMBEROS_TEXTDOMAIN ),
            'set_featured_image'    => __( 'Set logo', MEMBEROS_TEXTDOMAIN ),
        );

        register_post_type( 'mos_institution', array(
            'labels'              => $labels,
            'public'              => true,
            'show_in_menu'        => 'memberos',
            'show_in_rest'        => true,
            'rest_base'           => 'institutions',
            'has_archive'         => true,
            'rewrite'             => array( 'slug' => 'institution', 'with_front' => false ),
            'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
            'menu_icon'           => 'dashicons-bank',
            'menu_position'       => 26,
            'capability_type'     => array( 'mos_institution', 'mos_institutions' ),
            'map_meta_cap'        => true,
            'capabilities'        => array(
                'edit_post'              => 'edit_mos_institution',
                'read_post'              => 'read_mos_institution',
                'delete_post'            => 'delete_mos_institution',
                'edit_posts'             => 'mos_manage_institutions',
                'edit_others_posts'      => 'mos_manage_institutions',
                'publish_posts'          => 'mos_manage_institutions',
                'read_private_posts'     => 'mos_manage_institutions',
                'delete_posts'           => 'mos_manage_institutions',
                'delete_private_posts'   => 'mos_manage_institutions',
                'delete_published_posts' => 'mos_manage_institutions',
                'delete_others_posts'    => 'mos_manage_institutions',
                'edit_private_posts'     => 'mos_manage_institutions',
                'edit_published_posts'   => 'mos_manage_institutions',
                'create_posts'           => 'mos_manage_institutions',
            ),
        ) );
    }

    private function register_taxonomies() {
        // Institution type
        register_taxonomy( 'mos_institution_type', array( 'mos_institution' ), array(
            'labels' => array(
                'name'          => __( 'Institution Types', MEMBEROS_TEXTDOMAIN ),
                'singular_name' => __( 'Institution Type',  MEMBEROS_TEXTDOMAIN ),
                'menu_name'     => __( 'Types',             MEMBEROS_TEXTDOMAIN ),
            ),
            'public'        => true,
            'hierarchical'  => true,
            'show_admin_column' => true,
            'show_in_rest'  => true,
            'rewrite'       => array( 'slug' => 'institution-type' ),
        ) );

        // Products offered
        register_taxonomy( 'mos_product', array( 'mos_institution' ), array(
            'labels' => array(
                'name'          => __( 'Products', MEMBEROS_TEXTDOMAIN ),
                'singular_name' => __( 'Product',  MEMBEROS_TEXTDOMAIN ),
            ),
            'public'        => true,
            'hierarchical'  => true,
            'show_admin_column' => true,
            'show_in_rest'  => true,
            'rewrite'       => array( 'slug' => 'product' ),
        ) );

        // Regions served
        register_taxonomy( 'mos_region', array( 'mos_institution' ), array(
            'labels' => array(
                'name'          => __( 'Regions Served', MEMBEROS_TEXTDOMAIN ),
                'singular_name' => __( 'Region',  MEMBEROS_TEXTDOMAIN ),
            ),
            'public'        => true,
            'hierarchical'  => true,
            'show_admin_column' => false,
            'show_in_rest'  => true,
            'rewrite'       => array( 'slug' => 'region' ),
        ) );

        // Seed default terms if first run
        if ( ! get_option( 'memberos_terms_seeded' ) ) {
            $types = array(
                'Commercial Bank', 'Regional Bank', 'Microfinance Bank',
                'MFI Company', 'SACCOS', 'VICOBA Apex',
                'NGO / CBO', 'Micro-Insurance', 'BDS Provider',
                'ICT / Technology', 'Auditor / Consultant',
            );
            foreach ( $types as $t ) {
                if ( ! term_exists( $t, 'mos_institution_type' ) ) { wp_insert_term( $t, 'mos_institution_type' ); }
            }
            $products = array(
                'Microloans', 'Group Loans', 'SME Loans', 'Savings', 'Insurance',
                'Renewable Energy Finance', 'Water & Sanitation Finance',
                'Housing Microfinance', 'Agricultural Finance', 'Money Transfer',
                'Mobile Banking', 'Digital Lending',
            );
            foreach ( $products as $p ) {
                if ( ! term_exists( $p, 'mos_product' ) ) { wp_insert_term( $p, 'mos_product' ); }
            }
            foreach ( MOS_Helpers::regions() as $r ) {
                if ( ! term_exists( $r, 'mos_region' ) ) { wp_insert_term( $r, 'mos_region' ); }
            }
            update_option( 'memberos_terms_seeded', 1 );
        }
    }
}
