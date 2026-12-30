<?php
/**
 * Portfolio mode. The site is a concept to look at, not a shop, so nobody can place an order.
 *
 * Delete the line in functions.php that loads this file to turn it into a real shop.
 */

defined( 'ABSPATH' ) || exit;

/** The line at the bottom of every page. */
function hjc_showcase_note() {
	return __( 'Concept project for a portfolio. Not affiliated with HJC Helmets, and no orders are taken.', 'hjc-helmets' );
}

// The cart works as usual. The checkout page explains why it stops there.
add_filter(
	'render_block_woocommerce/checkout',
	function () {
		$maker = hjc_maker();
		$links = array();
		if ( $maker['url'] ) {
			$links[] = sprintf( '<a class="hjc-button" href="%s">%s</a>', esc_url( $maker['url'] ), esc_html__( 'See more of my work', 'hjc-helmets' ) );
		}
		if ( $maker['mail'] ) {
			$links[] = sprintf( '<a class="%s" href="%s">%s</a>', $links ? 'hjc-demo__link' : 'hjc-button', esc_attr( $maker['mail'] ), esc_html__( 'Get in touch', 'hjc-helmets' ) );
		}
		$links[] = sprintf( '<a class="%s" href="%s">%s</a>', $links ? 'hjc-demo__link' : 'hjc-button', esc_url( hjc_shop_url() ), esc_html__( 'Back to the helmets', 'hjc-helmets' ) );
		return sprintf(
			'<div class="hjc-demo"><h2>%s</h2><p>%s%s</p><div class="hjc-demo__links">%s</div></div>',
			esc_html__( 'This is as far as the demo goes', 'hjc-helmets' ),
			esc_html__( 'This site is a portfolio project, so checkout is turned off. Nothing has been ordered or paid for.', 'hjc-helmets' ),
			/* translators: %s: the maker's name */
			$maker['name'] ? ' ' . esc_html( sprintf( __( 'I’m %s, and I designed and built it.', 'hjc-helmets' ), $maker['name'] ) ) : '',
			implode( '', $links )
		);
	}
);

// Hiding the form isn't enough on its own, so orders sent straight to WooCommerce are refused as well.
add_filter(
	'rest_request_before_callbacks',
	function ( $response, $handler, $request ) {
		if ( 'GET' !== $request->get_method() && preg_match( '~^/wc/store(/v\d+)?/checkout~', $request->get_route() ) ) {
			return new WP_Error( 'hjc_showcase', hjc_showcase_note(), array( 'status' => 403 ) );
		}
		return $response;
	},
	10,
	3
);
add_action(
	'woocommerce_checkout_process',
	function () {
		wc_add_notice( hjc_showcase_note(), 'error' );
	}
);

// A reminder in WP Admin for as long as search engines are allowed in.
add_action(
	'admin_notices',
	function () {
		if ( get_option( 'blog_public' ) && current_user_can( 'manage_options' ) ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
				esc_html__( 'Search engines can list this site.', 'hjc-helmets' ),
				esc_html__( 'Before it goes live, tick "Discourage search engines from indexing this site".', 'hjc-helmets' ),
				esc_url( admin_url( 'options-reading.php' ) ),
				esc_html__( 'Open Reading settings', 'hjc-helmets' )
			);
		}
	}
);
