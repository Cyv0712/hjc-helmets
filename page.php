<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="hjc-page hjc-wrap">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<h1 class="hjc-title"><?php the_title(); ?></h1>
		<div class="hjc-content is-layout-constrained"><?php the_content(); ?></div>
		<?php
	endwhile;
	?>
</main>
<?php
get_footer();
