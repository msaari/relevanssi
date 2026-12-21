<?php
/**
 * WordPress test settings for the isolated Compose database.
 */

define( 'ABSPATH', '/opt/wordpress/' );
define( 'DB_NAME', 'relevanssi_tests_single' );
define( 'DB_USER', 'relevanssi_tests' );
define( 'DB_PASSWORD', 'relevanssi_tests' );
define( 'DB_HOST', 'db' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Relevanssi test site' );
define( 'WP_PHP_BINARY', PHP_BINARY );
define( 'WP_DEBUG', true );
define( 'AUTOMATIC_UPDATER_DISABLED', true );

$table_prefix = 'rlv_test_';
