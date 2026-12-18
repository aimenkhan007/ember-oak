<?php
/**
 * Pickup slot rules, pure PHP (no WordPress), covered by PHPUnit.
 *
 * - 15-minute slots inside opening hours
 * - the last pickup is a set number of minutes before closing
 * - a prep-time buffer: the first slot is at least N minutes from now
 * - a fixed number of orders per slot
 *
 * @package EOCore
 */

namespace EO\Core;

/**
 * Pickup slot calculator.
 */
final class PickupSlots {

	/**
	 * Hours keyed by ISO weekday (1 = Monday): ["17:00", "22:00"] or null when closed.
	 *
	 * @var array<int, array{0:string,1:string}|null>
	 */
	private array $hours;

	/**
	 * Constructor.
	 *
	 * @param array<int, array{0:string,1:string}|null> $hours          Opening hours by ISO weekday.
	 * @param int                                       $step           Slot length in minutes.
	 * @param int                                       $prep_buffer    Minimum minutes between now and the first slot.
	 * @param int                                       $last_before    Last pickup this many minutes before closing.
	 * @param int                                       $capacity       Orders per slot.
	 * @param int                                       $days_ahead     Calendar days to offer, today included.
	 */
	public function __construct(
		array $hours,
		private int $step = 15,
		private int $prep_buffer = 25,
		private int $last_before = 15,
		private int $capacity = 8,
		private int $days_ahead = 3
	) {
		if ( $step < 5 || $capacity < 1 ) {
			throw new \InvalidArgumentException( 'Invalid slot configuration' );
		}
		$this->hours = $hours;
	}

	/**
	 * Orders allowed per slot.
	 */
	public function capacity(): int {
		return $this->capacity;
	}

	/**
	 * All slot start times for a day (ignores "now").
	 *
	 * @param \DateTimeImmutable $day Any time on the day.
	 * @return \DateTimeImmutable[]
	 */
	public function slotsForDay( \DateTimeImmutable $day ): array {
		$range = $this->hours[ (int) $day->format( 'N' ) ] ?? null;
		if ( ! $range ) {
			return array();
		}
		$open  = $this->at( $day, $range[0] );
		$close = $this->at( $day, $range[1] );
		if ( $close <= $open ) {
			$close = $close->modify( '+1 day' ); // Past midnight.
		}
		$last  = $close->modify( "-{$this->last_before} minutes" );
		$slots = array();
		for ( $t = $open; $t <= $last; $t = $t->modify( "+{$this->step} minutes" ) ) {
			$slots[] = $t;
		}
		return $slots;
	}

	/**
	 * Slots from now on, with remaining capacity.
	 *
	 * @param \DateTimeImmutable  $now    Current time (in the restaurant's timezone).
	 * @param array<string,int>   $counts Existing orders per slot, keyed "Y-m-d H:i".
	 * @return array<int, array{value:string,date:string,time:string,remaining:int,available:bool}>
	 */
	public function available( \DateTimeImmutable $now, array $counts = array() ): array {
		$earliest = $now->modify( "+{$this->prep_buffer} minutes" );
		$out      = array();
		for ( $d = 0; $d < $this->days_ahead; $d++ ) {
			$day = $now->setTime( 0, 0 )->modify( "+{$d} days" );
			foreach ( $this->slotsForDay( $day ) as $slot ) {
				if ( $slot < $earliest ) {
					continue;
				}
				$key       = $slot->format( 'Y-m-d H:i' );
				$remaining = max( 0, $this->capacity - (int) ( $counts[ $key ] ?? 0 ) );
				$out[]     = array(
					'value'     => $key,
					'date'      => $slot->format( 'Y-m-d' ),
					'time'      => $slot->format( 'H:i' ),
					'remaining' => $remaining,
					'available' => $remaining > 0,
				);
			}
		}
		return $out;
	}

	/**
	 * Is this a real, future, bookable slot (capacity checked separately)?
	 *
	 * @param string             $value "Y-m-d H:i".
	 * @param \DateTimeImmutable $now   Current time.
	 */
	public function isValid( string $value, \DateTimeImmutable $now ): bool {
		$slot = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $value, $now->getTimezone() );
		if ( ! $slot || $slot->format( 'Y-m-d H:i' ) !== $value ) {
			return false;
		}
		foreach ( $this->available( $now ) as $s ) {
			if ( $s['value'] === $value ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Does an order count of $count leave room in a slot?
	 *
	 * @param int $count Orders already in the slot.
	 */
	public function hasRoom( int $count ): bool {
		return $count < $this->capacity;
	}

	/**
	 * Time on a given day.
	 *
	 * @param \DateTimeImmutable $day  Day.
	 * @param string             $time "H:i".
	 */
	private function at( \DateTimeImmutable $day, string $time ): \DateTimeImmutable {
		[ $h, $m ] = array_map( 'intval', explode( ':', $time ) );
		return $day->setTime( $h, $m );
	}
}
