<?php
/**
 * Provides the same fixture hooks for WordPress releases before and after 5.9.
 */

trait Relevanssi_Legacy_Fixture_Hooks {
	public function setUp() {
		$this->set_up();
	}

	public function tearDown() {
		$this->tear_down();
	}

	public function set_up() {
		parent::setUp();
	}
	public function tear_down() {
		parent::tearDown();
	}
}

if ( method_exists( 'WP_UnitTestCase', 'set_up' ) ) {
	abstract class Relevanssi_WP_Test_Case extends WP_UnitTestCase {}
	abstract class Relevanssi_WP_Ajax_Test_Case extends WP_Ajax_UnitTestCase {}
} else {
	abstract class Relevanssi_WP_Test_Case extends WP_UnitTestCase {
		use Relevanssi_Legacy_Fixture_Hooks;
	}
	abstract class Relevanssi_WP_Ajax_Test_Case extends WP_Ajax_UnitTestCase {
		use Relevanssi_Legacy_Fixture_Hooks;
	}
}
