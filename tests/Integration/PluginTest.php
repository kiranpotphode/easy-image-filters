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

	public function test_nothing_is_loaded_on_the_front_end() {
		do_action( 'wp_enqueue_scripts' );

		foreach ( array( wp_scripts()->queue, wp_styles()->queue ) as $queue ) {
			foreach ( $queue as $handle ) {
				$this->assertStringNotContainsString( 'easy-image-filters', $handle );
			}
		}
		$this->assertFalse( class_exists( 'Easy_Image_Filters_Public' ) );
	}

	public function test_version_constant_matches_the_plugin_header() {
		$header = get_file_data( dirname( __DIR__, 2 ) . '/easy-image-filters.php', array( 'Version' => 'Version' ) );

		$this->assertTrue( defined( 'EASY_IMAGE_FILTERS_VERSION' ) );
		$this->assertSame( $header['Version'], EASY_IMAGE_FILTERS_VERSION );
		$this->assertSame( EASY_IMAGE_FILTERS_VERSION, ( new Easy_Image_Filters() )->get_version() );
	}
}
