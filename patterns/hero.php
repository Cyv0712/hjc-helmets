<?php
/**
 * Title: Wind tunnel
 * Slug: hjc-helmets/hero
 * Description: Big headline over a full-screen rider photo, with moving air and a wind speed slider.
 * Categories: hjc-landing
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"metadata":{"name":"Wind tunnel"},"align":"full","className":"hjc-hero","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull hjc-hero"><!-- wp:heading {"level":1,"className":"hjc-hero__title"} -->
<h1 class="wp-block-heading hjc-hero__title"><?php esc_html_e( 'Cheat the wind', 'hjc-helmets' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:group {"className":"hjc-hero__stage","layout":{"type":"default"}} -->
<div class="wp-block-group hjc-hero__stage"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"hjc-rider"} -->
<figure class="wp-block-image size-full hjc-rider"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/rider-quartararo.webp' ) ); ?>" alt="<?php esc_attr_e( 'Fabio Quartararo in a red HJC helmet, leaning into the wind on his MotoGP bike', 'hjc-helmets' ); ?>"/><figcaption class="wp-element-caption">Photo: <a href="https://commons.wikimedia.org/wiki/File:MotoGP_2026_Austria_Nr._20_Quartararo_(2).jpg">Fabio Quartararo, MotoGP Austria 2026</a> by Lukas Raich, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>, cropped and darkened at the edges</figcaption></figure>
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
