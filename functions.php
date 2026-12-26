<?php
/**
 * HJC Helmets theme.
 *
 * This file only loads the parts. Each part lives in inc/.
 */

defined( 'ABSPATH' ) || exit;

require get_theme_file_path( 'inc/setup.php' );
require get_theme_file_path( 'inc/assets.php' );
require get_theme_file_path( 'inc/blocks.php' );

if ( class_exists( 'WooCommerce' ) ) {
	require get_theme_file_path( 'inc/colour-terms.php' );
	require get_theme_file_path( 'inc/shop.php' );
	require get_theme_file_path( 'inc/shop-filters.php' );
}
