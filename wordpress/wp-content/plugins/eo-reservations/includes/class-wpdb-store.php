<?php
/**
 * $wpdb implementation of the booking store. The lock is a row in eo_res_locks whose primary
 * key is the lock name: only one INSERT can succeed, on MySQL and on SQLite alike.
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

use EO\Reservations\Store;

/**
 * WordPress store.
 */
final class EO_Res_Wpdb_Store implements Store {

	/**
	 * Take the lock.
	 *
	 * @param string $key        Lock name.
	 * @param int    $timeout_ms Milliseconds to keep trying.
	 */
	public function lock( string $key, int $timeout_ms ): bool {
		global $wpdb;
		$table    = eo_res_tables()['locks'];
		$deadline = microtime( true ) + $timeout_ms / 1000;
		$suppress = $wpdb->suppress_errors( true );
		do {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE lock_key = %s AND expires_at < %d", $key, time() ) ); // phpcs:ignore WordPress.DB
			$ok = $wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (lock_key, expires_at) VALUES (%s, %d)", $key, time() + 30 ) ); // phpcs:ignore WordPress.DB
			if ( false !== $ok && (int) $ok > 0 ) {
				$wpdb->suppress_errors( $suppress );
				return true;
			}
			usleep( 50000 );
		} while ( microtime( true ) < $deadline );
		$wpdb->suppress_errors( $suppress );
		return false;
	}

	/**
	 * Release the lock.
	 *
	 * @param string $key Lock name.
	 */
	public function unlock( string $key ): void {
		global $wpdb;
		$wpdb->delete( eo_res_tables()['locks'], array( 'lock_key' => $key ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Active bookings on a date.
	 *
	 * @param string $date Date.
	 */
	public function bookingsOn( string $date ): array {
		global $wpdb;
		$table = eo_res_tables()['reservations'];
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT res_time, party_size, status FROM {$table} WHERE res_date = %s AND status IN ('confirmed','seated','completed')", $date ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map(
			fn( $r ) => array(
				'time'   => $r['res_time'],
				'party'  => (int) $r['party_size'],
				'status' => $r['status'],
			),
			$rows ? $rows : array()
		);
	}

	/**
	 * Insert.
	 *
	 * @param array<string, mixed> $b Booking.
	 */
	public function insert( array $b ): int {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB
			eo_res_tables()['reservations'],
			array(
				'res_date'   => $b['date'],
				'res_time'   => $b['time'],
				'party_size' => $b['party'],
				'name'       => $b['name'],
				'email'      => $b['email'],
				'phone'      => $b['phone'],
				'notes'      => $b['notes'],
				'status'     => $b['status'],
				'token'      => $b['token'],
				'created_at' => $b['created_at'],
				'updated_at' => $b['created_at'],
			),
			array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * By token.
	 *
	 * @param string $token Token.
	 */
	public function findByToken( string $token ): ?array {
		return eo_res_get_by_token( $token );
	}

	/**
	 * Status change.
	 *
	 * @param int    $id     ID.
	 * @param string $status Status.
	 */
	public function setStatus( int $id, string $status ): void {
		global $wpdb;
		$wpdb->update( eo_res_tables()['reservations'], array( 'status' => $status, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}
}
