<?php
/**
 * Front end: [eo_reservation_form] and [eo_manage_reservation], with no-JS fallbacks.
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the form script (deferred, ~4 KB, no dependencies).
 */
function eo_res_enqueue() {
	$file = EO_RES_DIR . '/assets/reservations.js';
	wp_enqueue_script( 'eo-reservations', EO_RES_URL . 'assets/reservations.js', array(), file_exists( $file ) ? (string) filemtime( $file ) : EO_RES_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
}

/**
 * First date (from today) with at least one bookable time.
 */
function eo_res_first_open_date() {
	$av  = eo_res_availability();
	$now = eo_res_now();
	for ( $i = 0; $i < 14; $i++ ) {
		$d = $now->setTime( 0, 0 )->modify( "+{$i} days" );
		if ( $av->slots( $d, 2, array(), $now ) ) {
			return $d->format( 'Y-m-d' );
		}
	}
	return $now->format( 'Y-m-d' );
}

/**
 * Field error from a no-JS round trip.
 *
 * @param string $field Field.
 */
function eo_res_flash_error( $field ) {
	$errors = isset( $_GET['eo_errors'] ) ? json_decode( base64_decode( sanitize_text_field( wp_unslash( $_GET['eo_errors'] ) ) ), true ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.PHP.DiscouragedPHPFunctions
	return is_array( $errors ) && isset( $errors[ $field ] ) ? (string) $errors[ $field ] : '';
}

add_shortcode(
	'eo_reservation_form',
	function () {
		eo_res_enqueue();
		$s     = eo_res_settings();
		$now   = eo_res_now();
		$first = eo_res_first_open_date();
		$max   = $now->modify( "+{$s->max_days_ahead} days" )->format( 'Y-m-d' );
		// phpcs:disable WordPress.Security.NonceVerification
		$error = isset( $_GET['eo_error'] ) ? sanitize_text_field( wp_unslash( $_GET['eo_error'] ) ) : '';
		$old   = array_map( 'sanitize_text_field', wp_unslash( (array) ( $_GET['eo_old'] ?? array() ) ) );
		// phpcs:enable
		$field = function ( $name, $label, $type = 'text', $attrs = '' ) use ( $old ) {
			$err = eo_res_flash_error( $name );
			$id  = 'res-' . $name;
			$out = '<div class="field' . ( $err ? ' field--error' : '' ) . '"><label class="field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			if ( 'textarea' === $type ) {
				$out .= '<textarea class="input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3" maxlength="500" ' . $attrs . '>' . esc_textarea( $old[ $name ] ?? '' ) . '</textarea>';
			} else {
				$out .= '<input class="input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" type="' . esc_attr( $type ) . '" value="' . esc_attr( $old[ $name ] ?? '' ) . '" ' . $attrs . ' aria-describedby="' . esc_attr( $id ) . '-error">';
			}
			$out .= '<p class="field__error" id="' . esc_attr( $id ) . '-error" data-field-error="' . esc_attr( $name ) . '">' . esc_html( $err ) . '</p></div>';
			return $out;
		};
		ob_start();
		?>
		<form class="res-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-res-form
			data-rest="<?php echo esc_url( rest_url( 'eo/v1/' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'eo_reserve' ) ); ?>" data-wp-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>">
			<input type="hidden" name="action" value="eo_reserve">
			<input type="hidden" name="_eo_nonce" value="<?php echo esc_attr( wp_create_nonce( 'eo_reserve' ) ); ?>">

			<div class="res-form__error notice notice--error" role="alert" data-res-error <?php echo $error ? '' : 'hidden'; ?>><?php echo esc_html( $error ); ?></div>

			<div class="res-form__row">
				<div class="field">
					<label class="field__label" for="res-date"><?php esc_html_e( 'Date', 'eo-reservations' ); ?></label>
					<input class="input" type="date" id="res-date" name="date" required min="<?php echo esc_attr( $now->format( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( $max ); ?>" value="<?php echo esc_attr( $old['date'] ?? $first ); ?>" data-res-date>
				</div>
				<div class="field">
					<label class="field__label" for="res-party"><?php esc_html_e( 'Party size', 'eo-reservations' ); ?></label>
					<select class="input" id="res-party" name="party" required data-res-party aria-describedby="res-party-hint">
						<?php for ( $i = 1; $i <= $s->max_party; $i++ ) : ?>
							<option value="<?php echo (int) $i; ?>" <?php selected( (int) ( $old['party'] ?? 2 ), $i ); ?>><?php echo esc_html( sprintf( /* translators: %d guests */ _n( '%d guest', '%d guests', $i, 'eo-reservations' ), $i ) ); ?></option>
						<?php endfor; ?>
					</select>
					<p class="field__hint" id="res-party-hint">
						<?php
						printf(
							/* translators: 1: max party, 2: link */
							wp_kses_post( __( 'More than %1$d? See <a href="%2$s">private dining</a>.', 'eo-reservations' ) ),
							(int) $s->max_party,
							esc_url( home_url( '/events/' ) )
						);
						?>
					</p>
				</div>
			</div>

			<fieldset class="res-times<?php echo eo_res_flash_error( 'time' ) ? ' field--error' : ''; ?>">
				<legend class="field__label"><?php esc_html_e( 'Time', 'eo-reservations' ); ?></legend>
				<div class="slot-grid" data-res-slots>
					<?php // Without JavaScript: every possible time; the server checks availability. ?>
					<label class="screen-reader-text" for="res-time-fallback"><?php esc_html_e( 'Time', 'eo-reservations' ); ?></label>
					<select class="input" id="res-time-fallback" name="time" required>
						<?php for ( $m = 12 * 60; $m <= 21 * 60 + 45; $m += $s->slot_length ) : ?>
							<?php $t = EO\Reservations\Availability::hhmm( $m ); ?>
							<option value="<?php echo esc_attr( $t ); ?>" <?php selected( $old['time'] ?? '19:00', $t ); ?>><?php echo esc_html( eo_res_format_time( $t ) ); ?></option>
						<?php endfor; ?>
					</select>
				</div>
				<p class="res-times__status" role="status" aria-live="polite" data-res-slots-status></p>
				<p class="field__error" data-field-error="time"><?php echo esc_html( eo_res_flash_error( 'time' ) ); ?></p>
			</fieldset>

			<div class="res-form__row">
				<?php echo $field( 'name', __( 'Name', 'eo-reservations' ), 'text', 'required maxlength="80" autocomplete="name"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo $field( 'email', __( 'Email', 'eo-reservations' ), 'email', 'required maxlength="120" autocomplete="email"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo $field( 'phone', __( 'Phone', 'eo-reservations' ), 'tel', 'required maxlength="30" autocomplete="tel" inputmode="tel"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php echo $field( 'notes', __( 'Special requests (optional)', 'eo-reservations' ), 'textarea', 'placeholder="' . esc_attr__( 'Allergies, a birthday, a quiet corner…', 'eo-reservations' ) . '"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<p class="demo-notice"><span class="demo-notice__tag"><?php esc_html_e( 'Demo restaurant, fictional brand.', 'eo-reservations' ); ?></span> <?php esc_html_e( 'No real booking is made and no email is sent.', 'eo-reservations' ); ?></p>
			<button class="btn btn--ember btn--large" type="submit" data-res-submit><?php esc_html_e( 'Confirm booking', 'eo-reservations' ); ?></button>
		</form>
		<?php
		return ob_get_clean();
	}
);

add_shortcode(
	'eo_manage_reservation',
	function () {
		eo_res_enqueue();
		// phpcs:disable WordPress.Security.NonceVerification
		$token  = isset( $_GET['token'] ) ? sanitize_key( wp_unslash( $_GET['token'] ) ) : '';
		$is_new = ! empty( $_GET['new'] );
		$flash  = isset( $_GET['eo_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['eo_msg'] ) ) : '';
		// phpcs:enable
		$b = eo_res_get_by_token( $token );
		ob_start();
		if ( ! $b ) {
			?>
			<div class="res-manage res-manage--missing">
				<p><?php esc_html_e( 'We could not find that reservation. Check the link from your confirmation, or make a new booking.', 'eo-reservations' ); ?></p>
				<a class="btn btn--ember" href="<?php echo esc_url( home_url( '/reservations/' ) ); ?>"><?php esc_html_e( 'Book a table', 'eo-reservations' ); ?></a>
			</div>
			<?php
			return ob_get_clean();
		}
		$labels     = eo_res_status_labels();
		$future     = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $b['date'] . ' ' . $b['time'], wp_timezone() ) > eo_res_now();
		$can_cancel = 'confirmed' === $b['status'] && $future;
		?>
		<div class="res-manage" data-res-manage data-rest="<?php echo esc_url( rest_url( 'eo/v1/' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'eo_reserve' ) ); ?>" data-wp-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>" data-token="<?php echo esc_attr( $b['token'] ); ?>">
			<?php if ( $is_new && 'confirmed' === $b['status'] ) : ?>
				<div class="res-confirm" tabindex="-1" data-res-confirm>
					<p class="eyebrow"><?php esc_html_e( 'Booking confirmed', 'eo-reservations' ); ?></p>
					<h2 class="res-confirm__title"><?php esc_html_e( 'Your table is waiting by the fire.', 'eo-reservations' ); ?></h2>
					<p><?php esc_html_e( 'Keep this page’s link: it is the only way to change or cancel. In a real restaurant we would email it to you; here it is written to the Email log instead.', 'eo-reservations' ); ?></p>
				</div>
			<?php endif; ?>
			<?php if ( $flash ) : ?>
				<p class="notice notice--success" role="status"><?php echo esc_html( $flash ); ?></p>
			<?php endif; ?>
			<dl class="res-details">
				<div><dt><?php esc_html_e( 'When', 'eo-reservations' ); ?></dt><dd><?php echo esc_html( eo_res_format_date( $b['date'] ) . ', ' . eo_res_format_time( $b['time'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Guests', 'eo-reservations' ); ?></dt><dd><?php echo (int) $b['party']; ?></dd></div>
				<div><dt><?php esc_html_e( 'Name', 'eo-reservations' ); ?></dt><dd><?php echo esc_html( $b['name'] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Status', 'eo-reservations' ); ?></dt><dd data-res-status><?php echo esc_html( $labels[ $b['status'] ] ?? $b['status'] ); ?></dd></div>
				<?php if ( $b['notes'] ) : ?>
					<div><dt><?php esc_html_e( 'Requests', 'eo-reservations' ); ?></dt><dd><?php echo esc_html( $b['notes'] ); ?></dd></div>
				<?php endif; ?>
			</dl>
			<div class="field">
				<label class="field__label" for="res-manage-link"><?php esc_html_e( 'Your manage link', 'eo-reservations' ); ?></label>
				<div class="copy-row">
					<input class="input" id="res-manage-link" type="text" readonly value="<?php echo esc_url( eo_res_manage_url( $b['token'] ) ); ?>" data-res-link>
					<button class="btn btn--ghost" type="button" data-res-copy><?php esc_html_e( 'Copy link', 'eo-reservations' ); ?></button>
				</div>
			</div>
			<?php if ( $can_cancel ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="res-cancel" data-res-cancel>
					<input type="hidden" name="action" value="eo_cancel_reservation">
					<input type="hidden" name="token" value="<?php echo esc_attr( $b['token'] ); ?>">
					<input type="hidden" name="_eo_nonce" value="<?php echo esc_attr( wp_create_nonce( 'eo_reserve' ) ); ?>">
					<button class="btn btn--danger" type="submit"><?php esc_html_e( 'Cancel this reservation', 'eo-reservations' ); ?></button>
				</form>
			<?php endif; ?>
			<p class="res-manage__msg" role="status" aria-live="polite" data-res-msg></p>
		</div>
		<?php
		return ob_get_clean();
	}
);

/**
 * No-JS booking fallback.
 */
function eo_res_handle_post() {
	$back = home_url( '/reservations/' );
	if ( ! isset( $_POST['_eo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_eo_nonce'] ) ), 'eo_reserve' ) ) {
		wp_safe_redirect( add_query_arg( 'eo_error', rawurlencode( __( 'Your session expired. Please try again.', 'eo-reservations' ) ), $back ) );
		exit;
	}
	$in = array();
	foreach ( array( 'date', 'time', 'party', 'name', 'email', 'phone' ) as $k ) {
		$in[ $k ] = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
	}
	$in['notes'] = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';
	$limit       = eo_res_rate_limit( 'book' );
	if ( is_wp_error( $limit ) ) {
		wp_safe_redirect( add_query_arg( 'eo_error', rawurlencode( $limit->get_error_message() ), $back ) );
		exit;
	}
	$result = eo_res_service()->book( $in );
	if ( ! $result->ok ) {
		$old = $in;
		unset( $old['notes'] );
		wp_safe_redirect(
			add_query_arg(
				array(
					'eo_error'  => rawurlencode( $result->message ),
					'eo_errors' => base64_encode( wp_json_encode( $result->fields ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
					'eo_old'    => array_map( 'rawurlencode', $old ),
				),
				$back
			)
		);
		exit;
	}
	eo_res_notify( $result->booking, 'confirmed' );
	wp_safe_redirect( eo_res_manage_url( $result->booking['token'], true ) );
	exit;
}
add_action( 'admin_post_nopriv_eo_reserve', 'eo_res_handle_post' );
add_action( 'admin_post_eo_reserve', 'eo_res_handle_post' );

/**
 * No-JS cancel fallback.
 */
function eo_res_handle_cancel() {
	$token = isset( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';
	if ( ! isset( $_POST['_eo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_eo_nonce'] ) ), 'eo_reserve' ) ) {
		wp_safe_redirect( eo_res_manage_url( $token ) );
		exit;
	}
	$result = eo_res_service()->cancel( $token );
	if ( $result->ok ) {
		eo_res_notify( eo_res_get_by_token( $token ), 'cancelled' );
	}
	wp_safe_redirect( add_query_arg( 'eo_msg', rawurlencode( $result->ok ? __( 'Your reservation has been cancelled.', 'eo-reservations' ) : $result->message ), eo_res_manage_url( $token ) ) );
	exit;
}
add_action( 'admin_post_nopriv_eo_cancel_reservation', 'eo_res_handle_cancel' );
add_action( 'admin_post_eo_cancel_reservation', 'eo_res_handle_cancel' );
