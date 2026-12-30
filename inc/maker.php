<?php
/**
 * Who made the site. Shown in the footer and where the demo checkout ends, so a visitor can get in touch.
 *
 * Fill it in under Appearance > Customize > Your name and links. Empty boxes show nothing.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'customize_register',
	function ( $customize ) {
		$customize->add_section(
			'hjc_maker',
			array(
				'title'       => __( 'Your name and links', 'hjc-helmets' ),
				'description' => __( 'Shown in the footer and on the last page of the demo checkout.', 'hjc-helmets' ),
				'priority'    => 25,
			)
		);
		$fields = array(
			'name'  => array( __( 'Your name', 'hjc-helmets' ), 'text', 'sanitize_text_field' ),
			'url'   => array( __( 'Portfolio web address', 'hjc-helmets' ), 'url', 'esc_url_raw' ),
			'email' => array( __( 'Email for enquiries', 'hjc-helmets' ), 'email', 'sanitize_email' ),
		);
		foreach ( $fields as $key => list( $label, $type, $clean ) ) {
			$customize->add_setting( "hjc_maker_$key", array( 'default' => '', 'sanitize_callback' => $clean ) );
			$customize->add_control( "hjc_maker_$key", array( 'section' => 'hjc_maker', 'label' => $label, 'type' => $type ) );
		}
	}
);

/** The maker's name, portfolio address and email link. Each is empty until it is filled in. */
function hjc_maker() {
	$email = sanitize_email( get_theme_mod( 'hjc_maker_email', '' ) );
	return array(
		'name' => (string) get_theme_mod( 'hjc_maker_name', '' ),
		'url'  => (string) get_theme_mod( 'hjc_maker_url', '' ),
		'mail' => $email ? 'mailto:' . antispambot( $email ) : '',
	);
}

/** One line for the footer, such as "Designed and built by Ana Cruz. Get in touch". */
function hjc_maker_line() {
	$maker = hjc_maker();
	$parts = array();
	if ( $maker['name'] ) {
		$name    = $maker['url'] ? sprintf( '<a href="%s">%s</a>', esc_url( $maker['url'] ), esc_html( $maker['name'] ) ) : esc_html( $maker['name'] );
		/* translators: %s: the maker's name */
		$parts[] = sprintf( esc_html__( 'Designed and built by %s.', 'hjc-helmets' ), $name );
	} elseif ( $maker['url'] ) {
		$parts[] = sprintf( '<a href="%s">%s</a>', esc_url( $maker['url'] ), esc_html__( 'See my portfolio', 'hjc-helmets' ) );
	}
	if ( $maker['mail'] ) {
		$parts[] = sprintf( '<a href="%s">%s</a>', esc_attr( $maker['mail'] ), esc_html__( 'Get in touch', 'hjc-helmets' ) );
	}
	return implode( ' ', $parts );
}

// A reminder in WP Admin until there is a way to reach the maker.
add_action(
	'admin_notices',
	function () {
		$maker = hjc_maker();
		if ( ! $maker['url'] && ! $maker['mail'] && current_user_can( 'edit_theme_options' ) ) {
			printf(
				'<div class="notice notice-info"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
				esc_html__( 'Visitors can\'t tell who made this site.', 'hjc-helmets' ),
				esc_html__( 'Add your name and a link to your portfolio.', 'hjc-helmets' ),
				esc_url( admin_url( 'customize.php?autofocus[section]=hjc_maker' ) ),
				esc_html__( 'Add them now', 'hjc-helmets' )
			);
		}
	}
);
