<?php
/**
 * Default page template.
 *
 * @package EmberOak
 */

get_header();
while ( have_posts() ) :
	the_post();
	eo_page_header( get_the_title(), has_excerpt() ? get_the_excerpt() : '' );
	?>
	<div class="container section">
		<div class="prose entry-content">
			<?php the_content(); ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
