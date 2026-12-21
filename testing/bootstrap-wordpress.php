<?php
/**
 * Bootstrap the version-matched WordPress test library.
 */

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', '/opt/phpunit-polyfills' );

mysqli_report( MYSQLI_REPORT_OFF );
$db = @mysqli_connect( 'db', 'relevanssi_tests', 'relevanssi_tests' );
if ( ! $db ) {
	fwrite( STDERR, "Test setup failed: cannot connect to the disposable database service. Inspect docker compose logs db.\n" );
	exit( 1 );
}
printf( "Database: %s\n", mysqli_get_server_info( $db ) );
mysqli_close( $db );

require_once '/opt/wordpress-tests/includes/bootstrap.php';

global $wp_version;
printf( "WordPress: %s\n", $wp_version );

add_filter(
	'pre_http_request',
	function () { return new WP_Error( 'offline_test', 'The Docker test suite runs offline.' ); }
);

require_once dirname( __DIR__ ) . '/relevanssi.php';
