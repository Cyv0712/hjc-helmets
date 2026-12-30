# HJC Helmets theme

A WordPress and WooCommerce theme for a concept helmet store. This is a portfolio project. It is not affiliated with HJC Helmets, and no orders are taken. The HJC name, logo and helmet pictures belong to HJC.

![Home page: a rider at speed with lines of air bending around them, and a slider that raises the wind speed](docs/home.webp)

| Store, with filters that stay in view | Helmet page |
| --- | --- |
| ![Store page: size and colour filters on the left, helmets on the right, and sizes to add to the cart on one of them](docs/store.webp) | ![Helmet page: a large photo, size buttons and Add to cart](docs/helmet.webp) |

| Home on a phone | Store on a phone | Helmet on a phone |
| --- | --- | --- |
| ![Home page on a phone](docs/phone-home.webp) | ![Store page on a phone, two helmets to a row](docs/phone-store.webp) | ![Helmet page on a phone](docs/phone-helmet.webp) |

Searching "blue modular" shows each helmet in blue:

![Search results: nine flip-up helmets, each shown in blue](docs/search-blue-modular.webp)

Rider photo: [Fabio Quartararo, MotoGP Austria 2026](https://commons.wikimedia.org/wiki/File:MotoGP_2026_Austria_Nr._20_Quartararo_%282%29.jpg) by Lukas Raich, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/), cropped and darkened at the edges.

This repository holds the theme only. The helmets, pages, photos and settings live in the site's database and uploads folder, so the theme on its own shows an empty store.

- Custom theme in PHP, CSS and plain JavaScript, with no page builder
- Store page with filters that stay in view and more helmets loading as you scroll. Without JavaScript it falls back to page numbers
- Search that understands types, models, colours and sizes, and forgives small typing mistakes

It needs WordPress with WooCommerce, and goes in `wp-content/themes/hjc-helmets`.

## Changing the site

| To change | Where in WP Admin |
| --- | --- |
| Landing page words, pictures and sections | Pages > Home |
| Rider photo at the top of Home, and its credit in the footer | Pages > Home, click the photo. The caption under it is the credit, so change it whenever you change the photo. The air only bends around the photo that is there now; with any other photo it blows straight |
| Helmets, prices, photos | Products |
| Helmets in "Out of the tunnel" | Products, click the star |
| Helmets in "Pick your paint" | Pages > Home, click the helmets, then the block settings on the right. Each entry is the last part of the helmet's web address and a light colour, like `c71-squeeze #0f86ad` |
| Colour swatches and tile backgrounds | Products > Attributes > Colour > Configure terms |
| Helmet details, specs and size charts | Products > Attributes > Model > Configure terms. One sheet per model fills every helmet of that model. Carbon and US versions ("RPHA 12N") have their own weight and safety boxes; an empty box shows nothing |
| More photos of a helmet | Products, open the helmet, "Product gallery". Click a photo there and pick its "Helmet colour", so it shows when that colour is chosen |
| Order of the helmets in the store | Products > Sorting tab, or "Menu order" on each product. The first two pages mix race helmets with cheaper ones, and the rest go model by model |
| "For city streets..." line under each helmet in the store | Products > Attributes > Model > Configure terms, the "Best for" box. The shell comes from the specs in the same place |
| Your name, portfolio link and email | Appearance > Customize > Your name and links. They show in the footer and on the last page of the demo checkout. Empty boxes show nothing |
| Site name, and the sentence beside it in browser tabs | Settings > General |
| Sample reviews | Products > Reviews. Tick the ones to remove. `catalogue/sample-reviews.php`, outside the site folder, adds or removes all of them at once |
| Delivery, returns, warranty and contact | Pages > Help. The short delivery and returns lines beside Add to cart are in `inc/model-details.php`. Free delivery is set in WooCommerce > Settings > Shipping |
| Menus | Appearance > Menus |
| Logo and browser tab icon | Appearance > Customize > Site Identity (the HJC logo shows until you pick one) |
| Picture that shows when someone shares the site's link | `assets/img/share.jpg`, 1200 by 630. Helmet pages use the helmet's own photo |

## Files
- `theme.json`: brand colours, fonts and sizes
- `inc/`: theme setup, blocks, shop and filters
- `inc/search.php`: what the search box understands, such as "modular", "flip up", "bluetooth", "blue xl" or "rpha 12". It forgives small typing mistakes and says so on the page. Add other names for things at the top, in `hjc_search_same()`
- `inc/shop-filters.php`: the top of the store, the bar that stays in view and the filters on the left. `hjc_colour_families()` decides which colours share a choice, such as Red with Black/Red
- `inc/shop.php`: how many helmets load at a time (`loop_shop_per_page`, 24 now). More load as someone scrolls. Without JavaScript the store shows page numbers instead
- `patterns/`: starting versions of the landing sections. Changing these does not change the Home page that already exists.
- `woocommerce/content-product.php`: one store tile, also used for "More helmets" on helmet pages. Sizes for adding to the cart slide up when a mouse points at the photo. Phones and tablets open the helmet's page instead. Compare it with WooCommerce's copy when WooCommerce reports it as outdated.
- `assets/js/shop.js`: loading more helmets, the filter panel, adding to the cart and the helmet page
- `docs/`: the screenshots on this page. The site doesn't use them
- `assets/js/landing.js`: wind over the rider, the helmet picker and scroll effects

Archivo and Barlow use the SIL Open Font License. GSAP uses its own standard licence (gsap.com/standard-license).

The rider photos on Home and at the top of the store (`assets/img/rider-binder-wide.webp` and `rider-quartararo-wide.webp`, set in `inc/shop-filters.php`) are by Lukas Raich, from Wikimedia Commons, under CC BY-SA 4.0. Keep the credits. Each store photo also has a `-1280` and a `-1800` copy, which are that many pixels wide. If you swap a photo, make new copies too, or phones will keep showing the old one.

The extra helmet photos (file names ending in `-view-2`, `-view-3` and so on) are HJC's studio pictures, taken from the Chromeburner shop's helmet pages, with the white background removed. 105 more came from the product pages of HJC's own US shop (hjchelmets.us) in December 2026. Those are small files made larger, so they are a little softer. RPHA 91 Combust, RPHA 71 Carbon Cano and RPHA 12N Knuckles Sega still have one photo per colour.

## Before going live
This is a portfolio piece, not a shop.
- [ ] Settings > Reading: "Discourage search engines from indexing this site" is ticked. It is ticked now, but check it again on the live site. WP Admin shows a warning if it isn't.
- [ ] The photo credits and the "Concept project" line still show in the footer.
- [ ] The Checkout page still says the demo stops there. `inc/showcase.php` does this and adds the footer line.
- [ ] Every made-up review still says "Sample", and helmets still say "sample reviews" beside the stars.
- [ ] Your name and a link are filled in, so visitors know whose work this is.
- [ ] The Help page and helmet pages still say the delivery and returns terms are samples.

Helmet specs came from retailers' listings and reviews in December 2026. The pages used are listed under "Where this came from" on each model.
