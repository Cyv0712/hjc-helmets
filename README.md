# HJC Helmets theme

| To change | Where in WP Admin |
| --- | --- |
| Landing page words, pictures and sections | Pages > Home |
| Helmets, prices, photos | Products |
| Helmets in "Out of the tunnel" | Products, click the star |
| Colour swatches and tile backgrounds | Products > Attributes > Colour > Configure terms |
| Menus | Appearance > Menus |
| Logo | Appearance > Customize > Site Identity (the HJC logo shows until you pick one) |

## Files
- `theme.json`: brand colours, fonts and sizes
- `inc/`: theme setup, blocks, shop and filters
- `patterns/`: starting versions of the landing sections. Changing these does not change the Home page that already exists.
- `woocommerce/content-product.php`: one store tile. Compare it with WooCommerce's copy when WooCommerce reports it as outdated.
- `assets/js/landing.js`: wind tunnel and scroll effects. A 3D helmet can later replace the image in `.hjc-hero__stage`.

Archivo and Barlow use the SIL Open Font License. GSAP uses its own standard licence (gsap.com/standard-license).
