<?php
/**
 * Reservation settings value object (pure PHP).
 *
 * @package EOReservations
 */

namespace EO\Reservations;

/**
 * Settings.
 */
final class Settings {

	/**
	 * Constructor.
	 *
	 * @param array<int, array{0:string,1:string}|null> $hours          Opening hours by ISO weekday (1 = Monday).
	 * @param int                                       $slot_length    Minutes between bookable times.
	 * @param int                                       $capacity       Seats in the dining room.
	 * @param int                                       $max_party      Largest party bookable online.
	 * @param int                                       $duration       Minutes a table is held.
	 * @param int                                       $last_seating   Last booking this many minutes before closing.
	 * @param int                                       $min_notice     Minutes between now and the earliest bookable time.
	 * @param int                                       $max_days_ahead How far ahead bookings open.
	 * @param string[]                                  $closed_dates   Extra closed days, "Y-m-d".
	 */
	public function __construct(
		public readonly array $hours,
		public readonly int $slot_length = 15,
		public readonly int $capacity = 40,
		public readonly int $max_party = 8,
		public readonly int $duration = 90,
		public readonly int $last_seating = 75,
		public readonly int $min_notice = 60,
		public readonly int $max_days_ahead = 60,
		public readonly array $closed_dates = array()
	) {
		if ( $slot_length < 5 || $capacity < 1 || $max_party < 1 || $duration < $slot_length ) {
			throw new \InvalidArgumentException( 'Invalid reservation settings' );
		}
	}

	/**
	 * Build from a stored array.
	 *
	 * @param array<string, mixed> $a Values.
	 */
	public static function fromArray( array $a ): self {
		return new self(
			$a['hours'],
			(int) ( $a['slot_length'] ?? 15 ),
			(int) ( $a['capacity'] ?? 40 ),
			(int) ( $a['max_party'] ?? 8 ),
			(int) ( $a['duration'] ?? 90 ),
			(int) ( $a['last_seating'] ?? 75 ),
			(int) ( $a['min_notice'] ?? 60 ),
			(int) ( $a['max_days_ahead'] ?? 60 ),
			array_values( (array) ( $a['closed_dates'] ?? array() ) )
		);
	}

	/**
	 * As an array.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return get_object_vars( $this );
	}
}
