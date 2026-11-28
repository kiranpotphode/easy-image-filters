<?php
/**
 * Saving a filtered copy of an image through admin-ajax (`eif_save_image`).
 *
 * @package Easy_Image_Filters
 */

/**
 * Save handler: permissions, validation and the stored attachment.
 *
 * @group ajax
 */
class SaveImageAjaxTest extends WP_Ajax_UnitTestCase {

	/**
	 * Users by role.
	 *
	 * @var int[]
	 */
	private static $users = array();

	/**
	 * Attachment IDs created by the handler during a test.
	 *
	 * @var int[]
	 */
	private $created = array();

	public static function wpSetUpBeforeClass( WP_UnitTest_Factory $factory ) {
		foreach ( array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' ) as $role ) {
			self::$users[ $role ] = $factory->user->create( array( 'role' => $role ) );
		}
	}

	public function tear_down() {
		foreach ( $this->created as $id ) {
			wp_delete_attachment( $id, true );
		}
		$this->remove_added_uploads();
		parent::tear_down();
	}

	/**
	 * Image bytes made with GD.
	 *
	 * @param string $type 'png' or 'jpeg'.
	 * @return string
	 */
	private static function image_bytes( $type ) {
		$image = imagecreatetruecolor( 40, 30 );
		imagefilledrectangle( $image, 0, 0, 19, 29, imagecolorallocate( $image, 200, 40, 40 ) );
		ob_start();
		if ( 'jpeg' === $type ) {
			imagejpeg( $image, null, 90 );
		} else {
			imagepng( $image );
		}
		return ob_get_clean();
	}

	/**
	 * Data URL as the browser sends it.
	 *
	 * @param string $bytes Data.
	 * @param string $mime  MIME type in the prefix.
	 * @return string
	 */
	private static function data_url( $bytes, $mime ) {
		return 'data:' . $mime . ';base64,' . base64_encode( $bytes ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * A source image in the Media Library, owned by `$owner`.
	 *
	 * @param string $type  'png' or 'jpeg'.
	 * @param int    $owner User ID.
	 * @return int Attachment ID.
	 */
	private function source( $type, $owner ) {
		$file = get_temp_dir() . 'eif-source-' . wp_generate_password( 6, false ) . ( 'jpeg' === $type ? '.jpg' : '.png' );
		file_put_contents( $file, self::image_bytes( $type ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$id = self::factory()->attachment->create_upload_object( $file );
		wp_delete_file( $file );
		wp_update_post(
			array(
				'ID'          => $id,
				'post_author' => $owner,
			)
		);
		return $id;
	}

	/**
	 * Call the handler.
	 *
	 * @param array $post POST fields; a valid nonce is added unless given. `old_image` (the 1.0.x
	 *                    field, ignored since 1.1.0) is sent too, so these tests also run against 1.0.x.
	 * @return array{0: mixed, 1: string} Decoded JSON (or null) and the raw response / die message.
	 */
	private function save( array $post ) {
		$_POST = $post + array(
			'_nonce_check' => wp_create_nonce( 'eif-ajax-nonce' ),
			'old_image'    => 'http://example.org/wp-content/uploads/eif-legacy.png',
		);

		$this->_last_response = '';
		$raw                  = '';
		try {
			$this->_handleAjax( 'eif_save_image' );
		} catch ( WPAjaxDieContinueException $e ) {
			$raw = $this->_last_response;
		} catch ( WPAjaxDieStopException $e ) {
			$raw = $e->getMessage();
		}

		$json = json_decode( $raw, true );
		if ( is_array( $json ) && ! empty( $json['data']['id'] ) ) {
			$this->created[] = (int) $json['data']['id'];
		}
		return array( $json, $raw );
	}

	/**
	 * Attachment IDs that exist now.
	 *
	 * @return int[]
	 */
	private function attachment_ids() {
		return get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'any',
				'fields'      => 'ids',
				'numberposts' => -1,
			)
		);
	}

	/**
	 * Files directly in this month's upload folder.
	 *
	 * @return string[]
	 */
	private function upload_files() {
		$dir = wp_upload_dir()['path'];
		return is_dir( $dir ) ? array_values( array_diff( scandir( $dir ), array( '.', '..' ) ) ) : array();
	}

	public function data_roles_that_can_edit_the_image() {
		return array(
			'administrator' => array( 'administrator' ),
			'editor'        => array( 'editor' ),
			'author (own)'  => array( 'author' ),
		);
	}

	/**
	 * Users who can edit the image get a new PNG attachment; the source stays as it was.
	 *
	 * @dataProvider data_roles_that_can_edit_the_image
	 *
	 * @param string $role Role.
	 */
	public function test_saves_png_copy_as_new_attachment( $role ) {
		wp_set_current_user( self::$users[ $role ] );
		$source = $this->source( 'png', self::$users[ $role ] );
		$before = md5_file( get_attached_file( $source ) );

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
			)
		);

		$this->assertTrue( $json['success'], 'Response: ' . wp_json_encode( $json ) );
		$id = $json['data']['id'];
		$this->assertNotSame( $source, $id );
		$this->assertSame( 'image/png', get_post_mime_type( $id ) );

		$file = get_attached_file( $id );
		$this->assertFileExists( $file );
		$this->assertMatchesRegularExpression( '/-filtered(-\d+)?\.png$/', $file );
		$this->assertSame( IMAGETYPE_PNG, wp_getimagesize( $file )[2] );
		$this->assertStringStartsNotWith( 'http', get_post_meta( $id, '_wp_attached_file', true ), 'Stored file path must be relative to uploads.' );
		$this->assertNotEmpty( wp_get_attachment_metadata( $id )['width'] );
		$this->assertSame( admin_url( 'upload.php?item=' . $id ), $json['data']['url'] );

		$this->assertSame( $before, md5_file( get_attached_file( $source ) ), 'The source file must not change.' );
	}

	public function test_saves_jpeg_copy_as_real_jpeg() {
		wp_set_current_user( self::$users['editor'] );
		$source = $this->source( 'jpeg', self::$users['author'] );

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'new_image'     => self::data_url( self::image_bytes( 'jpeg' ), 'image/jpeg' ),
			)
		);

		$this->assertTrue( $json['success'], 'Response: ' . wp_json_encode( $json ) );
		$file = get_attached_file( $json['data']['id'] );
		$this->assertMatchesRegularExpression( '/-filtered(-\d+)?\.jpg$/', $file );
		$this->assertSame( IMAGETYPE_JPEG, wp_getimagesize( $file )[2] );
		$this->assertSame( 'image/jpeg', get_post_mime_type( $json['data']['id'] ) );
	}

	public function test_deleting_the_copy_removes_its_files() {
		wp_set_current_user( self::$users['administrator'] );
		$source = $this->source( 'png', self::$users['administrator'] );

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
			)
		);
		$file         = get_attached_file( $json['data']['id'] );
		$this->assertFileExists( $file );

		wp_delete_attachment( $json['data']['id'], true );
		$this->assertFileDoesNotExist( $file );
	}

	public function test_bad_nonce_is_refused() {
		wp_set_current_user( self::$users['administrator'] );
		$source = $this->source( 'png', self::$users['administrator'] );
		$count  = count( $this->attachment_ids() );

		list( , $raw ) = $this->save(
			array(
				'_nonce_check'  => 'not-a-nonce',
				'attachment_id' => $source,
				'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
			)
		);

		$this->assertSame( '-1', $raw );
		$this->assertCount( $count, $this->attachment_ids() );
	}

	public function data_roles_without_upload_files() {
		return array(
			'contributor' => array( 'contributor' ),
			'subscriber'  => array( 'subscriber' ),
		);
	}

	/**
	 * Users without `upload_files` can't save copies, even of their own attachments.
	 *
	 * @dataProvider data_roles_without_upload_files
	 *
	 * @param string $role Role.
	 */
	public function test_users_who_cannot_upload_are_refused( $role ) {
		$source = $this->source( 'png', self::$users[ $role ] );
		wp_set_current_user( self::$users[ $role ] );
		$count = count( $this->attachment_ids() );
		$files = $this->upload_files();

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
			)
		);

		$this->assertFalse( $json['success'] ?? null );
		$this->assertCount( $count, $this->attachment_ids() );
		$this->assertSame( $files, $this->upload_files() );
	}

	public function test_author_cannot_save_from_another_users_image() {
		$source = $this->source( 'png', self::$users['editor'] );
		wp_set_current_user( self::$users['author'] );
		$count = count( $this->attachment_ids() );

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
			)
		);

		$this->assertFalse( $json['success'] ?? null );
		$this->assertCount( $count, $this->attachment_ids() );
	}

	/**
	 * A client-chosen file name (1.0.x sent `old_image`) must never decide the stored name or type.
	 */
	public function data_client_file_names() {
		return array(
			'php'      => array( 'eif-test.php' ),
			'phtml'    => array( 'eif-test.phtml' ),
			'html'     => array( 'eif-test.html' ),
			'svg'      => array( 'eif-test.svg' ),
			'htaccess' => array( '.htaccess' ),
		);
	}

	/**
	 * The stored file is always an image named after the source.
	 *
	 * @dataProvider data_client_file_names
	 *
	 * @param string $name Client file name.
	 */
	public function test_client_file_name_is_ignored( $name ) {
		wp_set_current_user( self::$users['administrator'] );
		$source = $this->source( 'png', self::$users['administrator'] );

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'old_image'     => 'http://example.org/wp-content/uploads/' . $name,
				'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
			)
		);

		foreach ( $this->upload_files() as $file ) {
			$this->assertMatchesRegularExpression( '/\.(png|jpe?g)$/', $file, "Unexpected file $file" );
		}
		$this->assertTrue( $json['success'] ?? null );
	}

	public function data_invalid_image_data() {
		$png  = self::image_bytes( 'png' );
		$jpeg = self::image_bytes( 'jpeg' );
		return array(
			'php code'                   => array( 'png', self::data_url( '<?php echo 42;', 'image/png' ) ),
			'svg'                        => array( 'png', self::data_url( '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'image/png' ) ),
			'html'                       => array( 'png', self::data_url( '<p>x</p>', 'image/png' ) ),
			'png data for a jpeg source' => array( 'jpeg', self::data_url( $png, 'image/png' ) ),
			'png data with jpeg prefix'  => array( 'jpeg', self::data_url( $png, 'image/jpeg' ) ),
			'jpeg data for a png source' => array( 'png', self::data_url( $jpeg, 'image/png' ) ),
			'invalid base64'             => array( 'png', 'data:image/png;base64,***not base64***' ),
			'no data url prefix'         => array( 'png', base64_encode( $png ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			'svg prefix'                 => array( 'png', self::data_url( $png, 'image/svg+xml' ) ),
			'empty'                      => array( 'png', '' ),
			'array instead of string'    => array( 'png', array( 'x' ) ),
		);
	}

	/**
	 * Data that isn't an image of the source's type stores nothing.
	 *
	 * @dataProvider data_invalid_image_data
	 *
	 * @param string       $source_type Source image type.
	 * @param string|array $new_image   Posted data.
	 */
	public function test_invalid_image_data_is_refused( $source_type, $new_image ) {
		wp_set_current_user( self::$users['administrator'] );
		$source = $this->source( $source_type, self::$users['administrator'] );
		$count  = count( $this->attachment_ids() );
		$files  = $this->upload_files();

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'new_image'     => $new_image,
			)
		);

		$this->assertFalse( $json['success'] ?? null );
		$this->assertCount( $count, $this->attachment_ids() );
		$this->assertSame( $files, $this->upload_files() );
	}

	public function test_non_image_attachment_is_refused() {
		wp_set_current_user( self::$users['administrator'] );
		$text = self::factory()->attachment->create(
			array(
				'post_mime_type' => 'text/plain',
				'file'           => 'notes.txt',
			)
		);
		$post = self::factory()->post->create();

		foreach ( array( $text, $post, 0, 999999 ) as $id ) {
			list( $json ) = $this->save(
				array(
					'attachment_id' => $id,
					'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
				)
			);
			$this->assertFalse( $json['success'] ?? null, "ID $id" );
		}
	}

	public function test_data_over_the_upload_limit_is_refused() {
		wp_set_current_user( self::$users['administrator'] );
		$source = $this->source( 'png', self::$users['administrator'] );
		$count  = count( $this->attachment_ids() );
		$limit  = static function () {
			return 16;
		};
		add_filter( 'upload_size_limit', $limit );

		list( $json ) = $this->save(
			array(
				'attachment_id' => $source,
				'new_image'     => self::data_url( self::image_bytes( 'png' ), 'image/png' ),
			)
		);

		remove_filter( 'upload_size_limit', $limit );
		$this->assertFalse( $json['success'] ?? null );
		$this->assertCount( $count, $this->attachment_ids() );
	}
}
