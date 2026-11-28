<?php
/**
 * Smoke tests: the plugin loads and registers its hooks.
 *
 * @package Easy_Image_Filters
 */

/**
 * Plugin bootstrap.
 */
class PluginTest extends WP_UnitTestCase {

	public function test_core_class_is_loaded() {
		$this->assertTrue( class_exists( 'Easy_Image_Filters' ) );
		$this->assertTrue( class_exists( 'Easy_Image_Filters_Admin' ) );
	}

	public function test_attachment_field_hook_is_registered() {
		$this->assertTrue( has_filter( 'attachment_fields_to_edit' ) );
	}
}
