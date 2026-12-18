<?php
/**
 * Order pickup: the menu with Add to order, cart drawer, then checkout with a pickup slot.
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Order pickup', 'ember-oak' ), __( 'Pick your dishes, choose spice and add-ons, then a 15-minute pickup slot. Pay when you collect.', 'ember-oak' ), 'kitchen-1' );
$eo_courses = function_exists( 'eo_get_courses' ) ? eo_get_courses() : array();
$eo_total   = function_exists( 'eo_get_dishes' ) ? count( eo_get_dishes() ) : 0;
$eo_next    = '';
if ( function_exists( 'eo_pickup_slots' ) ) {
	$eo_slots = eo_pickup_slots()->available( eo_now(), eo_pickup_counts() );
	foreach ( $eo_slots as $eo_s ) {
		if ( $eo_s['available'] ) {
			$eo_next = eo_slot_label( $eo_s['value'] );
			break;
		}
	}
}
?>
<div class="container section menu-page" data-menu>
	<?php do_action( 'eo_notices' ); ?>
	<ul class="order-facts">
		<li><strong><?php esc_html_e( 'Pickup only', 'ember-oak' ); ?></strong> <?php esc_html_e( '14 Cinder Row', 'ember-oak' ); ?></li>
		<li><strong><?php esc_html_e( 'Next slot', 'ember-oak' ); ?></strong> <?php echo esc_html( $eo_next ? $eo_next : __( 'none in the next days', 'ember-oak' ) ); ?></li>
		<li><strong><?php esc_html_e( 'Pay at pickup', 'ember-oak' ); ?></strong> <?php esc_html_e( 'Demo only, no payment taken', 'ember-oak' ); ?></li>
	</ul>
	<?php get_template_part( 'template-parts/menu-filters', null, array( 'courses' => $eo_courses, 'total' => $eo_total ) ); ?>
	<?php get_template_part( 'template-parts/menu-sections', null, array( 'courses' => $eo_courses ) ); ?>
</div>
<div class="order-bar" data-order-bar>
	<button class="btn btn--ember btn--block" type="button" aria-controls="cart-drawer" aria-expanded="false" data-cart-toggle>
		<?php esc_html_e( 'View order', 'ember-oak' ); ?> (<span data-cart-count-mirror><?php echo function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0; ?></span>)
	</button>
</div>
<?php
get_template_part( 'template-parts/dish-modal' );
get_footer();
