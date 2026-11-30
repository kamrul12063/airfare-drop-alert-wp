<?php
/**
 * Pure saving rules (unit tested). Mirrors the Python checker.
 *
 * @package AirfareDropAlert
 */

namespace AFD;

defined( 'ABSPATH' ) || defined( 'AFD_TESTING' ) || exit;

class Logic {

	/**
	 * @return array drop, drop_pct, net_saving, alert
	 */
	public static function evaluate( $paid, $current, $change_fee, $min_pct = 5.0, $min_net = 30.0 ) {
		if ( null === $current ) {
			return array( 'drop' => 0, 'drop_pct' => 0, 'net_saving' => 0, 'alert' => false );
		}
		$drop = round( $paid - $current, 2 );
		$pct  = $paid > 0 ? round( $drop / $paid * 100, 1 ) : 0;
		$net  = round( $drop - $change_fee, 2 );
		return array(
			'drop'       => $drop,
			'drop_pct'   => $pct,
			'net_saving' => $net,
			'alert'      => $drop > 0 && $pct >= $min_pct && $net >= $min_net,
		);
	}

	public static function valid_iata( $code ) {
		return (bool) preg_match( '/^[A-Z]{3}$/', $code );
	}

	/** "ek585, EK241" -> "EK585,EK241" or '' when invalid */
	public static function clean_flights( $raw ) {
		// "MH 197, mh196" -> MH197,MH196 (people often type a space inside the number)
		$parts = array_filter(
			array_map(
				function ( $p ) {
					return preg_replace( '/\s+/', '', $p );
				},
				explode( ',', strtoupper( (string) $raw ) )
			)
		);
		foreach ( $parts as $p ) {
			if ( ! preg_match( '/^[A-Z0-9]{2}\d{1,4}$/', $p ) ) {
				return '';
			}
		}
		return implode( ',', $parts );
	}
}
