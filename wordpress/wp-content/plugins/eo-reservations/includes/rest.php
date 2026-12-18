<?php
/**
 * REST API: availability, booking, lookup and cancel by token.
 *
 *   GET  /wp-json/eo/v1/availability?date=Y-m-d&party=N
 *   POST /wp-json/eo/v1/reservations            (X-EO-Nonce, rate limited)
 *   GET  /wp-json/eo/v1/reservations/{token}
 *   POST /wp-json/eo/v1/reservations/{token}/cancel  (X-EO-Nonce)
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

use EO\Reservations\BookingService;

/**
 * Nonce check for write requests (cookie-less guests included).
 *
 * @param WP_REST_Request $r Request.
 * @return true|WP_Error
 */
function eo_res_check_nonce( WP_REST_Request $r ) {
	$nonce = (string) $r->get_header( 'X-EO-Nonce' );
	if ( '' === $nonce ) {
		$nonce = (string) $r->get_param( '_eo_nonce' );
	}
	if ( ! wp_verify_nonce( $nonce, 'eo_reserve' ) ) {
		return new WP_Error( 'eo_bad_nonce', __( 'Your session expired. Please reload the page and try again.', 'eo-reservations' ), array( 'status' => 403 ) );
	}
	return true;
}

/**
 * Simple per-IP rate limit.
 *
 * @param string $bucket Name.
 * @param int    $max    Requests per window.
 * @param int    $window Seconds.
 * @return true|WP_Error
 */
function eo_res_rate_limit( $bucket, $max = 10, $window = 600 ) {
	if ( '1' === get_option( 'eo_test_mode' ) ) {
		$max *= 50;
	}
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key  = 'eo_rl_' . $bucket . '_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= $max ) {
		return new WP_Error( 'eo_rate_limited', __( 'Too many attempts. Please wait a few minutes and try again.', 'eo-reservations' ), array( 'status' => 429 ) );
	}
	set_transient( $key, $hits + 1, $window );
	return true;
}

/**
 * Public view of a booking.
 *
 * @param array<string, mixed> $b Booking.
 */
function eo_res_public( $b ) {
	return array(
		'date'       => $b['date'],
		'time'       => $b['time'],
		'party'      => (int) $b['party'],
		'name'       => $b['name'],
		'status'     => $b['status'],
		'when'       => eo_res_format_date( $b['date'] ) . ', ' . eo_res_format_time( $b['time'] ),
		'manage_url' => eo_res_manage_url( $b['token'] ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'eo/v1',
			'/availability',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'date'  => array(
						'required'          => true,
						'validate_callback' => fn( $v ) => (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ),
					),
					'party' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
				'callback'            => 'eo_res_rest_availability',
			)
		);
		register_rest_route(
			'eo/v1',
			'/reservations',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'eo_res_check_nonce',
				'args'                => array(
					'date'  => array( 'required' => true, 'type' => 'string' ),
					'time'  => array( 'required' => true, 'type' => 'string' ),
					'party' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
					'name'  => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'email' => array( 'required' => true, 'sanitize_callback' => 'sanitize_email' ),
					'phone' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'notes' => array( 'required' => false, 'sanitize_callback' => 'sanitize_textarea_field' ),
				),
				'callback'            => 'eo_res_rest_book',
			)
		);
		register_rest_route(
			'eo/v1',
			'/reservations/(?P<token>[a-f0-9]{32})',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					$b = eo_res_get_by_token( $r['token'] );
					return $b ? eo_res_public( $b ) : new WP_Error( 'not_found', BookingService::message( 'not_found' ), array( 'status' => 404 ) );
				},
			)
		);
		register_rest_route(
			'eo/v1',
			'/reservations/(?P<token>[a-f0-9]{32})/cancel',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'eo_res_check_nonce',
				'callback'            => 'eo_res_rest_cancel',
			)
		);
	}
);

/**
 * GET availability.
 *
 * @param WP_REST_Request $r Request.
 */
function eo_res_rest_availability( WP_REST_Request $r ) {
	$av    = eo_res_availability();
	$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $r['date'], wp_timezone() );
	$party = (int) $r['party'];
	if ( ! $date ) {
		return new WP_Error( 'invalid_date', __( 'Please choose a valid date.', 'eo-reservations' ), array( 'status' => 400 ) );
	}
	$s     = $av->settings();
	$now   = eo_res_now();
	$store = new EO_Res_Wpdb_Store();
	$slots = $av->slots( $date, max( 1, $party ), $store->bookingsOn( $date->format( 'Y-m-d' ) ), $now );
	$msg   = '';
	if ( $party > $s->max_party ) {
		$msg   = BookingService::message( 'party_too_large' );
		$slots = array();
	} elseif ( ! $av->isOpen( $date ) ) {
		$msg = BookingService::message( 'closed' );
	} elseif ( $date->setTime( 0, 0 ) > $now->setTime( 0, 0 )->modify( "+{$s->max_days_ahead} days" ) ) {
		$msg   = BookingService::message( 'too_far' );
		$slots = array();
	} elseif ( ! $slots ) {
		$msg = __( 'No times left on this day. Please try another date.', 'eo-reservations' );
	} elseif ( ! array_filter( array_column( $slots, 'available' ) ) ) {
		$msg = __( 'Fully booked for this party size. Try another date or a smaller party.', 'eo-reservations' );
	}
	return rest_ensure_response(
		array(
			'date'      => $date->format( 'Y-m-d' ),
			'party'     => $party,
			'open'      => $av->isOpen( $date ),
			'max_party' => $s->max_party,
			'message'   => $msg,
			'slots'     => array_map(
				fn( $slot ) => array(
					'time'      => $slot['time'],
					'label'     => eo_res_format_time( $slot['time'] ),
					'available' => $slot['available'],
				),
				$slots
			),
		)
	);
}

/**
 * POST booking.
 *
 * @param WP_REST_Request $r Request.
 */
function eo_res_rest_book( WP_REST_Request $r ) {
	$limit = eo_res_rate_limit( 'book' );
	if ( is_wp_error( $limit ) ) {
		return $limit;
	}
	$result = eo_res_service()->book(
		array(
			'date'  => (string) $r['date'],
			'time'  => (string) $r['time'],
			'party' => (int) $r['party'],
			'name'  => (string) $r['name'],
			'email' => (string) $r['email'],
			'phone' => (string) $r['phone'],
			'notes' => (string) $r['notes'],
		)
	);
	if ( ! $result->ok ) {
		$status = array(
			'invalid' => 422,
			'full'    => 409,
			'busy'    => 503,
		)[ $result->code ] ?? 422;
		return new WP_Error(
			'eo_' . $result->code,
			$result->message,
			array(
				'status' => $status,
				'fields' => $result->fields,
			)
		);
	}
	eo_res_notify( $result->booking, 'confirmed' );
	$response = rest_ensure_response(
		array_merge(
			eo_res_public( $result->booking ),
			array(
				'token'        => $result->booking['token'],
				'confirm_url'  => eo_res_manage_url( $result->booking['token'], true ),
			)
		)
	);
	$response->set_status( 201 );
	return $response;
}

/**
 * POST cancel.
 *
 * @param WP_REST_Request $r Request.
 */
function eo_res_rest_cancel( WP_REST_Request $r ) {
	$limit = eo_res_rate_limit( 'cancel', 20 );
	if ( is_wp_error( $limit ) ) {
		return $limit;
	}
	$result = eo_res_service()->cancel( (string) $r['token'] );
	if ( ! $result->ok ) {
		return new WP_Error( 'eo_' . $result->code, $result->message, array( 'status' => 'not_found' === $result->code ? 404 : 409 ) );
	}
	$b = eo_res_get_by_token( (string) $r['token'] );
	eo_res_notify( $b, 'cancelled' );
	return rest_ensure_response( eo_res_public( $b ) );
}
