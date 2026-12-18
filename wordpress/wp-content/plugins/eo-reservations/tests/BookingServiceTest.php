<?php

namespace EO\Reservations\Tests;

use EO\Reservations\Availability;
use EO\Reservations\BookingService;
use EO\Reservations\Settings;
use EO\Reservations\Tests\Support\PdoStore;
use PHPUnit\Framework\TestCase;

final class BookingServiceTest extends TestCase {
	private string $file;
	private \DateTimeZone $tz;

	protected function setUp(): void {
		$this->tz   = new \DateTimeZone( 'America/New_York' );
		$this->file = sys_get_temp_dir() . '/eo-res-' . bin2hex( random_bytes( 6 ) ) . '.sqlite';
		PdoStore::create( $this->file );
	}

	protected function tearDown(): void {
		@unlink( $this->file );
	}

	/** A new "request": its own PDO connection to the shared database. */
	private function service( bool $lock = true, ?PdoStore &$store = null, int $timeout = 50 ): BookingService {
		$store    = new PdoStore( PdoStore::create( $this->file ), $lock );
		$settings = Settings::fromArray(
			array(
				'hours'    => array( 1 => null, 2 => array( '17:00', '22:00' ), 3 => array( '17:00', '22:00' ), 4 => array( '17:00', '22:00' ), 5 => array( '17:00', '23:00' ), 6 => array( '12:00', '23:00' ), 7 => array( '12:00', '21:00' ) ),
				'capacity' => 8,
			)
		);
		$now = new \DateTimeImmutable( '2027-01-12 10:00', $this->tz );
		return new BookingService( $store, new Availability( $settings ), fn() => $now, null, $timeout );
	}

	private function input( int $party, array $over = array() ): array {
		return array_merge(
			array( 'date' => '2027-01-13', 'time' => '19:00', 'party' => $party, 'name' => 'Sample Guest', 'email' => 'guest@example.com', 'phone' => '555 0100', 'notes' => '' ),
			$over
		);
	}

	public function test_successful_booking_returns_a_token(): void {
		$r = $this->service()->book( $this->input( 2 ) );
		$this->assertTrue( $r->ok, $r->message );
		$this->assertMatchesRegularExpression( '/^[a-f0-9]{32}$/', $r->booking['token'] );
		$this->assertSame( 'confirmed', $r->booking['status'] );
	}

	public function test_invalid_details_are_rejected_with_field_errors(): void {
		$r = $this->service()->book( $this->input( 2, array( 'email' => 'nope', 'name' => '', 'phone' => 'call me' ) ) );
		$this->assertFalse( $r->ok );
		$this->assertSame( 'invalid', $r->code );
		$this->assertArrayHasKey( 'email', $r->fields );
		$this->assertArrayHasKey( 'name', $r->fields );
		$this->assertArrayHasKey( 'phone', $r->fields );
	}

	public function test_last_seats_then_refusal(): void {
		$s = $this->service();
		$this->assertTrue( $s->book( $this->input( 6 ) )->ok );
		$this->assertTrue( $s->book( $this->input( 2 ) )->ok ); // Exactly full.
		$r = $s->book( $this->input( 1 ) );
		$this->assertFalse( $r->ok );
		$this->assertSame( 'full', $r->code );
	}

	public function test_two_requests_racing_for_the_last_seats_cannot_overbook(): void {
		$this->service()->book( $this->input( 4 ) ); // 4 of 8 seats left.
		$a = $this->service( true, $store_a );
		$b = $this->service( true, $store_b );

		$rival = null;
		// Request A has read "4 seats free" and is about to insert. Request B arrives now.
		$store_a->before_insert = function () use ( $b, &$rival ) {
			$rival = $b->book( $this->input( 4, array( 'email' => 'rival@example.com' ) ) );
		};
		$first = $a->book( $this->input( 4 ) );

		$this->assertTrue( $first->ok );
		$this->assertFalse( $rival->ok, 'Rival must not book while A holds the date lock' );
		$this->assertSame( 'busy', $rival->code );

		// The rival retries once A has finished: the seats are gone.
		$retry = $b->book( $this->input( 4, array( 'email' => 'rival@example.com' ) ) );
		$this->assertFalse( $retry->ok );
		$this->assertSame( 'full', $retry->code );
		$this->assertSame( 8, $store_b->seatsBooked( '2027-01-13', '19:00' ) );
	}

	public function test_without_the_lock_the_same_race_overbooks(): void {
		// Control case: shows why the lock exists.
		$this->service( false )->book( $this->input( 4 ) );
		$a = $this->service( false, $store_a );
		$b = $this->service( false );

		$store_a->before_insert = function () use ( $b ) {
			$b->book( $this->input( 4 ) );
		};
		$a->book( $this->input( 4 ) );
		$this->assertSame( 12, $store_a->seatsBooked( '2027-01-13', '19:00' ) );
	}

	public function test_cancel_by_token_frees_the_seats(): void {
		$s     = $this->service();
		$first = $s->book( $this->input( 8 ) );
		$this->assertFalse( $s->book( $this->input( 2 ) )->ok );
		$this->assertTrue( $s->cancel( $first->booking['token'] )->ok );
		$this->assertTrue( $s->book( $this->input( 2 ) )->ok );
	}

	public function test_cancel_rejects_unknown_or_repeated_tokens(): void {
		$s = $this->service();
		$this->assertSame( 'not_found', $s->cancel( 'not-a-token' )->code );
		$this->assertSame( 'not_found', $s->cancel( str_repeat( 'a', 32 ) )->code );
		$r = $s->book( $this->input( 2 ) );
		$s->cancel( $r->booking['token'] );
		$this->assertSame( 'already_cancelled', $s->cancel( $r->booking['token'] )->code );
	}

	public function test_rules_are_checked_before_touching_the_database(): void {
		$s = $this->service();
		$this->assertSame( 'closed', $s->book( $this->input( 2, array( 'date' => '2027-01-11' ) ) )->code );
		$this->assertSame( 'party_too_large', $s->book( $this->input( 9 ) )->code );
		$this->assertSame( 'not_a_slot', $s->book( $this->input( 2, array( 'time' => '21:30' ) ) )->code );
	}
}
