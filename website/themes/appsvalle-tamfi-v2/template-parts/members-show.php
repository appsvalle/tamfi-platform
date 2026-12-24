<?php
// SPDX-License-Identifier: GPL-2.0-or-later if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! class_exists( 'MOS_Directory' ) || ! MOS_Helpers::setting( 'directory_enabled', 1 ) ) return;
$args = MOS_Directory::query_args( array( 'per_page' => 18 ) ); $members = new WP_Query( $args );
if ( ! $members->have_posts() ) return; ?>
<section class="members-show"><div class="container"><span class="eyebrow">Our members</span><h2>A network of <em>institutions.</em></h2><div class="mos-dir-grid">
<?php while ( $members->have_posts() ) : $members->the_post(); MemberOS::instance()->directory->render_card( get_post() ); endwhile; wp_reset_postdata(); ?>
</div><p><a class="btn btn-outline" href="<?php echo esc_url( MOS_Pages::url( 'directory' ) ); ?>">Explore the full directory</a></p></div></section>
