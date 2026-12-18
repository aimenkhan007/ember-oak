<?php
/**
 * Checkout page wrapper (WooCommerce shortcode inside a wide container).
 *
 * @package EmberOak
 */

get_header();
eo_page_header( is_wc_endpoint_url( 'order-received' ) ? __( 'Order placed', 'ember-oak' ) : __( 'Checkout', 'ember-oak' ), is_wc_endpoint_url( 'order-received' ) ? '' : __( 'Your details, a pickup time, done. Pay when you collect.', 'ember-oak' ) );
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
