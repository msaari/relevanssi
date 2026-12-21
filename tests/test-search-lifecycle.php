<?php
/** @group smoke */
class SearchLifecycleTest extends WP_UnitTestCase {
	public function test_public_search_tracks_publishing_edits_and_deletion() {
		relevanssi_install();
		update_option( 'relevanssi_index_post_types', array( 'post' ) );
		update_option( 'relevanssi_index_fields', 'catalog_sku' );
		update_option( 'relevanssi_fuzzy', 'never' );
		update_option( 'relevanssi_log_queries', 'off' );
		update_option( 'relevanssi_excerpts', 'off' );

		$post_id = self::factory()->post->create(
			array(
				'post_status' => 'draft',
				'post_title'  => 'Catalog entry',
				'meta_input'  => array( 'catalog_sku' => 'silverlanternsku' ),
			)
		);
		$this->assertSame( array(), $this->public_search_ids( 'silverlanternsku' ) );

		wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' ) );
		$this->assertContains( 'silverlanternsku', $this->indexed_terms( $post_id ) );
		$this->assertSame( array( $post_id ), $this->public_search_ids( 'silverlanternsku' ) );

		wp_update_post( array( 'ID' => $post_id, 'meta_input' => array( 'catalog_sku' => 'copperlanternsku' ) ) );
		$this->assertSame( array(), $this->public_search_ids( 'silverlanternsku' ) );
		$this->assertSame( array( $post_id ), $this->public_search_ids( 'copperlanternsku' ) );

		wp_delete_post( $post_id, true );
		$this->assertSame( array(), $this->indexed_terms( $post_id ) );
		$this->assertSame( array(), $this->public_search_ids( 'copperlanternsku' ) );
	}

	private function indexed_terms( int $post_id ): array {
		global $wpdb, $relevanssi_variables;
		$table = $relevanssi_variables['relevanssi_table'];
		return $wpdb->get_col( $wpdb->prepare( "SELECT term FROM $table WHERE doc = %d AND type = 'post'", $post_id ) );
	}

	private function public_search_ids( string $term ): array {
		global $relevanssi_post_array;
		$previous_post_cache = $relevanssi_post_array;
		$previous_user       = get_current_user_id();
		$previous_screen     = $GLOBALS['current_screen'] ?? null;
		// Each visitor request starts with an empty in-process post cache.
		$relevanssi_post_array = array();
		unset( $GLOBALS['current_screen'] );
		wp_set_current_user( 0 );
		try {
			$this->go_to( add_query_arg( 's', $term, home_url( '/' ) ) );
			$this->assertTrue( is_search() );
			$this->assertFalse( is_admin() );
			return array_map( 'intval', wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );
		} finally {
			$relevanssi_post_array = $previous_post_cache;
			$GLOBALS['current_screen'] = $previous_screen;
			wp_set_current_user( $previous_user );
		}
	}
}
