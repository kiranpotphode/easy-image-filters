<?php
/**
 * The filter page and the "Add Image effects" field on the attachment screens.
 *
 * @package Easy_Image_Filters
 */

/**
 * Who sees the field, who may open the page, and what the page loads.
 */
class FilterPageTest extends WP_UnitTestCase {

	/**
	 * Users by role.
	 *
	 * @var int[]
	 */
	private static $users = array();

	/**
	 * Attachments: 'png' and 'jpeg' owned by the author, 'editor_png' owned by the editor, 'pdf'.
	 *
	 * @var int[]
	 */
	private static $attachments = array();

	/**
	 * Admin class under test.
	 *
	 * @var Easy_Image_Filters_Admin
	 */
	private $admin;

	public static function wpSetUpBeforeClass( WP_UnitTest_Factory $factory ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		foreach ( array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' ) as $role ) {
			self::$users[ $role ] = $factory->user->create( array( 'role' => $role ) );
		}

		$make = static function ( $mime, $file, $owner ) use ( $factory ) {
			return $factory->attachment->create(
				array(
					'post_mime_type' => $mime,
					'file'           => $file,
					'post_author'    => $owner,
				)
			);
		};

		self::$attachments = array(
			'png'        => $make( 'image/png', '2026/11/author.png', self::$users['author'] ),
			'jpeg'       => $make( 'image/jpeg', '2026/11/author.jpg', self::$users['author'] ),
			'editor_png' => $make( 'image/png', '2026/11/editor.png', self::$users['editor'] ),
			'pdf'        => $make( 'application/pdf', '2026/11/author.pdf', self::$users['author'] ),
		);
	}

	public function set_up() {
		parent::set_up();
		$this->admin = new Easy_Image_Filters_Admin( 'easy-image-filters', '1.1.0' );
		unset( $_GET['attachment_id'] );
		// Admin menu state from earlier tests.
		$GLOBALS['_registered_pages']  = array();
		$GLOBALS['_wp_submenu_nopriv'] = array();
		$GLOBALS['submenu']            = array();
		// Set by wp-admin/menu.php before `admin_menu` runs; gives the page its `media_page_` hook.
		$GLOBALS['admin_page_hooks'] = array( 'upload.php' => 'media' );
	}

	public function tear_down() {
		unset( $_GET['attachment_id'] );
		foreach ( array( 'easy-image-filters', 'caman-js', 'material-js' ) as $handle ) {
			wp_dequeue_script( $handle );
		}
		parent::tear_down();
	}

	/**
	 * The field's HTML for an attachment, or null when the field isn't added.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|null
	 */
	private function field_html( $attachment_id ) {
		$fields = $this->admin->easy_image_filters_attachment_fields_to_edit( array(), get_post( $attachment_id ) );
		return isset( $fields['eif-apply-filter-sbutton'] ) ? $fields['eif-apply-filter-sbutton']['html'] : null;
	}

	public function data_field_visibility() {
		return array(
			'administrator, any image'      => array( 'administrator', 'editor_png', true ),
			'editor, other user\'s image'   => array( 'editor', 'png', true ),
			'author, own png'               => array( 'author', 'png', true ),
			'author, own jpeg'              => array( 'author', 'jpeg', true ),
			'author, other user\'s image'   => array( 'author', 'editor_png', false ),
			'contributor (no upload_files)' => array( 'contributor', 'png', false ),
			'subscriber'                    => array( 'subscriber', 'png', false ),
			'administrator, pdf'            => array( 'administrator', 'pdf', false ),
		);
	}

	/**
	 * The field shows only where the user can actually use the filters.
	 *
	 * @dataProvider data_field_visibility
	 *
	 * @param string $role       Role.
	 * @param string $attachment Attachment key.
	 * @param bool   $visible    Expected.
	 */
	public function test_field_is_shown_only_to_users_who_can_filter_the_image( $role, $attachment, $visible ) {
		wp_set_current_user( self::$users[ $role ] );
		$this->assertSame( $visible, null !== $this->field_html( self::$attachments[ $attachment ] ) );
	}

	public function test_field_links_to_the_filter_page_for_that_image() {
		wp_set_current_user( self::$users['author'] );
		$html = $this->field_html( self::$attachments['png'] );

		$expected = add_query_arg(
			array(
				'page'          => 'easy-image-filters-page',
				'attachment_id' => self::$attachments['png'],
			),
			admin_url( 'upload.php' )
		);
		$this->assertStringContainsString( 'href="' . esc_url( $expected ) . '"', $html );
	}

	public function test_filter_page_is_registered_for_users_who_can_upload() {
		wp_set_current_user( self::$users['author'] );
		set_current_screen( 'upload' );

		$this->admin->easy_image_filters_admin_menu();

		$this->assertArrayHasKey( 'media_page_easy-image-filters-page', $GLOBALS['_registered_pages'] );
		$this->assertEmpty( $GLOBALS['_wp_submenu_nopriv']['upload.php']['easy-image-filters-page'] ?? null );
		$this->assertNotFalse( has_action( 'load-media_page_easy-image-filters-page', array( $this->admin, 'load_page' ) ) );
		// Hidden: no entry in the Media menu.
		$this->assertNotContains( 'easy-image-filters-page', wp_list_pluck( $GLOBALS['submenu']['upload.php'] ?? array(), 2 ) );
	}

	public function test_filter_page_is_not_registered_for_users_who_cannot_upload() {
		wp_set_current_user( self::$users['contributor'] );
		set_current_screen( 'upload' );

		$this->admin->easy_image_filters_admin_menu();

		$this->assertArrayNotHasKey( 'media_page_easy-image-filters-page', $GLOBALS['_registered_pages'] );
		$this->assertFalse( has_action( 'load-media_page_easy-image-filters-page', array( $this->admin, 'load_page' ) ) );
	}

	public function data_page_access() {
		return array(
			'author, own image'           => array( 'author', 'png', true ),
			'editor, other user\'s image' => array( 'editor', 'png', true ),
			'author, other user\'s image' => array( 'author', 'editor_png', false ),
			'administrator, pdf'          => array( 'administrator', 'pdf', false ),
			'administrator, unknown ID'   => array( 'administrator', 999999, false ),
		);
	}

	/**
	 * Opening the page for an image the user can't filter stops with a 403.
	 *
	 * @dataProvider data_page_access
	 *
	 * @param string     $role       Role.
	 * @param string|int $attachment Attachment key, or a raw ID.
	 * @param bool       $allowed    Expected.
	 */
	public function test_page_checks_the_requested_image( $role, $attachment, $allowed ) {
		wp_set_current_user( self::$users[ $role ] );
		$_GET['attachment_id'] = (string) ( is_int( $attachment ) ? $attachment : self::$attachments[ $attachment ] );

		$died = null;
		try {
			$this->admin->load_page();
		} catch ( WPDieException $e ) {
			$died = $e;
		}

		$this->assertSame( $allowed, null === $died );
	}

	public function test_page_has_a_title() {
		wp_set_current_user( self::$users['author'] );
		$_GET['attachment_id'] = (string) self::$attachments['png'];
		$GLOBALS['title']      = null;

		$this->admin->load_page();

		$this->assertSame( 'Easy Image Filters', $GLOBALS['title'] );
	}

	public function test_slider_labels_name_their_inputs() {
		wp_set_current_user( self::$users['author'] );
		$_GET['attachment_id'] = (string) self::$attachments['png'];

		ob_start();
		$this->admin->easy_image_filters_page_callback();
		$html = ob_get_clean();

		preg_match_all( '/<input type="range"[^>]*\bid="([^"]+)"/', $html, $inputs );
		$this->assertNotEmpty( $inputs[1] );
		foreach ( $inputs[1] as $id ) {
			$this->assertStringContainsString( '<label for="' . $id . '">', $html, "No label for #$id" );
		}
	}

	public function test_page_without_an_image_asks_to_choose_one() {
		wp_set_current_user( self::$users['author'] );

		ob_start();
		$this->admin->load_page();
		$this->admin->easy_image_filters_page_callback();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'Please select image to apply filters.', $html );
		$this->assertStringNotContainsString( 'eif-image', $html );
	}

	public function test_page_prints_the_image_url_and_type_escaped() {
		wp_set_current_user( self::$users['author'] );
		$_GET['attachment_id'] = (string) self::$attachments['jpeg'];

		ob_start();
		$this->admin->easy_image_filters_page_callback();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'data-img="' . esc_url( wp_get_attachment_url( self::$attachments['jpeg'] ) ) . '"', $html );
		$this->assertStringContainsString( 'data-attachment-id="' . self::$attachments['jpeg'] . '"', $html );
		$this->assertStringContainsString( 'data-mime="image/jpeg"', $html );
	}

	public function test_scripts_and_nonce_load_only_on_the_page_for_an_allowed_image() {
		wp_set_current_user( self::$users['author'] );
		set_current_screen( 'upload' );
		$this->admin->easy_image_filters_admin_menu();

		// Another admin screen.
		$this->admin->enqueue_scripts( 'upload.php' );
		$this->assertFalse( wp_script_is( 'easy-image-filters', 'enqueued' ) );

		// The page for someone else's image.
		$_GET['attachment_id'] = (string) self::$attachments['editor_png'];
		$this->admin->enqueue_scripts( 'media_page_easy-image-filters-page' );
		$this->assertFalse( wp_script_is( 'easy-image-filters', 'enqueued' ) );

		// The page for the author's own image.
		$_GET['attachment_id'] = (string) self::$attachments['png'];
		$this->admin->enqueue_scripts( 'media_page_easy-image-filters-page' );
		$this->assertTrue( wp_script_is( 'easy-image-filters', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'caman-js', 'enqueued' ) );
		$this->assertStringContainsString( 'eif_ajax_nonce', (string) wp_scripts()->get_data( 'easy-image-filters', 'data' ) );
	}
}
