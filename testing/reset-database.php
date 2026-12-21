<?php
/**
 * Prepares the Compose-managed database before the WordPress test harness starts.
 */

require __DIR__ . '/wp-tests-config.php';

mysqli_report( MYSQLI_REPORT_OFF );
$db = @mysqli_connect( DB_HOST, DB_USER, DB_PASSWORD );
if ( ! $db ) {
	fwrite( STDERR, "Test setup failed: cannot connect to the disposable database service. Inspect docker compose logs db.\n" );
	exit( 1 );
}

// Compose can reuse the running database container when the WordPress version changes.
$database = DB_NAME;
if ( ! mysqli_query( $db, "DROP DATABASE IF EXISTS `$database`" )
	|| ! mysqli_query( $db, "CREATE DATABASE `$database` CHARACTER SET utf8mb4" ) ) {
	fwrite( STDERR, 'Test setup failed: could not reset the disposable database ' . $database . '. ' . mysqli_error( $db ) . PHP_EOL );
	mysqli_close( $db );
	exit( 1 );
}

mysqli_close( $db );
