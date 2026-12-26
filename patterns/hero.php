<?php
/**
 * Title: Wind tunnel
 * Slug: hjc-helmets/hero
 * Description: Big headline, helmet in moving air and a wind speed slider.
 * Categories: hjc-landing
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"metadata":{"name":"Wind tunnel"},"align":"full","className":"hjc-hero","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull hjc-hero"><!-- wp:heading {"level":1,"className":"hjc-hero__title"} -->
<h1 class="wp-block-heading hjc-hero__title"><?php esc_html_e( 'Cheat the wind', 'hjc-helmets' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:group {"className":"hjc-hero__stage","layout":{"type":"default"}} -->
<div class="wp-block-group hjc-hero__stage"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/hero-helmet.webp' ) ); ?>" alt="<?php esc_attr_e( 'White full-face helmet with a blue stripe, side view', 'hjc-helmets' ); ?>"/></figure>
<!-- /wp:image --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"hjc-hero__controls","layout":{"type":"default"}} -->
<div class="wp-block-group hjc-hero__controls"><!-- wp:hjc/wind-speed /-->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( hjc_shop_url() ); ?>"><?php esc_html_e( 'Shop helmets', 'hjc-helmets' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
