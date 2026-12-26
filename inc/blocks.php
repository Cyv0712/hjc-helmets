<?php
/**
 * Two blocks for the landing page, and the category its patterns are listed under.
 *
 * Both blocks are drawn by PHP. Their settings show in the editor's sidebar.
 */

defined( 'ABSPATH' ) || exit;

function hjc_shop_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

add_action(
	'init',
	function () {
		register_block_pattern_category( 'hjc-landing', array( 'label' => __( 'HJC landing page', 'hjc-helmets' ) ) );

		register_block_type(
			'hjc/wind-speed',
			array(
				'api_version'     => 3,
				'title'           => __( 'Wind speed slider', 'hjc-helmets' ),
				'description'     => __( 'Changes the airflow around the hero helmet.', 'hjc-helmets' ),
				'icon'            => 'performance',
				'category'        => 'theme',
				'attributes'      => array(
					'label' => array( 'type' => 'string', 'label' => __( 'Label', 'hjc-helmets' ), 'default' => __( 'Drag to raise the wind speed', 'hjc-helmets' ) ),
					'start' => array( 'type' => 'integer', 'label' => __( 'Starting speed (0 to 200 km/h)', 'hjc-helmets' ), 'default' => 160 ),
				),
				'supports'        => array( 'autoRegister' => true, 'html' => false, 'multiple' => false ),
				'render_callback' => 'hjc_render_wind_speed',
			)
		);

		register_block_type(
			'hjc/featured-helmets',
			array(
				'api_version'     => 3,
				'title'           => __( 'Featured helmets', 'hjc-helmets' ),
				'description'     => __( 'Shows products marked as featured (the star) in Products.', 'hjc-helmets' ),
				'icon'            => 'star-filled',
				'category'        => 'theme',
				'attributes'      => array(
					'count' => array( 'type' => 'integer', 'label' => __( 'How many', 'hjc-helmets' ), 'default' => 3 ),
				),
				'supports'        => array( 'autoRegister' => true, 'html' => false ),
				'render_callback' => 'hjc_render_featured_helmets',
			)
		);
	}
);

function hjc_render_wind_speed( $attributes ) {
	$start = min( 200, max( 0, (int) $attributes['start'] ) );
	return sprintf(
		'<div %1$s><div class="hjc-wind__top"><label for="hjc-speed">%2$s</label><output for="hjc-speed"><span class="hjc-wind__value">%3$d</span> km/h</output></div><input id="hjc-speed" type="range" min="0" max="200" step="5" value="%3$d"></div>',
		get_block_wrapper_attributes( array( 'class' => 'hjc-wind' ) ),
		esc_html( $attributes['label'] ),
		$start
	);
}

function hjc_render_featured_helmets( $attributes ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '';
	}
	$products = wc_get_products(
		array(
			'featured'   => true,
			'status'     => 'publish',
			'visibility' => 'catalog',
			'limit'      => max( 1, (int) $attributes['count'] ),
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
		)
	);
	if ( ! $products ) {
		return current_user_can( 'edit_products' )
			? '<p>' . esc_html__( 'No featured helmets yet. In Products, click the star next to a helmet. Only you can see this note.', 'hjc-helmets' ) . '</p>'
			: '';
	}
	$out = '';
	foreach ( $products as $product ) {
		$colour = hjc_default_colour( $product );
		$out   .= sprintf(
			'<li style="--tile:%1$s"><a href="%2$s"><span class="hjc-card__name">%3$s</span><span class="hjc-card__price">%4$s</span>%5$s</a></li>',
			esc_attr( $colour['tile'] ),
			esc_url( $product->get_permalink() ),
			esc_html( $product->get_name() ),
			wp_kses_post( $product->get_price_html() ),
			$product->get_image( 'woocommerce_single', array( 'alt' => '', 'sizes' => '(min-width: 900px) 40vw, 90vw' ) )
		);
	}
	return '<ul ' . get_block_wrapper_attributes( array( 'class' => 'hjc-cards' ) ) . '>' . $out . '</ul>';
}
