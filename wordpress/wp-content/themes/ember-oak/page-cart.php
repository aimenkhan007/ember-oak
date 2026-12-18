<?php
/**
 * Cart page wrapper (WooCommerce shortcode inside a wide container).
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Your order', 'ember-oak' ) );
?>
<div class="container section woo-page">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</div>
<?php
get_footer();
