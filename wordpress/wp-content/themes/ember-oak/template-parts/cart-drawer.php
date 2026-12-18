<?php
/**
 * Cart drawer (contents refreshed through WooCommerce cart fragments).
 *
 * @package EmberOak
 */

if ( ! function_exists( 'WC' ) ) {
	return;
}
?>
<dialog class="drawer drawer--cart" id="cart-drawer" aria-labelledby="cart-drawer-title" data-drawer>
	<div class="drawer__head">
		<h2 class="drawer__title" id="cart-drawer-title"><?php esc_html_e( 'Your pickup order', 'ember-oak' ); ?></h2>
		<button class="drawer__close" type="button" data-drawer-close><span aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e( 'Close order', 'ember-oak' ); ?></span></button>
	</div>
	<?php eo_cart_drawer_content(); ?>
</dialog>
