<?php
/**
 * Measures search and indexing through the real Relevanssi code on a disposable WordPress site.
 */

require_once dirname( __DIR__ ) . '/fixtures/search-corpus.php';

class SearchBenchmarkTest extends WP_UnitTestCase {
	private const BATCH_SIZE = 1000;
	private const QUERY_RUNS = 20;

	public function test_search_corpus() {
		global $wpdb, $wp_version;

		$size = (int) getenv( 'RELEVANSSI_BENCHMARK_DOCUMENTS' );
		$this->assertContains( $size, array( 1000, 10000, 100000 ) );
		relevanssi_install();
		update_option( 'relevanssi_index_post_types', array( 'post' ) );
		update_option( 'relevanssi_log_queries', 'off' );
		update_option( 'relevanssi_excerpts', 'off' );
		update_option( 'relevanssi_index_author', 'off' );
		update_option( 'relevanssi_fuzzy', 'never' );
		update_option( 'relevanssi_implicit_operator', 'AND' );
		update_option( 'relevanssi_disable_or_fallback', 'on' );
		update_option( 'relevanssi_hilite_title', 'off' );

		$seed_start = microtime( true );
		$this->seed_documents( $size );
		$seed_seconds = microtime( true ) - $seed_start;

		$index_start = microtime( true );
		$this->build_index( $size );
		$index_seconds = microtime( true ) - $index_start;
		$indexed = (int) relevanssi_update_doc_count();
		$this->assertSame( $size, $indexed );

		$report = array(
			'corpus_version' => RELEVANSSI_TEST_CORPUS_VERSION,
			'php'            => PHP_VERSION,
			'wordpress'      => $wp_version,
			'database'       => $wpdb->get_var( 'SELECT VERSION()' ),
			'documents'      => $size,
			'seed_seconds'   => round( $seed_seconds, 3 ),
			'index_seconds'  => round( $index_seconds, 3 ),
			'queries'        => array(),
		);
		foreach ( relevanssi_test_corpus_queries() as $case ) {
			$report['queries'][] = $this->measure_search( $case['search'], $case['judgments'] );
		}

		$path = "/results/search-benchmark-$size.json";
		$this->assertNotFalse( file_put_contents( $path, wp_json_encode( $report, JSON_PRETTY_PRINT ) . PHP_EOL ) );
		printf( "\nBenchmark: %d documents indexed in %.2fs. Report: .test-results/search-benchmark-%d.json\n", $indexed, $index_seconds, $size );
		foreach ( $report['queries'] as $query ) {
			printf( "Benchmark: %s | %d hits | p50 %.2f ms | p95 %.2f ms\n", $query['search'], $query['hits'], $query['p50_ms'], $query['p95_ms'] );
			if ( empty( $query['judgments'] ) ) {
				$this->assertSame( 0, $query['hits'], $query['search'] );
			} else {
				printf( "Benchmark: nDCG@10 %.3f | reciprocal rank %.3f\n", $query['relevance']['ndcg_at_10'], $query['relevance']['reciprocal_rank'] );
				$primary = array_search( 3, $query['judgments'], true );
				$this->assertContains( $primary, $query['top_10'], $query['search'] );
			}
		}
	}

	private function seed_documents( int $size ) {
		global $wpdb;
		$rows = array();
		foreach ( relevanssi_test_corpus_documents( $size ) as $document ) {
			// Bulk fixture loading keeps post creation separate from the timed plugin indexing path.
			$rows[] = $wpdb->prepare(
				"(%s, %s, %s, 'publish', 'post', '', '', '', '')",
				$document['slug'],
				$document['title'],
				$document['content']
			);
			if ( self::BATCH_SIZE === count( $rows ) ) {
				$this->insert_documents( $rows );
				$rows = array();
			}
		}
		if ( $rows ) {
			$this->insert_documents( $rows );
		}
	}

	private function insert_documents( array $rows ) {
		global $wpdb;
		$inserted = $wpdb->query(
			"INSERT INTO $wpdb->posts (post_name, post_title, post_content, post_status, post_type,
			post_excerpt, to_ping, pinged, post_content_filtered) VALUES " . implode( ',', $rows )
		);
		$this->assertSame( count( $rows ), $inserted, $wpdb->last_error );
	}

	private function build_index( int $size ) {
		$block_http = function () {
			return new WP_Error( 'benchmark_offline', 'The benchmark runs without background HTTP requests.' );
		};
		add_filter( 'pre_http_request', $block_http );
		try {
			for ( $offset = 0; $offset <= $size; $offset += self::BATCH_SIZE ) {
				list( $complete, $indexed ) = relevanssi_build_index( $offset ?: false, false, self::BATCH_SIZE );
				$this->assertSame( min( self::BATCH_SIZE, $size - $offset ), $indexed );
				wp_cache_flush();
				// Indexing suspends cache additions, so prime options as a new WordPress request would.
				wp_load_alloptions();
			}
			$this->assertTrue( $complete );
		} finally {
			remove_filter( 'pre_http_request', $block_http );
		}
	}

	private function measure_search( string $search, array $judgments ): array {
		global $wpdb;
		$times = array();
		$queries = array();

		$this->search( $search );
		for ( $sample = 0; $sample < self::QUERY_RUNS; ++$sample ) {
			$baseline = $wpdb->num_queries;
			$start = microtime( true );
			list( $hits, $slugs ) = $this->search( $search );
			$times[] = ( microtime( true ) - $start ) * 1000;
			$queries[] = $wpdb->num_queries - $baseline;
		}
		sort( $times, SORT_NUMERIC );

		return array(
			'search'          => $search,
			'hits'            => $hits,
			'runs'            => self::QUERY_RUNS,
			'p50_ms'          => round( $times[ (int) ceil( count( $times ) * 0.50 ) - 1 ], 3 ),
			'p95_ms'          => round( $times[ (int) ceil( count( $times ) * 0.95 ) - 1 ], 3 ),
			'mean_db_queries' => round( array_sum( $queries ) / count( $queries ), 2 ),
			'top_10'          => $slugs,
			'judgments'       => $judgments,
			'relevance'       => $judgments ? relevanssi_test_corpus_relevance( $slugs, $judgments ) : null,
		);
	}

	private function search( string $search ): array {
		$query = new WP_Query();
		$query->parse_query( array(
			's'              => $search,
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
		) );
		$posts = relevanssi_do_query( $query );
		return array( (int) $query->found_posts, wp_list_pluck( $posts, 'post_name' ) );
	}
}
