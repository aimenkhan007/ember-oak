<?php
/**
 * Demo gift cards: preset amounts, recipient and message; a demo code with NO value is generated
 * when the order is confirmed, and shown on a printable page.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preset amounts.
 *
 * @return int[]
 */
function eo_gift_card_amounts() {
	return array( 25, 50, 75, 100, 150 );
}

/**
 * Is this product the gift card?
 *
 * @param WC_Product|false|null $product Product.
 */
function eo_is_gift_card( $product ) {
	return $product instanceof WC_Product && 'yes' === $product->get_meta( '_eo_gift_card' );
}

/**
 * The gift card product ID (creates it when missing).
 */
function eo_ensure_gift_card_product() {
	$ids = wc_get_products(
		array(
			'limit'      => 1,
			'return'     => 'ids',
			'status'     => array( 'publish', 'draft', 'private' ),
			'meta_key'   => '_eo_gift_card', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$product = $ids ? wc_get_product( $ids[0] ) : new WC_Product_Simple();
	$product->set_name( 'Ember & Oak Gift Card (demo)' );
	$product->set_slug( 'gift-card' );
	$product->set_status( 'publish' );
	$product->set_regular_price( '25' );
	$product->set_virtual( true );
	$product->set_catalog_visibility( 'hidden' );
	$product->set_short_description( 'Demo gift card. The generated code has no value.' );
	$product->set_sku( 'EO-GIFT' );
	$product->update_meta_data( '_eo_gift_card', 'yes' );
	return $product->save();
}

/**
 * Gift card product ID or 0.
 */
function eo_gift_card_product_id() {
	$ids = wc_get_products(
		array(
			'limit'      => 1,
			'return'     => 'ids',
			'meta_key'   => '_eo_gift_card', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Gift card fields from the request.
 *
 * @return array{amount:int,recipient:string,from:string,message:string}|WP_Error
 */
function eo_gift_card_from_request() {
	// phpcs:disable WordPress.Security.NonceVerification -- add-to-cart form; values validated here.
	$amount    = isset( $_POST['eo_gc_amount'] ) ? absint( $_POST['eo_gc_amount'] ) : 0;
	$recipient = isset( $_POST['eo_gc_recipient'] ) ? sanitize_text_field( wp_unslash( $_POST['eo_gc_recipient'] ) ) : '';
	$from      = isset( $_POST['eo_gc_from'] ) ? sanitize_text_field( wp_unslash( $_POST['eo_gc_from'] ) ) : '';
	$message   = isset( $_POST['eo_gc_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['eo_gc_message'] ) ) : '';
	// phpcs:enable
	if ( ! in_array( $amount, eo_gift_card_amounts(), true ) ) {
		return new WP_Error( 'eo_gc_amount', __( 'Please choose a gift card amount.', 'eo-core' ) );
	}
	if ( '' === $recipient || mb_strlen( $recipient ) > 60 ) {
		return new WP_Error( 'eo_gc_recipient', __( 'Please enter the recipient’s name (up to 60 characters).', 'eo-core' ) );
	}
	if ( mb_strlen( $message ) > 200 || mb_strlen( $from ) > 60 ) {
		return new WP_Error( 'eo_gc_message', __( 'Please keep the message under 200 characters.', 'eo-core' ) );
	}
	return compact( 'amount', 'recipient', 'from', 'message' );
}

add_filter(
	'woocommerce_add_to_cart_validation',
	function ( $passed, $product_id ) {
		if ( ! eo_is_gift_card( wc_get_product( $product_id ) ) ) {
			return $passed;
		}
		$gc = eo_gift_card_from_request();
		if ( is_wp_error( $gc ) ) {
			wc_add_notice( $gc->get_error_message(), 'error' );
			return false;
		}
		return $passed;
	},
	10,
	2
);

add_filter(
	'woocommerce_add_cart_item_data',
	function ( $data, $product_id ) {
		if ( eo_is_gift_card( wc_get_product( $product_id ) ) ) {
			$gc = eo_gift_card_from_request();
			if ( ! is_wp_error( $gc ) ) {
				$data['eo_gc']     = $gc;
				$data['unique_id'] = wp_generate_uuid4(); // Every card is its own line.
			}
		}
		return $data;
	},
	10,
	2
);

add_action(
	'woocommerce_before_calculate_totals',
	function ( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item['eo_gc']['amount'] ) ) {
				$item['data']->set_price( (float) $item['eo_gc']['amount'] );
			}
		}
	},
	25
);

add_filter(
	'woocommerce_get_item_data',
	function ( $display, $item ) {
		if ( ! empty( $item['eo_gc'] ) ) {
			$display[] = array(
				'key'   => __( 'For', 'eo-core' ),
				'value' => $item['eo_gc']['recipient'],
			);
			if ( $item['eo_gc']['message'] ) {
				$display[] = array(
					'key'   => __( 'Message', 'eo-core' ),
					'value' => $item['eo_gc']['message'],
				);
			}
		}
		return $display;
	},
	10,
	2
);

add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $line, $cart_key, $values ) {
		if ( empty( $values['eo_gc'] ) ) {
			return;
		}
		$line->add_meta_data( __( 'Recipient', 'eo-core' ), $values['eo_gc']['recipient'] );
		if ( $values['eo_gc']['from'] ) {
			$line->add_meta_data( __( 'From', 'eo-core' ), $values['eo_gc']['from'] );
		}
		if ( $values['eo_gc']['message'] ) {
			$line->add_meta_data( __( 'Message', 'eo-core' ), $values['eo_gc']['message'] );
		}
		$line->add_meta_data( '_eo_gc_amount', (int) $values['eo_gc']['amount'] );
	},
	10,
	3
);

/**
 * Generate demo codes once the order is confirmed (processing or completed).
 *
 * @param int $order_id Order ID.
 */
function eo_generate_gift_card_codes( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$made = 0;
	foreach ( $order->get_items() as $item ) {
		if ( ! $item->get_meta( '_eo_gc_amount' ) || $item->get_meta( '_eo_gc_code' ) ) {
			continue;
		}
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$part     = function () use ( $alphabet ) {
			$s = '';
			for ( $i = 0; $i < 4; $i++ ) {
				$s .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
			}
			return $s;
		};
		$code = 'DEMO-' . $part() . '-' . $part();
		$item->update_meta_data( '_eo_gc_code', $code );
		$item->update_meta_data( __( 'Demo code (no value)', 'eo-core' ), $code );
		$item->save();
		++$made;
	}
	if ( $made ) {
		$order->add_order_note( sprintf( '%d demo gift card code(s) generated. Demo only: codes have no value.', $made ) );
	}
}
add_action( 'woocommerce_order_status_processing', 'eo_generate_gift_card_codes' );
add_action( 'woocommerce_order_status_completed', 'eo_generate_gift_card_codes' );

/**
 * Printable gift card URL.
 *
 * @param WC_Order              $order Order.
 * @param WC_Order_Item_Product $item  Line.
 */
function eo_gift_card_print_url( $order, $item ) {
	return add_query_arg(
		array(
			'order' => $order->get_id(),
			'key'   => $order->get_order_key(),
			'item'  => $item->get_id(),
		),
		home_url( '/gift-card-print/' )
	);
}

/**
 * Gift card data for the printable page, verified by order key.
 *
 * @return array{code:string,amount:int,recipient:string,from:string,message:string}|null
 */
function eo_gift_card_print_data() {
	// phpcs:disable WordPress.Security.NonceVerification
	$order = isset( $_GET['order'] ) ? wc_get_order( absint( $_GET['order'] ) ) : null;
	$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
	$item  = isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0;
	// phpcs:enable
	if ( ! $order || ! $key || ! hash_equals( $order->get_order_key(), $key ) ) {
		return null;
	}
	$line = $order->get_item( $item );
	if ( ! $line || ! $line->get_meta( '_eo_gc_code' ) ) {
		return null;
	}
	return array(
		'code'      => (string) $line->get_meta( '_eo_gc_code' ),
		'amount'    => (int) $line->get_meta( '_eo_gc_amount' ),
		'recipient' => (string) $line->get_meta( __( 'Recipient', 'eo-core' ) ),
		'from'      => (string) $line->get_meta( __( 'From', 'eo-core' ) ),
		'message'   => (string) $line->get_meta( __( 'Message', 'eo-core' ) ),
	);
}
