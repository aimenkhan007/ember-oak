<?php
/**
 * Product modifiers: spice level and priced add-ons, validated on the server against the dish.
 *
 * Works with the classic add-to-cart form post and with ?wc-ajax=add_to_cart (both read $_POST).
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read and validate modifiers for a product from the request.
 *
 * @param int $product_id Product ID.
 * @return array{spice?:string,addons?:array<int,array{id:string,label:string,price:float}>}|WP_Error
 */
function eo_modifiers_from_request( $product_id ) {
	$dish = eo_dish_for_product( $product_id );
	if ( ! $dish ) {
		return array();
	}
	// phpcs:disable WordPress.Security.NonceVerification -- WooCommerce add-to-cart has no nonce; values are whitelisted below.
	$spice  = isset( $_POST['eo_spice'] ) ? sanitize_key( wp_unslash( $_POST['eo_spice'] ) ) : '';
	$chosen = isset( $_POST['eo_addons'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['eo_addons'] ) ) : array();
	// phpcs:enable
	$out = array();
	if ( $dish['modifiers']['spice'] ) {
		if ( '' === $spice ) {
			$spice = $dish['default_spice'];
		}
		if ( ! array_key_exists( $spice, eo_spice_options() ) ) {
			return new WP_Error( 'eo_spice', __( 'Please choose a valid spice level.', 'eo-core' ) );
		}
		$out['spice'] = $spice;
	}
	if ( $chosen ) {
		$allowed = array_column( $dish['modifiers']['addons'], null, 'id' );
		$addons  = array();
		foreach ( array_unique( $chosen ) as $id ) {
			if ( ! isset( $allowed[ $id ] ) ) {
				return new WP_Error( 'eo_addon', __( 'That add-on is not available for this dish.', 'eo-core' ) );
			}
			$addons[] = array(
				'id'    => $id,
				'label' => $allowed[ $id ]['label'],
				'price' => (float) $allowed[ $id ]['price'],
			);
		}
		$out['addons'] = $addons;
	}
	return $out;
}

add_filter(
	'woocommerce_add_to_cart_validation',
	function ( $passed, $product_id ) {
		$mods = eo_modifiers_from_request( $product_id );
		if ( is_wp_error( $mods ) ) {
			wc_add_notice( $mods->get_error_message(), 'error' );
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
		$mods = eo_modifiers_from_request( $product_id );
		if ( ! is_wp_error( $mods ) && $mods ) {
			$data['eo_mods'] = $mods; // Different modifiers make a separate cart line.
		}
		return $data;
	},
	10,
	2
);

// Add-on prices on top of the dish price.
add_action(
	'woocommerce_before_calculate_totals',
	function ( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['eo_mods']['addons'] ) ) {
				continue;
			}
			$base  = (float) wc_get_product( $item['product_id'] )->get_price( 'edit' );
			$extra = array_sum( array_column( $item['eo_mods']['addons'], 'price' ) );
			$item['data']->set_price( $base + $extra );
		}
	},
	20
);

// Show modifiers in the cart, drawer and checkout.
add_filter(
	'woocommerce_get_item_data',
	function ( $display, $item ) {
		if ( ! empty( $item['eo_mods']['spice'] ) ) {
			$display[] = array(
				'key'   => __( 'Spice', 'eo-core' ),
				'value' => eo_spice_options()[ $item['eo_mods']['spice'] ] ?? $item['eo_mods']['spice'],
			);
		}
		if ( ! empty( $item['eo_mods']['addons'] ) ) {
			$display[] = array(
				'key'   => __( 'Add-ons', 'eo-core' ),
				'value' => implode( ', ', array_map( fn( $a ) => $a['label'] . ' (+' . html_entity_decode( wp_strip_all_tags( wc_price( $a['price'] ) ) ) . ')', $item['eo_mods']['addons'] ) ),
			);
		}
		return $display;
	},
	10,
	2
);

// Keep them on the order line for the kitchen.
add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $line, $cart_key, $values ) {
		if ( ! empty( $values['eo_mods']['spice'] ) ) {
			$line->add_meta_data( __( 'Spice', 'eo-core' ), eo_spice_options()[ $values['eo_mods']['spice'] ] ?? $values['eo_mods']['spice'] );
		}
		if ( ! empty( $values['eo_mods']['addons'] ) ) {
			$line->add_meta_data( __( 'Add-ons', 'eo-core' ), implode( ', ', array_column( $values['eo_mods']['addons'], 'label' ) ) );
		}
	},
	10,
	3
);
