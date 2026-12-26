<?php
/**
 * One colour tile in the store.
 *
 * Replaces WooCommerce's templates/content-product.php.
 *
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}

$hjc_colour  = hjc_default_colour( $product );
$hjc_options = hjc_tile_options( $product );
$hjc_slug    = $hjc_colour['slug'];

// When shoppers filter by colour, show the helmet in that colour.
$hjc_wanted = hjc_active_filters()['filter_colour'] ?? '';
if ( $hjc_options && isset( $hjc_options['colours'][ $hjc_wanted ] ) ) {
	$hjc_slug   = $hjc_wanted;
	$hjc_colour = $hjc_options['colours'][ $hjc_wanted ];
}
$hjc_img = $hjc_options['colours'][ $hjc_slug ]['img'] ?? null;
$hjc_id  = 'hjc-' . $product->get_id();
?>
<li <?php wc_product_class( 'hjc-tile', $product ); ?> style="--tile:<?php echo esc_attr( $hjc_colour['tile'] ); ?>"<?php echo $hjc_options ? ' data-colours="' . esc_attr( wp_json_encode( $hjc_options['colours'] ) ) . '"' : ''; ?>>
	<a class="hjc-tile__photo" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $hjc_img ) : ?>
			<img src="<?php echo esc_url( $hjc_img[0] ); ?>" srcset="<?php echo esc_attr( $hjc_img[1] ); ?>" sizes="(min-width: 1200px) 380px, 80vw" width="640" height="540" alt="" loading="lazy">
		<?php else : ?>
			<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>
	</a>
	<div class="hjc-tile__info">
		<h2 class="hjc-tile__name"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<div class="hjc-tile__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
		<?php if ( $hjc_options ) : ?>
			<?php // Without JavaScript this opens the helmet's page with the same choices already made. ?>
			<form class="hjc-tile__form" method="get" action="<?php the_permalink(); ?>" data-name="<?php echo esc_attr( $product->get_name() ); ?>">
				<fieldset class="hjc-swatches">
					<legend class="screen-reader-text"><?php esc_html_e( 'Colour', 'hjc-helmets' ); ?></legend>
					<?php foreach ( $hjc_options['colours'] as $hjc_key => $hjc_item ) : ?>
						<label style="--swatch:<?php echo esc_attr( $hjc_item['swatch'] ); ?>" title="<?php echo esc_attr( $hjc_item['name'] ); ?>">
							<input type="radio" name="attribute_pa_colour" value="<?php echo esc_attr( $hjc_key ); ?>"<?php checked( $hjc_key, $hjc_slug ); ?>>
							<span class="hjc-swatches__dot"></span><span class="screen-reader-text"><?php echo esc_html( $hjc_item['name'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<div class="hjc-tile__buy">
					<label class="screen-reader-text" for="<?php echo esc_attr( $hjc_id ); ?>-size"><?php esc_html_e( 'Size', 'hjc-helmets' ); ?></label>
					<select id="<?php echo esc_attr( $hjc_id ); ?>-size" name="attribute_pa_size" required>
						<option value=""><?php esc_html_e( 'Size', 'hjc-helmets' ); ?></option>
						<?php foreach ( $hjc_options['sizes'] as $hjc_key => $hjc_size ) : ?>
							<option value="<?php echo esc_attr( $hjc_key ); ?>"<?php selected( $hjc_key, hjc_active_filters()['filter_size'] ?? '' ); ?><?php disabled( ! isset( $hjc_options['colours'][ $hjc_slug ]['sizes'][ $hjc_key ] ) ); ?>><?php echo esc_html( $hjc_size ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="hjc-button hjc-button--dark"><?php esc_html_e( 'Add to cart', 'hjc-helmets' ); ?></button>
				</div>
			</form>
		<?php else : ?>
			<?php woocommerce_template_loop_add_to_cart(); ?>
		<?php endif; ?>
	</div>
</li>
