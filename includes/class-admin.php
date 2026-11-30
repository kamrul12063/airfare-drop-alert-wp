<?php
/**
 * Admin: Tickets list + add form, ticket price history, Settings.
 *
 * @package AirfareDropAlert
 */

namespace AFD;

defined( 'ABSPATH' ) || exit;

class Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_afd_add', array( __CLASS__, 'handle_add' ) );
		add_action( 'admin_post_afd_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_menu_page( 'Airfare Alerts', 'Airfare Alerts', 'manage_options', 'afd', array( __CLASS__, 'page_tickets' ), 'dashicons-airplane', 28 );
		add_submenu_page( 'afd', 'Tickets', 'Tickets', 'manage_options', 'afd', array( __CLASS__, 'page_tickets' ) );
		add_submenu_page( 'afd', 'Settings', 'Settings', 'manage_options', 'afd-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, 'afd' ) ) {
			return;
		}
		wp_enqueue_style( 'afd-admin', AFD_URL . 'assets/admin.css', array(), AFD_VERSION );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['ticket'] ) ) {
			wp_enqueue_script( 'chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', array(), '4.4.1', true );
		}
	}

	public static function page_tickets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id = isset( $_GET['ticket'] ) ? absint( $_GET['ticket'] ) : 0;
		if ( $id ) {
			$t       = Store::ticket( $id );
			$history = Store::history( $id );
			include AFD_DIR . 'admin/views/ticket.php';
			return;
		}
		$rows = Store::tickets( false );
		include AFD_DIR . 'admin/views/tickets.php';
	}

	public static function page_settings() {
		include AFD_DIR . 'admin/views/settings.php';
	}

	public static function register_settings() {
		register_setting(
			'afd_settings',
			'afd_settings',
			array(
				'sanitize_callback' => function ( $in ) {
					return array(
						'api_key' => sanitize_text_field( $in['api_key'] ?? '' ),
						'min_pct' => max( 0, (float) ( $in['min_pct'] ?? 5 ) ),
						'min_net' => max( 0, (float) ( $in['min_net'] ?? 30 ) ),
					);
				},
			)
		);
	}

	private static function back( $key, $text ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'afd', $key => rawurlencode( $text ) ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_add() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'afd_add' );
		$p       = wp_unslash( $_POST );
		$origin  = strtoupper( sanitize_text_field( $p['origin'] ?? '' ) );
		$dest    = strtoupper( sanitize_text_field( $p['destination'] ?? '' ) );
		$flights = Logic::clean_flights( $p['flights'] ?? '' );
		$date    = sanitize_text_field( $p['departure'] ?? '' );
		if ( ! Logic::valid_iata( $origin ) || ! Logic::valid_iata( $dest ) ) {
			self::back( 'afd_err', 'Use 3-letter airport codes, e.g. DAC and YYZ.' );
		}
		if ( '' === $flights ) {
			self::back( 'afd_err', 'Flight numbers look wrong. Example: EK585,EK241' );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			self::back( 'afd_err', 'Pick the departure date.' );
		}
		Store::add_ticket(
			array(
				'customer'      => sanitize_text_field( $p['customer'] ?? '' ),
				'telegram_chat' => preg_replace( '/[^\d-]/', '', (string) ( $p['telegram_chat'] ?? '' ) ),
				'origin'        => $origin,
				'destination'   => $dest,
				'departure'     => $date,
				'carrier'       => substr( $flights, 0, 2 ),
				'flights'       => $flights,
				'cabin'         => in_array( $p['cabin'] ?? '', array( 'ECONOMY', 'PREMIUM_ECONOMY', 'BUSINESS', 'FIRST' ), true ) ? $p['cabin'] : 'ECONOMY',
				'paid'          => max( 0, (float) ( $p['paid'] ?? 0 ) ),
				'currency'      => strtoupper( substr( sanitize_text_field( $p['currency'] ?? 'USD' ), 0, 3 ) ),
				'change_fee'    => max( 0, (float) ( $p['change_fee'] ?? 0 ) ),
			)
		);
		self::back( 'afd_msg', 'Ticket added. It will be checked on the next run.' );
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'afd_delete' );
		Store::delete_ticket( absint( $_POST['id'] ?? 0 ) );
		self::back( 'afd_msg', 'Ticket removed.' );
	}
}
