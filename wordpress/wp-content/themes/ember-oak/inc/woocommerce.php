<?php
/**
 * Theme-side WooCommerce presentation: styles, cart drawer, fragments, page routing.
 * Business rules (pickup slots, modifiers, gateway, gift cards) live in eo-core.
 *
 * @package EmberOak
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'eo_spice_options' ) ) {
	/**
	 * Spice choices (fallback when eo-core is inactive).
	 *
	 * @return array<string,string>
	 */
	function eo_spice_options() {
		return array(
			'mild'   => __( 'Mild', 'ember-oak' ),
			'medium' => __( 'Medium', 'ember-oak' ),
			'hot'    => __( 'Hot', 'ember-oak' ),
		);
	}
}

if ( ! class_exists( 'WooCommerce' ) ) {
	/**
	 * Without WooCommerce the drawer has nothing to show.
	 */
	function eo_cart_drawer_content() {}
	return;
}

// Theme CSS styles WooCommerce; drop the plugin stylesheets.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'wc-blocks-style', 'wc-blocks-vendors-style', 'woocommerce-inline' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
		// Our own drawer handles fragments without jQuery; keep WooCommerce JS only where it is needed.
		if ( ! is_checkout() && ! is_cart() && ! is_account_page() ) {
			foreach ( array( 'wc-cart-fragments', 'wc-add-to-cart', 'woocommerce', 'sourcebuster-js', 'wc-order-attribution', 'jquery-blockui', 'js-cookie' ) as $handle ) {
				wp_dequeue_script( $handle );
			}
		}
	},
	99
);

// Order attribution scripts are not needed for a demo.
add_filter( 'wc_order_attribution_allow_tracking', '__return_false' );

/**
 * Cart drawer inner HTML. Also returned as a fragment after every cart change.
 */
function eo_cart_drawer_content() {
	$cart = WC()->cart;
	echo '<div class="cart-drawer__content" data-cart-content>';
	if ( ! $cart || $cart->is_empty() ) {
		echo '<div class="cart-empty"><p>' . esc_html__( 'Your order is empty. Pick something from the fire.', 'ember-oak' ) . '</p>';
		echo '<a class="btn btn--ghost" href="' . esc_url( home_url( '/menu/' ) ) . '">' . esc_html__( 'Browse the menu', 'ember-oak' ) . '</a></div>';
		echo '</div>';
		return;
	}
	echo '<ul class="cart-lines">';
	foreach ( $cart->get_cart() as $key => $item ) {
		$product = $item['data'];
		if ( ! $product ) {
			continue;
		}
		$name  = $product->get_name();
		$dish  = function_exists( 'eo_dish_for_product' ) ? eo_dish_for_product( $item['product_id'] ) : null;
		$image = $dish ? $dish['image'] : ( function_exists( 'eo_is_gift_card' ) && eo_is_gift_card( $product ) ? 'giftcard' : '' );
		$meta  = wc_get_formatted_cart_item_data( $item, true );
		?>
		<li class="cart-line" data-cart-key="<?php echo esc_attr( $key ); ?>">
			<div class="cart-line__img"><?php echo $image ? eo_img( $image, array( 'sizes' => '64px', 'alt' => '' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<div class="cart-line__body">
				<p class="cart-line__name"><?php echo esc_html( $name ); ?></p>
				<?php if ( $meta ) : ?>
					<p class="cart-line__meta"><?php echo nl2br( esc_html( trim( $meta ) ) ); ?></p>
				<?php endif; ?>
				<div class="cart-line__controls">
					<button type="button" class="qty-btn" data-cart-qty="<?php echo (int) $item['quantity'] - 1; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s product */ __( 'Decrease quantity of %s', 'ember-oak' ), $name ) ); ?>">−</button>
					<span class="cart-line__qty" aria-label="<?php esc_attr_e( 'Quantity', 'ember-oak' ); ?>"><?php echo (int) $item['quantity']; ?></span>
					<button type="button" class="qty-btn" data-cart-qty="<?php echo (int) $item['quantity'] + 1; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s product */ __( 'Increase quantity of %s', 'ember-oak' ), $name ) ); ?>">+</button>
					<button type="button" class="link-btn" data-cart-qty="0"><?php esc_html_e( 'Remove', 'ember-oak' ); ?><span class="screen-reader-text"> <?php echo esc_html( $name ); ?></span></button>
				</div>
			</div>
			<p class="cart-line__total"><?php echo wp_kses_post( $cart->get_product_subtotal( $product, $item['quantity'] ) ); ?></p>
		</li>
		<?php
	}
	echo '</ul>';
	?>
	<div class="cart-summary">
		<div class="cart-summary__row"><span><?php esc_html_e( 'Subtotal', 'ember-oak' ); ?></span><strong><?php echo wp_kses_post( $cart->get_cart_subtotal() ); ?></strong></div>
		<p class="cart-summary__note"><?php esc_html_e( 'Pay at pickup. Demo only, no payment taken.', 'ember-oak' ); ?></p>
		<a class="btn btn--ember btn--block" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Choose pickup time', 'ember-oak' ); ?></a>
	</div>
	<?php
	echo '</div>';
}

// Fragments for our drawer and the header count (consumed by src/js/cart.js, no jQuery).
add_filter(
	'woocommerce_add_to_cart_fragments',
	function ( $fragments ) {
		ob_start();
		eo_cart_drawer_content();
		$fragments['[data-cart-content]'] = ob_get_clean();
		$fragments['[data-cart-count]']   = '<span class="cart-count" data-cart-count>' . (int) WC()->cart->get_cart_contents_count() . '</span>';
		// A guest's nonce user changes once the WooCommerce session starts; hand the script a fresh one.
		$fragments['eo:nonce'] = wp_create_nonce( 'eo-cart' );
		return $fragments;
	}
);

/**
 * Quantity change / remove from the drawer: ?wc-ajax=eo_cart_update.
 */
function eo_ajax_cart_update() {
	check_ajax_referer( 'eo-cart', 'nonce' );
	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$qty = isset( $_POST['quantity'] ) ? max( 0, min( 20, absint( $_POST['quantity'] ) ) ) : 0;
	if ( $key && WC()->cart->get_cart_item( $key ) ) {
		if ( 0 === $qty ) {
			WC()->cart->remove_cart_item( $key );
		} else {
			WC()->cart->set_quantity( $key, $qty, true );
		}
	}
	WC_AJAX::get_refreshed_fragments();
}
add_action( 'wc_ajax_eo_cart_update', 'eo_ajax_cart_update' );

// Products mirror dishes: send product and shop URLs to the menu so there is one source of truth.
add_action(
	'template_redirect',
	function () {
		if ( is_shop() ) {
			wp_safe_redirect( home_url( '/order/' ), 301 );
			exit;
		}
		if ( is_product() && function_exists( 'eo_dish_for_product' ) ) {
			$dish = eo_dish_for_product( get_queried_object_id() );
			if ( $dish ) {
				wp_safe_redirect( $dish['url'], 301 );
				exit;
			}
			if ( function_exists( 'eo_is_gift_card' ) && eo_is_gift_card( wc_get_product( get_queried_object_id() ) ) ) {
				wp_safe_redirect( home_url( '/gift-cards/' ), 301 );
				exit;
			}
		}
	}
);

// After a no-JS add to cart, stay on the page and show the notice.
add_filter( 'woocommerce_add_to_cart_redirect', fn( $url ) => $url ? $url : wp_get_referer() );

// Theme wrappers for any remaining WooCommerce templates (cart, account).
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

// Notices: print them in a polite live region so screen readers hear them.
add_action(
	'eo_notices',
	function () {
		if ( function_exists( 'wc_print_notices' ) && wc_notice_count() ) {
			echo '<div class="notices container" role="status">';
			wc_print_notices();
			echo '</div>';
		}
	}
);
