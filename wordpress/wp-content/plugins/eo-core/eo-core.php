<?php
/**
 * Plugin Name: Ember & Oak Core
 * Description: Dish post type, demo content seeding, WooCommerce pickup ordering, gift cards, SEO and schema for Ember & Oak (demo restaurant, fictional brand).
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Digital X (demo)
 * License: GPL-2.0-or-later
 * Text Domain: eo-core
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

define( 'EO_CORE_VERSION', '1.0.0' );
define( 'EO_CORE_DIR', __DIR__ );
define( 'EO_CORE_URL', plugin_dir_url( __FILE__ ) );

require EO_CORE_DIR . '/src/PickupSlots.php';
require EO_CORE_DIR . '/includes/info.php';
require EO_CORE_DIR . '/includes/dishes.php';
require EO_CORE_DIR . '/includes/seeder.php';
require EO_CORE_DIR . '/includes/seo.php';
require EO_CORE_DIR . '/includes/schema.php';
require EO_CORE_DIR . '/includes/events.php';
require EO_CORE_DIR . '/includes/mail.php';

add_action(
	'plugins_loaded',
	function () {
		if ( class_exists( 'WooCommerce' ) ) {
			require EO_CORE_DIR . '/includes/woo-pickup.php';
			require EO_CORE_DIR . '/includes/woo-modifiers.php';
			require EO_CORE_DIR . '/includes/giftcards.php';
			require EO_CORE_DIR . '/includes/test-mode.php';
		}
	},
	20
);

register_activation_hook(
	__FILE__,
	function () {
		eo_register_content_types();
		flush_rewrite_rules();
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'eo', 'EO_CLI_Command' );
}
