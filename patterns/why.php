<?php
/**
 * Title: Why HJC
 * Slug: hjc-helmets/why
 * Description: A rider photo with three reasons to choose HJC.
 * Categories: hjc-landing
 */

defined( 'ABSPATH' ) || exit;
$hjc_reasons = array(
	__( 'Its own wind tunnel', 'hjc-helmets' )    => __( 'HJC has a tunnel of its own, where it tests noise, airflow and shape.', 'hjc-helmets' ),
	__( 'Raced in MotoGP', 'hjc-helmets' )        => __( 'Fabio Quartararo signed in 2023 to race the RPHA 1. Brad Binder has a replica in his own colours.', 'hjc-helmets' ),
	__( 'Safety you can check', 'hjc-helmets' )   => __( 'Every helmet page names the safety standard it meets, such as ECE 22.06.', 'hjc-helmets' ),
);
?>
<!-- wp:group {"metadata":{"name":"Why HJC"},"align":"full","className":"hjc-why","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull hjc-why"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"hjc-rider"} -->
<figure class="wp-block-image size-full hjc-rider"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/rider-binder-wide.webp' ) ); ?>" alt="<?php esc_attr_e( 'Brad Binder in an HJC helmet, tucked in on his MotoGP bike', 'hjc-helmets' ); ?>"/><figcaption class="wp-element-caption">Photo: <a href="https://commons.wikimedia.org/wiki/File:MotoGP_2026_Austria_Nr._33_Binder_(2).jpg">Brad Binder, MotoGP Austria 2026</a> by Lukas Raich, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>, cropped and darkened at the edges</figcaption></figure>
<!-- /wp:image -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Making helmets since 1971', 'hjc-helmets' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"hjc-why__reasons","layout":{"type":"default"}} -->
<div class="wp-block-group hjc-why__reasons"><?php foreach ( $hjc_reasons as $hjc_title => $hjc_text ) : ?><!-- wp:group {"className":"hjc-why__reason","layout":{"type":"default"}} -->
<div class="wp-block-group hjc-why__reason"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html( $hjc_title ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html( $hjc_text ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --><?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
