<?php
/**
 * Plugin Name: Pixi Image Gallery
 * Description: Pixi Image Gallery is a fast, responsive, and SEO-friendly WordPress gallery plugin with masonry layouts, lightbox, AJAX filtering, Elementor support, and modern image showcase features.
 * Plugin URI:  https://wordpress.org/plugins/pixi-image-gallery/
 * Version:     1.0.25
 * Author:      Esrat Sultana
 * Author URI:  https://esrat.net/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires PHP:      7.4
 * Elementor tested up to:     3.5.0
 * Elementor Pro tested up to: 3.5.0
 * Requires Plugins: elementor
 *
 * Text Domain: pixi-image-gallery
 *
 * @package Pixi_Image_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'PIXI_IMAGE_GALLERY_VERSION', '1.0.25' );

/**
 * Initiate the plugin's Elementor widgets once all plugins have loaded.
 *
 * @since 1.0.0
 */
function pixi_image_gallery() {
	// Load plugin file.
	require_once __DIR__ . '/includes/plugin.php';

	// Run the plugin.
	\Pixi_Image_Gallery\Plugin::instance();
}
add_action( 'plugins_loaded', 'pixi_image_gallery' );

/**
 * The core plugin class that is used to define admin-specific hooks and
 * public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/admin/class-pixi-image-gallery.php';

/**
 * The core plugin Helper Class
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/admin/class-pixi-helper.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function pixi_image_gallery_run() {
	$plugin = new Pixi_Image_Gallery();
	$plugin->run();
}
pixi_image_gallery_run();
