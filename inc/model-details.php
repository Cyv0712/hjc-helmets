<?php
/**
 * What a helmet is made of, and which size fits. Stored once per model, and shown on every helmet of that model.
 *
 * Edit them in WP Admin under Products > Attributes > Model > Configure terms.
 * The model's own Description box is the paragraph at the top of the details.
 */

defined( 'ABSPATH' ) || exit;

/** Key => array( label, help for WP Admin, rows ). Fields with a third value can hold several lines. */
function hjc_model_fields() {
	return array(
		'best_for'      => array( __( 'Best for', 'hjc-helmets' ), __( 'A few words for the store, such as "city rides and touring".', 'hjc-helmets' ) ),
		'weight'        => array( __( 'Weight', 'hjc-helmets' ), __( 'The standard shell, such as "1,450 g in size M".', 'hjc-helmets' ) ),
		'us_weight'     => array( __( 'Weight, US version', 'hjc-helmets' ), __( 'Shown on helmets like "RPHA 12N". Leave both US boxes empty if every version is the same.', 'hjc-helmets' ) ),
		'carbon_weight' => array( __( 'Weight, carbon version', 'hjc-helmets' ), __( 'Shown on helmets with "Carbon" in their name. Leave empty if you don\'t know it.', 'hjc-helmets' ) ),
		'shell'         => array( __( 'Shell', 'hjc-helmets' ), '' ),
		'carbon_shell'  => array( __( 'Shell, carbon version', 'hjc-helmets' ), __( 'Shown on helmets with "Carbon" in their name.', 'hjc-helmets' ) ),
		'shell_sizes'   => array( __( 'Shell sizes', 'hjc-helmets' ), __( 'More shell sizes means small helmets aren\'t bulkier than they need to be.', 'hjc-helmets' ) ),
		'certification' => array( __( 'Safety', 'hjc-helmets' ), __( 'The standard it meets, such as "ECE 22.06".', 'hjc-helmets' ) ),
		'us_certification'     => array( __( 'Safety standard, US version', 'hjc-helmets' ), '' ),
		'carbon_certification' => array( __( 'Safety standard, carbon version', 'hjc-helmets' ), '' ),
		'visor'         => array( __( 'Visor', 'hjc-helmets' ), '' ),
		'sun_visor'     => array( __( 'Sun visor', 'hjc-helmets' ), '' ),
		'closure'       => array( __( 'Strap', 'hjc-helmets' ), '' ),
		'ventilation'   => array( __( 'Airflow', 'hjc-helmets' ), '' ),
		'liner'         => array( __( 'Lining', 'hjc-helmets' ), '' ),
		'comms'         => array( __( 'Intercom', 'hjc-helmets' ), '' ),
		'in_box'        => array( __( 'In the box', 'hjc-helmets' ), '' ),
		'features'      => array( __( 'Highlights', 'hjc-helmets' ), __( 'One on each line.', 'hjc-helmets' ), 5 ),
		'sizes'         => array( __( 'Size chart', 'hjc-helmets' ), __( 'One size on each line with the head size in cm, such as "M 57-58".', 'hjc-helmets' ), 8 ),
		'sources'       => array( __( 'Where this came from', 'hjc-helmets' ), __( 'Web addresses, one on each line. Shoppers don\'t see these.', 'hjc-helmets' ), 4 ),
	);
}

add_action(
	HJC_MODEL_TAX . '_edit_form_fields',
	function ( $term ) {
		foreach ( hjc_model_fields() as $key => $field ) {
			$name  = "hjc_model_$key";
			$value = (string) get_term_meta( $term->term_id, $name, true );
			printf( '<tr class="form-field"><th scope="row"><label for="%1$s">%2$s</label></th><td>', esc_attr( $name ), esc_html( $field[0] ) );
			if ( isset( $field[2] ) ) {
				printf( '<textarea id="%1$s" name="%1$s" rows="%2$d">%3$s</textarea>', esc_attr( $name ), (int) $field[2], esc_textarea( $value ) );
			} else {
				printf( '<input type="text" id="%1$s" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( $value ) );
			}
			printf( '<p class="description">%s</p></td></tr>', esc_html( $field[1] ) );
		}
	}
);

/** WordPress has already checked the form's nonce before this runs. */
add_action(
	'edited_' . HJC_MODEL_TAX,
	function ( $term_id ) {
		if ( ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		foreach ( array_keys( hjc_model_fields() ) as $key ) {
			$name = "hjc_model_$key";
			if ( isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				update_term_meta( $term_id, $name, sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
		}
	}
);

function hjc_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) );
}

/** A helmet's model with its details, or null when it has none. Carbon and US versions get their own figures. */
function hjc_model_of( $product ) {
	$terms = taxonomy_exists( HJC_MODEL_TAX ) ? wc_get_product_terms( $product->get_id(), HJC_MODEL_TAX, array( 'fields' => 'all' ) ) : array();
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	$out = array( 'name' => $terms[0]->name, 'text' => $terms[0]->description );
	foreach ( array_keys( hjc_model_fields() ) as $key ) {
		$out[ $key ] = trim( (string) get_term_meta( $terms[0]->term_id, "hjc_model_$key", true ) );
	}
	// Versions differ in weight and safety rating. An empty box shows nothing, never the standard helmet's figure.
	if ( false !== stripos( $product->get_name(), 'carbon' ) ) {
		$out['weight']        = $out['carbon_weight'];
		$out['certification'] = $out['carbon_certification'];
		$out['shell']         = $out['carbon_shell'] ? $out['carbon_shell'] : __( 'Carbon fibre', 'hjc-helmets' );
	} elseif ( preg_match( '/^RPHA \d+N\b/', $product->get_name() ) && ( $out['us_weight'] || $out['us_certification'] ) ) {
		$out['weight']        = $out['us_weight'];
		$out['certification'] = $out['us_certification'];
	}
	unset( $out['us_weight'], $out['us_certification'], $out['carbon_weight'], $out['carbon_shell'], $out['carbon_certification'] );
	return $out;
}

/** What a helmet is for and what its shell is made of, which is most of the reason prices differ. For store tiles. */
function hjc_best_for( $product ) {
	$model = hjc_model_of( $product );
	if ( ! $model || ! $model['best_for'] ) {
		return '';
	}
	$shell = strtolower( $model['shell'] );
	if ( str_starts_with( $shell, 'carbon' ) ) {
		// "Carbon, aramid and glass fibre" is a mix. A carbon helmet's shell names no other fibre first.
		$shell = str_contains( $shell, 'aramid' ) ? __( 'Carbon-mix shell.', 'hjc-helmets' ) : __( 'Carbon shell.', 'hjc-helmets' );
	} elseif ( str_contains( $shell, 'polycarbonate' ) ) {
		$shell = __( 'Polycarbonate shell.', 'hjc-helmets' );
	} elseif ( str_contains( $shell, 'fibreglass' ) ) {
		$shell = __( 'Fibreglass shell.', 'hjc-helmets' );
	} elseif ( str_contains( $shell, 'fibre' ) ) {
		$shell = __( 'Fibre composite shell.', 'hjc-helmets' );
	} else {
		$shell = '';
	}
	/* translators: 1: what the helmet is for, 2: what its shell is made of */
	return trim( sprintf( __( 'For %1$s. %2$s', 'hjc-helmets' ), $model['best_for'], $shell ) );
}

/** "M 57-58" lines as array( name, from, to ). */
function hjc_size_chart( $text ) {
	$rows = array();
	foreach ( hjc_lines( $text ) as $line ) {
		if ( preg_match( '/^(\S+)\s+([\d.]+)\s*[-–]\s*([\d.]+)/u', $line, $m ) ) {
			$rows[] = array( strtoupper( $m[1] ), (float) $m[2], (float) $m[3] );
		}
	}
	return $rows;
}

/** The chart, how to measure, and a box that turns a head size into a helmet size. */
function hjc_size_guide( $rows ) {
	$body = '';
	foreach ( $rows as list( $name, $from, $to ) ) {
		$body .= sprintf( '<tr data-size="%1$s" data-from="%2$s" data-to="%3$s"><th scope="row">%1$s</th><td>%2$s to %3$s cm</td></tr>', esc_attr( $name ), esc_html( $from ), esc_html( $to ) );
	}
	return sprintf(
		'<div class="hjc-sizing" data-from="%1$s"><div class="hjc-sizing__how"><p>%2$s</p><div class="hjc-sizing__find" hidden><label for="hjc-head">%3$s</label><span class="hjc-sizing__box"><input id="hjc-head" type="number" inputmode="decimal" min="45" max="75" step="0.5" placeholder="e.g. 57"> cm</span><p class="hjc-sizing__answer" role="status"></p></div></div><table><thead><tr><th scope="col">%4$s</th><th scope="col">%5$s</th></tr></thead><tbody>%6$s</tbody></table></div>',
		esc_attr( $rows[0][1] ),
		esc_html__( 'Wrap a soft tape measure around the widest part of your head, about 2.5 cm above your eyebrows and just above your ears. Measure a few times and use the biggest number. A new helmet should feel snug all round without pressing on one spot. Between two sizes? Try both and keep the one that isn’t loose.', 'hjc-helmets' ),
		esc_html__( 'Your head size', 'hjc-helmets' ),
		esc_html__( 'Size', 'hjc-helmets' ),
		esc_html__( 'Head size', 'hjc-helmets' ),
		$body
	);
}

/* ---------- Beside the Add to cart button ---------- */

// What delivery costs and what happens if it doesn't fit, right where someone decides.
add_action(
	'woocommerce_single_product_summary',
	function () {
		echo '<dl class="hjc-terms">';
		foreach ( hjc_sample_terms() as list( $title, $short ) ) {
			printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $title ), esc_html( $short ) );
		}
		printf( '</dl><p class="hjc-details__note">%s <a href="%s">%s</a></p>', esc_html__( 'Sample terms for a concept site.', 'hjc-helmets' ), esc_url( home_url( '/help/#delivery' ) ), esc_html__( 'Read them all', 'hjc-helmets' ) );
	},
	33
);

add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		$model = hjc_model_of( $product );
		if ( ! $model ) {
			return;
		}
		$features = hjc_lines( $model['features'] );
		if ( $model['text'] || $features ) {
			echo '<div class="hjc-about">' . wp_kses_post( wpautop( $model['text'] ) );
			if ( $features ) {
				echo '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div>';
		}
		$rows = hjc_size_chart( $model['sizes'] );
		if ( $rows ) {
			// shop.js moves this link up beside the word "Size" and opens the guide without leaving the page.
			printf( '<a class="hjc-size-link" href="%s">%s</a>', esc_url( home_url( '/help/#size-guide' ) ), esc_html__( 'Size guide', 'hjc-helmets' ) );
			printf(
				'<dialog class="hjc-dialog" aria-labelledby="hjc-size-title"><div class="hjc-dialog__head"><h2 id="hjc-size-title">%s</h2><button type="button" class="hjc-dialog__close" aria-label="%s"><svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="m3 3 12 12M15 3 3 15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></button></div>%s</dialog>',
				/* translators: %s: model name */
				esc_html( sprintf( __( '%s size guide', 'hjc-helmets' ), $model['name'] ) ),
				esc_attr__( 'Close', 'hjc-helmets' ),
				hjc_size_guide( $rows ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			);
		}
	},
	36
);

/* ---------- Under the helmet ---------- */

add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		global $product;
		$model = $product instanceof WC_Product ? hjc_model_of( $product ) : null;
		if ( $model && hjc_spec_groups( $model ) ) {
			$tabs['hjc_details'] = array( 'title' => __( 'Specs', 'hjc-helmets' ), 'priority' => 5, 'callback' => 'hjc_details_section' );
		}
		return $tabs;
	},
	95
);

/** The specs that are filled in, sorted into three groups. Each spec shows once on the page, here. */
function hjc_spec_groups( $model ) {
	$groups = array(
		__( 'Shell and safety', 'hjc-helmets' )  => array( 'certification', 'shell', 'weight', 'shell_sizes' ),
		__( 'Visor and airflow', 'hjc-helmets' ) => array( 'visor', 'sun_visor', 'ventilation' ),
		__( 'Fit and extras', 'hjc-helmets' )    => array( 'liner', 'closure', 'comms', 'in_box' ),
	);
	$out = array();
	foreach ( $groups as $title => $keys ) {
		foreach ( $keys as $key ) {
			if ( $model[ $key ] ) {
				$out[ $title ][ hjc_model_fields()[ $key ][0] ] = $model[ $key ];
			}
		}
	}
	return $out;
}

function hjc_details_section() {
	global $product;
	printf( '<h2 class="screen-reader-text">%s</h2><div class="hjc-specs">', esc_html__( 'Specs', 'hjc-helmets' ) );
	foreach ( hjc_spec_groups( hjc_model_of( $product ) ) as $title => $specs ) {
		printf( '<div class="hjc-specs__group"><h3>%s</h3><dl>', esc_html( $title ) );
		foreach ( $specs as $label => $value ) {
			printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $label ), esc_html( $value ) );
		}
		echo '</dl></div>';
	}
	printf( '</div><p class="hjc-details__note">%s</p>', esc_html__( 'Specs come from retailers’ listings. They can vary by size and country.', 'hjc-helmets' ) );
}

/** Free delivery matches WooCommerce > Settings > Shipping, so change both. Made up for the portfolio, and labelled that way wherever they show. The full versions are in Pages > Help. */
function hjc_sample_terms() {
	return array(
		'delivery' => array( __( 'Free delivery', 'hjc-helmets' ), __( '2 to 4 days in Metro Manila, 5 to 8 days elsewhere', 'hjc-helmets' ) ),
		'returns'  => array( __( 'Wrong size?', 'hjc-helmets' ), __( 'Swap or return it within 14 days, unused and in its box', 'hjc-helmets' ) ),
	);
}

/* ---------- The general size chart, as a block for the Help page ---------- */

add_action(
	'init',
	function () {
		register_block_type(
			'hjc/size-guide',
			array(
				'api_version'     => 3,
				'title'           => __( 'Size guide', 'hjc-helmets' ),
				'description'     => __( 'How to measure, and the size chart of one model.', 'hjc-helmets' ),
				'icon'            => 'editor-table',
				'category'        => 'theme',
				'attributes'      => array(
					'model' => array( 'type' => 'string', 'label' => __( 'Model whose chart to show, such as rpha-12', 'hjc-helmets' ), 'default' => 'rpha-12' ),
				),
				'supports'        => array( 'autoRegister' => true, 'html' => false, 'multiple' => false ),
				'render_callback' => function ( $attributes ) {
					$term = get_term_by( 'slug', $attributes['model'], HJC_MODEL_TAX );
					$rows = $term ? hjc_size_chart( get_term_meta( $term->term_id, 'hjc_model_sizes', true ) ) : array();
					return $rows ? hjc_size_guide( $rows ) : '';
				},
			)
		);
	}
);
