<?php
/**
 * Class InterfaceTest
 *
 * @package Relevanssi_Premium
 * @author  Mikko Saari
 */

/**
 * Test Relevanssi options pages.
 */
class InterfaceTest extends WP_UnitTestCase {
	/**
	 * Sets up the test.
	 *
	 * Creates 10 posts, with the default content. Assumes the posts will have the
	 * word "content" in the content.
	 */
	public static function wpSetUpBeforeClass() {
		relevanssi_install();
		relevanssi_init();

		// Truncate the index.
		relevanssi_truncate_index();
	}

	/**
	 * Test loading the options page tabs layout rendering engine.
	 *
	 * This verifies that our custom Factory instantiation and Template-Method rendering loops
	 * run from start to finish without triggering syntax exceptions or runtime crashes.
	 */
	public function test_options() {
		global $relevanssi_variables;
		$original_updater = $relevanssi_variables['autoupdate'] ?? null;
		$relevanssi_variables['autoupdate'] = new class() {
			public function get_remote_license() {
				return '';
			}
		};
		$original_request = $_REQUEST;
		$tabs = array(
			'overview'    => array( 'Overview', 'Welcome to Relevanssi!' ),
			'indexing'    => array( 'Indexing', 'Indexing Settings' ),
			'attachments' => array( 'Attachments', 'Attachment Settings' ),
			'searching'   => array( 'Searching', 'Search Behavior' ),
			'display-ui'  => array( 'Display & UI', 'Display & UI Settings' ),
			'admin-dev'   => array( 'Admin & Dev', 'Admin & Dev Settings' ),
			'debugging'   => array( 'Debugging', 'Debugging & Diagnostics' ),
			'help'        => array( 'Help', 'Help & Support' ),
		);

		try {
			foreach ( $tabs as $slug => list( $label, $heading ) ) {
				$_REQUEST['rlv_tab'] = $slug;
				ob_start();
				try {
					relevanssi_options_form();
					$output = ob_get_contents();
				} finally {
					ob_end_clean();
				}

				$output = html_entity_decode( $output );
				$this->assertSame( 1, preg_match( '/class="nav-tab nav-tab-active">\s*' . preg_quote( $label, '/' ) . '\s*<\/a>/', $output ), $slug );
				$this->assertNotFalse( strpos( $output, '<h1 class="wp-heading-inline">' . $heading . '</h1>' ), $slug );
			}

			ob_start();
			try {
				relevanssi_query_log();
				$this->assertNotFalse( strpos( ob_get_contents(), '<h2>Log Filter Settings</h2>' ) );
			} finally {
				ob_end_clean();
			}
		} finally {
			$_REQUEST = $original_request;
			if ( null === $original_updater ) {
				unset( $relevanssi_variables['autoupdate'] );
			} else {
				$relevanssi_variables['autoupdate'] = $original_updater;
			}
		}
	}

	/**
	 * Stopword actions reopen and return to the stopwords card.
	 */
	public function test_stopword_action_retains_stopwords_card_state() {
		$original_request = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserving test state.

		try {
			$_REQUEST = array(
				'rlv_tab'                     => 'indexing',
				'relevanssi_stopwords_action' => 'Add',
			);

			ob_start();
			relevanssi_indexing_tab();
			$output = ob_get_clean();

			$this->assertNotFalse( strpos( $output, '<details class="relevanssi-card" id="card-stopwords-indexing" open>' ) );
			$this->assertNotFalse( strpos( $output, 'formaction="#card-stopwords-indexing"' ) );
		} finally {
			$_REQUEST = $original_request;
		}
	}

	/**
	 * Uninstalls Relevanssi.
	 */
	public static function wpTearDownAfterClass() {
		require_once dirname( __DIR__ ) . '/lib/uninstall.php';
		if ( RELEVANSSI_PREMIUM ) {
			require_once dirname( __DIR__ ) . '/premium/uninstall.php';
		}

		if ( function_exists( 'relevanssi_uninstall' ) ) {
			relevanssi_uninstall();
		}
		if ( function_exists( 'relevanssi_uninstall_free' ) ) {
			relevanssi_uninstall_free();
		}
	}
}
