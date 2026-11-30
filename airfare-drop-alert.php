<?php
/**
 * Plugin Name:       Airfare Drop Alert
 * Description:       Backend for tracking customers' bought air tickets: ticket list, price history chart, alert rules and a REST API for the Python price checker.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Kamrul Hasan
 * License:           GPL-2.0-or-later
 * Text Domain:       airfare-drop-alert
 *
 * @package AirfareDropAlert
 */

defined( 'ABSPATH' ) || exit;

define( 'AFD_VERSION', '1.0.0' );
define( 'AFD_DIR', plugin_dir_path( __FILE__ ) );
define( 'AFD_URL', plugin_dir_url( __FILE__ ) );

require_once AFD_DIR . 'includes/class-logic.php';
require_once AFD_DIR . 'includes/class-store.php';
require_once AFD_DIR . 'includes/class-rest.php';
require_once AFD_DIR . 'includes/class-admin.php';

register_activation_hook(
	__FILE__,
	function () {
		\AFD\Store::install();
		$s = get_option( 'afd_settings', array() );
		if ( empty( $s['api_key'] ) ) {
			$s['api_key'] = wp_generate_password( 32, false );
			update_option( 'afd_settings', $s );
		}
	}
);

add_action( 'rest_api_init', array( '\AFD\Rest', 'register' ) );
if ( is_admin() ) {
	\AFD\Admin::init();
}
