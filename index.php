<?php
/** Lists posts and search results that are not helmets. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="hjc-page hjc-wrap">
	<h1 class="hjc-title">
		<?php
		if ( is_search() ) {
			/* translators: %s: search words */
			echo esc_html( sprintf( __( 'Results for “%s”', 'hjc-helmets' ), get_search_query( false ) ) );
		} elseif ( is_archive() ) {
			echo wp_kses_post( get_the_archive_title() );
		} else {
			echo esc_html( single_post_title( '', false ) ?: __( 'News', 'hjc-helmets' ) );
		}
		?>
	</h1>
	<?php if ( have_posts() ) : ?>
		<ul class="hjc-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<li><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing matched. Try another word.', 'hjc-helmets' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</main>
<?php
get_footer();
