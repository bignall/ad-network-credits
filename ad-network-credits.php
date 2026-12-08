<?php
/**
 * Plugin Name:       Ad Network Credits
 * Description:       Credits and an ad exchange for Ad Network: members earn credits, spend them to run their ads, and show each other's ads on their own websites.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  ad-network
 * Author:            RB Creative Solutions
 * Author URI:        https://rbcreativesolutions.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ad-network-credits
 *
 * @package AdNetworkCredits
 */

defined( 'ABSPATH' ) || exit;

// Keep this file PHP 5.6-compatible so old hosts get a notice instead of a parse error.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Ad Network Credits requires PHP 8.1 or newer.', 'ad-network-credits' ) . '</p></div>';
		}
	);
	return;
}

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Ad Network Credits is missing its dependencies. Run "composer install" in the plugin folder, or install a release zip.', 'ad-network-credits' ) . '</p></div>';
		}
	);
	return;
}

if ( file_exists( __DIR__ . '/vendor-prefixed/autoload.php' ) ) {
	require_once __DIR__ . '/vendor-prefixed/autoload.php';
}
require_once __DIR__ . '/vendor/autoload.php';

define( 'ADN_CREDITS_FILE', __FILE__ );

AdNetworkCredits\Bootstrap::plugin( __FILE__ )->boot();
