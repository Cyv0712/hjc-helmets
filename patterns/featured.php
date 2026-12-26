<?php
/**
 * Title: Featured helmets
 * Slug: hjc-helmets/featured
 * Description: Helmets marked as featured in WooCommerce.
 * Categories: hjc-landing
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"metadata":{"name":"Featured helmets"},"align":"full","className":"hjc-featured","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull hjc-featured"><!-- wp:group {"className":"hjc-featured__head","layout":{"type":"default"}} -->
<div class="wp-block-group hjc-featured__head"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Out of the tunnel', 'hjc-helmets' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( hjc_shop_url() ); ?>"><?php esc_html_e( 'See every helmet', 'hjc-helmets' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:hjc/featured-helmets /--></div>
<!-- /wp:group -->
