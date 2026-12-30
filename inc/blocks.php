<?php
/**
 * Three blocks for the landing page, and the category its patterns are listed under.
 *
 * The blocks are drawn by PHP. Their settings show in the editor's sidebar.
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

		register_block_type(
			'hjc/painted-helmets',
			array(
				'api_version'     => 3,
				'title'           => __( 'Painted helmets', 'hjc-helmets' ),
				'description'     => __( 'One big helmet at a time, lit in the colour of its paint. Shoppers pick from the row below it.', 'hjc-helmets' ),
				'icon'            => 'art',
				'category'        => 'theme',
				'attributes'      => array(
					'helmets' => array(
						'type'    => 'string',
						'label'   => __( 'Helmets: the last part of each web address, then a light colour. Separate with commas.', 'hjc-helmets' ),
						'default' => 'rpha-12n-dirano #6b35b0, rpha-1n-red-bull-misano #1f4fae, rpha-1n-brad-binder #c25a17, rpha-12n-venom-iii #a81a22, rpha-12n-dravix #2f63b5, rpha-1n-garrett-gerloff #2450a8, c71-squeeze #0f86ad, rpha-1n-toxin #2f8f3a',
					),
				),
				'supports'        => array( 'autoRegister' => true, 'html' => false ),
				'render_callback' => 'hjc_render_painted_helmets',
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
			wp_kses_post( hjc_tile_price( $product ) ),
			$product->get_image( 'woocommerce_single', array( 'alt' => '', 'sizes' => '(min-width: 900px) 40vw, 90vw' ) )
		);
	}
	return '<ul ' . get_block_wrapper_attributes( array( 'class' => 'hjc-cards' ) ) . '>' . $out . '</ul>';
}

function hjc_render_painted_helmets( $attributes ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}
	$items = '';
	$picks = '';
	$first = '';
	foreach ( explode( ',', $attributes['helmets'] ) as $entry ) {
		$parts   = preg_split( '/\s+/', trim( $entry ) );
		$post    = $parts[0] ? get_page_by_path( sanitize_title( $parts[0] ), OBJECT, 'product' ) : null;
		$product = $post ? wc_get_product( $post ) : null;
		// A helmet that is unpublished, hidden or has no photo is left out.
		if ( ! $product || ! $product->is_visible() || ! $product->get_image_id() ) {
			continue;
		}
		$light = sanitize_hex_color( $parts[1] ?? '' ) ?: hjc_default_colour( $product )['swatch'];
		$on    = '' === $first;
		$first = $first ?: $light;
		$items .= sprintf(
			'<li class="hjc-paint__item%1$s"><a class="hjc-paint__photo" href="%2$s" tabindex="-1" aria-hidden="true">%3$s</a><h3 class="hjc-paint__name"><a href="%2$s">%4$s</a></h3><p class="hjc-paint__price">%5$s</p></li>',
			$on ? ' is-on' : '',
			esc_url( $product->get_permalink() ),
			$product->get_image( 'full', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width: 900px) 860px, 100vw' ) ),
			esc_html( $product->get_name() ),
			wp_kses_post( hjc_tile_price( $product ) )
		);
		$picks .= sprintf(
			'<button type="button" data-light="%1$s" aria-pressed="%2$s" aria-label="%3$s">%4$s</button>',
			esc_attr( $light ),
			$on ? 'true' : 'false',
			esc_attr( $product->get_name() ),
			$product->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '168px' ) )
		);
	}
	if ( ! $items ) {
		return current_user_can( 'edit_products' )
			? '<p>' . esc_html__( 'None of the helmets listed in this block were found. Check them in the block settings. Only you can see this note.', 'hjc-helmets' ) . '</p>'
			: '';
	}
	return sprintf(
		'<div %1$s><ul class="hjc-paint__list" aria-live="polite">%2$s</ul><div class="hjc-paint__picks" role="group" aria-label="%3$s">%4$s</div></div>',
		get_block_wrapper_attributes( array( 'class' => 'hjc-paint', 'style' => '--light:' . $first ) ),
		$items,
		esc_attr__( 'Pick a helmet', 'hjc-helmets' ),
		$picks
	);
}

/**
 * The big rider photo. It is cropped to fill the screen, so on a tall phone it is shown wider than the
 * screen and needs a sharper file than WordPress would pick. Its caption is the photo credit, kept for the footer.
 */
add_filter(
	'render_block_core/image',
	function ( $html, $block ) {
		if ( ! str_contains( $block['attrs']['className'] ?? '', 'hjc-rider' ) ) {
			return $html;
		}
		if ( preg_match( '~<figcaption[^>]*>(.*?)</figcaption>~s', $html, $m ) ) {
			$credits                     = $GLOBALS['hjc_photo_credit'] ?? '';
			$GLOBALS['hjc_photo_credit'] = $credits . ( $credits ? '<br>' : '' ) . $m[1];
			$html                        = str_replace( $m[0], '', $html );
		}
		$img = new WP_HTML_Tag_Processor( $html );
		if ( $img->next_tag( 'img' ) ) {
			// Phones have very sharp screens, so a file a size down looks the same there and opens sooner.
			$img->set_attribute( 'sizes', '(max-width: 759px) max(100vw, 80vh), max(100vw, 176vh)' );
			// Only the first rider is on screen as the page opens. Any others wait until they are scrolled to.
			static $first = true;
			if ( $first ) {
				$img->set_attribute( 'fetchpriority', 'high' );
				$img->set_attribute( 'loading', 'eager' );
			} else {
				$img->remove_attribute( 'fetchpriority' );
				$img->set_attribute( 'loading', 'lazy' );
			}
			$first = false;
		}
		return $img->get_updated_html();
	},
	10,
	2
);
