<?php
/**
 * Reservation confirmation and manage page (token link).
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Your reservation', 'ember-oak' ) );
?>
<div class="container section">
	<div class="narrow">
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
		<?php eo_demo_notice( __( 'No real booking was made.', 'ember-oak' ) ); ?>
	</div>
</div>
<?php
get_footer();
