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
		$hjc_types = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) ) : array();
		if ( $hjc_types && ! is_wp_error( $hjc_types ) ) :
			?>
			<nav class="hjc-nav" aria-labelledby="hjc-footer-types">
				<h2 id="hjc-footer-types"><?php esc_html_e( 'Helmet styles', 'hjc-helmets' ); ?></h2>
				<ul>
					<?php foreach ( $hjc_types as $hjc_type ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $hjc_type ) ); ?>"><?php echo esc_html( $hjc_type->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<nav class="hjc-nav" aria-labelledby="hjc-footer-order">
				<h2 id="hjc-footer-order"><?php esc_html_e( 'Your order', 'hjc-helmets' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'hjc-helmets' ); ?></a></li>
					<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account', 'hjc-helmets' ); ?></a></li>
				</ul>
			</nav>
			<?php
		endif;
		$hjc_help = get_page_by_path( 'help' );
		if ( $hjc_help && 'publish' === $hjc_help->post_status ) :
			$hjc_topics = array(
				'size-guide' => __( 'Size guide', 'hjc-helmets' ),
				'delivery'   => __( 'Delivery', 'hjc-helmets' ),
				'returns'    => __( 'Returns', 'hjc-helmets' ),
				'warranty'   => __( 'Warranty and care', 'hjc-helmets' ),
				'contact'    => __( 'Contact', 'hjc-helmets' ),
			);
			?>
			<nav class="hjc-nav" aria-labelledby="hjc-footer-help">
				<h2 id="hjc-footer-help"><?php esc_html_e( 'Help', 'hjc-helmets' ); ?></h2>
				<ul>
					<?php foreach ( $hjc_topics as $hjc_id => $hjc_topic ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $hjc_help ) . '#' . $hjc_id ); ?>"><?php echo esc_html( $hjc_topic ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
		<?php if ( hjc_maker_line() ) : ?>
			<p class="hjc-footer__maker"><?php echo hjc_maker_line(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<?php endif; ?>
		<?php if ( function_exists( 'hjc_showcase_note' ) ) : ?>
			<p><?php echo esc_html( hjc_showcase_note() ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $GLOBALS['hjc_photo_credit'] ) ) : ?>
			<p class="hjc-footer__credit"><?php echo wp_kses_post( $GLOBALS['hjc_photo_credit'] ); ?></p>
		<?php endif; ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
