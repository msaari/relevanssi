<?php
/**
 * WordPress hook integration for term balance.
 */

class TermBalanceHooksTest extends WP_UnitTestCase {
	/**
	 * Both hooks must honor the same contextual opt-in and revert when removed.
	 */
	public function test_power_filter_controls_both_scoring_hooks() {
		$weights      = array( 42 => 51.0 );
		$context      = array(
			'operator'  => 'AND',
			'terms'     => array( 'ai', 'expert' ),
			'term_hits' => array(
				42 => array(
					'ai'     => 1,
					'expert' => 50,
				),
			),
		);
		$power_filter = function ( $power, $actual_context ) use ( $context ) {
			$this->assertSame( 0.0, $power );
			$this->assertSame( $context, $actual_context );
			return 1.0;
		};
		$this->assertSame( $weights, relevanssi_balance_search_results( $weights, 'ai expert', $context ) );
		add_filter( 'relevanssi_term_balance_power', $power_filter, 10, 2 );
		try {
			$this->assertLessThan( 1e-12, abs( 2 * sqrt( 50 ) - relevanssi_balance_search_results( $weights, 'ai expert', $context )[42] ) );
			$this->assertLessThan( 1e-12, abs( 2 * sqrt( 50 ) - relevanssi_balance_site_results( $weights, 2, $context )[42] ) );
		} finally {
			remove_filter( 'relevanssi_term_balance_power', $power_filter );
		}
		$this->assertSame( $weights, relevanssi_balance_site_results( $weights, 2, $context ) );
	}


	public function test_legacy_hooks_without_context_are_neutral() {
		$weights = array( 42 => 51.0 );
		$this->assertSame( $weights, relevanssi_balance_search_results( $weights, 'ai expert' ) );
		$this->assertSame( $weights, relevanssi_balance_site_results( $weights, 2 ) );
	}
}
