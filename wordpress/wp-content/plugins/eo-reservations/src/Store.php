<?php
/**
 * Storage the booking service needs. Implemented with $wpdb in WordPress and PDO in tests.
 *
 * @package EOReservations
 */

namespace EO\Reservations;

/**
 * Booking storage.
 */
interface Store {
	/**
	 * Take an exclusive lock (atomic insert of a unique key). False if not acquired in time.
	 *
	 * @param string $key        Lock name.
	 * @param int    $timeout_ms How long to keep trying.
	 */
	public function lock( string $key, int $timeout_ms ): bool;

	/**
	 * Release a lock.
	 *
	 * @param string $key Lock name.
	 */
	public function unlock( string $key ): void;

	/**
	 * Active bookings on a date as [time, party, status] rows.
	 *
	 * @param string $date "Y-m-d".
	 * @return array<int, array{time:string,party:int,status:string}>
	 */
	public function bookingsOn( string $date ): array;

	/**
	 * Insert a booking, returning its ID.
	 *
	 * @param array<string, mixed> $booking Row.
	 */
	public function insert( array $booking ): int;

	/**
	 * Booking by token.
	 *
	 * @param string $token Token.
	 * @return array<string, mixed>|null
	 */
	public function findByToken( string $token ): ?array;

	/**
	 * Change status.
	 *
	 * @param int    $id     Booking ID.
	 * @param string $status Status.
	 */
	public function setStatus( int $id, string $status ): void;
}
