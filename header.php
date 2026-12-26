<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<script>document.documentElement.classList.add('js')</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="hjc-skip" href="#main"><?php esc_html_e( 'Skip to content', 'hjc-helmets' ); ?></a>

<header class="hjc-header">
	<div class="hjc-wrap hjc-header__row">
		<?php hjc_logo(); ?>
		<?php
		wp_nav_menu(
			array(
				'theme_location'       => 'primary',
				'container'            => 'nav',
				'container_class'      => 'hjc-nav',
				'container_aria_label' => __( 'Main', 'hjc-helmets' ),
				'depth'                => 1,
				'fallback_cb'          => false,
			)
		);
		?>
		<div class="hjc-tools">
			<details class="hjc-search">
				<summary><svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true"><path d="M9.5 3a6.5 6.5 0 1 1 0 13 6.5 6.5 0 0 1 0-13Zm4.8 11.3L19 19" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg><span class="screen-reader-text"><?php esc_html_e( 'Search', 'hjc-helmets' ); ?></span></summary>
				<div class="hjc-search__panel"><?php get_search_form(); ?></div>
			</details>
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<a class="hjc-tools__account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true"><path d="M11 3a4 4 0 1 1 0 8 4 4 0 0 1 0-8ZM3.5 19c.6-3.2 3.6-5 7.5-5s6.9 1.8 7.5 5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg><span class="screen-reader-text"><?php esc_html_e( 'My account', 'hjc-helmets' ); ?></span></a>
				<?php hjc_cart_link(); ?>
			<?php endif; ?>
		</div>
	</div>
</header>
