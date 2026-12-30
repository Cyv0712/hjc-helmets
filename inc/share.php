<?php
/**
 * What a chat app or social site shows when someone shares a link: a title, a sentence and a picture.
 */

defined( 'ABSPATH' ) || exit;

// Jetpack can add its own set, which would show up twice.
add_filter( 'jetpack_enable_open_graph', '__return_false' );

add_action(
	'wp_head',
	function () {
		$text  = __( 'A concept store for HJC motorcycle helmets, designed and built for a portfolio.', 'hjc-helmets' );
		$image = array( get_theme_file_uri( 'assets/img/share.jpg' ), 1200, 630 );
		$url   = is_front_page() ? home_url( '/' ) : ( is_singular() ? get_permalink() : '' );

		if ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			$model   = $product ? hjc_model_of( $product ) : null;
			$photo   = $product ? wp_get_attachment_image_src( $product->get_image_id(), 'woocommerce_single' ) : false;
			$text    = $model && $model['text'] ? wp_strip_all_tags( $model['text'] ) : $text;
			$image   = $photo ? $photo : $image;
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$url = hjc_shop_url();
		} elseif ( is_tax() ) {
			$url = get_term_link( get_queried_object() );
		}

		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $text ) );
		$tags = array(
			'og:type'         => 'website',
			'og:site_name'    => get_bloginfo( 'name' ),
			'og:title'        => wp_get_document_title(),
			'og:description'  => $text,
			'og:url'          => is_string( $url ) ? $url : '',
			'og:image'        => $image[0],
			'og:image:width'  => $image[1],
			'og:image:height' => $image[2],
		);
		foreach ( array_filter( $tags ) as $name => $value ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $name ), esc_attr( html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' ) ) );
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	},
	5
);
