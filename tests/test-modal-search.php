<?php
/**
 * Tests for modal search forms.
 *
 * @package Relevanssi_Premium
 */

require_once dirname( __DIR__ ) . '/testing/wordpress-test-case.php';

/**
 * Test Relevanssi modal search forms.
 */
class ModalSearchTest extends Relevanssi_WP_Test_Case {
	/**
	 * Installs the Relevanssi database tables used by post cleanup hooks.
	 */
	public static function wpSetUpBeforeClass() {
		relevanssi_install();
	}

	/**
	 * Provides predictable search form markup.
	 */
	public function set_up() {
		parent::set_up();
		add_filter( 'get_search_form', array( $this, 'base_search_form' ) );
	}

	/**
	 * Removes the search form filter.
	 */
	public function tear_down() {
		remove_filter( 'get_search_form', array( $this, 'base_search_form' ) );
		unset( $GLOBALS['relevanssi_modal_search_menu_dialog'] );
		parent::tear_down();
	}

	/**
	 * Tests the shortcode accessibility markup and form arguments.
	 */
	public function test_modal_search_shortcode() {
		$html = do_shortcode( '[relevanssi_modal_search id="catalog-search" label="Find products" modal_label="Search the catalog" post_types="product"]' );

		$this->assertNotFalse( strpos( $html, 'data-relevanssi-modal-search="catalog-search"' ) );
		$this->assertNotFalse( strpos( $html, 'aria-haspopup="dialog"' ) );
		$this->assertNotFalse( strpos( $html, '<dialog id="catalog-search"' ) );
		$this->assertNotFalse( strpos( $html, 'aria-labelledby="catalog-search-title"' ) );
		$this->assertNotFalse( strpos( $html, 'Search the catalog' ) );
		$this->assertNotFalse( strpos( $html, "name='post_types' value='product'" ) );
	}

	/**
	 * Tests icon-only triggers retain an accessible name.
	 */
	public function test_icon_trigger_has_accessible_label() {
		$html = relevanssi_get_modal_search(
			array(
				'id'    => 'icon-search',
				'label' => 'Open search',
				'icon'  => true,
			)
		);

		$this->assertNotFalse( strpos( $html, '<span class="screen-reader-text">Open search</span>' ) );
		$this->assertNotFalse( strpos( $html, 'aria-hidden="true"' ) );
	}

	/**
	 * Tests shortcode boolean values.
	 */
	public function test_shortcode_boolean_values() {
		$html = do_shortcode( '[relevanssi_modal_search id="text-search" icon="false" trigger="true"]' );

		$this->assertFalse( strpos( $html, 'relevanssi-modal-search__trigger--icon' ) );
		$this->assertNotFalse( strpos( $html, 'data-relevanssi-modal-search="text-search"' ) );
	}

	/**
	 * Tests modal filter controls use self-contained, accessible markup.
	 */
	public function test_modal_filter_controls_are_structured() {
		wp_insert_term( 'Modal category', 'category' );
		wp_insert_term( 'Modal tag', 'post_tag' );

		$post_id = wp_insert_post(
			array(
				'post_title'   => 'Test',
				'post_content' => 'Content',
				'post_status'  => 'publish',
			)
		);

		wp_set_post_terms( $post_id, 'Modal tag', 'post_tag' );

		$html = relevanssi_get_modal_search(
			array(
				'checklist'       => 'category',
				'dropdown_1'      => 'post_tag',
				'post_type_boxes' => '*post,page',
			)
		);

		$this->assertNotFalse( strpos( $html, 'class="relevanssi-search-form__checklist relevanssi-search-form__checklist--category"' ) );
		$this->assertNotFalse( strpos( $html, '<ul class="categorychecklist form-no-clear">' ) );
		$this->assertNotFalse( strpos( $html, '<legend>Filter by Categories</legend>' ) );
		$this->assertNotFalse( strpos( $html, 'class="relevanssi-search-form__field"' ) );
		$this->assertNotFalse( strpos( $html, 'Filter by Tags' ) );
		$this->assertNotFalse( strpos( $html, 'class="post_types relevanssi-search-form__post-types"' ) );
		$this->assertNotFalse( strpos( $html, '<legend>Post types</legend>' ) );
		$this->assertNotFalse( strpos( $html, 'relevanssi-search-form__choice' ) );
	}

	/**
	 * Tests theme button classes and their sanitization.
	 */
	public function test_theme_button_classes() {
		$html = do_shortcode( '[relevanssi_modal_search id="theme-search" button_class="theme-button button--search"]' );

		$this->assertNotFalse( strpos( $html, 'relevanssi-modal-search__trigger wp-element-button theme-button button--search' ) );
		$this->assertFalse( strpos( $html, "name='button_class'" ) );
	}

	/**
	 * Tests stylesheet preloading for modal shortcodes in post content.
	 */
	public function test_modal_shortcode_preloads_stylesheet() {
		$post_id = $this->factory->post->create(
			array(
				'post_content' => '[relevanssi_modal_search]',
			)
		);

		$this->go_to( get_permalink( $post_id ) );
		relevanssi_preload_modal_search_style();

		$this->assertTrue( wp_style_is( 'relevanssi-modal-search', 'enqueued' ) );
		wp_dequeue_style( 'relevanssi-modal-search' );
	}

	/**
	 * Tests menu-link detection.
	 */
	public function test_menu_link_detection() {
		$item      = new stdClass();
		$item->url = '#relevanssi-modal-search';
		$items     = array( $item );

		$this->assertSame( $items, relevanssi_detect_modal_search_menu_link( $items ) );
		$this->assertTrue( $GLOBALS['relevanssi_modal_search_menu_dialog'] );
	}

	/**
	 * Returns a base search form.
	 *
	 * @return string Search form markup.
	 */
	public function base_search_form() {
		return '<form role="search" method="get" class="search-form" action="http://example.org/"><label><span class="screen-reader-text">Search for:</span><input type="search" name="s" /></label><button type="submit">Search</button></form>';
	}
}
