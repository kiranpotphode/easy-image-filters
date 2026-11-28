<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       http://kiranpotphode.com/
 * @since      1.0.0
 *
 * @package    Easy_Image_Filters
 * @subpackage Easy_Image_Filters/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Easy_Image_Filters
 * @subpackage Easy_Image_Filters/admin
 * @author     Kiran Potphode <kiranpotphode15@gmail.com>
 */
class Easy_Image_Filters_Admin {

	/**
	 * Image types that can be filtered: MIME type => file extension of the saved copy.
	 *
	 * @since 1.1.0
	 * @var string[]
	 */
	const IMAGE_TYPES = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
	);

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Easy_Image_Filters_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Easy_Image_Filters_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		 global $pagenow, $typenow;

		 if( $pagenow === 'upload.php' ){

			if( isset( $_GET['page'] ) && 'easy-image-filters-page' == $_GET['page'] ){
				wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/easy-image-filters-admin.css', array(), $this->version, 'all' );
				wp_enqueue_style( 'material-css', plugin_dir_url( __FILE__ ) . 'css/material.min.css', array(), $this->version, 'all' );
			}

		 }

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Easy_Image_Filters_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Easy_Image_Filters_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		global $pagenow, $typenow;

		if( $pagenow === 'upload.php' ){

			if( isset( $_GET['page'] ) && 'easy-image-filters-page' == $_GET['page'] ){
				wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/easy-image-filters-admin.js', array( 'jquery' ), $this->version, false );
				wp_enqueue_script( 'caman-js', plugin_dir_url( __FILE__ ) . 'js/caman.full.min.js', array( 'jquery' ), $this->version, true );
				wp_enqueue_script( 'material-js', plugin_dir_url( __FILE__ ) . 'js/material.min.js', array( 'jquery' ), $this->version, false );

				$translation_array = array(
					'eif_ajax_nonce' => wp_create_nonce( 'eif-ajax-nonce' ),
					'save_error'     => __( 'The image could not be saved. Please try again.', 'easy-image-filters' ),
				);

				wp_localize_script( $this->plugin_name, 'eif_js_obj', $translation_array );
			}

		}

	}

	/**
	 * Init
	 */
	public function init(){
		add_action('wp_ajax_eif_save_image', array( $this,'easy_image_filters_save_image_ajax_callback') );
	}

	/**
	 * attachment_fields_to_edit
	 */
	public function easy_image_filters_attachment_fields_to_edit( $form_fields, $post ){
		if( $post->post_mime_type == 'image/jpeg' || $post->post_mime_type == 'image/jpg' || $post->post_mime_type == 'image/png' ){
			$form_fields['eif-apply-filter-sbutton'] = array(
				'label' => __('Add Image effects', 'easy-image-filters'),
				'input' => 'html',
				'helps' => __('Apply filter effects to image.', 'easy-image-filters'),
				'html' => '<a class="button easy-image-filters-button" href="'.admin_url('upload.php?page=easy-image-filters-page').'&attachment_id='.$post->ID.'">'.__('Add','easy-image-filters').'</a>',
			);
		}
		return $form_fields;
	}

	/**
	 *
	 */
	public function easy_image_filters_admin_menu(){
		add_submenu_page( 'upload.php', __('Easy Image Filters', 'easy-image-filters'), __('Easy Image Filters','easy-image-filters'), 'manage_options', 'easy-image-filters-page', array($this, 'easy_image_filters_page_callback') );
		remove_submenu_page( 'upload.php', 'easy-image-filters-page' );
	}

	public function easy_image_filters_page_callback() {

		require_once plugin_dir_path( __FILE__ ) . 'partials/easy-image-filters-admin-display.php';

	}

	/**
	 * Whether the current user may apply filters to an attachment and save a copy of it.
	 *
	 * The attachment must be a JPEG or PNG image, and the user needs `upload_files` (the copy is a
	 * new upload) and `edit_post` on the source image.
	 *
	 * @since 1.1.0
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public static function user_can_filter( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return false;
		}

		$post = get_post( $attachment_id );

		return $post instanceof WP_Post
			&& 'attachment' === $post->post_type
			&& isset( self::IMAGE_TYPES[ $post->post_mime_type ] )
			&& current_user_can( 'upload_files' )
			&& current_user_can( 'edit_post', $attachment_id );
	}

	/**
	 * Save a filtered copy of an image as a new attachment (admin-ajax `eif_save_image`).
	 *
	 * Expects `attachment_id` (the source image) and `new_image` (a base64 data URL of the same
	 * image type). The source attachment is never changed. Responds with JSON.
	 */
	public function easy_image_filters_save_image_ajax_callback() {

		check_ajax_referer( 'eif-ajax-nonce', '_nonce_check' );

		$attachment_id = isset( $_POST['attachment_id'] ) && is_scalar( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;

		if ( ! self::user_can_filter( $attachment_id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Sorry, you are not allowed to edit this image.', 'easy-image-filters' ) ),
				403
			);
		}

		$mime_type = get_post_mime_type( $attachment_id );

		// Base64 image data: not sanitized as text, but decoded and validated as an image below.
		$data_url = isset( $_POST['new_image'] ) && is_string( $_POST['new_image'] ) ? wp_unslash( $_POST['new_image'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$bytes = self::decode_image( $data_url, $mime_type );
		if ( is_wp_error( $bytes ) ) {
			wp_send_json_error( array( 'message' => $bytes->get_error_message() ), 400 );
		}

		$copy_id = self::store_copy( $attachment_id, $mime_type, $bytes );
		if ( is_wp_error( $copy_id ) ) {
			wp_send_json_error( array( 'message' => $copy_id->get_error_message() ), 500 );
		}

		wp_send_json_success(
			array(
				'id'  => $copy_id,
				'url' => admin_url( 'upload.php?item=' . $copy_id ),
			)
		);
	}

	/**
	 * Decode a base64 data URL and check that it holds an image of the expected type.
	 *
	 * @since 1.1.0
	 *
	 * @param string $data_url  Data URL from the browser.
	 * @param string $mime_type Expected MIME type (the source image's).
	 * @return string|WP_Error Image bytes.
	 */
	private static function decode_image( $data_url, $mime_type ) {
		$invalid = new WP_Error( 'eif_invalid_image', __( 'The image could not be saved because its data is not valid.', 'easy-image-filters' ) );
		$prefix  = 'data:' . $mime_type . ';base64,';

		if ( ! is_string( $data_url ) || 0 !== strpos( $data_url, $prefix ) ) {
			return $invalid;
		}

		$max_bytes = (int) wp_max_upload_size();
		$too_large = new WP_Error(
			'eif_image_too_large',
			/* translators: %s: Maximum upload size, e.g. "8 MB". */
			sprintf( __( 'The image could not be saved because it is larger than the maximum upload size (%s).', 'easy-image-filters' ), size_format( $max_bytes ) )
		);

		$encoded = substr( $data_url, strlen( $prefix ) );
		if ( $max_bytes > 0 && strlen( $encoded ) > 4 * (int) ceil( $max_bytes / 3 ) ) {
			return $too_large;
		}

		$bytes = base64_decode( $encoded, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Image data sent by the browser.
		if ( false === $bytes || '' === $bytes ) {
			return $invalid;
		}
		if ( $max_bytes > 0 && strlen( $bytes ) > $max_bytes ) {
			return $too_large;
		}

		// Silenced like core's wp_getimagesize(): data that isn't an image raises a notice, and the
		// result is checked below.
		$size = @getimagesizefromstring( $bytes ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_array( $size ) || empty( $size[0] ) || empty( $size[1] ) || ! isset( $size['mime'] ) || $size['mime'] !== $mime_type ) {
			return $invalid;
		}

		return $bytes;
	}

	/**
	 * Store image bytes as a new attachment next to the other uploads of this month.
	 *
	 * The file is named after the source (`<name>-filtered.<ext>`) and written through
	 * `wp_upload_bits()`, so WordPress' allowed file types apply.
	 *
	 * @since 1.1.0
	 *
	 * @param int    $source_id Source attachment ID.
	 * @param string $mime_type MIME type of the image (one of IMAGE_TYPES).
	 * @param string $bytes     Validated image bytes.
	 * @return int|WP_Error New attachment ID.
	 */
	private static function store_copy( $source_id, $mime_type, $bytes ) {
		if ( is_multisite() && function_exists( 'upload_is_user_over_quota' ) && upload_is_user_over_quota( false ) ) {
			return new WP_Error( 'eif_over_quota', __( 'The image could not be saved because the site has no upload space left.', 'easy-image-filters' ) );
		}

		$source_file = (string) get_post_meta( $source_id, '_wp_attached_file', true );
		$name        = pathinfo( wp_basename( $source_file ), PATHINFO_FILENAME );
		$filename    = sanitize_file_name( ( '' !== $name ? $name : 'image' ) . '-filtered.' . self::IMAGE_TYPES[ $mime_type ] );

		$upload = wp_upload_bits( $filename, null, $bytes );
		if ( ! empty( $upload['error'] ) ) {
			return new WP_Error( 'eif_upload_failed', $upload['error'] );
		}

		$copy_id = wp_insert_attachment(
			array(
				'post_mime_type' => $mime_type,
				'post_title'     => sanitize_text_field( pathinfo( $upload['file'], PATHINFO_FILENAME ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'guid'           => $upload['url'],
			),
			$upload['file'],
			0,
			true
		);

		if ( is_wp_error( $copy_id ) ) {
			wp_delete_file( $upload['file'] );
			return $copy_id;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $copy_id, wp_generate_attachment_metadata( $copy_id, $upload['file'] ) );

		return $copy_id;
	}
}
