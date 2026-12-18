<?php
/**
 * Simple order status page: order number + email (or the private link from the confirmation).
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Order status', 'ember-oak' ), __( 'Check on a pickup order with its number and the email you used.', 'ember-oak' ) );
$eo_order = function_exists( 'eo_lookup_order' ) ? eo_lookup_order() : null;
?>
<div class="container section">
	<div class="narrow">
		<?php if ( $eo_order instanceof WC_Order ) : ?>
			<?php $eo_slot = $eo_order->get_meta( '_eo_pickup_slot' ); ?>
			<div class="status-card" data-order-status>
				<p class="eyebrow"><?php echo esc_html( sprintf( /* translators: %s order number */ __( 'Order #%s', 'ember-oak' ), $eo_order->get_order_number() ) ); ?></p>
				<p class="status-card__status"><?php echo esc_html( eo_order_status_label( $eo_order ) ); ?></p>
				<dl class="res-details">
					<?php if ( $eo_slot ) : ?>
						<div><dt><?php esc_html_e( 'Pickup', 'ember-oak' ); ?></dt><dd><?php echo esc_html( eo_slot_label( $eo_slot ) ); ?></dd></div>
					<?php endif; ?>
					<div><dt><?php esc_html_e( 'Items', 'ember-oak' ); ?></dt><dd><?php echo esc_html( implode( ', ', array_map( fn( $i ) => $i->get_quantity() . ' × ' . $i->get_name(), $eo_order->get_items() ) ) ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Total', 'ember-oak' ); ?></dt><dd><?php echo wp_kses_post( $eo_order->get_formatted_order_total() ); ?> · <?php esc_html_e( 'Pay at pickup (demo only, no payment taken)', 'ember-oak' ); ?></dd></div>
				</dl>
			</div>
		<?php elseif ( false === $eo_order ) : ?>
			<p class="notice notice--error" role="alert"><?php esc_html_e( 'We could not find an order with those details.', 'ember-oak' ); ?></p>
		<?php endif; ?>
		<form class="status-form" method="get" action="<?php echo esc_url( home_url( '/order-status/' ) ); ?>">
			<div class="form-grid">
				<div class="field"><label class="field__label" for="os-order"><?php esc_html_e( 'Order number', 'ember-oak' ); ?></label><input class="input" id="os-order" name="order" inputmode="numeric" required></div>
				<div class="field"><label class="field__label" for="os-email"><?php esc_html_e( 'Email', 'ember-oak' ); ?></label><input class="input" id="os-email" name="email" type="email" required autocomplete="email"></div>
			</div>
			<button class="btn btn--ember" type="submit"><?php esc_html_e( 'Check status', 'ember-oak' ); ?></button>
		</form>
	</div>
</div>
<?php
get_footer();
