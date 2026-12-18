<?php
/**
 * Availability rules for table reservations (pure PHP, no WordPress).
 *
 * A booking holds its seats for `duration` minutes. A time is bookable for a party when, at every
 * slot step inside [time, time + duration), the seats in use plus the party fit the capacity.
 *
 * @package EOReservations
 */

namespace EO\Reservations;

/**
 * Availability calculator.
 */
final class Availability {

	public const ACTIVE = array( 'confirmed', 'seated', 'completed' );

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Settings in use.
	 */
	public function settings(): Settings {
		return $this->settings;
	}

	/**
	 * Is the restaurant open for bookings on this date?
	 *
	 * @param \DateTimeImmutable $date Date.
	 */
	public function isOpen( \DateTimeImmutable $date ): bool {
		if ( in_array( $date->format( 'Y-m-d' ), $this->settings->closed_dates, true ) ) {
			return false;
		}
		return ! empty( $this->settings->hours[ (int) $date->format( 'N' ) ] );
	}

	/**
	 * Bookable start times ("H:i") for a date, ignoring capacity.
	 *
	 * @param \DateTimeImmutable $date Date.
	 * @return string[]
	 */
	public function slotTimes( \DateTimeImmutable $date ): array {
		if ( ! $this->isOpen( $date ) ) {
			return array();
		}
		[ $open, $close ] = $this->settings->hours[ (int) $date->format( 'N' ) ];
		$start            = self::minutes( $open );
		$end              = self::minutes( $close );
		if ( $end <= $start ) {
			$end += 24 * 60;
		}
		$last  = $end - $this->settings->last_seating;
		$times = array();
		for ( $m = $start; $m <= $last; $m += $this->settings->slot_length ) {
			$times[] = self::hhmm( $m % ( 24 * 60 ) );
		}
		return $times;
	}

	/**
	 * Seats occupied at a moment by active bookings.
	 *
	 * @param int                                                    $minute   Minutes since midnight.
	 * @param array<int, array{time:string,party:int,status?:string}> $bookings Bookings on the date.
	 */
	public function seatsInUse( int $minute, array $bookings ): int {
		$used = 0;
		foreach ( $bookings as $b ) {
			if ( isset( $b['status'] ) && ! in_array( $b['status'], self::ACTIVE, true ) ) {
				continue;
			}
			$start = self::minutes( $b['time'] );
			if ( $minute >= $start && $minute < $start + $this->settings->duration ) {
				$used += (int) $b['party'];
			}
		}
		return $used;
	}

	/**
	 * Seats free for the whole sitting starting at a time.
	 *
	 * @param string                                                  $time     "H:i".
	 * @param array<int, array{time:string,party:int,status?:string}> $bookings Bookings on the date.
	 */
	public function seatsFree( string $time, array $bookings ): int {
		$start = self::minutes( $time );
		$free  = $this->settings->capacity;
		for ( $m = $start; $m < $start + $this->settings->duration; $m += $this->settings->slot_length ) {
			$free = min( $free, $this->settings->capacity - $this->seatsInUse( $m, $bookings ) );
		}
		// Bookings that start between slot steps are covered too.
		foreach ( $bookings as $b ) {
			$bm = self::minutes( $b['time'] );
			if ( $bm > $start && $bm < $start + $this->settings->duration ) {
				$free = min( $free, $this->settings->capacity - $this->seatsInUse( $bm, $bookings ) );
			}
		}
		return max( 0, $free );
	}

	/**
	 * Why a booking is not possible, or null when it is.
	 *
	 * @param \DateTimeImmutable                                      $date     Date (restaurant timezone).
	 * @param string                                                  $time     "H:i".
	 * @param int                                                     $party    Party size.
	 * @param array<int, array{time:string,party:int,status?:string}> $bookings Existing bookings on the date.
	 * @param \DateTimeImmutable|null                                 $now      Current time.
	 * @return string|null party_too_small | party_too_large | closed | not_a_slot | too_soon | too_far | full
	 */
	public function reasonUnavailable( \DateTimeImmutable $date, string $time, int $party, array $bookings, ?\DateTimeImmutable $now = null ): ?string {
		if ( $party < 1 ) {
			return 'party_too_small';
		}
		if ( $party > $this->settings->max_party ) {
			return 'party_too_large';
		}
		if ( ! $this->isOpen( $date ) ) {
			return 'closed';
		}
		if ( ! in_array( $time, $this->slotTimes( $date ), true ) ) {
			return 'not_a_slot';
		}
		if ( $now ) {
			$at = $date->setTime( ...array_map( 'intval', explode( ':', $time ) ) );
			if ( $at < $now->modify( "+{$this->settings->min_notice} minutes" ) ) {
				return 'too_soon';
			}
			if ( $date->setTime( 0, 0 ) > $now->setTime( 0, 0 )->modify( "+{$this->settings->max_days_ahead} days" ) ) {
				return 'too_far';
			}
		}
		if ( $this->seatsFree( $time, $bookings ) < $party ) {
			return 'full';
		}
		return null;
	}

	/**
	 * All times for a date with availability for a party.
	 *
	 * @param \DateTimeImmutable      $date     Date.
	 * @param int                     $party    Party size.
	 * @param array<int, array>       $bookings Bookings on the date.
	 * @param \DateTimeImmutable|null $now      Current time.
	 * @return array<int, array{time:string,available:bool,reason:?string}>
	 */
	public function slots( \DateTimeImmutable $date, int $party, array $bookings, ?\DateTimeImmutable $now = null ): array {
		$out = array();
		foreach ( $this->slotTimes( $date ) as $time ) {
			$reason = $this->reasonUnavailable( $date, $time, $party, $bookings, $now );
			if ( 'too_soon' === $reason ) {
				continue; // Past times are not shown at all.
			}
			$out[] = array(
				'time'      => $time,
				'available' => null === $reason,
				'reason'    => $reason,
			);
		}
		return $out;
	}

	/**
	 * "H:i" to minutes.
	 *
	 * @param string $time Time.
	 */
	public static function minutes( string $time ): int {
		[ $h, $m ] = array_map( 'intval', explode( ':', $time ) );
		return $h * 60 + $m;
	}

	/**
	 * Minutes to "H:i".
	 *
	 * @param int $minutes Minutes.
	 */
	public static function hhmm( int $minutes ): string {
		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
	}
}
