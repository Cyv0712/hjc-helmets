<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="hjc-lost">
	<div class="hjc-wrap">
		<h1><?php esc_html_e( 'Blown off course', 'hjc-helmets' ); ?></h1>
		<p><?php esc_html_e( 'This page does not exist, or it has moved.', 'hjc-helmets' ); ?></p>
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<p><a class="hjc-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'See every helmet', 'hjc-helmets' ); ?></a></p>
		<?php endif; ?>
		<?php get_search_form(); ?>
	</div>
</main>
<?php
get_footer();
