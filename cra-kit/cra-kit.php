<?php
/**
 * Plugin Name:       CRA Kit
 * Plugin URI:        https://github.com/fernandotellado/cra-kit
 * Description:       Component list (SBOM), due diligence report and Cyber Resilience Act deadlines for the plugins and themes you sell.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Fernando Tellado
 * Author URI:        https://ayudawp.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cra-kit
 * Update URI:        https://github.com/fernandotellado/cra-kit
 *
 * @package AyudaWP\CraKit
 */

if ( ! defined( 'AYUDAWP_CRAKIT_VERSION' ) ) {
	define( 'AYUDAWP_CRAKIT_VERSION', '1.0.0' );
}

if ( ! defined( 'ABSPATH' ) ) {
	// Command line use, for continuous integration: php cra-kit.php sbom <folder>.
	// It only runs from the PHP CLI and when this file is the script being run.
	if ( 'cli' === PHP_SAPI && isset( $argv[0] ) && realpath( (string) $argv[0] ) === __FILE__ ) {
		if ( version_compare( PHP_VERSION, '7.4.0', '<' ) ) {
			fwrite( STDERR, "CRA Kit needs PHP 7.4 or later.\n" );
			exit( 1 );
		}
		define( 'AYUDAWP_CRAKIT_CLI', true );
		require __DIR__ . '/includes/engine.php';
		require __DIR__ . '/includes/class-ayudawp-crakit-deadlines.php';
		require __DIR__ . '/includes/class-ayudawp-crakit-cli.php';
		exit( \AyudaWP\CraKit\Cli::main( $argv ) );
	}
	exit;
}

define( 'AYUDAWP_CRAKIT_FILE', __FILE__ );
define( 'AYUDAWP_CRAKIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'AYUDAWP_CRAKIT_URL', plugin_dir_url( __FILE__ ) );

add_action( 'init', 'ayudawp_crakit_load_textdomain' );
add_action( 'plugins_loaded', 'ayudawp_crakit_init' );

/**
 * Loads the bundled translations. The plugin is distributed from GitHub, not
 * from WordPress.org, so they are not delivered by translate.wordpress.org.
 */
function ayudawp_crakit_load_textdomain() {
	load_plugin_textdomain( 'cra-kit', false, dirname( plugin_basename( AYUDAWP_CRAKIT_FILE ) ) . '/languages' );
}

/**
 * Starts the admin screen. Nothing runs on the front end.
 */
function ayudawp_crakit_init() {
	if ( ! is_admin() ) {
		return;
	}
	require_once AYUDAWP_CRAKIT_DIR . 'includes/class-ayudawp-crakit-admin.php';
	\AyudaWP\CraKit\Admin::instance();
}
