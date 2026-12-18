<?php
/**
 * Plugin Name: Ember & Oak Reservations
 * Description: Table reservations for Ember & Oak (demo restaurant, fictional brand): own database table, availability rules, REST API, accessible booking form, admin day view, CSV export and an email log (no email is ever sent).
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Digital X (demo)
 * License: GPL-2.0-or-later
 * Text Domain: eo-reservations
 *
 * @package EOReservations
 */

defined( 'ABSPATH' ) || exit;

define( 'EO_RES_VERSION', '1.0.0' );
define( 'EO_RES_DB_VERSION', '1' );
define( 'EO_RES_DIR', __DIR__ );
define( 'EO_RES_URL', plugin_dir_url( __FILE__ ) );

require EO_RES_DIR . '/src/Settings.php';
require EO_RES_DIR . '/src/Availability.php';
require EO_RES_DIR . '/src/BookingResult.php';
require EO_RES_DIR . '/src/Store.php';
require EO_RES_DIR . '/src/BookingService.php';
require EO_RES_DIR . '/includes/install.php';
require EO_RES_DIR . '/includes/class-wpdb-store.php';
require EO_RES_DIR . '/includes/functions.php';
require EO_RES_DIR . '/includes/mail-log.php';
require EO_RES_DIR . '/includes/rest.php';
require EO_RES_DIR . '/includes/frontend.php';
if ( is_admin() ) {
	require EO_RES_DIR . '/includes/admin.php';
}

register_activation_hook( __FILE__, 'eo_res_install' );
add_action( 'plugins_loaded', 'eo_res_maybe_upgrade' );
