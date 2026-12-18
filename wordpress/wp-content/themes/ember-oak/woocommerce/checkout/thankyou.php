<?php
/**
 * Order confirmation.
 *
 * @package EmberOak
 * @version 8.1.0
 *
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="woocommerce-order eo-thankyou">
	<?php if ( ! $order ) : ?>
		<p class="notice notice--error"><?php esc_html_e( 'We could not find that order.', 'ember-oak' ); ?></p>
	<?php elseif ( $order->has_status( 'failed' ) ) : ?>
		<p class="notice notice--error"><?php esc_html_e( 'The order could not be placed. Please try again.', 'ember-oak' ); ?></p>
	<?php else : ?>
		<?php $eo_slot = $order->get_meta( '_eo_pickup_slot' ); ?>
		<div class="confirm-card" tabindex="-1" data-order-confirmation>
			<p class="eyebrow"><?php echo esc_html( sprintf( /* translators: %s order number */ __( 'Order #%s', 'ember-oak' ), $order->get_order_number() ) ); ?></p>
			<h2 class="confirm-card__title"><?php esc_html_e( 'Thank you. Your order is in.', 'ember-oak' ); ?></h2>
			<?php if ( $eo_slot ) : ?>
				<p class="confirm-card__slot"><?php esc_html_e( 'Pickup', 'ember-oak' ); ?>: <strong data-pickup-slot-confirmed><?php echo esc_html( eo_slot_label( $eo_slot ) ); ?></strong></p>
				<p><?php esc_html_e( '14 Cinder Row, Harrow Bay. Give your name at the counter.', 'ember-oak' ); ?></p>
			<?php endif; ?>
			<ul class="confirm-lines">
				<?php foreach ( $order->get_items() as $eo_item ) : ?>
					<li>
						<span><?php echo esc_html( $eo_item->get_quantity() . ' × ' . $eo_item->get_name() ); ?></span>
						<span><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $eo_item ) ); ?></span>
						<?php wc_display_item_meta( $eo_item, array( 'before' => '<ul class="confirm-meta"><li>', 'separator' => '</li><li>', 'after' => '</li></ul>' ) ); ?>
						<?php if ( $eo_item->get_meta( '_eo_gc_code' ) && function_exists( 'eo_gift_card_print_url' ) ) : ?>
							<a class="btn btn--small btn--ghost" href="<?php echo esc_url( eo_gift_card_print_url( $order, $eo_item ) ); ?>"><?php esc_html_e( 'Print gift card', 'ember-oak' ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="confirm-card__total"><?php esc_html_e( 'Total', 'ember-oak' ); ?>: <strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong></p>
			<p class="demo-notice"><span class="demo-notice__tag"><?php esc_html_e( 'Pay at pickup.', 'ember-oak' ); ?></span> <?php esc_html_e( 'Demo only, no payment taken, no email sent.', 'ember-oak' ); ?></p>
			<div class="button-row">
				<?php if ( function_exists( 'eo_order_status_url' ) ) : ?>
					<a class="btn btn--ember" href="<?php echo esc_url( eo_order_status_url( $order ) ); ?>"><?php esc_html_e( 'Track order status', 'ember-oak' ); ?></a>
				<?php endif; ?>
				<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>"><?php esc_html_e( 'Back to the menu', 'ember-oak' ); ?></a>
			</div>
		</div>
	<?php endif; ?>
</div>
