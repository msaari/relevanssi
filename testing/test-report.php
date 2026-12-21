<?php
/**
 * Regression checks for the test runner's handling of PHPUnit reports.
 */

$cases = array(
	'passing report'    => array( 0, '<testsuite tests="2" assertions="5" warnings="0" errors="0" failures="0" skipped="0" time="1.23"/>', 'PASS php-unit | 2 passed, 0 skipped, 5 assertions | 1.23s' ),
	'per-test results'  => array( 0, '<testsuite tests="2" skipped="1"><testcase class="SearchTest" name="test_search"/><testcase class="SearchTest" name="test_live"><skipped/></testcase></testsuite>', "PASS SearchTest::test_search\nSKIP SearchTest::test_live\nPASS php-unit", 0, '--cases' ),
	'empty selection'   => array( 1, '<testsuite tests="0" warnings="0" errors="0" failures="0" skipped="0"/>' ),
	'assertion failure' => array( 1, '<testsuite tests="1" failures="1"><testcase class="SearchTest" name="test_search"><failure>SearchTest::test_search&#10;Expected the post to be found.</failure></testcase></testsuite>', "  SearchTest::test_search\n  Expected the post to be found." ),
	'unknown failure'   => array( 2, '<testsuite tests="1" failures="1"/>', '1 failed' ),
	'nested tests'      => array( 0, '<testsuite tests="2" skipped="1"><testsuite tests="2" skipped="1"><testcase name="pass"/><testcase name="skip"><skipped/></testcase></testsuite></testsuite>', '1 passed, 1 skipped' ),
	'runner failure'    => array( 2, '<testsuite tests="1"/>', 'PHPUnit exited with a failure status', 2 ),
	'PHPUnit warning'   => array( 1, '<testsuite tests="1" warnings="1"><testcase class="SearchTest" name="test_search"><warning>Unexpected output.</warning></testcase></testsuite>', '  Unexpected output.' ),
	'legacy warning'    => array( 1, '<testsuite tests="1"><testcase name="test"><warning/></testcase></testsuite>' ),
	'setup error'       => array( 2, '<testsuite tests="1" errors="1"/>' ),
	'explicit skip'     => array( 0, '<testsuite tests="1" skipped="1"><testcase name="test"><skipped>Missing test key</skipped></testcase></testsuite>', 'SKIP php-unit | 0 passed, 1 skipped' ),
	'missing report'    => array( 2, null ),
	'invalid report'    => array( 2, '<unclosed>' ),
);

$failed = false;
foreach ( $cases as $name => $case ) {
	list( $expected, $report ) = $case;
	$path = tempnam( sys_get_temp_dir(), 'rlv-test-report-' );
	if ( null === $report ) {
		unlink( $path );
	} else {
		file_put_contents( $path, '<testsuites>' . $report . '</testsuites>' );
	}

	$lines = array();
	exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/check-report.php' ) . ' ' . escapeshellarg( $path ) . ' php-unit ' . ( $case[3] ?? 0 ) . ' ' . ( $case[4] ?? '' ) . ' 2>&1', $lines, $status );
	if ( is_file( $path ) ) {
		unlink( $path );
	}

	if ( $status !== $expected || ( isset( $case[2] ) && false === strpos( implode( "\n", $lines ), $case[2] ) ) ) {
		fwrite( STDERR, $name . ': ' . implode( "\n", $lines ) . PHP_EOL );
		$failed = true;
	}
}
exit( $failed ? 1 : 0 );
