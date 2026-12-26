<?php
/**
 * Shop pages: page wrapper, cart link, and the colours and sizes of a helmet.
 */

defined( 'ABSPATH' ) || exit;

// The theme styles the classic shop pages itself. Cart and Checkout are blocks and keep their own CSS.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

add_action(
	'woocommerce_before_main_content',
	function () {
		echo '<main id="main" class="hjc-shop">';
	},
	5
);
add_action(
	'woocommerce_after_main_content',
	function () {
		echo '</main>';
	},
	50
);

// The trail of links is useful on a product, and noise on the store page.
add_action(
	'wp',
	function () {
		if ( ! is_product() ) {
			remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
		}
	}
);

/* ---------- Cart link in the header ---------- */

function hjc_cart_link() {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	printf(
		'<a class="hjc-cart" href="%1$s">%2$s (<span class="hjc-cart__count">%3$d</span>)</a>',
		esc_url( wc_get_cart_url() ),
		esc_html__( 'Cart', 'hjc-helmets' ),
		(int) $count
	);
}

add_filter(
	'woocommerce_add_to_cart_fragments',
	function ( $fragments ) {
		ob_start();
		hjc_cart_link();
		$fragments['a.hjc-cart'] = ob_get_clean();
		return $fragments;
	}
);

/* ---------- Colours and sizes of a helmet ---------- */

/** Colour terms on a product, in the order set in WP Admin. */
function hjc_colour_terms( $product ) {
	if ( ! taxonomy_exists( HJC_COLOUR_TAX ) ) {
		return array();
	}
	$terms = wc_get_product_terms( $product->get_id(), HJC_COLOUR_TAX, array( 'fields' => 'all' ) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/** The colour a product shows first: its default choice, or else its first colour. */
function hjc_default_colour( $product ) {
	$terms = hjc_colour_terms( $product );
	if ( ! $terms ) {
		return array( 'slug' => '', 'swatch' => '#8c8f91', 'tile' => '#d1d3d4' );
	}
	$default = $product->get_default_attributes()[ HJC_COLOUR_TAX ] ?? '';
	$pick    = $terms[0];
	foreach ( $terms as $term ) {
		if ( $term->slug === $default ) {
			$pick = $term;
		}
	}
	return array( 'slug' => $pick->slug ) + hjc_term_colours( $pick->term_id );
}

/**
 * Everything a store tile needs to switch colour and add the exact helmet to the cart.
 * Returns null when the product has no colour and size choices.
 */
function hjc_tile_options( $product ) {
	if ( ! $product->is_type( 'variable' ) || ! taxonomy_exists( HJC_SIZE_TAX ) ) {
		return null;
	}
	$sizes = wc_get_product_terms( $product->get_id(), HJC_SIZE_TAX, array( 'fields' => 'all' ) );
	$terms = hjc_colour_terms( $product );
	if ( ! $terms || ! $sizes || is_wp_error( $sizes ) || 2 !== count( $product->get_variation_attributes() ) ) {
		return null;
	}

	$colours = array();
	foreach ( $terms as $term ) {
		$colours[ $term->slug ] = array( 'name' => $term->name, 'img' => null, 'sizes' => array() ) + hjc_term_colours( $term->term_id );
	}

	foreach ( $product->get_visible_children() as $id ) {
		$variation = wc_get_product( $id );
		if ( ! $variation ) {
			continue;
		}
		$choice = $variation->get_attributes();
		$colour = $choice[ HJC_COLOUR_TAX ] ?? '';
		$size   = $choice[ HJC_SIZE_TAX ] ?? '';
		// A variation left on "Any colour" or "Any size" can't be added in one click.
		if ( '' === $size || ! isset( $colours[ $colour ] ) ) {
			return null;
		}
		if ( $variation->is_in_stock() && $variation->is_purchasable() ) {
			$colours[ $colour ]['sizes'][ $size ] = $id;
		}
		if ( ! $colours[ $colour ]['img'] && $variation->get_image_id() ) {
			$src = wp_get_attachment_image_src( $variation->get_image_id(), 'woocommerce_thumbnail' );
			if ( $src ) {
				$colours[ $colour ]['img'] = array( $src[0], (string) wp_get_attachment_image_srcset( $variation->get_image_id(), 'woocommerce_thumbnail' ) );
			}
		}
	}

	return array( 'colours' => $colours, 'sizes' => wp_list_pluck( $sizes, 'name', 'slug' ) );
}

/* ---------- Product page ---------- */

// Put the product inside its colour's world, and hand the script every colour it can switch to.
add_filter(
	'woocommerce_post_class',
	function ( $classes, $product ) {
		if ( is_product() && get_queried_object_id() === $product->get_id() ) {
			$classes[] = 'hjc-product';
		}
		return $classes;
	},
	10,
	2
);

add_action(
	'woocommerce_before_single_product_summary',
	function () {
		global $product;
		$data = array();
		foreach ( hjc_colour_terms( $product ) as $term ) {
			$data[ $term->slug ] = hjc_term_colours( $term->term_id );
		}
		printf(
			'<div class="hjc-world" style="--tile:%s" data-colours="%s">',
			esc_attr( hjc_default_colour( $product )['tile'] ),
			esc_attr( wp_json_encode( $data ) )
		);
	},
	5
);
add_action(
	'woocommerce_before_single_product_summary',
	function () {
		echo '</div>';
	},
	50
);

add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		return array( 'posts_per_page' => 3, 'columns' => 3 ) + $args;
	}
);
