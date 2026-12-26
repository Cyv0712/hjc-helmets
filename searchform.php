<?php
/** Search box. With WooCommerce on, it searches helmets. */
defined( 'ABSPATH' ) || exit;
$hjc_id = wp_unique_id( 'hjc-search-' );
?>
<form role="search" method="get" class="hjc-searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $hjc_id ); ?>"><?php esc_html_e( 'Search helmets', 'hjc-helmets' ); ?></label>
	<div class="hjc-searchform__row">
		<input type="search" id="<?php echo esc_attr( $hjc_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" required>
		<?php if ( class_exists( 'WooCommerce' ) ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
		<button type="submit" class="hjc-button"><?php esc_html_e( 'Search', 'hjc-helmets' ); ?></button>
	</div>
</form>
