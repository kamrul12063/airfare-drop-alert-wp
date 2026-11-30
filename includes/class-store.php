<?php
/**
 * Tables and queries.
 *
 * @package AirfareDropAlert
 */

namespace AFD;

defined( 'ABSPATH' ) || exit;

class Store {

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'afd_' . $name;
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c  = $wpdb->get_charset_collate();
		$tk = self::t( 'tickets' );
		$pr = self::t( 'prices' );
		dbDelta(
			"CREATE TABLE $tk (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				customer VARCHAR(100) NOT NULL,
				telegram_chat VARCHAR(40) NOT NULL DEFAULT '',
				origin CHAR(3) NOT NULL,
				destination CHAR(3) NOT NULL,
				departure DATE NOT NULL,
				carrier VARCHAR(3) NOT NULL,
				flights VARCHAR(60) NOT NULL,
				cabin VARCHAR(20) NOT NULL DEFAULT 'ECONOMY',
				paid DECIMAL(10,2) NOT NULL,
				currency CHAR(3) NOT NULL DEFAULT 'USD',
				change_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY departure (departure)
			) $c;"
		);
		dbDelta(
			"CREATE TABLE $pr (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				ticket_id BIGINT UNSIGNED NOT NULL,
				checked_at DATETIME NOT NULL,
				price DECIMAL(10,2) NULL,
				alerted TINYINT(1) NOT NULL DEFAULT 0,
				message TEXT NULL,
				PRIMARY KEY  (id),
				KEY ticket (ticket_id, checked_at)
			) $c;"
		);
	}

	public static function settings() {
		return wp_parse_args(
			get_option( 'afd_settings', array() ),
			array(
				'api_key' => '',
				'min_pct' => 5,
				'min_net' => 30,
			)
		);
	}

	public static function add_ticket( array $d ) {
		global $wpdb;
		$d['created_at'] = current_time( 'mysql' );
		$wpdb->insert( self::t( 'tickets' ), $d );
		return (int) $wpdb->insert_id;
	}

	public static function delete_ticket( $id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'prices' ), array( 'ticket_id' => $id ) );
		$wpdb->delete( self::t( 'tickets' ), array( 'id' => $id ) );
	}

	/** Upcoming tickets with their latest price. */
	public static function tickets( $upcoming_only = true ) {
		global $wpdb;
		$tk    = self::t( 'tickets' );
		$pr    = self::t( 'prices' );
		$where = $upcoming_only ? $wpdb->prepare( 'WHERE t.departure >= %s', current_time( 'Y-m-d' ) ) : '';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results(
			"SELECT t.*,
				(SELECT p.price FROM $pr p WHERE p.ticket_id = t.id ORDER BY p.checked_at DESC LIMIT 1) AS last_price,
				(SELECT p.checked_at FROM $pr p WHERE p.ticket_id = t.id ORDER BY p.checked_at DESC LIMIT 1) AS last_check,
				(SELECT COUNT(*) FROM $pr p WHERE p.ticket_id = t.id AND p.alerted = 1) AS alerts
			 FROM $tk t $where ORDER BY t.departure",
			ARRAY_A
		);
	}

	public static function ticket( $id ) {
		global $wpdb;
		$tk = self::t( 'tickets' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tk WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function history( $id ) {
		global $wpdb;
		$pr = self::t( 'prices' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT checked_at, price, alerted, message FROM $pr WHERE ticket_id = %d ORDER BY checked_at", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function log_check( $ticket_id, $price, $alerted, $message ) {
		global $wpdb;
		$wpdb->insert(
			self::t( 'prices' ),
			array(
				'ticket_id'  => $ticket_id,
				'checked_at' => current_time( 'mysql' ),
				'price'      => $price,
				'alerted'    => $alerted ? 1 : 0,
				'message'    => $message,
			)
		);
	}

	/** Lowest price that already triggered an alert (to avoid repeats). */
	public static function lowest_alerted( $ticket_id ) {
		global $wpdb;
		$pr = self::t( 'prices' );
		$v  = $wpdb->get_var( $wpdb->prepare( "SELECT MIN(price) FROM $pr WHERE ticket_id = %d AND alerted = 1", $ticket_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return null === $v ? null : (float) $v;
	}
}
