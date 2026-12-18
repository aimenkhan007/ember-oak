<?php

namespace EO\Reservations\Tests;

use EO\Reservations\Availability;
use EO\Reservations\Settings;
use PHPUnit\Framework\TestCase;

final class AvailabilityTest extends TestCase {
	private const HOURS = array(
		1 => null,
		2 => array( '17:00', '22:00' ),
		3 => array( '17:00', '22:00' ),
		4 => array( '17:00', '22:00' ),
		5 => array( '17:00', '23:00' ),
		6 => array( '12:00', '23:00' ),
		7 => array( '12:00', '21:00' ),
	);

	private \DateTimeZone $tz;

	protected function setUp(): void {
		$this->tz = new \DateTimeZone( 'America/New_York' );
	}

	private function av( array $over = array() ): Availability {
		return new Availability( Settings::fromArray( array_merge( array( 'hours' => self::HOURS, 'capacity' => 10, 'max_party' => 8, 'duration' => 90, 'last_seating' => 75, 'slot_length' => 15 ), $over ) ) );
	}

	private function day( string $ymd ): \DateTimeImmutable {
		return new \DateTimeImmutable( $ymd . ' 00:00', $this->tz );
	}

	public function test_slot_times_follow_opening_hours_and_last_seating(): void {
		$times = $this->av()->slotTimes( $this->day( '2027-01-13' ) ); // Wednesday 17:00-22:00.
		$this->assertSame( '17:00', $times[0] );
		$this->assertSame( '20:45', end( $times ) ); // 22:00 minus 75 minutes.
		$this->assertCount( 16, $times );
	}

	public function test_slot_length_setting_changes_the_grid(): void {
		$times = $this->av( array( 'slot_length' => 30 ) )->slotTimes( $this->day( '2027-01-13' ) );
		$this->assertSame( array( '17:00', '17:30', '18:00', '18:30', '19:00', '19:30', '20:00', '20:30' ), $times );
	}

	public function test_closed_weekday_has_no_slots(): void {
		$monday = $this->day( '2027-01-11' );
		$this->assertFalse( $this->av()->isOpen( $monday ) );
		$this->assertSame( array(), $this->av()->slotTimes( $monday ) );
		$this->assertSame( 'closed', $this->av()->reasonUnavailable( $monday, '18:00', 2, array() ) );
	}

	public function test_closed_specific_date(): void {
		$av = $this->av( array( 'closed_dates' => array( '2027-01-13' ) ) );
		$this->assertFalse( $av->isOpen( $this->day( '2027-01-13' ) ) );
		$this->assertTrue( $av->isOpen( $this->day( '2027-01-14' ) ) );
	}

	public function test_last_seating_is_enforced(): void {
		$wed = $this->day( '2027-01-13' );
		$this->assertNull( $this->av()->reasonUnavailable( $wed, '20:45', 2, array() ) );
		$this->assertSame( 'not_a_slot', $this->av()->reasonUnavailable( $wed, '21:00', 2, array() ) );
		$this->assertSame( 'not_a_slot', $this->av()->reasonUnavailable( $wed, '18:10', 2, array() ) );
	}

	public function test_party_size_limits(): void {
		$wed = $this->day( '2027-01-13' );
		$this->assertSame( 'party_too_small', $this->av()->reasonUnavailable( $wed, '18:00', 0, array() ) );
		$this->assertSame( 'party_too_large', $this->av()->reasonUnavailable( $wed, '18:00', 9, array() ) );
		$this->assertNull( $this->av()->reasonUnavailable( $wed, '18:00', 8, array() ) );
	}

	public function test_capacity_counts_overlapping_sittings(): void {
		$wed      = $this->day( '2027-01-13' );
		$bookings = array( array( 'time' => '19:00', 'party' => 6, 'status' => 'confirmed' ) );
		$av       = $this->av();
		$this->assertNull( $av->reasonUnavailable( $wed, '19:00', 4, $bookings ) );
		$this->assertSame( 'full', $av->reasonUnavailable( $wed, '19:00', 5, $bookings ) );
		// 18:00 sitting runs until 19:30, so it overlaps the 19:00 booking.
		$this->assertSame( 'full', $av->reasonUnavailable( $wed, '18:00', 5, $bookings ) );
		// 20:30 starts exactly when the 19:00 table is released.
		$this->assertNull( $av->reasonUnavailable( $wed, '20:30', 8, $bookings ) );
		$this->assertSame( 4, $av->seatsFree( '18:45', $bookings ) );
	}

	public function test_bookings_between_grid_steps_are_counted(): void {
		$bookings = array( array( 'time' => '19:10', 'party' => 9, 'status' => 'confirmed' ) );
		$this->assertSame( 1, $this->av()->seatsFree( '18:00', $bookings ) );
	}

	public function test_cancelled_and_no_show_bookings_free_their_seats(): void {
		$wed      = $this->day( '2027-01-13' );
		$bookings = array(
			array( 'time' => '19:00', 'party' => 8, 'status' => 'cancelled' ),
			array( 'time' => '19:00', 'party' => 8, 'status' => 'no_show' ),
		);
		$this->assertNull( $this->av()->reasonUnavailable( $wed, '19:00', 8, $bookings ) );
	}

	public function test_minimum_notice_hides_times_that_are_too_soon(): void {
		$wed   = $this->day( '2027-01-13' );
		$now   = new \DateTimeImmutable( '2027-01-13 16:30', $this->tz );
		$slots = $this->av()->slots( $wed, 2, array(), $now );
		$this->assertSame( '17:30', $slots[0]['time'] ); // 60 minutes notice.
		$this->assertSame( 'too_soon', $this->av()->reasonUnavailable( $wed, '17:15', 2, array(), $now ) );
	}

	public function test_bookings_open_a_limited_number_of_days_ahead(): void {
		$now = new \DateTimeImmutable( '2027-01-12 10:00', $this->tz );
		$this->assertSame( 'too_far', $this->av()->reasonUnavailable( $this->day( '2027-03-17' ), '18:00', 2, array(), $now ) );
		$this->assertNull( $this->av()->reasonUnavailable( $this->day( '2027-03-12' ), '18:00', 2, array(), $now ) );
	}

	public function test_slots_flag_full_times_for_the_party(): void {
		$wed      = $this->day( '2027-01-13' );
		$bookings = array( array( 'time' => '19:00', 'party' => 10, 'status' => 'confirmed' ) );
		$slots    = array_column( $this->av()->slots( $wed, 2, $bookings ), 'available', 'time' );
		$this->assertFalse( $slots['19:00'] );
		$this->assertFalse( $slots['17:45'] ); // 17:45 + 90 = 19:15, overlaps.
		$this->assertTrue( $slots['17:30'] );  // 17:30 + 90 = 19:00, free.
		$this->assertTrue( $slots['20:30'] );
	}

	public function test_invalid_settings_are_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		new Settings( self::HOURS, 15, 0 );
	}
}
