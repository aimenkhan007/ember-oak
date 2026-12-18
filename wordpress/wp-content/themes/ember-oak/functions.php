<?php
/**
 * Ember & Oak theme bootstrap.
 *
 * Demo restaurant, fictional brand.
 *
 * @package EmberOak
 */

defined( 'ABSPATH' ) || exit;

define( 'EO_THEME_VERSION', '1.0.0' );
define( 'EO_THEME_DIR', get_template_directory() );
define( 'EO_THEME_URI', get_template_directory_uri() );

require EO_THEME_DIR . '/inc/setup.php';
require EO_THEME_DIR . '/inc/assets.php';
require EO_THEME_DIR . '/inc/images.php';
require EO_THEME_DIR . '/inc/template-tags.php';
require EO_THEME_DIR . '/inc/woocommerce.php';
