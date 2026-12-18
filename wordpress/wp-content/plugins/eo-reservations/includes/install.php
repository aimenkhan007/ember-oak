<?php
/**
 * Database tables (dbDelta).
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Table names.
 *
 * @return array{reservations:string,locks:string,mail:string}
 */
function eo_res_tables() {
	global $wpdb;
	return array(
		'reservations' => $wpdb->prefix . 'eo_reservations',
		'locks'        => $wpdb->prefix . 'eo_res_locks',
		'mail'         => $wpdb->prefix . 'eo_email_log',
	);
}

/**
 * Create or update the tables.
 */
function eo_res_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t       = eo_res_tables();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$t['reservations']} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  res_date date NOT NULL,
  res_time char(5) NOT NULL,
  party_size tinyint(3) unsigned NOT NULL,
  name varchar(80) NOT NULL,
  email varchar(120) NOT NULL,
  phone varchar(30) NOT NULL,
  notes text NULL,
  status varchar(20) NOT NULL DEFAULT 'confirmed',
  token char(32) NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token (token),
  KEY res_date_status (res_date,status)
) $charset;"
	);
	dbDelta(
		"CREATE TABLE {$t['locks']} (
  lock_key varchar(64) NOT NULL,
  expires_at bigint(20) NOT NULL,
  PRIMARY KEY  (lock_key)
) $charset;"
	);
	dbDelta(
		"CREATE TABLE {$t['mail']} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  logged_at datetime NOT NULL,
  to_addr text NOT NULL,
  subject varchar(255) NOT NULL,
  body longtext NOT NULL,
  headers text NULL,
  PRIMARY KEY  (id),
  KEY logged_at (logged_at)
) $charset;"
	);
	update_option( 'eo_res_db_version', EO_RES_DB_VERSION );
	if ( false === get_option( 'eo_res_settings' ) ) {
		update_option( 'eo_res_settings', eo_res_default_settings() );
	}
}

/**
 * Install when the stored schema version is behind (covers mounted plugins that skip activation).
 */
function eo_res_maybe_upgrade() {
	if ( get_option( 'eo_res_db_version' ) !== EO_RES_DB_VERSION ) {
		eo_res_install();
	}
}

/**
 * Defaults: the restaurant's hours from eo-core when available.
 *
 * @return array<string, mixed>
 */
function eo_res_default_settings() {
	$hours = function_exists( 'eo_hours_by_weekday' ) ? eo_hours_by_weekday() : array(
		1 => null,
		2 => array( '17:00', '22:00' ),
		3 => array( '17:00', '22:00' ),
		4 => array( '17:00', '22:00' ),
		5 => array( '17:00', '23:00' ),
		6 => array( '12:00', '23:00' ),
		7 => array( '12:00', '21:00' ),
	);
	return array(
		'hours'          => $hours,
		'slot_length'    => 15,
		'capacity'       => 40,
		'max_party'      => 8,
		'duration'       => 90,
		'last_seating'   => 75,
		'min_notice'     => 60,
		'max_days_ahead' => 60,
		'closed_dates'   => array(),
	);
}
