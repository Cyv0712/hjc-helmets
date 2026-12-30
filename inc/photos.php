<?php
/**
 * More photos of each helmet. They live in the product's own gallery, and each one can belong to a colour,
 * so picking a colour shows that colour from every side. A colour with no photos of its own borrows another's,
 * and a line under the photo says which.
 *
 * To add some: edit the product, add photos under "Product gallery", then choose each photo's colour in its details.
 */

defined( 'ABSPATH' ) || exit;

const HJC_PHOTO_COLOUR = '_hjc_colour';

add_filter(
	'attachment_fields_to_edit',
	function ( $fields, $post ) {
		if ( ! wp_attachment_is_image( $post ) || ! taxonomy_exists( HJC_COLOUR_TAX ) ) {
			return $fields;
		}
		$now  = get_post_meta( $post->ID, HJC_PHOTO_COLOUR, true );
		$name = "attachments[{$post->ID}][hjc_colour]";
		$html = sprintf( '<select name="%s"><option value="">%s</option>', esc_attr( $name ), esc_html__( 'Every colour', 'hjc-helmets' ) );
		foreach ( get_terms( array( 'taxonomy' => HJC_COLOUR_TAX, 'hide_empty' => false ) ) as $term ) {
			$html .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $term->slug ), selected( $now, $term->slug, false ), esc_html( $term->name ) );
		}
		$fields['hjc_colour'] = array(
			'label' => __( 'Helmet colour', 'hjc-helmets' ),
			'input' => 'html',
			'html'  => $html . '</select>',
			'helps' => __( 'In a product gallery, the photo shows when this colour is picked.', 'hjc-helmets' ),
		);
		return $fields;
	},
	10,
	2
);

/** WordPress has already checked the nonce and the user's rights before this runs. */
add_filter(
	'attachment_fields_to_save',
	function ( $post, $data ) {
		if ( isset( $data['hjc_colour'] ) ) {
			$slug = sanitize_title( $data['hjc_colour'] );
			if ( $slug ) {
				update_post_meta( $post['ID'], HJC_PHOTO_COLOUR, $slug );
			} else {
				delete_post_meta( $post['ID'], HJC_PHOTO_COLOUR );
			}
		}
		return $post;
	},
	10,
	2
);

/** Mark each gallery photo with its colour for shop.js, and let it wait until it is needed. The main photo has no mark. */
add_filter(
	'woocommerce_single_product_image_thumbnail_html',
	function ( $html, $photo_id ) {
		global $product;
		if ( ! $product instanceof WC_Product || (int) $photo_id === (int) $product->get_image_id() ) {
			return $html;
		}
		$tag = new WP_HTML_Tag_Processor( $html );
		if ( $tag->next_tag( 'div' ) ) {
			$slug = (string) get_post_meta( $photo_id, HJC_PHOTO_COLOUR, true );
			$term = $slug ? get_term_by( 'slug', $slug, HJC_COLOUR_TAX ) : false;
			$tag->set_attribute( 'data-colour', $slug );
			$tag->set_attribute( 'data-colour-name', $term ? $term->name : '' );
		}
		if ( $tag->next_tag( 'img' ) ) {
			$tag->set_attribute( 'loading', 'lazy' );
			$tag->remove_attribute( 'fetchpriority' );
		}
		return $tag->get_updated_html();
	},
	10,
	2
);

/** WooCommerce shows every photo but the first as a small thumbnail. Here they all fill the panel. */
add_filter( 'woocommerce_gallery_image_size', fn() => 'woocommerce_single' );
