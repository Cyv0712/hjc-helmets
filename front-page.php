<?php
/**
 * Landing page. Everything on it is blocks, edited in WP Admin under Pages > Home.
 */
defined( 'ABSPATH' ) || exit;

// No page chosen as the homepage (Settings > Reading): list the posts instead.
if ( is_home() ) {
	require get_theme_file_path( 'index.php' );
	return;
}

get_header();
?>
<main id="main" class="hjc-landing">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</main>
<?php
get_footer();
