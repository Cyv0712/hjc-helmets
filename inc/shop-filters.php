<?php
/**
 * Store page heading and filters.
 *
 * Filters use WooCommerce's own web address settings (filter_model, filter_size, filter_colour, min_price,
 * max_price, orderby), so WooCommerce does the filtering and every result can be linked to.
 */

defined( 'ABSPATH' ) || exit;

// Filled from the model column of the catalogue spreadsheet.
const HJC_MODEL_TAX = 'pa_model';

remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );

/** The filters in the current web address. */
function hjc_active_filters() {
	$out = array();
	foreach ( array( 'filter_model', 'filter_size', 'filter_colour', 'min_price', 'max_price', 'orderby' ) as $key ) {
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
	// A helmet in any one of the colours or sizes counts. WooCommerce asks for all of them at once unless it is told.
	foreach ( array( 'colour', 'size' ) as $name ) {
		if ( str_contains( $args[ "filter_$name" ] ?? '', ',' ) ) {
			$args[ "query_type_$name" ] = 'or';
		}
	}
	return add_query_arg( array_map( 'rawurlencode', hjc_search_args() + array_filter( $args, 'strlen' ) ), $base );
}

/**
 * The colour filter. HJC has names like "Black/Red" and "Titanium", so close colours share one choice.
 * Each entry is the value for the web address (slugs with commas between them) and its name.
 */
function hjc_colour_families() {
	$families = array(
		__( 'Black', 'hjc-helmets' )  => array( 'black', 'matte-black' ),
		__( 'White', 'hjc-helmets' )  => array( 'white', 'black-white' ),
		__( 'Grey', 'hjc-helmets' )   => array( 'grey', 'titanium', 'anthracite', 'slate' ),
		__( 'Red', 'hjc-helmets' )    => array( 'red', 'black-red' ),
		__( 'Blue', 'hjc-helmets' )   => array( 'blue', 'black-blue' ),
		__( 'Green', 'hjc-helmets' )  => array( 'green' ),
		__( 'Yellow', 'hjc-helmets' ) => array( 'yellow', 'black-yellow' ),
	);
	$terms = get_terms( array( 'taxonomy' => HJC_COLOUR_TAX, 'hide_empty' => true ) );
	$left  = is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name', 'slug' );
	$out   = array();
	foreach ( $families as $name => $slugs ) {
		$slugs = array_intersect( $slugs, array_keys( $left ) );
		if ( $slugs ) {
			$out[ implode( ',', $slugs ) ] = $name;
			$left                          = array_diff_key( $left, array_flip( $slugs ) );
		}
	}
	// Any other colour, or one added later, is its own choice.
	return $out + $left;
}

/** The colours and sizes someone asked for: with the filters, or else in the words of their search. */
function hjc_wanted() {
	$on     = hjc_active_filters();
	$search = hjc_search_now();
	$split  = fn( $value ) => array_values( array_filter( explode( ',', $value ), 'strlen' ) );
	return array(
		'colours' => $split( $on['filter_colour'] ?? '' ) ?: $search['colours'],
		'sizes'   => $split( $on['filter_size'] ?? '' ) ?: $search['sizes'],
	);
}

/** The colour a store tile shows: its usual one, unless someone asked for another colour, or for a size the usual one doesn't come in. */
function hjc_tile_colour( $product, $options ) {
	$usual  = hjc_default_colour( $product );
	$wanted = hjc_wanted();
	if ( ! $options || ! is_shop() && ! is_product_taxonomy() && ! is_search() ) {
		return $usual;
	}
	$fits = function ( $slug ) use ( $wanted, $options ) {
		$sizes = array_map( 'strval', array_keys( $options['colours'][ $slug ]['sizes'] ?? array() ) );
		return $sizes
			&& ( ! $wanted['colours'] || in_array( $slug, $wanted['colours'], true ) )
			&& ( ! $wanted['sizes'] || array_intersect( $wanted['sizes'], $sizes ) );
	};
	foreach ( array_merge( array( $usual['slug'] ), $wanted['colours'], array_map( 'strval', array_keys( $options['colours'] ) ) ) as $slug ) {
		if ( $fits( $slug ) ) {
			return $slug === $usual['slug'] ? $usual : array_intersect_key( $options['colours'][ $slug ], array( 'swatch' => 1, 'tile' => 1 ) ) + array( 'slug' => $slug );
		}
	}
	return $usual;
}

// WooCommerce checks the colour and the size one at a time, so "pink" and "XL" also found helmets that only come in XL in black.
// With both, one version of the helmet has to have both. This also runs for the row of models, which repeats the store's query.
add_filter(
	'posts_where',
	function ( $where, $query ) {
		if ( is_admin() || 'product_query' !== $query->get( 'wc_query' ) ) {
			return $where;
		}
		$wanted = hjc_wanted();
		if ( ! $wanted['colours'] || ! $wanted['sizes'] ) {
			return $where;
		}
		global $wpdb;
		// An empty value on a version means "any".
		return $where . " AND EXISTS ( SELECT 1 FROM {$wpdb->posts} hjc_v"
			. " JOIN {$wpdb->postmeta} hjc_c ON hjc_c.post_id = hjc_v.ID AND hjc_c.meta_key = 'attribute_" . HJC_COLOUR_TAX . "'"
			. " JOIN {$wpdb->postmeta} hjc_s ON hjc_s.post_id = hjc_v.ID AND hjc_s.meta_key = 'attribute_" . HJC_SIZE_TAX . "'"
			. " WHERE hjc_v.post_parent = {$wpdb->posts}.ID AND hjc_v.post_type = 'product_variation' AND hjc_v.post_status = 'publish'"
			. ' AND hjc_c.meta_value IN ( ' . hjc_sql_list( array_merge( $wanted['colours'], array( '' ) ) ) . ' )'
			. ' AND hjc_s.meta_value IN ( ' . hjc_sql_list( array_merge( $wanted['sizes'], array( '' ) ) ) . ' ) )';
	},
	10,
	2
);

/** The web address value without some of its slugs, for the links that take one choice away. */
function hjc_without( $value, $slugs ) {
	return implode( ',', array_diff( explode( ',', $value ), explode( ',', $slugs ) ) );
}

/** How colourful a helmet's own colour is: 0 for black, white and grey, up to 255. */
function hjc_colourfulness( $product_id ) {
	$default = (array) get_post_meta( $product_id, '_default_attributes', true );
	$term    = get_term_by( 'slug', $default[ HJC_COLOUR_TAX ] ?? '', HJC_COLOUR_TAX );
	$hex     = $term ? sanitize_hex_color( hjc_term_colours( $term->term_id )['swatch'] ) : '';
	if ( ! $hex || 7 !== strlen( $hex ) ) {
		return 0;
	}
	$rgb = array_map( 'hexdec', str_split( substr( $hex, 1 ), 2 ) );
	return max( $rgb ) - min( $rgb );
}

/**
 * Every model in the current list with a picture of it, as slug => array( name, image ID ).
 *
 * Runs the store's own query again without the chosen model, so type, search, size and price all count,
 * and picking a model never leads to an empty page.
 */
function hjc_models( $chosen ) {
	if ( ! taxonomy_exists( HJC_MODEL_TAX ) ) {
		return array();
	}
	$vars = array(
		'fields'        => '',
		'nopaging'      => true,
		'no_found_rows' => true,
	) + $GLOBALS['wp_query']->query_vars;

	// WooCommerce reads the chosen model straight from the address, so take it out for this one query.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$get = $_GET;
	unset( $_GET['filter_model'] );
	WC_Query::reset_chosen_attributes();
	add_filter( 'woocommerce_enable_post_clause_filtering', '__return_true' );
	$posts = ( new WP_Query( $vars ) )->posts;
	remove_filter( 'woocommerce_enable_post_clause_filtering', '__return_true' );
	$_GET = $get;
	WC_Query::reset_chosen_attributes();
	// phpcs:enable

	// Oldest first, so a model keeps the same picture whatever the sort order.
	$posts = wp_list_sort( $posts, 'ID' );
	$ids   = wp_list_pluck( $posts, 'ID' );
	$terms = get_terms( array( 'taxonomy' => HJC_MODEL_TAX, 'hide_empty' => true ) );
	$found = $ids ? wp_get_object_terms( $ids, HJC_MODEL_TAX, array( 'fields' => 'all_with_object_id' ) ) : array();
	if ( is_wp_error( $terms ) || is_wp_error( $found ) ) {
		return array();
	}
	$helmets = array();
	foreach ( $found as $term ) {
		$helmets[ $term->slug ][ (int) $term->object_id ] = hjc_colourfulness( $term->object_id );
	}
	$out = array();
	foreach ( $terms as $term ) {
		$has = $helmets[ $term->slug ] ?? array();
		// The chosen model stays on the list even when nothing matches, so it can be switched off again.
		if ( ! $has && $term->slug === $chosen ) {
			$has = array_flip( get_posts( array( 'post_type' => 'product', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => HJC_MODEL_TAX, 'terms' => $term->term_id ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		if ( $has ) {
			// Most models come in plain black, so the most colourful helmet stands for its model.
			ksort( $has );
			$out[ $term->slug ] = array( $term->name, (int) get_post_thumbnail_id( array_search( max( $has ), $has, true ) ) );
		}
	}
	return $out;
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

/** The filter form sends lists of ticked boxes and one price. Turn them into WooCommerce's own settings, and drop empty ones. */
add_action(
	'template_redirect',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['hjc_filters'] ) ) {
			return;
		}
		$ticked = function ( $name ) {
			$values = isset( $_GET[ $name ] ) ? array_filter( (array) wp_unslash( $_GET[ $name ] ), 'is_string' ) : array();
			return implode( ',', array_unique( array_filter( array_map( 'sanitize_title', explode( ',', implode( ',', $values ) ) ) ) ) );
		};
		$args                  = array_intersect_key( hjc_active_filters(), array( 'filter_model' => 1, 'orderby' => 1 ) );
		$args['filter_size']   = $ticked( 'hjc_size' );
		$args['filter_colour'] = $ticked( 'hjc_colour' );
		if ( isset( $_GET['hjc_price'] ) && is_string( $_GET['hjc_price'] ) && preg_match( '/^(\d*)-(\d*)$/', wp_unslash( $_GET['hjc_price'] ), $m ) ) {
			$args['min_price'] = $m[1] ? $m[1] : '';
			$args['max_price'] = $m[2];
		}
		// phpcs:enable
		wp_safe_redirect( hjc_filter_url( hjc_list_url(), $args ) );
		exit;
	},
	5
);

// WooCommerce opens the helmet itself when a search finds only one. Stay on the list while someone is filtering, or when there is something to explain.
// A search with a colour or size stays too: the list shows the helmet in that colour, and WooCommerce would open it in its usual one.
add_filter(
	'woocommerce_redirect_single_search_result',
	function ( $redirect ) {
		$search = hjc_search_now();
		return $redirect && ! hjc_active_filters() && ! hjc_search_note() && ! $search['colours'] && ! $search['sizes'];
	}
);

/** Names for the models or sizes in the web address, which can hold several split by commas. */
function hjc_term_names( $slugs, $taxonomy ) {
	$names = array();
	foreach ( explode( ',', $slugs ) as $slug ) {
		$term    = get_term_by( 'slug', $slug, $taxonomy );
		$names[] = $term ? $term->name : $slug;
	}
	return implode( ', ', $names );
}

/** One folding group of filters in the side column. */
function hjc_side_group( $title, $count, $body ) {
	printf(
		'<details class="hjc-side__group" open><summary>%s%s</summary><fieldset><legend class="screen-reader-text">%s</legend>%s</fieldset></details>',
		esc_html( $title ),
		$count ? ' <span>(' . (int) $count . ')</span>' : '',
		esc_html( $title ),
		$body // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}

/** Page heading with the type and model menus, then the bar and side column with everything else. */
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

		// A rider in an HJC helmet for the whole store and for full-face, which is what racers wear.
		// The other types show a helmet of that type, each in its own light.
		$photos = array(
			'all'       => array( 'rider-binder-wide', 'https://commons.wikimedia.org/wiki/File:MotoGP_2026_Austria_Nr._33_Binder_(2).jpg', __( 'Brad Binder, MotoGP Austria 2026', 'hjc-helmets' ) ),
			'full-face' => array( 'rider-quartararo-wide', 'https://commons.wikimedia.org/wiki/File:MotoGP_2026_Austria_Nr._20_Quartararo_(1).jpg', __( 'Fabio Quartararo, MotoGP Austria 2026', 'hjc-helmets' ) ),
		);
		$looks  = array( 'modular' => 'type-modular', 'open-face' => 'type-open', 'off-road' => 'type-offroad' );
		$look   = is_product_category() ? get_queried_object()->slug : '';
		$look   = isset( $looks[ $look ] ) || isset( $photos[ $look ] ) ? $look : 'all';
		if ( isset( $photos[ $look ] ) ) {
			list( $file, $source, $title ) = $photos[ $look ];
			$photo = fn( $size ) => esc_url( get_theme_file_uri( "assets/img/$file$size.webp" ) );
			// Phones show the photo wider than the screen, but get a smaller file. The background is a blur, so it still looks sharp.
			$picture = sprintf( '<img class="hjc-store-band__rider" src="%1$s" srcset="%2$s 1280w, %3$s 1800w, %1$s 2560w" sizes="(min-width: 760px) 100vw, 150vw" width="2560" height="1440" alt="" fetchpriority="high">', $photo( '' ), $photo( '-1280' ), $photo( '-1800' ) );
			// Shown in the footer. The photo licence asks for it.
			$GLOBALS['hjc_photo_credit'] = sprintf( 'Photo: <a href="%s">%s</a> by Lukas Raich, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>, cropped and darkened at the edges', esc_url( $source ), esc_html( $title ) );
		} else {
			$picture = sprintf( '<img class="hjc-store-band__helmet" src="%s" width="1280" height="1080" alt="">', esc_url( get_theme_file_uri( "assets/img/{$looks[ $look ]}.webp" ) ) );
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		printf( '<div class="hjc-wrap hjc-store-band hjc-store-band--%s">%s<h1>%s</h1>', esc_attr( $look ), $picture, esc_html( $heading ) );
		if ( is_product_taxonomy() && term_description() ) {
			echo '<div class="hjc-store-band__text">' . wp_kses_post( term_description() ) . '</div>';
		}

		$types = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		$links = array( array( $parent, $on, ! $type, __( 'All', 'hjc-helmets' ) ) );
		// A model only comes in one type, so changing type lets go of the chosen model.
		$keep = array_diff_key( $on, array( 'filter_model' => 1 ) );
		foreach ( is_wp_error( $types ) ? array() : $types as $term ) {
			$links[] = array( get_term_link( $term ), $keep, $type === $term->term_id, $term->name );
		}
		// The same links are used twice: at the top, and in the side column that stays in view.
		$type_links = function ( $jump ) use ( $links ) {
			foreach ( $links as list( $to, $args, $now, $name ) ) {
				printf( '<a href="%s"%s>%s</a>', esc_url( hjc_filter_url( $to, $args ) . $jump ), $now ? ' aria-current="true"' : '', esc_html( $name ) );
			}
		};
		echo '<nav class="hjc-types-nav" aria-label="' . esc_attr__( 'Helmet type', 'hjc-helmets' ) . '">';
		$type_links( '' );
		echo '</nav></div><div class="hjc-wrap hjc-store-head">';

		$chosen = $on['filter_model'] ?? '';
		$models = hjc_models( $chosen );
		// One model on its own is nothing to choose from.
		if ( count( $models ) > 1 || $chosen ) {
			// The arrows are for a mouse, and shop.js shows them only when the row doesn't fit.
			$arrow = '<button type="button" class="hjc-models__arrow hjc-models__arrow--%1$s" aria-label="%2$s" hidden><svg width="12" height="20" viewBox="0 0 12 20" aria-hidden="true"><path d="%3$s" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
			echo '<nav class="hjc-models" aria-label="' . esc_attr__( 'Model', 'hjc-helmets' ) . '">';
			printf( $arrow, 'back', esc_attr__( 'Earlier models', 'hjc-helmets' ), 'M10 2 2 10l8 8' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<div class="hjc-models__row">';
			$place = 0;
			foreach ( $models as $slug => list( $name, $image ) ) {
				$slug = (string) $slug;
				// The first few are on screen straight away. The rest wait, so the big photo above comes first.
				$loading = ++$place > 4 && $chosen !== $slug ? 'lazy' : 'eager';
				printf(
					'<a href="%s" data-model="%s"%s>%s<span>%s</span></a>',
					esc_url( hjc_filter_url( $url, array( 'filter_model' => $chosen === $slug ? '' : $slug ) + $on ) ),
					esc_attr( $slug ),
					$chosen === $slug ? ' aria-current="true"' : '',
					$image ? wp_get_attachment_image( $image, 'medium', false, array( 'alt' => '', 'sizes' => '112px', 'loading' => $loading ) ) : '<img src="' . esc_url( wc_placeholder_img_src( 'medium' ) ) . '" alt="">',
					esc_html( $name )
				);
			}
			echo '</div>';
			printf( $arrow, 'on', esc_attr__( 'More models', 'hjc-helmets' ), 'm2 2 8 8-8 8' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</nav>';
		}

		echo '</div>';

		/* Everything below the menus: a bar that stays at the top, filters that stay on the left, and the helmets. */

		$GLOBALS['hjc_store_open'] = true;
		$jump                      = '#helmets';
		$sizes                     = taxonomy_exists( HJC_SIZE_TAX ) ? get_terms( array( 'taxonomy' => HJC_SIZE_TAX, 'hide_empty' => true ) ) : array();
		$sizes                     = is_wp_error( $sizes ) ? array() : wp_list_pluck( $sizes, 'name', 'slug' );
		$families                  = hjc_colour_families();
		$bands                     = hjc_price_bands();
		$size                      = $on['filter_size'] ?? '';
		$colour                    = $on['filter_colour'] ?? '';
		$price                     = isset( $on['min_price'] ) || isset( $on['max_price'] ) ? ( $on['min_price'] ?? '0' ) . '-' . ( $on['max_price'] ?? '' ) : '';
		if ( $price && ! isset( $bands[ $price ] ) ) {
			$bands[ $price ] = __( 'Your price range', 'hjc-helmets' );
		}
		// A colour choice can stand for several colours. It is on when all of them are in the address.
		$on_sizes   = array_intersect( $size ? explode( ',', $size ) : array(), array_map( 'strval', array_keys( $sizes ) ) );
		$on_colours = array_filter( array_keys( $families ), fn( $slugs ) => ! array_diff( explode( ',', $slugs ), explode( ',', $colour ) ) );

		// Every choice that is on, with the address that takes it away again.
		$chips = array();
		if ( $chosen ) {
			$chips[] = array( hjc_term_names( $chosen, HJC_MODEL_TAX ), array( 'filter_model' => '' ) );
		}
		foreach ( $on_sizes as $slug ) {
			/* translators: %s: size */
			$chips[] = array( sprintf( __( 'Size %s', 'hjc-helmets' ), $sizes[ $slug ] ), array( 'filter_size' => hjc_without( $size, $slug ) ) );
		}
		$rest = $colour;
		foreach ( $on_colours as $slugs ) {
			$chips[] = array( $families[ $slugs ], array( 'filter_colour' => hjc_without( $colour, $slugs ) ) );
			$rest    = hjc_without( $rest, $slugs );
		}
		if ( $rest ) {
			$chips[] = array( hjc_term_names( $rest, HJC_COLOUR_TAX ), array( 'filter_colour' => hjc_without( $colour, $rest ) ) );
		}
		if ( $price ) {
			$chips[] = array( $bands[ $price ], array( 'min_price' => '', 'max_price' => '' ) );
		}
		$clear = hjc_filter_url( $url, array_intersect_key( $on, array( 'orderby' => 1 ) ) ) . $jump;

		printf( '<div id="helmets" class="hjc-wrap hjc-store" data-total="%d">', (int) $total );
		// Someone who hid the filters keeps them hidden while they look around. This runs before the page is drawn, so nothing jumps.
		// After a filter the page opens straight at the helmets. Smooth scrolling would slide past the banner every time.
		echo '<script>try{sessionStorage.hjcBare&&document.currentScript.parentElement.classList.add("is-bare")}catch(e){}if(location.hash==="#helmets"){let r=document.documentElement;r.style.scrollBehavior="auto";addEventListener("load",()=>setTimeout(()=>r.style.scrollBehavior="",400))}</script>';

		echo '<div class="hjc-bar"><div class="hjc-bar__row">';
		/* translators: %s: number of helmets */
		printf( '<p class="hjc-count">%s</p>', esc_html( sprintf( _n( '%s helmet', '%s helmets', $total, 'hjc-helmets' ), number_format_i18n( $total ) ) ) );
		printf(
			'<button type="button" class="hjc-bar__toggle" aria-controls="hjc-side" aria-expanded="false" hidden><span class="hjc-bar__label">%s</span>%s<svg width="22" height="18" viewBox="0 0 22 18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M1 5h4m6 0h10M1 13h10m6 0h4"/><circle cx="8" cy="5" r="2.6"/><circle cx="14" cy="13" r="2.6"/></svg></button>',
			esc_html__( 'Filter', 'hjc-helmets' ),
			$chips ? '<span class="hjc-bar__on">(' . count( $chips ) . ')</span>' : ''
		);
		printf( '<label class="hjc-field"><span>%s</span><select name="orderby" form="hjc-filters-form">', esc_html__( 'Sort by', 'hjc-helmets' ) );
		$orders = array(
			''           => __( 'Our order', 'hjc-helmets' ),
			'date'       => __( 'Newest', 'hjc-helmets' ),
			'price'      => __( 'Price, low to high', 'hjc-helmets' ),
			'price-desc' => __( 'Price, high to low', 'hjc-helmets' ),
			'title'      => __( 'Name, A to Z', 'hjc-helmets' ),
		);
		foreach ( $orders as $value => $text ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $value, $on['orderby'] ?? '', false ), esc_html( $text ) );
		}
		echo '</select></label></div></div>';

		// The bar sits outside the columns. Inside them it could only stick within its own row.
		echo '<div class="hjc-store__body"><aside id="hjc-side" class="hjc-side" aria-label="' . esc_attr__( 'Filters', 'hjc-helmets' ) . '">';
		printf( '<div class="hjc-side__head"><h2>%s</h2><button type="button" class="hjc-dialog__close" aria-label="%s"><svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="m2 2 14 14m0-14L2 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button></div>', esc_html__( 'Filters', 'hjc-helmets' ), esc_attr__( 'Close filters', 'hjc-helmets' ) );
		echo '<nav class="hjc-side__types" aria-label="' . esc_attr__( 'Helmet type, beside the helmets', 'hjc-helmets' ) . '">';
		$type_links( $jump );
		echo '</nav>';

		printf( '<form id="hjc-filters-form" method="get" action="%s"><input type="hidden" name="hjc_filters" value="1">', esc_url( $url . $jump ) );
		foreach ( hjc_search_args() + array( 'filter_model' => $chosen ) as $key => $value ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $key ), esc_attr( $value ) );
		}
		if ( $sizes ) {
			$body = '<div class="hjc-side__sizes">';
			foreach ( $sizes as $slug => $name ) {
				$body .= sprintf( '<label><input type="checkbox" name="hjc_size[]" value="%s"%s><span>%s</span></label>', esc_attr( $slug ), checked( in_array( (string) $slug, $on_sizes, true ), true, false ), esc_html( $name ) );
			}
			hjc_side_group( __( 'Size', 'hjc-helmets' ), count( $on_sizes ), $body . '</div>' );
		}
		$body = '<div class="hjc-side__colours">';
		foreach ( $families as $slugs => $name ) {
			$term  = get_term_by( 'slug', explode( ',', $slugs )[0], HJC_COLOUR_TAX );
			$body .= sprintf( '<label style="--swatch:%s"><input type="checkbox" name="hjc_colour[]" value="%s"%s><span class="hjc-side__dot"></span><span>%s</span></label>', esc_attr( hjc_term_colours( $term ? $term->term_id : 0 )['swatch'] ), esc_attr( $slugs ), checked( in_array( $slugs, $on_colours, true ), true, false ), esc_html( $name ) );
		}
		hjc_side_group( __( 'Colour', 'hjc-helmets' ), count( $on_colours ), $body . '</div>' );
		if ( $bands ) {
			$body = '<div class="hjc-side__prices">';
			foreach ( array( '' => __( 'Any price', 'hjc-helmets' ) ) + $bands as $value => $name ) {
				$body .= sprintf( '<label><input type="radio" name="hjc_price" value="%s"%s><span>%s</span></label>', esc_attr( $value ), checked( (string) $value, $price, false ), esc_html( $name ) );
			}
			hjc_side_group( __( 'Price', 'hjc-helmets' ), $price ? 1 : 0, $body . '</div>' );
		}
		// Wide screens apply each choice as it is made, so they only need this without JavaScript.
		echo '<div class="hjc-side__go">';
		if ( $chips ) {
			printf( '<a href="%s">%s</a>', esc_url( $clear ), esc_html__( 'Clear filters', 'hjc-helmets' ) );
		}
		printf( '<button type="submit" class="hjc-button">%s</button></div></form></aside>', esc_html__( 'Show helmets', 'hjc-helmets' ) );

		echo '<div class="hjc-store__main">';
		if ( hjc_search_note() ) {
			printf( '<p class="hjc-note">%s</p>', esc_html( hjc_search_note() ) );
		}
		if ( $chips ) {
			echo '<ul class="hjc-chips" aria-label="' . esc_attr__( 'Chosen filters', 'hjc-helmets' ) . '">';
			foreach ( $chips as list( $name, $without ) ) {
				printf(
					'<li><a href="%s"><span class="screen-reader-text">%s </span>%s<svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="m2 2 8 8m0-8-8 8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></a></li>',
					esc_url( hjc_filter_url( $url, $without + $on ) . $jump ),
					esc_html__( 'Remove', 'hjc-helmets' ),
					esc_html( $name )
				);
			}
			if ( count( $chips ) > 1 ) {
				printf( '<li class="hjc-chips__clear"><a href="%s">%s</a></li>', esc_url( $clear ), esc_html__( 'Clear filters', 'hjc-helmets' ) );
			}
			echo '</ul>';
		}
		// A link to page 3 opens on page 3 and carries on from there, so offer the way back to the start.
		if ( is_paged() ) {
			printf( '<p class="hjc-first"><a href="%s">%s</a></p>', esc_url( hjc_filter_url( $url, $on ) . $jump ), esc_html__( 'Go to the first helmets', 'hjc-helmets' ) );
		}
	}
);

add_action(
	'woocommerce_after_main_content',
	function () {
		if ( ! empty( $GLOBALS['hjc_store_open'] ) ) {
			echo '</div></div></div>';
			unset( $GLOBALS['hjc_store_open'] );
		}
	},
	20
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
