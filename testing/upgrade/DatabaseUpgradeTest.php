<?php
/**
 * Checks that a Free log table from schema 7 survives the admin upgrade.
 */

class DatabaseUpgradeTest extends WP_UnitTestCase {
	public function test_upgrade_preserves_logged_queries() {
		global $wpdb, $relevanssi_variables;

		$table = $relevanssi_variables['log_table'];
		$this->assertNotFalse(
			$wpdb->query(
				"CREATE TABLE $table (
					id bigint(20) NOT NULL AUTO_INCREMENT,
					query varchar(200) NOT NULL DEFAULT '',
					hits mediumint(9) NOT NULL DEFAULT 0,
					time timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
					user_id bigint(20) NOT NULL DEFAULT 0,
					ip varchar(40) NOT NULL DEFAULT '',
					session_id varchar(32) NOT NULL DEFAULT '',
					PRIMARY KEY id (id),
					KEY query (query)
				)"
			)
		);
		$this->assertSame( 1, $wpdb->insert( $table, array( 'query' => 'legacy search', 'hits' => 7 ) ) );
		update_option( 'relevanssi_db_version', 7 );

		$upgrade_count = 0;
		$record_upgrade = function () use ( &$upgrade_count ) { ++$upgrade_count; };
		add_action( 'relevanssi_create_tables', $record_upgrade );
		try {
			relevanssi_admin_init();
			$this->assertSame( '', $wpdb->last_error );
			$this->assertSame( $relevanssi_variables['database_version'], (int) get_option( 'relevanssi_db_version' ) );
			$this->assertContains( 'session_id', wp_list_pluck( $wpdb->get_results( "SHOW INDEX FROM $table" ), 'Key_name' ) );
			$log = $wpdb->get_row( "SELECT query, hits, source FROM $table" );
			$this->assertSame( 'legacy search', $log->query );
			$this->assertSame( 7, (int) $log->hits );
			$this->assertSame( '', $log->source );

			relevanssi_admin_init();
			$this->assertSame( 1, $upgrade_count );
			$this->assertSame( 1, (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) );
		} finally {
			remove_action( 'relevanssi_create_tables', $record_upgrade );
		}
	}
}
