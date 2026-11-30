<?php
/**
 * @package AirfareDropAlert
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}afd_tickets, {$wpdb->prefix}afd_prices" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
delete_option( 'afd_settings' );
