<?php
// SPDX-License-Identifier: GPL-2.0-or-later if ( ! defined( 'ABSPATH' ) ) exit; ?>
<section class="directory-wrap" id="directory"><div class="container">
<span class="eyebrow">Member directory</span><h2>Find a <em>TAMFI member</em> near you.</h2>
<p>Search listed institutions by name, product or regions served. Directory inclusion is not a regulatory licence endorsement.</p>
<?php if ( class_exists( 'MOS_Directory' ) && MOS_Helpers::setting( 'directory_enabled', 1 ) ) :
$args = MOS_Directory::query_args(); $args['posts_per_page'] = -1; $args['fields'] = 'ids';
$members = get_posts( $args ); $counts = array();
foreach ( $members as $id ) { $regions = wp_get_post_terms( $id, 'mos_region', array( 'fields' => 'names' ) ); if ( is_wp_error( $regions ) ) continue; foreach ( array_unique( $regions ) as $region ) $counts[$region] = ( $counts[$region] ?? 0 ) + 1; }
ksort( $counts ); ?>
<p><strong><?php echo esc_html( count( $members ) ); ?></strong> publicly listed institutions · <?php echo esc_html( count( $counts ) ); ?> regions served</p>
<details><summary>Coverage by region</summary><p>One institution may serve several regions. Regional totals must not be added together as unique members.</p><ul class="tamfi-region-counts">
<?php foreach ( $counts as $region => $count ) : ?><li><?php echo esc_html( $region . ': ' . $count ); ?></li><?php endforeach; ?></ul></details>
<?php echo do_shortcode( '[memberos_directory]' ); else : ?><p>The member directory is currently unavailable. Please contact the Secretariat.</p><?php endif; ?>
</div></section>
