<?php
/**
 * One-page pickup checkout: details, pickup time and notes, order summary with Pay at pickup.
 *
 * @package EmberOak
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_checkout_form', $checkout );
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout eo-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Checkout', 'ember-oak' ); ?>">
	<div class="eo-checkout__grid">
		<div class="eo-checkout__main">
			<section class="checkout-step" aria-labelledby="co-details">
				<h2 class="checkout-step__title" id="co-details"><span aria-hidden="true">1</span> <?php esc_html_e( 'Your details', 'ember-oak' ); ?></h2>
				<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
				<div id="customer_details">
					<?php do_action( 'woocommerce_checkout_billing' ); ?>
				</div>
			</section>
			<section class="checkout-step" aria-labelledby="co-pickup">
				<h2 class="checkout-step__title" id="co-pickup"><span aria-hidden="true">2</span> <?php esc_html_e( 'Pickup time and notes', 'ember-oak' ); ?></h2>
				<?php do_action( 'woocommerce_checkout_shipping' ); ?>
				<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
			</section>
		</div>
		<aside class="eo-checkout__summary" aria-labelledby="order_review_heading">
			<h2 class="checkout-step__title" id="order_review_heading"><span aria-hidden="true">3</span> <?php esc_html_e( 'Your order', 'ember-oak' ); ?></h2>
			<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
			<div id="order_review" class="woocommerce-checkout-review-order">
				<?php do_action( 'woocommerce_checkout_order_review' ); ?>
			</div>
			<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
			<p class="demo-notice"><span class="demo-notice__tag"><?php esc_html_e( 'Demo restaurant, fictional brand.', 'ember-oak' ); ?></span> <?php esc_html_e( 'No card details are collected. Nothing is charged.', 'ember-oak' ); ?></p>
		</aside>
	</div>
</form>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
