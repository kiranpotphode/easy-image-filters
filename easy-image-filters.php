<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              http://kiranpotphode.com/
 * @since             1.0.0
 * @package           Easy_Image_Filters
 *
 * @wordpress-plugin
 * Plugin Name:       Easy Image Filters
 * Plugin URI:        https://wordpress.org/plugins/easy-image-filters
 * Description:       Apply filters and effects to Media Library images and save the result as a new image, without changing the original.
 * Version:           1.1.0-beta.1
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Kiran Potphode
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       easy-image-filters
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Plugin version; keep it equal to the header's Version (the release workflow checks).
 */
define( 'EASY_IMAGE_FILTERS_VERSION', '1.1.0-beta.1' );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-easy-image-filters-activator.php
 */
function easy_image_filters_activate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-easy-image-filters-activator.php';
	Easy_Image_Filters_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-easy-image-filters-deactivator.php
 */
function easy_image_filters_deactivate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-easy-image-filters-deactivator.php';
	Easy_Image_Filters_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'easy_image_filters_activate' );
register_deactivation_hook( __FILE__, 'easy_image_filters_deactivate' );

/**
 * The core plugin class that is used to define internationalization and
 * admin-specific hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-easy-image-filters.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function easy_image_filters_run() {

	$plugin = new Easy_Image_Filters();
	$plugin->run();
}
easy_image_filters_run();
