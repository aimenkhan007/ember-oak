<?php
/**
 * Single dish page (works without JavaScript; the menu modal shows the same content).
 *
 * @package EmberOak
 */

get_header();
while ( have_posts() ) :
	the_post();
	$eo_dish = function_exists( 'eo_get_dish' ) ? eo_get_dish( get_the_ID() ) : null;
	if ( ! $eo_dish ) {
		continue;
	}
	?>
	<div class="container section dish-single">
		<?php eo_breadcrumbs(); ?>
		<div class="dish-single__grid">
			<div class="dish-single__media">
				<?php echo eo_img( $eo_dish['image'], array( 'sizes' => '(min-width: 900px) 50vw, 100vw', 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => $eo_dish['name'] . ', plated' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="dish-single__body">
				<?php get_template_part( 'template-parts/dish-detail', null, array( 'dish' => $eo_dish, 'heading' => 'h1' ) ); ?>
			</div>
		</div>
	</div>
	<?php
endwhile;
get_footer();
