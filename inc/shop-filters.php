<?php
/**
 * Store page heading and filters.
 *
 * Filters use WooCommerce's own web address settings (filter_colour, filter_size, min_price,
 * max_price, orderby), so WooCommerce does the filtering and every result can be linked to.
 */

defined( 'ABSPATH' ) || exit;

remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );

/** The filters in the current web address. */
function hjc_active_filters() {
	$out = array();
	foreach ( array( 'filter_colour', 'filter_size', 'min_price', 'max_price', 'orderby' ) as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) {
			$out[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}
	return $out;
}

/** What has to stay in the address while someone filters search results. */
function hjc_search_args() {
	return is_search() ? array( 's' => get_search_query( false ), 'post_type' => 'product' ) : array();
}

/** The current list without filters: a type, a search, or the whole store. */
function hjc_list_url() {
	if ( is_product_taxonomy() ) {
		return get_term_link( get_queried_object() );
	}
	return is_search() ? home_url( '/' ) : hjc_shop_url();
}

function hjc_filter_url( $base, $args ) {
	return add_query_arg( array_map( 'rawurlencode', hjc_search_args() + array_filter( $args, 'strlen' ) ), $base );
}

/** Three price bands worked out from the prices in the store. */
function hjc_price_bands() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$row = $wpdb->get_row( "SELECT MIN( l.min_price ) lo, MAX( l.max_price ) hi FROM {$wpdb->wc_product_meta_lookup} l JOIN {$wpdb->posts} p ON p.ID = l.product_id WHERE p.post_type = 'product' AND p.post_status = 'publish' AND l.max_price > 0" );
	$lo  = (float) ( $row->lo ?? 0 );
	$hi  = (float) ( $row->hi ?? 0 );
	if ( $hi <= $lo ) {
		return array();
	}
	$unit = 10 ** max( 0, floor( log10( $hi - $lo ) ) ) / 2;
	$a    = round( ( $lo + ( $hi - $lo ) / 3 ) / $unit ) * $unit;
	$b    = round( ( $lo + 2 * ( $hi - $lo ) / 3 ) / $unit ) * $unit;
	if ( $a <= $lo || $b <= $a || $b >= $hi ) {
		return array();
	}
	$price = function ( $n ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $n, array( 'decimals' => 0 ) ) ), ENT_QUOTES, 'UTF-8' );
	};
	return array(
		"0-$a"  => sprintf( /* translators: %s: price */ __( 'Up to %s', 'hjc-helmets' ), $price( $a ) ),
		"$a-$b" => sprintf( /* translators: 1: price 2: price */ __( '%1$s to %2$s', 'hjc-helmets' ), $price( $a ), $price( $b ) ),
		"$b-"   => sprintf( /* translators: %s: price */ __( '%s and up', 'hjc-helmets' ), $price( $b ) ),
	);
}

/** The filter form sends one price choice. Turn it into WooCommerce's lowest and highest price, and drop empty fields. */
add_action(
	'template_redirect',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['hjc_price'] ) || ! is_string( $_GET['hjc_price'] ) ) {
			return;
		}
		$args = hjc_active_filters();
		unset( $args['min_price'], $args['max_price'] );
		if ( preg_match( '/^(\d*)-(\d*)$/', wp_unslash( $_GET['hjc_price'] ), $m ) ) {
			$args['min_price'] = $m[1] ? $m[1] : '';
			$args['max_price'] = $m[2];
		}
		// phpcs:enable
		wp_safe_redirect( hjc_filter_url( hjc_list_url(), $args ) );
		exit;
	},
	5
);

function hjc_select( $name, $label, $options, $current ) {
	printf( '<label class="hjc-field"><span>%s</span><select name="%s">', esc_html( $label ), esc_attr( $name ) );
	foreach ( $options as $value => $text ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( (string) $value, (string) $current, false ), esc_html( $text ) );
	}
	echo '</select></label>';
}

/** Page heading plus the type, colour, size, price and sort controls. */
add_action(
	'woocommerce_shop_loop_header',
	function () {
		$on     = hjc_active_filters();
		$url    = hjc_list_url();
		$type   = is_product_category() ? get_queried_object_id() : 0;
		$parent = is_search() ? home_url( '/' ) : hjc_shop_url();
		$total  = (int) wc_get_loop_prop( 'total' );

		$heading = is_product_taxonomy() ? single_term_title( '', false ) : __( 'All helmets', 'hjc-helmets' );
		if ( is_search() ) {
			/* translators: %s: search words */
			$heading = sprintf( __( '“%s”', 'hjc-helmets' ), get_search_query( false ) );
		}

		echo '<div class="hjc-wrap hjc-store-head"><h1>' . esc_html( $heading ) . '</h1>';
		if ( is_product_taxonomy() && term_description() ) {
			echo '<div class="hjc-store-head__text">' . wp_kses_post( term_description() ) . '</div>';
		}

		$types = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		echo '<nav class="hjc-types-nav" aria-label="' . esc_attr__( 'Helmet type', 'hjc-helmets' ) . '">';
		printf( '<a href="%s"%s>%s</a>', esc_url( hjc_filter_url( $parent, $on ) ), $type ? '' : ' aria-current="true"', esc_html__( 'All', 'hjc-helmets' ) );
		foreach ( is_wp_error( $types ) ? array() : $types as $term ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( hjc_filter_url( get_term_link( $term ), $on ) ), $type === $term->term_id ? ' aria-current="true"' : '', esc_html( $term->name ) );
		}
		echo '</nav><div class="hjc-filters">';

		$colours = taxonomy_exists( HJC_COLOUR_TAX ) ? get_terms( array( 'taxonomy' => HJC_COLOUR_TAX, 'hide_empty' => true ) ) : array();
		if ( $colours && ! is_wp_error( $colours ) ) {
			echo '<div class="hjc-field" role="group" aria-label="' . esc_attr__( 'Colour', 'hjc-helmets' ) . '"><span>' . esc_html__( 'Colour', 'hjc-helmets' ) . '</span><div class="hjc-filter-swatches">';
			foreach ( $colours as $term ) {
				$picked = ( $on['filter_colour'] ?? '' ) === $term->slug;
				printf(
					'<a href="%s" style="--swatch:%s" title="%s"%s><span class="screen-reader-text">%s</span></a>',
					esc_url( hjc_filter_url( $url, array( 'filter_colour' => $picked ? '' : $term->slug ) + $on ) ),
					esc_attr( hjc_term_colours( $term->term_id )['swatch'] ),
					esc_attr( $term->name ),
					$picked ? ' aria-current="true"' : '',
					/* translators: %s: colour */
					esc_html( $picked ? sprintf( __( '%s, chosen. Show every colour', 'hjc-helmets' ), $term->name ) : $term->name )
				);
			}
			echo '</div></div>';
		}

		printf( '<form class="hjc-filters__form" method="get" action="%s">', esc_url( $url ) );
		foreach ( hjc_search_args() + array_intersect_key( $on, array( 'filter_colour' => 1 ) ) as $key => $value ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $key ), esc_attr( $value ) );
		}
		$sizes = taxonomy_exists( HJC_SIZE_TAX ) ? get_terms( array( 'taxonomy' => HJC_SIZE_TAX, 'hide_empty' => true ) ) : array();
		if ( $sizes && ! is_wp_error( $sizes ) ) {
			hjc_select( 'filter_size', __( 'Size', 'hjc-helmets' ), array( '' => __( 'Any size', 'hjc-helmets' ) ) + wp_list_pluck( $sizes, 'name', 'slug' ), $on['filter_size'] ?? '' );
		}
		$price = isset( $on['min_price'] ) || isset( $on['max_price'] ) ? ( $on['min_price'] ?? '0' ) . '-' . ( $on['max_price'] ?? '' ) : '';
		$bands = hjc_price_bands();
		if ( $price && ! isset( $bands[ $price ] ) ) {
			$bands[ $price ] = __( 'Your price range', 'hjc-helmets' );
		}
		hjc_select( 'hjc_price', __( 'Price', 'hjc-helmets' ), array( '' => __( 'Any price', 'hjc-helmets' ) ) + $bands, $price );
		/* translators: %s: number of helmets */
		printf( '<p class="hjc-count">%s</p>', esc_html( sprintf( _n( '%s helmet', '%s helmets', $total, 'hjc-helmets' ), number_format_i18n( $total ) ) ) );
		hjc_select(
			'orderby',
			__( 'Sort by', 'hjc-helmets' ),
			array(
				''           => __( 'Our order', 'hjc-helmets' ),
				'date'       => __( 'Newest', 'hjc-helmets' ),
				'price'      => __( 'Price, low to high', 'hjc-helmets' ),
				'price-desc' => __( 'Price, high to low', 'hjc-helmets' ),
				'title'      => __( 'Name, A to Z', 'hjc-helmets' ),
			),
			$on['orderby'] ?? ''
		);
		echo '<button type="submit" class="hjc-button hjc-filters__go">' . esc_html__( 'Apply', 'hjc-helmets' ) . '</button></form></div>';

		if ( array_diff_key( $on, array( 'orderby' => 1 ) ) ) {
			printf( '<p class="hjc-clear"><a href="%s">%s</a></p>', esc_url( hjc_filter_url( $url, array_intersect_key( $on, array( 'orderby' => 1 ) ) ) ), esc_html__( 'Clear filters', 'hjc-helmets' ) );
		}
		echo '</div>';
	}
);

add_action(
	'woocommerce_no_products_found',
	function () {
		printf(
			'<div class="hjc-empty"><p>%s</p><a class="hjc-button" href="%s">%s</a></div>',
			esc_html__( 'No helmets match those choices.', 'hjc-helmets' ),
			esc_url( hjc_shop_url() ),
			esc_html__( 'Show all helmets', 'hjc-helmets' )
		);
	}
);

add_filter(
	'woocommerce_pagination_args',
	function ( $args ) {
		$args['prev_text'] = __( 'Previous page', 'hjc-helmets' );
		$args['next_text'] = __( 'Next page', 'hjc-helmets' );
		return $args;
	}
);
