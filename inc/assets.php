<?php
/**
 * Styles and scripts.
 */

defined( 'ABSPATH' ) || exit;

/** The file's own change time, so browsers fetch a file again after it is edited. */
function hjc_asset_version( $file ) {
	return (string) filemtime( get_theme_file_path( $file ) );
}

function hjc_style( $name, $deps = array() ) {
	$file = "assets/css/$name.css";
	wp_enqueue_style( "hjc-$name", get_theme_file_uri( $file ), $deps, hjc_asset_version( $file ) );
}

function hjc_script( $name, $deps = array() ) {
	$file = "assets/js/$name.js";
	wp_enqueue_script( "hjc-$name", get_theme_file_uri( $file ), $deps, hjc_asset_version( $file ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		hjc_style( 'fonts' );
		hjc_style( 'base', array( 'hjc-fonts' ) );

		if ( is_front_page() ) {
			hjc_style( 'landing', array( 'hjc-base' ) );
			hjc_script( 'gsap.min' );
			hjc_script( 'ScrollTrigger.min', array( 'hjc-gsap.min' ) );
			hjc_script( 'landing', array( 'hjc-ScrollTrigger.min' ) );
		}

		if ( class_exists( 'WooCommerce' ) ) {
			hjc_style( 'shop', array( 'hjc-base' ) );
			if ( ! is_checkout() && ! is_account_page() ) {
				$deps = array();
				if ( is_product() ) {
					$deps[] = 'wc-add-to-cart-variation';
				}
				if ( is_cart() ) {
					$deps[] = 'wp-data';
				}
				hjc_script( 'shop', $deps );
				wp_localize_script(
					'hjc-shop',
					'hjcShop',
					array(
						'addUrl'  => WC_AJAX::get_endpoint( 'add_to_cart' ),
						'cartUrl' => wc_get_cart_url(),
						'text'    => array(
							/* translators: %s: colour name */
							'angles'  => __( 'Other angles shown in %s', 'hjc-helmets' ),
							'add'    => __( 'Add to cart', 'hjc-helmets' ),
							'quick'  => __( 'Add to cart in size', 'hjc-helmets' ),
							'filter' => __( 'Filter', 'hjc-helmets' ),
							'hide'   => __( 'Hide filters', 'hjc-helmets' ),
							'show'   => __( 'Show filters', 'hjc-helmets' ),
							'more'   => __( 'Show more helmets', 'hjc-helmets' ),
							'loading' => __( 'Loading more helmets', 'hjc-helmets' ),
							/* translators: 1: helmets on the page, 2: helmets in the list */
							'shown'  => __( '%1$s of %2$s helmets shown', 'hjc-helmets' ),
							'adding' => __( 'Adding', 'hjc-helmets' ),
							'added'  => __( 'Added', 'hjc-helmets' ),
							'sold'   => __( 'Sold out', 'hjc-helmets' ),
							'size'   => __( 'Size', 'hjc-helmets' ),
							'choose' => __( 'Choose a size', 'hjc-helmets' ),
							'pick'   => __( 'Choose an option', 'hjc-helmets' ),
							/* translators: %d: photo number */
							'photo'  => __( 'Photo %d', 'hjc-helmets' ),
							/* translators: %s: helmet name, colour and size */
							'done'   => __( '%s is in your cart.', 'hjc-helmets' ),
							/* translators: %s: size */
							'yourSize' => __( 'Your size is %s.', 'hjc-helmets' ),
							/* translators: %s: size */
							'pickSize' => __( 'Pick %s', 'hjc-helmets' ),
							/* translators: 1: smaller size, 2: bigger size, 3: size to try first */
							'between'  => __( 'You’re between %1$s and %2$s. Try %3$s first.', 'hjc-helmets' ),
							'notMade'  => __( 'This helmet doesn’t come in that size.', 'hjc-helmets' ),
							'noSize'   => __( 'That is outside this chart. Measure again to be sure.', 'hjc-helmets' ),
							'view'   => __( 'View cart', 'hjc-helmets' ),
							'error'  => __( 'That did not go into the cart. Check your connection and try again.', 'hjc-helmets' ),
						),
					)
				);
			}
		}
	}
);

/** Load the two headline font files early, so the big headlines don't change shape as the page opens. */
add_action(
	'wp_head',
	function () {
		foreach ( array( 'archivo-normal-100-900-latin', 'barlow-normal-400-latin' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( "assets/fonts/$font.woff2" ) ) );
		}
	},
	1
);
