<?php
/**
 * Title: Closing call
 * Slug: hjc-helmets/closing
 * Description: Last headline with one button and a helmet leaving the frame.
 * Categories: hjc-landing
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"metadata":{"name":"Closing call"},"align":"full","className":"hjc-closing","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull hjc-closing"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Your turn to move', 'hjc-helmets' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( hjc_shop_url() ); ?>"><?php esc_html_e( 'Shop helmets', 'hjc-helmets' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/inside-helmet.webp' ) ); ?>" alt=""/></figure>
<!-- /wp:image --></div>
<!-- /wp:group -->
