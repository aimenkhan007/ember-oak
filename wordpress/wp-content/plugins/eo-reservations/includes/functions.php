<?php
/**
 * Helpers shared by REST, front end and admin.
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

use EO\Reservations\Availability;
use EO\Reservations\BookingService;
use EO\Reservations\Settings;

/**
 * Settings object.
 */
function eo_res_settings() {
	$stored = get_option( 'eo_res_settings' );
	$values = is_array( $stored ) ? array_merge( eo_res_default_settings(), $stored ) : eo_res_default_settings();
	// Hours may be stored with string keys after a form save.
	$hours = array();
	foreach ( $values['hours'] as $day => $range ) {
		$hours[ (int) $day ] = $range ? array_values( $range ) : null;
	}
	$values['hours'] = $hours;
	return Settings::fromArray( $values );
}

/**
 * Availability rules.
 */
function eo_res_availability() {
	return new Availability( eo_res_settings() );
}

/**
 * Now in the site timezone.
 */
function eo_res_now() {
	return new DateTimeImmutable( 'now', wp_timezone() );
}

/**
 * Booking service wired to WordPress.
 */
function eo_res_service() {
	return new BookingService( new EO_Res_Wpdb_Store(), eo_res_availability(), 'eo_res_now' );
}

/**
 * Reservation row by token.
 *
 * @param string $token Token.
 * @return array<string, mixed>|null
 */
function eo_res_get_by_token( $token ) {
	global $wpdb;
	if ( ! preg_match( '/^[a-f0-9]{32}$/', (string) $token ) ) {
		return null;
	}
	$table = eo_res_tables()['reservations'];
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token = %s", $token ), ARRAY_A ); // phpcs:ignore WordPress.DB
	if ( ! $row ) {
		return null;
	}
	return array(
		'id'     => (int) $row['id'],
		'date'   => $row['res_date'],
		'time'   => $row['res_time'],
		'party'  => (int) $row['party_size'],
		'name'   => $row['name'],
		'email'  => $row['email'],
		'phone'  => $row['phone'],
		'notes'  => (string) $row['notes'],
		'status' => $row['status'],
		'token'  => $row['token'],
	);
}

/**
 * Manage link for a token.
 *
 * @param string $token Token.
 * @param bool   $is_new Just booked.
 */
function eo_res_manage_url( $token, $is_new = false ) {
	$args = array( 'token' => $token );
	if ( $is_new ) {
		$args['new'] = '1';
	}
	return add_query_arg( $args, home_url( '/manage-reservation/' ) );
}

/**
 * "Wednesday, January 13" for a Y-m-d date.
 *
 * @param string $date Date.
 */
function eo_res_format_date( $date ) {
	$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
	return $dt ? wp_date( 'l, F j', $dt->getTimestamp() ) : $date;
}

/**
 * "7:30 pm" for "19:30".
 *
 * @param string $time Time.
 */
function eo_res_format_time( $time ) {
	$dt = DateTimeImmutable::createFromFormat( '!H:i', $time, new DateTimeZone( 'UTC' ) );
	return $dt ? $dt->format( 'g:i a' ) : $time;
}

/**
 * Status labels.
 *
 * @return array<string,string>
 */
function eo_res_status_labels() {
	return array(
		'confirmed' => __( 'Confirmed', 'eo-reservations' ),
		'seated'    => __( 'Seated', 'eo-reservations' ),
		'completed' => __( 'Completed', 'eo-reservations' ),
		'cancelled' => __( 'Cancelled', 'eo-reservations' ),
		'no_show'   => __( 'No-show', 'eo-reservations' ),
	);
}

/**
 * Write the "email" for a booking event (logged, never sent).
 *
 * @param array<string, mixed> $b     Booking.
 * @param string               $event confirmed|cancelled.
 */
function eo_res_notify( $b, $event ) {
	$when    = eo_res_format_date( $b['date'] ) . ' at ' . eo_res_format_time( $b['time'] );
	$subject = 'confirmed' === $event ? "Your table at Ember & Oak (demo): {$when}" : "Reservation cancelled (demo): {$when}";
	$body    = "Hi {$b['name']},\n\n" . ( 'confirmed' === $event
		? "Your table for {$b['party']} on {$when} is booked.\nManage or cancel: " . eo_res_manage_url( $b['token'] )
		: "Your table for {$b['party']} on {$when} has been cancelled." )
		. "\n\nDemo restaurant, fictional brand. This email was not sent; it is shown in the Email log.";
	wp_mail( $b['email'], $subject, $body, array( 'X-EO-Context: reservation-' . $event ) );
}

// Demo data: a few sample bookings over the next open days so the admin day view is not empty.
add_action(
	'eo_seed_after',
	function () {
		global $wpdb;
		$table = eo_res_tables()['reservations'];
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) { // phpcs:ignore WordPress.DB
			return;
		}
		$av    = eo_res_availability();
		$store = new EO_Res_Wpdb_Store();
		$day   = eo_res_now()->setTime( 0, 0 );
		$made  = 0;
		for ( $i = 1; $i < 10 && $made < 9; $i++ ) {
			$d = $day->modify( "+{$i} days" );
			if ( ! $av->isOpen( $d ) ) {
				continue;
			}
			foreach ( array( array( '18:00', 2, 'Sample Guest A' ), array( '19:00', 4, 'Sample Guest B' ), array( '19:30', 3, 'Sample Guest C' ) ) as $b ) {
				$store->insert(
					array(
						'date'       => $d->format( 'Y-m-d' ),
						'time'       => $b[0],
						'party'      => $b[1],
						'name'       => $b[2],
						'email'      => 'sample@example.com',
						'phone'      => '555 0100',
						'notes'      => 'Sample booking (demo data)',
						'status'     => 'confirmed',
						'token'      => bin2hex( random_bytes( 16 ) ),
						'created_at' => current_time( 'mysql' ),
					)
				);
				++$made;
			}
		}
	}
);
