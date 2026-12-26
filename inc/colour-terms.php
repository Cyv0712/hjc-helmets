<?php
/**
 * Two colours stored on each "Colour" term: the swatch, and the tile behind the helmet.
 *
 * Edit them in WP Admin under Products > Attributes > Colour > Configure terms.
 */

defined( 'ABSPATH' ) || exit;

const HJC_COLOUR_TAX = 'pa_colour';
const HJC_SIZE_TAX   = 'pa_size';

function hjc_term_colour_fields() {
	return array(
		'hjc_swatch' => array( __( 'Swatch colour', 'hjc-helmets' ), __( 'The small square shoppers pick.', 'hjc-helmets' ), '#8c8f91' ),
		'hjc_tile'   => array( __( 'Tile colour', 'hjc-helmets' ), __( 'The background behind the helmet. A pale colour keeps the text readable.', 'hjc-helmets' ), '#d1d3d4' ),
	);
}

/** Swatch and tile colours for a colour term, with silver when none are set. */
function hjc_term_colours( $term_id ) {
	$out = array();
	foreach ( hjc_term_colour_fields() as $key => $field ) {
		$out[ str_replace( 'hjc_', '', $key ) ] = sanitize_hex_color( (string) get_term_meta( $term_id, $key, true ) ) ?: $field[2];
	}
	return $out;
}

add_action(
	HJC_COLOUR_TAX . '_add_form_fields',
	function () {
		foreach ( hjc_term_colour_fields() as $key => $field ) {
			printf( '<div class="form-field"><label for="%1$s">%2$s</label><input type="color" id="%1$s" name="%1$s" value="%3$s"><p>%4$s</p></div>', esc_attr( $key ), esc_html( $field[0] ), esc_attr( $field[2] ), esc_html( $field[1] ) );
		}
	}
);

add_action(
	HJC_COLOUR_TAX . '_edit_form_fields',
	function ( $term ) {
		$now = hjc_term_colours( $term->term_id );
		foreach ( hjc_term_colour_fields() as $key => $field ) {
			printf( '<tr class="form-field"><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="color" id="%1$s" name="%1$s" value="%3$s"><p class="description">%4$s</p></td></tr>', esc_attr( $key ), esc_html( $field[0] ), esc_attr( $now[ str_replace( 'hjc_', '', $key ) ] ), esc_html( $field[1] ) );
		}
	}
);

/** WordPress has already checked the form's nonce and the user's rights before these run. */
function hjc_save_term_colours( $term_id ) {
	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	foreach ( array_keys( hjc_term_colour_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$hex = sanitize_hex_color( wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( $hex ) {
				update_term_meta( $term_id, $key, $hex );
			}
		}
	}
}
add_action( 'created_' . HJC_COLOUR_TAX, 'hjc_save_term_colours' );
add_action( 'edited_' . HJC_COLOUR_TAX, 'hjc_save_term_colours' );
