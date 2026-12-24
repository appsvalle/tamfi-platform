<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if ( ! defined( 'ABSPATH' ) ) exit;
$items = get_option( 'mos_programme_content', array() );
$defaults = array(
    'energy' => array( 'title' => 'Renewable Energy Financing', 'summary' => 'Read TAMFI’s renewable energy financing programme stories and updates.', 'url' => home_url( '/category/renewableenergyfinancing/' ) ),
    'water' => array( 'title' => 'Water Supply & Sanitation', 'summary' => 'Read TAMFI’s water supply and sanitation financing stories and programme updates.', 'url' => home_url( '/category/waterandsanitationfinancing-news/' ) ),
    'policy' => array( 'title' => 'Advocacy & Self-Regulation', 'summary' => 'Explore TAMFI’s responsible finance, advocacy and self-regulation work.', 'url' => home_url( '/tamfi-code-of-conduct/' ) ),
); ?>
<section class="pillars" id="programmes"><div class="container"><div class="section-head reveal"><div><span class="eyebrow">Flagship programmes</span><span class="rule"></span><h2>Three pillars of <em>industry change</em>.</h2></div></div><div class="pillar-grid">
<?php $n = 0; foreach ( $defaults as $key => $default ) : $n++; $item = array_merge( $default, array_filter( $items[$key] ?? array(), 'strlen' ) ); ?>
<article class="pillar reveal"><div class="pillar-num"><?php echo esc_html( sprintf( '%02d', $n ) ); ?></div><h3><?php echo esc_html( $item['title'] ); ?></h3><p><?php echo esc_html( $item['summary'] ); ?></p><a class="more" href="<?php echo esc_url( $item['url'] ); ?>">Read programme stories</a></article>
<?php endforeach; ?></div></div></section>
