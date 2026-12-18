<?php

use EO\Core\PickupSlots;
use PHPUnit\Framework\TestCase;

final class PickupSlotsTest extends TestCase {
	private const HOURS = array(
		1 => null,
		2 => array( '17:00', '22:00' ),
		3 => array( '17:00', '22:00' ),
		4 => array( '17:00', '22:00' ),
		5 => array( '17:00', '23:00' ),
		6 => array( '12:00', '23:00' ),
		7 => array( '12:00', '21:00' ),
	);

	private function at( string $when ): DateTimeImmutable {
		return new DateTimeImmutable( $when, new DateTimeZone( 'America/New_York' ) );
	}

	public function test_fifteen_minute_slots_within_opening_hours(): void {
		$slots = ( new PickupSlots( self::HOURS ) )->slotsForDay( $this->at( '2027-01-13' ) );
		$this->assertSame( '17:00', $slots[0]->format( 'H:i' ) );
		$this->assertSame( '17:15', $slots[1]->format( 'H:i' ) );
		$this->assertSame( '21:45', end( $slots )->format( 'H:i' ) ); // Last pickup 15 min before close.
		$this->assertCount( 20, $slots );
	}

	public function test_closed_day_has_no_slots(): void {
		$this->assertSame( array(), ( new PickupSlots( self::HOURS ) )->slotsForDay( $this->at( '2027-01-11' ) ) );
	}

	public function test_prep_buffer_moves_the_first_slot(): void {
		$slots = ( new PickupSlots( self::HOURS, 15, 25 ) )->available( $this->at( '2027-01-13 18:07' ) );
		$this->assertSame( '2027-01-13 18:45', $slots[0]['value'] ); // 18:07 + 25 = 18:32, next slot 18:45.
	}

	public function test_full_slots_are_marked_unavailable(): void {
		$p     = new PickupSlots( self::HOURS, 15, 25, 15, 8 );
		$slots = array_column( $p->available( $this->at( '2027-01-13 10:00' ), array( '2027-01-13 18:00' => 8, '2027-01-13 18:15' => 7 ) ), null, 'value' );
		$this->assertFalse( $slots['2027-01-13 18:00']['available'] );
		$this->assertSame( 1, $slots['2027-01-13 18:15']['remaining'] );
		$this->assertTrue( $p->hasRoom( 7 ) );
		$this->assertFalse( $p->hasRoom( 8 ) );
	}

	public function test_slots_roll_over_to_the_next_open_days(): void {
		$slots = ( new PickupSlots( self::HOURS, 15, 25, 15, 8, 3 ) )->available( $this->at( '2027-01-10 22:00' ) ); // Sunday after close.
		$days  = array_values( array_unique( array_column( $slots, 'date' ) ) );
		$this->assertSame( array( '2027-01-12' ), $days ); // Monday closed, Tuesday open (3-day window).
	}

	public function test_validation_rejects_past_offgrid_and_closed_slots(): void {
		$p   = new PickupSlots( self::HOURS );
		$now = $this->at( '2027-01-13 18:00' );
		$this->assertTrue( $p->isValid( '2027-01-13 19:00', $now ) );
		$this->assertFalse( $p->isValid( '2027-01-13 18:15', $now ) ); // Inside the prep buffer.
		$this->assertFalse( $p->isValid( '2027-01-13 19:05', $now ) ); // Off the grid.
		$this->assertFalse( $p->isValid( '2027-01-13 22:00', $now ) ); // After last pickup.
		$this->assertFalse( $p->isValid( 'tomorrow', $now ) );
	}
}
