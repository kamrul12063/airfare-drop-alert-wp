<?php
/**
 * REST API for the Python price checker: /wp-json/airfare/v1/...
 * Auth: header X-Api-Key.
 *
 *   GET  /tickets               upcoming tickets to check
 *   POST /checks                {ticket_id, price}  -> server decides alert, stores history
 *
 * @package AirfareDropAlert
 */

namespace AFD;

defined( 'ABSPATH' ) || exit;

class Rest {

	const NS = 'airfare/v1';

	public static function register() {
		register_rest_route(
			self::NS,
			'/tickets',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'tickets' ),
				'permission_callback' => array( __CLASS__, 'allowed' ),
			)
		);
		register_rest_route(
			self::NS,
			'/checks',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'check' ),
				'permission_callback' => array( __CLASS__, 'allowed' ),
				'args'                => array(
					'ticket_id' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'price'     => array( 'type' => array( 'number', 'null' ) ),
				),
			)
		);
	}

	public static function allowed( \WP_REST_Request $req ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$key = Store::settings()['api_key'];
		return '' !== $key && hash_equals( $key, (string) $req->get_header( 'x-api-key' ) );
	}

	public static function tickets() {
		return array_map(
			function ( $t ) {
				return array(
					'id'            => (int) $t['id'],
					'owner'         => $t['telegram_chat'] ? $t['telegram_chat'] : $t['customer'],
					'origin'        => $t['origin'],
					'destination'   => $t['destination'],
					'departure'     => $t['departure'],
					'carrier'       => $t['carrier'],
					'flight_numbers'=> explode( ',', $t['flights'] ),
					'cabin'         => $t['cabin'],
					'paid_price'    => (float) $t['paid'],
					'currency'      => $t['currency'],
					'change_fee'    => (float) $t['change_fee'],
				);
			},
			Store::tickets()
		);
	}

	/**
	 * The checker sends today's price; WordPress decides whether it is worth an alert.
	 */
	public static function check( \WP_REST_Request $req ) {
		$t = Store::ticket( (int) $req['ticket_id'] );
		if ( ! $t ) {
			return new \WP_Error( 'afd_not_found', 'Ticket not found', array( 'status' => 404 ) );
		}
		$price = null === $req['price'] ? null : (float) $req['price'];
		$s     = Store::settings();
		$eval  = Logic::evaluate( (float) $t['paid'], $price, (float) $t['change_fee'], (float) $s['min_pct'], (float) $s['min_net'] );
		$prev  = Store::lowest_alerted( (int) $t['id'] );
		$send  = $eval['alert'] && ( null === $prev || $price < $prev );
		$msg   = $send ? sprintf(
			"%s→%s %s (%s)\nPaid %s %s → now %s %s (%.1f%% cheaper)\nChange fee %s → net saving %s %s",
			$t['origin'],
			$t['destination'],
			$t['departure'],
			str_replace( ',', '/', $t['flights'] ),
			number_format( (float) $t['paid'] ),
			$t['currency'],
			number_format( $price ),
			$t['currency'],
			$eval['drop_pct'],
			number_format( (float) $t['change_fee'] ),
			number_format( $eval['net_saving'] ),
			$t['currency']
		) : null;
		Store::log_check( (int) $t['id'], $price, $send, $msg );
		if ( $send ) {
			do_action( 'afd_price_drop', $t, $price, $eval, $msg );
		}
		return array_merge( $eval, array( 'send_alert' => $send, 'message' => $msg ) );
	}
}
