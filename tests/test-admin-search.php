<?php
/**
 * Tests for the Admin Search Tool.
 *
 * @package Relevanssi_Premium
 */

/**
 * Test Admin Search Tool diagnostics.
 */
class AdminSearchTest extends WP_UnitTestCase {
	/**
	 * Tests that query capture records both query types without modifying SQL.
	 */
	public function test_query_capture_records_both_query_types() {
		relevanssi_admin_search_start_query_capture();

		$df_query     = 'SELECT COUNT(*) FROM wp_relevanssi';
		$result_query = 'SELECT * FROM wp_relevanssi';

		$filtered_df_query     = apply_filters( 'relevanssi_df_query_filter', $df_query );
		$filtered_result_query = apply_filters( 'relevanssi_query_filter', $result_query );

		$this->assertSame( $df_query, $filtered_df_query );
		$this->assertStringStartsWith( $result_query, $filtered_result_query );

		$queries = relevanssi_admin_search_stop_query_capture();

		$this->assertSame(
			array(
				array(
					'type' => 'df',
					'sql'  => $filtered_df_query,
				),
				array(
					'type' => 'result',
					'sql'  => $filtered_result_query,
				),
			),
			$queries
		);
		$this->assertFalse( has_filter( 'relevanssi_df_query_filter', 'relevanssi_admin_search_capture_df_query' ) );
		$this->assertFalse( has_filter( 'relevanssi_query_filter', 'relevanssi_admin_search_capture_result_query' ) );
	}

	/**
	 * Tests that the SQL report is flat, compact and escaped.
	 */
	public function test_sql_query_report_is_flat_and_escaped() {
		$report = relevanssi_admin_search_format_sql_queries(
			array(
				array(
					'type' => 'df',
					'sql'  => 'SELECT COUNT(*) WHERE term = "<word>"',
				),
				array(
					'type' => 'result',
					'sql'  => 'SELECT * WHERE term = "search"',
				),
			)
		);

		$this->assertNotFalse( strpos( $report, '<details class="relevanssi-card"' ) );
		$this->assertSame( 1, substr_count( $report, '<details' ) );
		$this->assertNotFalse( strpos( $report, '1 frequency query' ) );
		$this->assertNotFalse( strpos( $report, '1 search query' ) );
		$this->assertNotFalse( strpos( $report, 'Query 1' ) );
		$this->assertNotFalse( strpos( $report, 'Document frequency' ) );
		$this->assertNotFalse( strpos( $report, 'Query 2' ) );
		$this->assertNotFalse( strpos( $report, 'Search results' ) );
		$this->assertFalse( strpos( $report, '<ol' ) );
		$this->assertNotFalse( strpos( $report, '&lt;word&gt;' ) );
		$this->assertFalse( strpos( $report, '<word>' ) );
	}

	/**
	 * Admin search keeps excerpt formatting without event attributes.
	 */
	public function test_admin_search_sanitizes_excerpt_html() {
		relevanssi_install();
		$post_id = self::factory()->post->create();
		$post    = get_post( $post_id );
		$post->relevance_score = 1;
		$post->post_excerpt = '<strong>Shipping</strong> <a href="javascript:alert(1)" onclick="window.relevanssiTest=1">details</a>';

		$html = relevanssi_admin_search_format_posts( array( $post ), 1, 0, 'shipping' );
		$this->assertNotFalse( strpos( $html, '<strong>Shipping</strong>' ) );
		$this->assertNotFalse( strpos( $html, '>details</a>' ) );
		$this->assertFalse( strpos( $html, 'onclick' ) );
		$this->assertFalse( strpos( $html, 'javascript:' ) );
	}
}
