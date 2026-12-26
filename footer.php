<?php defined( 'ABSPATH' ) || exit; ?>
<footer class="hjc-footer">
	<div class="hjc-wrap hjc-footer__row">
		<?php hjc_logo(); ?>
		<?php
		wp_nav_menu(
			array(
				'theme_location'       => 'footer',
				'container'            => 'nav',
				'container_class'      => 'hjc-nav',
				'container_aria_label' => __( 'Footer', 'hjc-helmets' ),
				'depth'                => 1,
				'fallback_cb'          => false,
			)
		);
		?>
		<p><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
