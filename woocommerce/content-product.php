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

$hjc_options = hjc_tile_options( $product );
$hjc_colour  = hjc_tile_colour( $product, $hjc_options );
$hjc_slug    = $hjc_colour['slug'];

$hjc_img  = $hjc_options['colours'][ $hjc_slug ]['img'] ?? null;
$hjc_open = $hjc_options['colours'][ $hjc_slug ]['sizes'] ?? array();

// While someone filters by colour, the helmet's page opens in that colour too.
$hjc_link   = get_permalink();
$hjc_link   = hjc_default_colour( $product )['slug'] === $hjc_slug ? $hjc_link : add_query_arg( 'attribute_' . HJC_COLOUR_TAX, $hjc_slug, $hjc_link );
$hjc_rating = hjc_rating( $product );
$hjc_for    = hjc_best_for( $product );
$hjc_terms  = get_the_terms( $product->get_id(), 'product_cat' );
$hjc_type   = $hjc_terms && ! is_wp_error( $hjc_terms ) ? $hjc_terms[0]->name : '';
?>
<li <?php wc_product_class( 'hjc-tile', $product ); ?> style="--tile:<?php echo esc_attr( $hjc_colour['tile'] ); ?>"<?php echo $hjc_options ? ' data-colours="' . esc_attr( wp_json_encode( $hjc_options['colours'] ) ) . '"' : ''; ?>>
	<a class="hjc-tile__photo" href="<?php echo esc_url( $hjc_link ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $product->is_on_sale() ) : ?>
			<span class="hjc-tile__sale"><?php esc_html_e( 'Sale', 'hjc-helmets' ); ?></span>
		<?php endif; ?>
		<?php if ( $hjc_img ) : ?>
			<img src="<?php echo esc_url( $hjc_img[0] ); ?>" srcset="<?php echo esc_attr( $hjc_img[1] ); ?>" sizes="(min-width: 1000px) 360px, (min-width: 760px) 33vw, 50vw" width="640" height="540" alt="" loading="lazy">
		<?php else : ?>
			<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'sizes' => '(min-width: 1000px) 360px, (min-width: 760px) 33vw, 50vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>
	</a>
	<div class="hjc-tile__info">
		<h2 class="hjc-tile__name"><a href="<?php echo esc_url( $hjc_link ); ?>"><?php the_title(); ?></a></h2>
		<?php if ( $hjc_type ) : ?>
			<p class="hjc-tile__type"><?php echo esc_html( $hjc_type ); ?></p>
		<?php endif; ?>
		<?php if ( $hjc_for ) : ?>
			<p class="hjc-tile__for"><?php echo esc_html( $hjc_for ); ?></p>
		<?php endif; ?>
		<div class="hjc-tile__row">
			<div class="hjc-tile__price"><?php echo wp_kses_post( hjc_tile_price( $product ) ); ?></div>
			<?php if ( $hjc_rating ) : ?>
				<p class="hjc-rating"><?php echo $hjc_rating; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
		</div>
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
				<?php // Slides up over the photo when a mouse points at the helmet, or a keyboard reaches it. One press on a size adds it. ?>
				<div class="hjc-quick" role="group" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: helmet name */ __( 'Add %s to cart', 'hjc-helmets' ), $product->get_name() ) ); ?>">
					<div class="hjc-quick__box">
						<p><?php echo $hjc_open ? esc_html__( 'Add to cart in size', 'hjc-helmets' ) : esc_html__( 'Sold out', 'hjc-helmets' ); ?></p>
						<?php foreach ( $hjc_options['sizes'] as $hjc_key => $hjc_name ) : ?>
							<button type="submit" name="attribute_pa_size" value="<?php echo esc_attr( $hjc_key ); ?>"<?php disabled( ! isset( $hjc_open[ $hjc_key ] ) ); ?>><?php echo esc_html( $hjc_name ); ?></button>
						<?php endforeach; ?>
					</div>
				</div>
			</form>
			<?php // Phones show how many colours there are. The dots are too small to press two helmets to a row. ?>
			<p class="hjc-tile__count"><?php echo esc_html( sprintf( /* translators: %s: number of colours */ _n( '%s colour', '%s colours', count( $hjc_options['colours'] ), 'hjc-helmets' ), number_format_i18n( count( $hjc_options['colours'] ) ) ) ); ?></p>
		<?php else : ?>
			<?php woocommerce_template_loop_add_to_cart(); ?>
		<?php endif; ?>
	</div>
</li>
