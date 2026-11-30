<?php
/**
 * Plain-PHP tests:  php tests/test-logic.php
 */

define( 'AFD_TESTING', true );
require __DIR__ . '/../includes/class-logic.php';

use AFD\Logic;

$fails = 0;
function check( $name, $cond ) {
	global $fails;
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $name . PHP_EOL;
	$fails += $cond ? 0 : 1;
}

$r = Logic::evaluate( 1200, 1020, 100 );
check( 'net saving counts change fee', 180.0 === $r['drop'] && 80.0 === $r['net_saving'] && 15.0 === $r['drop_pct'] && $r['alert'] );
check( 'fee eats saving -> no alert', ! Logic::evaluate( 1200, 1150, 100 )['alert'] );
check( 'price up -> no alert', ! Logic::evaluate( 1200, 1300, 0 )['alert'] );
check( 'not found -> no alert', ! Logic::evaluate( 1200, null, 0 )['alert'] );
check( 'IATA codes', Logic::valid_iata( 'DAC' ) && ! Logic::valid_iata( 'Dhaka' ) );
check( 'flights cleaned', 'EK585,EK241' === Logic::clean_flights( ' ek585, EK241 ' ) );
check( 'space inside flight number ok', 'MH197,MH196' === Logic::clean_flights( 'MH 197, mh196' ) );
check( 'bad flights rejected', '' === Logic::clean_flights( 'EK585; DROP TABLE' ) );

exit( $fails ? 1 : 0 );
