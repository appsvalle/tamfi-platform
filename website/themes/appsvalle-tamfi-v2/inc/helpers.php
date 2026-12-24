<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Helpers
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Read a customizer option with default fallback.
 */
function avtamfi_opt( $key, $default = '' ) {
    return get_theme_mod( 'avtamfi_' . $key, $default );
}

/**
 * Output an escaped customizer value.
 */
function avtamfi_e( $key, $default = '' ) {
    echo esc_html( avtamfi_opt( $key, $default ) );
}

/**
 * Output a customizer value that may contain limited HTML (links, em, strong).
 */
function avtamfi_kses( $key, $default = '' ) {
    echo wp_kses_post( avtamfi_opt( $key, $default ) );
}
