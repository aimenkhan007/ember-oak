<?php
/**
 * Test helpers for the Playwright suite. Only active when the option eo_test_mode is "1",
 * which the local Playground blueprint sets and the public blueprint does not.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

if ( '1' !== get_option( 'eo_test_mode' ) ) {
	return;
}

add_action(
	'rest_api_init',
	function () {
		// Fill a pickup slot with N placeholder orders so the capacity limit can be tested.
		register_rest_route(
			'eo/v1',
			'/test/fill-pickup-slot',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$slot  = sanitize_text_field( (string) $r->get_param( 'slot' ) );
					$count = min( 20, absint( $r->get_param( 'count' ) ) );
					$made  = 0;
					for ( $i = 0; $i < $count; $i++ ) {
						$order = wc_create_order();
						$order->set_billing_first_name( 'Test' );
						$order->set_billing_email( 'test@example.com' );
						$order->update_meta_data( '_eo_pickup_slot', $slot );
						$order->set_status( 'processing' );
						$order->save();
						++$made;
					}
					return array(
						'slot'  => $slot,
						'made'  => $made,
						'count' => eo_pickup_count( $slot ),
					);
				},
			)
		);
		// Slots as the checkout sees them.
		register_rest_route(
			'eo/v1',
			'/test/pickup-slots',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => fn() => eo_pickup_slots()->available( eo_now(), eo_pickup_counts() ),
			)
		);
	}
);
