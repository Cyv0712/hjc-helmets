<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="hjc-page hjc-wrap">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class(); ?>>
			<h1 class="hjc-title"><?php the_title(); ?></h1>
			<p><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
			<?php the_post_thumbnail( 'large' ); ?>
			<div class="hjc-content is-layout-constrained"><?php the_content(); ?></div>
		</article>
		<?php
	endwhile;
	?>
</main>
<?php
get_footer();
