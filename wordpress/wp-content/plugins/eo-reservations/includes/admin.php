<?php
/**
 * Admin: day view with status changes, CSV export, settings and the Email log.
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Reservations', 'eo-reservations' ), __( 'Reservations', 'eo-reservations' ), 'edit_posts', 'eo-reservations', 'eo_res_admin_day', 'dashicons-calendar-alt', 22 );
		add_submenu_page( 'eo-reservations', __( 'Day view', 'eo-reservations' ), __( 'Day view', 'eo-reservations' ), 'edit_posts', 'eo-reservations', 'eo_res_admin_day' );
		add_submenu_page( 'eo-reservations', __( 'Reservation settings', 'eo-reservations' ), __( 'Settings', 'eo-reservations' ), 'manage_options', 'eo-res-settings', 'eo_res_admin_settings' );
		add_submenu_page( 'eo-reservations', __( 'Email log', 'eo-reservations' ), __( 'Email log', 'eo-reservations' ), 'edit_posts', 'eo-res-email-log', 'eo_res_admin_mail' );
	}
);

add_action(
	'admin_head',
	function () {
		$screen = get_current_screen();
		if ( $screen && str_contains( (string) $screen->id, 'eo-res' ) ) {
			echo '<style>.eo-res-summary{display:flex;gap:12px;flex-wrap:wrap;margin:12px 0}.eo-res-summary span{background:#fff;border:1px solid #c3c4c7;padding:6px 10px;border-radius:4px}.eo-res-status{min-width:120px}.eo-demo{background:#fff7e6;border-left:4px solid #E4572E;padding:8px 12px}.eo-mail-body{white-space:pre-wrap;max-width:60ch}</style>';
		}
	}
);

/**
 * Bookings for a date (all statuses).
 *
 * @param string $date Date.
 * @return array<int, array<string, mixed>>
 */
function eo_res_admin_rows( $date ) {
	global $wpdb;
	$table = eo_res_tables()['reservations'];
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE res_date = %s ORDER BY res_time ASC, id ASC", $date ), ARRAY_A ); // phpcs:ignore WordPress.DB
}

/**
 * Day view.
 */
function eo_res_admin_day() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$date = isset( $_GET['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['date'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : eo_res_now()->format( 'Y-m-d' );
	$d    = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
	$rows = eo_res_admin_rows( $date );
	$base = admin_url( 'admin.php?page=eo-reservations' );
	$s    = eo_res_settings();
	$act  = array_filter( $rows, fn( $r ) => in_array( $r['status'], array( 'confirmed', 'seated', 'completed' ), true ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Reservations: day view', 'eo-reservations' ); ?></h1>
		<p class="eo-demo"><?php esc_html_e( 'Demo restaurant, fictional brand. These bookings are test data.', 'eo-reservations' ); ?></p>
		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Status updated.', 'eo-reservations' ); ?></p></div>
		<?php endif; ?>
		<form method="get" style="display:flex;gap:8px;align-items:center">
			<input type="hidden" name="page" value="eo-reservations">
			<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $d->modify( '-1 day' )->format( 'Y-m-d' ), $base ) ); ?>">← <?php esc_html_e( 'Previous day', 'eo-reservations' ); ?></a>
			<label for="eo-day" class="screen-reader-text"><?php esc_html_e( 'Date', 'eo-reservations' ); ?></label>
			<input type="date" id="eo-day" name="date" value="<?php echo esc_attr( $date ); ?>">
			<button class="button"><?php esc_html_e( 'Show', 'eo-reservations' ); ?></button>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $d->modify( '+1 day' )->format( 'Y-m-d' ), $base ) ); ?>"><?php esc_html_e( 'Next day', 'eo-reservations' ); ?> →</a>
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=eo_res_export&date=' . $date ), 'eo_res_export' ) ); ?>"><?php esc_html_e( 'Export CSV (this day)', 'eo-reservations' ); ?></a>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=eo_res_export&date=all' ), 'eo_res_export' ) ); ?>"><?php esc_html_e( 'Export all upcoming', 'eo-reservations' ); ?></a>
		</form>
		<h2><?php echo esc_html( eo_res_format_date( $date ) ); ?></h2>
		<div class="eo-res-summary">
			<span><?php echo esc_html( sprintf( /* translators: %d */ __( '%d bookings', 'eo-reservations' ), count( $act ) ) ); ?></span>
			<span><?php echo esc_html( sprintf( /* translators: %d */ __( '%d covers', 'eo-reservations' ), array_sum( array_column( $act, 'party_size' ) ) ) ); ?></span>
			<span><?php echo esc_html( sprintf( /* translators: %d */ __( 'Capacity %d seats', 'eo-reservations' ), $s->capacity ) ); ?></span>
			<span><?php echo eo_res_availability()->isOpen( $d ) ? esc_html__( 'Open', 'eo-reservations' ) : esc_html__( 'Closed', 'eo-reservations' ); ?></span>
		</div>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Time', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'Guests', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'Name', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'Contact', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'Requests', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'Status', 'eo-reservations' ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="6"><?php esc_html_e( 'No reservations on this day.', 'eo-reservations' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><strong><?php echo esc_html( eo_res_format_time( $r['res_time'] ) ); ?></strong></td>
					<td><?php echo (int) $r['party_size']; ?></td>
					<td><?php echo esc_html( $r['name'] ); ?></td>
					<td><?php echo esc_html( $r['email'] ); ?><br><?php echo esc_html( $r['phone'] ); ?></td>
					<td><?php echo esc_html( (string) $r['notes'] ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px">
							<input type="hidden" name="action" value="eo_res_status">
							<input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
							<input type="hidden" name="date" value="<?php echo esc_attr( $date ); ?>">
							<?php wp_nonce_field( 'eo_res_status_' . (int) $r['id'] ); ?>
							<label class="screen-reader-text" for="eo-status-<?php echo (int) $r['id']; ?>"><?php esc_html_e( 'Status', 'eo-reservations' ); ?></label>
							<select class="eo-res-status" id="eo-status-<?php echo (int) $r['id']; ?>" name="status">
								<?php foreach ( eo_res_status_labels() as $k => $label ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $r['status'], $k ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<button class="button"><?php esc_html_e( 'Update', 'eo-reservations' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

add_action(
	'admin_post_eo_res_status',
	function () {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_admin_referer( 'eo_res_status_' . $id );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'eo-reservations' ) );
		}
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		if ( array_key_exists( $status, eo_res_status_labels() ) ) {
			( new EO_Res_Wpdb_Store() )->setStatus( $id, $status );
		}
		$date = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		wp_safe_redirect( admin_url( 'admin.php?page=eo-reservations&updated=1&date=' . rawurlencode( $date ) ) );
		exit;
	}
);

add_action(
	'admin_post_eo_res_export',
	function () {
		check_admin_referer( 'eo_res_export' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'eo-reservations' ) );
		}
		global $wpdb;
		$table = eo_res_tables()['reservations'];
		$date  = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : 'all';
		if ( 'all' === $date ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE res_date >= %s ORDER BY res_date, res_time", eo_res_now()->format( 'Y-m-d' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		} else {
			$rows = eo_res_admin_rows( $date );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="reservations-' . sanitize_file_name( $date ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $out, array( 'date', 'time', 'party_size', 'name', 'email', 'phone', 'notes', 'status', 'created_at' ) );
		foreach ( (array) $rows as $r ) {
			$line = array( $r['res_date'], $r['res_time'], $r['party_size'], $r['name'], $r['email'], $r['phone'], $r['notes'], $r['status'], $r['created_at'] );
			// Neutralise spreadsheet formulas in user input.
			$line = array_map( fn( $v ) => preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v, $line );
			fputcsv( $out, $line );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);

/**
 * Settings screen.
 */
function eo_res_admin_settings() {
	$s     = eo_res_settings();
	$days  = array( 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday' );
	$saved = isset( $_GET['saved'] ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Reservation settings', 'eo-reservations' ); ?></h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Settings saved.', 'eo-reservations' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="eo_res_settings">
			<?php wp_nonce_field( 'eo_res_settings' ); ?>
			<h2><?php esc_html_e( 'Opening hours', 'eo-reservations' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php foreach ( $days as $n => $label ) : ?>
					<?php $range = $s->hours[ $n ] ?? null; ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td>
							<label><input type="checkbox" name="closed[<?php echo (int) $n; ?>]" value="1" <?php checked( ! $range ); ?>> <?php esc_html_e( 'Closed', 'eo-reservations' ); ?></label>
							<label><?php esc_html_e( 'Opens', 'eo-reservations' ); ?> <input type="time" name="open[<?php echo (int) $n; ?>]" value="<?php echo esc_attr( $range[0] ?? '17:00' ); ?>"></label>
							<label><?php esc_html_e( 'Closes', 'eo-reservations' ); ?> <input type="time" name="close[<?php echo (int) $n; ?>]" value="<?php echo esc_attr( $range[1] ?? '22:00' ); ?>"></label>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<h2><?php esc_html_e( 'Rules', 'eo-reservations' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$fields = array(
					'slot_length'    => array( __( 'Slot length (minutes)', 'eo-reservations' ), 5, 60 ),
					'capacity'       => array( __( 'Seating capacity', 'eo-reservations' ), 1, 500 ),
					'max_party'      => array( __( 'Maximum party size online', 'eo-reservations' ), 1, 30 ),
					'duration'       => array( __( 'Table held for (minutes)', 'eo-reservations' ), 30, 300 ),
					'last_seating'   => array( __( 'Last seating before close (minutes)', 'eo-reservations' ), 0, 240 ),
					'min_notice'     => array( __( 'Minimum notice (minutes)', 'eo-reservations' ), 0, 1440 ),
					'max_days_ahead' => array( __( 'Bookings open (days ahead)', 'eo-reservations' ), 1, 365 ),
				);
				foreach ( $fields as $key => $f ) :
					?>
					<tr>
						<th scope="row"><label for="eo-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f[0] ); ?></label></th>
						<td><input type="number" id="eo-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" min="<?php echo (int) $f[1]; ?>" max="<?php echo (int) $f[2]; ?>" value="<?php echo (int) $s->{$key}; ?>"></td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><label for="eo-closed-dates"><?php esc_html_e( 'Closed dates', 'eo-reservations' ); ?></label></th>
					<td><textarea id="eo-closed-dates" name="closed_dates" rows="4" cols="30" aria-describedby="eo-closed-help"><?php echo esc_textarea( implode( "\n", $s->closed_dates ) ); ?></textarea><p class="description" id="eo-closed-help"><?php esc_html_e( 'One date per line, YYYY-MM-DD.', 'eo-reservations' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_eo_res_settings',
	function () {
		check_admin_referer( 'eo_res_settings' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'eo-reservations' ) );
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$hours = array();
		for ( $n = 1; $n <= 7; $n++ ) {
			$open        = sanitize_text_field( wp_unslash( $_POST['open'][ $n ] ?? '' ) );
			$close       = sanitize_text_field( wp_unslash( $_POST['close'][ $n ] ?? '' ) );
			$hours[ $n ] = ( empty( $_POST['closed'][ $n ] ) && preg_match( '/^\d{2}:\d{2}$/', $open ) && preg_match( '/^\d{2}:\d{2}$/', $close ) ) ? array( $open, $close ) : null;
		}
		$values = array( 'hours' => $hours );
		foreach ( array( 'slot_length', 'capacity', 'max_party', 'duration', 'last_seating', 'min_notice', 'max_days_ahead' ) as $k ) {
			$values[ $k ] = absint( $_POST[ $k ] ?? 0 );
		}
		$dates                  = preg_split( '/\s+/', sanitize_textarea_field( wp_unslash( $_POST['closed_dates'] ?? '' ) ) );
		$values['closed_dates'] = array_values( array_filter( (array) $dates, fn( $d ) => (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) );
		// phpcs:enable
		try {
			EO\Reservations\Settings::fromArray( $values ); // Validate.
			update_option( 'eo_res_settings', $values );
			$arg = 'saved=1';
		} catch ( InvalidArgumentException $e ) {
			$arg = 'error=1';
		}
		wp_safe_redirect( admin_url( 'admin.php?page=eo-res-settings&' . $arg ) );
		exit;
	}
);

/**
 * Email log screen.
 */
function eo_res_admin_mail() {
	global $wpdb;
	$table = eo_res_tables()['mail'];
	$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 100", ARRAY_A ); // phpcs:ignore WordPress.DB
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Email log', 'eo-reservations' ); ?></h1>
		<p class="eo-demo"><?php esc_html_e( 'This demo never sends email. Every message WordPress, WooCommerce or this plugin tries to send is stored here instead (latest 100).', 'eo-reservations' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="eo_res_clear_mail">
			<?php wp_nonce_field( 'eo_res_clear_mail' ); ?>
			<button class="button"><?php esc_html_e( 'Clear log', 'eo-reservations' ); ?></button>
		</form>
		<table class="widefat striped" style="margin-top:12px">
			<thead><tr><th><?php esc_html_e( 'Logged', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'To', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'Subject', 'eo-reservations' ); ?></th><th><?php esc_html_e( 'Message', 'eo-reservations' ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="4"><?php esc_html_e( 'Nothing logged yet.', 'eo-reservations' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( (array) $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( $r['logged_at'] ); ?></td>
					<td><?php echo esc_html( $r['to_addr'] ); ?></td>
					<td><?php echo esc_html( $r['subject'] ); ?></td>
					<td><details><summary><?php esc_html_e( 'Show', 'eo-reservations' ); ?></summary><div class="eo-mail-body"><?php echo esc_html( $r['body'] ); ?></div></details></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

add_action(
	'admin_post_eo_res_clear_mail',
	function () {
		check_admin_referer( 'eo_res_clear_mail' );
		if ( current_user_can( 'edit_posts' ) ) {
			global $wpdb;
			$wpdb->query( 'DELETE FROM ' . eo_res_tables()['mail'] ); // phpcs:ignore WordPress.DB
		}
		wp_safe_redirect( admin_url( 'admin.php?page=eo-res-email-log' ) );
		exit;
	}
);
