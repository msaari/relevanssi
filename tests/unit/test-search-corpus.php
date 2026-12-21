<?php
/**
 * Tests the benchmark's reproducible input and relevance measurements.
 */

require_once dirname( __DIR__, 2 ) . '/testing/fixtures/search-corpus.php';

class SearchCorpusTest extends PHPUnit\Framework\TestCase {
class SearchCorpusTest extends PHPUnit\Framework\TestCase {
	public function test_corpus_repeats_and_keeps_anchors_across_sizes() {
		$small = iterator_to_array( relevanssi_test_corpus_documents( 25 ) );
		$large = iterator_to_array( relevanssi_test_corpus_documents( 1000 ) );

		$this->assertCount( 1000, $large );
		$this->assertSame( $small, array_slice( $large, 0, 25 ) );
		$this->assertSame( $small, iterator_to_array( relevanssi_test_corpus_documents( 25 ) ) );
		$slugs = array_column( $large, 'slug' );
		$this->assertCount( 1000, array_unique( $slugs ) );
		foreach ( relevanssi_test_corpus_queries() as $query ) {
			foreach ( array_keys( $query['judgments'] ) as $slug ) {
				$this->assertContains( $slug, $slugs );
			}
		}
	}

	public function test_metrics_reward_relevance_and_penalize_misses() {
		$judgments = array( 'primary' => 3, 'secondary' => 1 );
		$ideal = relevanssi_test_corpus_relevance( array( 'primary', 'secondary' ), $judgments );
		$lower = relevanssi_test_corpus_relevance( array( 'other', 'secondary', 'primary' ), $judgments );
		$miss  = relevanssi_test_corpus_relevance( array( 'other' ), $judgments );

		$this->assertSame( 1.0, $ideal['ndcg_at_10'] );
		$this->assertSame( 0.5, $lower['reciprocal_rank'] );
		$this->assertGreaterThan( 0.0, $lower['ndcg_at_10'] );
		$this->assertLessThan( 1.0, $lower['ndcg_at_10'] );
		$this->assertSame( array( 'reciprocal_rank' => 0.0, 'ndcg_at_10' => 0.0 ), $miss );
	}
}
