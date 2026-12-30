<?php
/**
 * Sample reviews. They were written for the demo, so every place that shows a rating says so,
 * and search engines are never told about them.
 *
 * catalogue/sample-reviews.php adds and removes them.
 */

defined( 'ABSPATH' ) || exit;

/** "★ 4.6 6 sample reviews", or nothing when a helmet has none. */
function hjc_rating( $product ) {
	$count = $product->get_review_count();
	if ( ! $count ) {
		return '';
	}
	$score = number_format_i18n( (float) $product->get_average_rating(), 1 );
	return sprintf(
		'<span aria-hidden="true">★ %1$s</span><span class="screen-reader-text">%2$s</span> <span class="hjc-rating__count">%3$s</span>',
		esc_html( $score ),
		/* translators: %s: average rating */
		esc_html( sprintf( __( 'Rated %s out of 5.', 'hjc-helmets' ), $score ) ),
		/* translators: %s: number of reviews */
		esc_html( sprintf( _n( '%s sample review', '%s sample reviews', $count, 'hjc-helmets' ), number_format_i18n( $count ) ) )
	);
}

// WooCommerce's own line calls them "customer reviews".
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		$rating = hjc_rating( $product );
		if ( $rating ) {
			printf( '<a class="hjc-rating" href="#reviews">%s</a>', $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	},
	12
);

add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		if ( isset( $tabs['reviews'] ) ) {
			$tabs['reviews']['callback'] = 'hjc_reviews_section';
		}
		return $tabs;
	},
	96
);

function hjc_reviews_section() {
	global $product;
	if ( $product->get_review_count() ) {
		printf(
			'<div class="hjc-score"><h2>%s</h2><p class="hjc-score__number">%s</p>%s<p>%s</p></div>',
			esc_html__( 'Sample reviews', 'hjc-helmets' ),
			esc_html( number_format_i18n( (float) $product->get_average_rating(), 1 ) ),
			wc_get_rating_html( $product->get_average_rating() ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'The ones marked “Sample” were made up to show how reviews would look. They aren’t from real riders.', 'hjc-helmets' )
		);
	}
	comments_template();
}

add_action(
	'woocommerce_review_before_comment_meta',
	function ( $comment ) {
		if ( get_comment_meta( $comment->comment_ID, '_hjc_sample', true ) ) {
			printf( '<span class="hjc-sample">%s</span>', esc_html__( 'Sample', 'hjc-helmets' ) );
		}
	},
	5
);

// WooCommerce's own rows of helmets, like the one on an empty cart, show bare stars. They get the labelled line instead.
add_filter(
	'woocommerce_blocks_product_grid_item_html',
	function ( $html, $data, $product ) {
		$rating = hjc_rating( $product );
		return empty( $data->rating ) ? $html : str_replace( $data->rating, $rating ? '<p class="hjc-rating">' . $rating . '</p>' : '', $html );
	},
	10,
	3
);

// The made-up reviewers have no pictures to show.
remove_action( 'woocommerce_review_before', 'woocommerce_review_display_gravatar', 10 );

// Search engines read this hidden copy of the page's facts. Sample ratings stay out of it.
add_filter(
	'woocommerce_structured_data_product',
	function ( $markup ) {
		unset( $markup['aggregateRating'], $markup['review'] );
		return $markup;
	}
);
add_filter( 'woocommerce_structured_data_review', '__return_empty_array' );

// The same goes for the details WooCommerce adds for shared links, where nothing could say "sample".
add_filter(
	'woocommerce_open_graph_tags',
	fn( $tags ) => is_array( $tags ) ? array_values( array_filter( $tags, fn( $group ) => ! isset( $group['og:rating'] ) ) ) : $tags
);
