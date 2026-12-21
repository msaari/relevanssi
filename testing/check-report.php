<?php
/**
 * Summarizes PHPUnit's JUnit output across the supported PHPUnit versions.
 */

$path = $argv[1];
$name = $argv[2];
$phpunit_failed = ! empty( $argv[3] );
$report = is_file( $path ) ? @simplexml_load_file( $path, 'SimpleXMLElement', LIBXML_NONET ) : false;
if ( false === $report || 'testsuites' !== $report->getName() ) {
	fwrite( STDERR, "ERROR $name | PHPUnit did not produce a valid report. See the suite log.\n" );
	exit( 2 );
}

$counts = array_fill_keys( array( 'tests', 'assertions', 'skipped', 'failures', 'errors', 'warnings' ), 0 );
$time = 0.0;
foreach ( $report->testsuite as $suite ) {
	foreach ( $counts as $key => $value ) {
		$counts[ $key ] += (int) $suite[ $key ];
	}
	$time += (float) $suite['time'];
}

foreach ( array( 'skipped' => 'skipped', 'failures' => 'failure', 'errors' => 'error', 'warnings' => 'warning' ) as $key => $element ) {
	// Some older PHPUnit versions omit warning totals from the parent suite.
	$counts[ $key ] = max( $counts[ $key ], count( $report->xpath( "//testcase/$element" ) ) );
}

if ( 0 === $counts['tests'] ) {
	fwrite( STDERR, "ERROR $name | No tests matched. Check the filter or group.\n" );
	exit( 1 );
}

$failed_cases = $report->xpath( '//testcase[failure or error or warning]' );
$problems = max( count( $failed_cases ), $counts['failures'] + $counts['errors'], $counts['warnings'] );
$passed = max( 0, $counts['tests'] - $counts['skipped'] - $problems );
$failed = $phpunit_failed || $problems > 0;
$status = $failed ? 'FAIL' : ( $passed > 0 ? 'PASS' : 'SKIP' );

if ( '--cases' === ( $argv[4] ?? '' ) ) {
	foreach ( $report->xpath( '//testcase' ) as $case ) {
		$result = 'PASS';
		if ( $case->xpath( 'failure | error | warning' ) ) {
			$result = 'FAIL';
		} elseif ( isset( $case->skipped ) ) {
			$result = 'SKIP';
		}
		printf( "%s %s::%s\n", $result, $case['class'], $case['name'] );
	}
}

$assertion_label = 1 === $counts['assertions'] ? 'assertion' : 'assertions';
printf( '%s %s | %d passed, %d skipped, %d %s', $status, $name, $passed, $counts['skipped'], $counts['assertions'], $assertion_label );
if ( $failed ) {
	printf( ', %d failed, %d errors, %d warnings', $counts['failures'], $counts['errors'], $counts['warnings'] );
	if ( 0 === $problems ) {
		echo ' (PHPUnit exited with a failure status)';
	}
}
printf( " | %.2fs\n", $time );
foreach ( $failed_cases as $case ) {
	$test = $case['class'] . '::' . $case['name'];
	printf( "\n  %s\n", $test );
	foreach ( $case->xpath( 'failure | error | warning' ) as $problem ) {
		$lines = preg_split( '/\R/', trim( (string) $problem ) );
		if ( $test === $lines[0] ) {
			array_shift( $lines );
		}
		echo '  ' . implode( "\n  ", $lines ) . "\n";
	}
}

if ( $failed && ! $failed_cases ) {
	exit( 2 );
}
exit( $failed ? 1 : 0 );
