<?php
/**
 * What the theme supports, its menus and its logo.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'hjc-helmets', get_theme_file_path( 'languages' ) );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

		// Helmets are wider than they are tall, so product images are never cropped to a square.
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 640,
				'single_image_width'    => 1100,
				'product_grid'          => array( 'default_columns' => 3, 'default_rows' => 3, 'min_columns' => 1, 'max_columns' => 4 ),
			)
		);

		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'assets/css/fonts.css', 'assets/css/base.css', 'assets/css/landing.css', 'assets/css/editor.css' ) );

		register_nav_menus(
			array(
				'primary' => __( 'Main menu (top of every page)', 'hjc-helmets' ),
				'footer'  => __( 'Footer menu', 'hjc-helmets' ),
			)
		);
	}
);

/**
 * Print the logo: the one chosen in WP Admin, or the HJC logo that ships with the theme.
 */
function hjc_logo() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	printf(
		'<a class="hjc-logo" href="%s" rel="home"><img src="%s" width="120" height="42" alt="%s"></a>',
		esc_url( home_url( '/' ) ),
		esc_url( get_theme_file_uri( 'assets/img/hjc-logo.svg' ) ),
		esc_attr( get_bloginfo( 'name' ) )
	);
}
