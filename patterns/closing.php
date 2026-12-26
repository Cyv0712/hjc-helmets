<?php
/**
 * Title: Closing call
 * Slug: hjc-helmets/closing
 * Description: Last headline with one button.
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
<!-- /wp:buttons --></div>
<!-- /wp:group -->
