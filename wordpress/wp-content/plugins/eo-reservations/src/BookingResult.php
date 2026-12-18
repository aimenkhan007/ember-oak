<?php
/**
 * Result of a booking attempt.
 *
 * @package EOReservations
 */

namespace EO\Reservations;

/**
 * Booking result.
 */
final class BookingResult {
	/**
	 * Constructor.
	 *
	 * @param bool                      $ok      Success.
	 * @param string                    $code    Error code ('' on success).
	 * @param string                    $message Message.
	 * @param array<string, mixed>|null $booking Booking row.
	 * @param array<string, string>     $fields  Field errors.
	 */
	private function __construct(
		public readonly bool $ok,
		public readonly string $code,
		public readonly string $message,
		public readonly ?array $booking = null,
		public readonly array $fields = array()
	) {}

	/**
	 * Success.
	 *
	 * @param array<string, mixed> $booking Row.
	 */
	public static function ok( array $booking ): self {
		return new self( true, '', 'Your table is booked.', $booking );
	}

	/**
	 * Failure.
	 *
	 * @param string                $code    Code.
	 * @param string                $message Message.
	 * @param array<string, string> $fields  Field errors.
	 */
	public static function fail( string $code, string $message, array $fields = array() ): self {
		return new self( false, $code, $message, null, $fields );
	}
}
