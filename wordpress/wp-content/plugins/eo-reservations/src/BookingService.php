<?php
/**
 * Validates and books tables. The availability check and the insert happen inside a per-date
 * lock, so two requests racing for the last seats cannot both succeed.
 *
 * @package EOReservations
 */

namespace EO\Reservations;

/**
 * Booking service.
 */
final class BookingService {

	public const STATUSES = array( 'confirmed', 'seated', 'completed', 'cancelled', 'no_show' );

	/** @var callable(): \DateTimeImmutable */
	private $clock;

	/** @var callable(): string */
	private $token_factory;

	/**
	 * Constructor.
	 *
	 * @param Store         $store         Storage.
	 * @param Availability  $availability  Rules.
	 * @param callable      $clock         Returns "now" in the restaurant timezone.
	 * @param callable|null $token_factory Returns a new 32-char token.
	 * @param int           $lock_timeout  Milliseconds to wait for the date lock.
	 */
	public function __construct(
		private Store $store,
		private Availability $availability,
		callable $clock,
		?callable $token_factory = null,
		private int $lock_timeout = 3000
	) {
		$this->clock         = $clock;
		$this->token_factory = $token_factory ?? static fn() => bin2hex( random_bytes( 16 ) );
	}

	/**
	 * Validate the guest details.
	 *
	 * @param array<string, mixed> $in Input.
	 * @return array<string, string> Field => message.
	 */
	public static function validate( array $in ): array {
		$errors = array();
		$name   = trim( (string) ( $in['name'] ?? '' ) );
		$email  = trim( (string) ( $in['email'] ?? '' ) );
		$phone  = trim( (string) ( $in['phone'] ?? '' ) );
		$notes  = (string) ( $in['notes'] ?? '' );
		$date   = (string) ( $in['date'] ?? '' );
		$time   = (string) ( $in['time'] ?? '' );
		if ( '' === $name || mb_strlen( $name ) > 80 ) {
			$errors['name'] = 'Please enter your name (up to 80 characters).';
		}
		if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) || strlen( $email ) > 120 ) {
			$errors['email'] = 'Please enter a valid email address.';
		}
		if ( ! preg_match( '/^[0-9 +().-]{6,30}$/', $phone ) ) {
			$errors['phone'] = 'Please enter a phone number (digits, spaces, + ( ) - only).';
		}
		if ( mb_strlen( $notes ) > 500 ) {
			$errors['notes'] = 'Please keep special requests under 500 characters.';
		}
		$d = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		if ( ! $d || $d->format( 'Y-m-d' ) !== $date ) {
			$errors['date'] = 'Please choose a date.';
		}
		if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $time ) ) {
			$errors['time'] = 'Please choose a time.';
		}
		$party = (int) ( $in['party'] ?? 0 );
		if ( $party < 1 ) {
			$errors['party'] = 'Please choose a party size.';
		}
		return $errors;
	}

	/**
	 * Book a table.
	 *
	 * @param array<string, mixed> $in date, time, party, name, email, phone, notes.
	 */
	public function book( array $in ): BookingResult {
		$errors = self::validate( $in );
		if ( $errors ) {
			return BookingResult::fail( 'invalid', 'Please check the highlighted fields.', $errors );
		}
		$now   = ( $this->clock )();
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $in['date'], $now->getTimezone() );
		$party = (int) $in['party'];
		$time  = (string) $in['time'];

		// Cheap pre-check without the lock (rules that do not depend on other bookings).
		$reason = $this->availability->reasonUnavailable( $date, $time, $party, array(), $now );
		if ( null !== $reason ) {
			return BookingResult::fail( $reason, self::message( $reason ) );
		}

		$lock = 'res:' . $date->format( 'Y-m-d' );
		if ( ! $this->store->lock( $lock, $this->lock_timeout ) ) {
			return BookingResult::fail( 'busy', self::message( 'busy' ) );
		}
		try {
			$bookings = $this->store->bookingsOn( $date->format( 'Y-m-d' ) );
			$reason   = $this->availability->reasonUnavailable( $date, $time, $party, $bookings, $now );
			if ( null !== $reason ) {
				return BookingResult::fail( $reason, self::message( $reason ) );
			}
			$row       = array(
				'date'       => $date->format( 'Y-m-d' ),
				'time'       => $time,
				'party'      => $party,
				'name'       => trim( (string) $in['name'] ),
				'email'      => trim( (string) $in['email'] ),
				'phone'      => trim( (string) $in['phone'] ),
				'notes'      => trim( (string) ( $in['notes'] ?? '' ) ),
				'status'     => 'confirmed',
				'token'      => ( $this->token_factory )(),
				'created_at' => $now->format( 'Y-m-d H:i:s' ),
			);
			$row['id'] = $this->store->insert( $row );
			return BookingResult::ok( $row );
		} finally {
			$this->store->unlock( $lock );
		}
	}

	/**
	 * Cancel by token.
	 *
	 * @param string $token Token.
	 */
	public function cancel( string $token ): BookingResult {
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			return BookingResult::fail( 'not_found', self::message( 'not_found' ) );
		}
		$booking = $this->store->findByToken( $token );
		if ( ! $booking ) {
			return BookingResult::fail( 'not_found', self::message( 'not_found' ) );
		}
		if ( 'cancelled' === $booking['status'] ) {
			return BookingResult::fail( 'already_cancelled', self::message( 'already_cancelled' ) );
		}
		$this->store->setStatus( (int) $booking['id'], 'cancelled' );
		$booking['status'] = 'cancelled';
		return BookingResult::ok( $booking );
	}

	/**
	 * Guest-facing message for a reason code.
	 *
	 * @param string $code Code.
	 */
	public static function message( string $code ): string {
		return array(
			'party_too_small'   => 'Please choose a party size.',
			'party_too_large'   => 'For larger groups please use the private dining enquiry.',
			'closed'            => 'We are closed on that day. Please pick another date.',
			'not_a_slot'        => 'That time is not bookable. Please pick a listed time.',
			'too_soon'          => 'That time is too soon to book online.',
			'too_far'           => 'Bookings open 60 days ahead. Please pick an earlier date.',
			'full'              => 'Sorry, that time has just been taken. Please choose another time.',
			'busy'              => 'Lots of people are booking right now. Please try again.',
			'not_found'         => 'We could not find that reservation.',
			'already_cancelled' => 'This reservation is already cancelled.',
		)[ $code ] ?? 'Something went wrong.';
	}
}
