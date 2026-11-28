<?php
/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       http://kiranpotphode.com/
 * @since      1.0.0
 *
 * @package    Easy_Image_Filters
 * @subpackage Easy_Image_Filters/admin/partials
 *
 * @var int $easy_image_filters_attachment_id Image to filter, already checked with
 *                                            Easy_Image_Filters_Admin::user_can_filter(); 0 when none.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( ! $easy_image_filters_attachment_id ) { ?>
<div class="wrap">
	<h1><?php esc_html_e( 'Please select image to apply filters.', 'easy-image-filters' ); ?></h1>
	<p><a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>"><?php esc_html_e( 'Go to the Media Library', 'easy-image-filters' ); ?></a></p>
</div>
<?php } else { ?>
<div class="wrap" id="eif-wrap"><div id="icon-tools" class="icon32"></div>
	<h1><?php esc_html_e( 'Easy Image Filters', 'easy-image-filters' ); ?></h1>
	<div id="eif-image-wrapper">
		<canvas id="eif-image" data-img="<?php echo esc_url( wp_get_attachment_url( $easy_image_filters_attachment_id ) ); ?>" data-attachment-id="<?php echo esc_attr( $easy_image_filters_attachment_id ); ?>" data-mime="<?php echo esc_attr( get_post_mime_type( $easy_image_filters_attachment_id ) ); ?>">
		</canvas>
		<div id="eif-loader" class="mdl-progress mdl-js-progress mdl-progress__indeterminate"></div>
		<div id="eif-controls">
			<button class="mdl-button mdl-js-button mdl-button--raised mdl-button--colored mdl-js-ripple-effect" id="eif-save"><?php esc_html_e( 'Save', 'easy-image-filters' ); ?></button>
			<div class="mdl-tooltip mdl-tooltip--large" for="eif-save">
			<?php esc_html_e( 'Save copy of image with applied effects.', 'easy-image-filters' ); ?>
			</div>
			<button class="mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect" id="eif-reset"><?php esc_html_e( 'Reset', 'easy-image-filters' ); ?></button>
			<div class="mdl-tooltip mdl-tooltip--large" for="eif-reset">
			<?php esc_html_e( 'Reset all effects and filters and load origional image.', 'easy-image-filters' ); ?>
			</div>
		</div>
	</div>



	<div class="mdl-grid">
		<div class="mdl-cell mdl-cell--6-col mdl-cell--12-col-tablet">
				<div class="title"><?php esc_html_e( 'Adjustments', 'easy-image-filters' ); ?></div>
			<div id="eif-filters">

				<label for="eif-red"><?php esc_html_e( 'Red', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="red" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-red" id="eif-red"/>

				<label for="eif-green"><?php esc_html_e( 'Green', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="green" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-green" id="eif-green"/>

				<label for="eif-blue"><?php esc_html_e( 'Blue', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="blue" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-blue" id="eif-blue"/>

				<label for="eif-brightness"><?php esc_html_e( 'Brightness', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="brightness" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-brightness" id="eif-brightness"/>

				<label for="eif-contrast"><?php esc_html_e( 'Contrast', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="contrast" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-contrast" id="eif-contrast"/>

				<label for="eif-vibrance"><?php esc_html_e( 'Vibrance', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="vibrance" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-vibrance" id="eif-vibrance"/>

				<label for="eif-saturation"><?php esc_html_e( 'Saturation', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="saturation" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-saturation" id="eif-saturation"/>

				<label for="eif-exposure"><?php esc_html_e( 'Exposure', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="exposure" class="mdl-slider mdl-js-slider" min="-100" max="100" value="0" name="eif-exposure" id="eif-exposure"/>

				<label for="eif-hue"><?php esc_html_e( 'Hue', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="hue" class="mdl-slider mdl-js-slider" min="0" max="360" value="0" name="eif-hue" id="eif-hue"/>

				<label for="eif-sepia"><?php esc_html_e( 'Sepia', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="sepia" class="mdl-slider mdl-js-slider" min="0" max="100" value="0" name="eif-sepia" id="eif-sepia"/>

				<label for="eif-gamma"><?php esc_html_e( 'Gamma', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="gamma" class="mdl-slider mdl-js-slider" min="0" max="4" value="0" step='0.1' name="eif-gamma" id="eif-gamma"/>

				<label for="eif-noise"><?php esc_html_e( 'Noise', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="noise" class="mdl-slider mdl-js-slider" min="0" max="100" value="0" name="eif-noise" id="eif-noise"/>

				<label for="eif-clip"><?php esc_html_e( 'Clip', 'easy-image-filters' ); ?>: </label>
				<input type="range" data-filter="clip" class="mdl-slider mdl-js-slider" class="mdl-slider mdl-js-slider" min="0" max="100" value="0" name="eif-clip" id="eif-clip"/>

			</div>

		</div>
		<div class="mdl-cell mdl-cell--6-col mdl-cell--12-col-tablet">
			<div id="eif-presets">
				<div class="title"><?php esc_html_e( 'Presets', 'easy-image-filters' ); ?></div>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="invert"><?php esc_html_e( 'Invert', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="greyscale"><?php esc_html_e( 'Grayscale', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="brightness"><?php esc_html_e( 'Brightness', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="noise"><?php esc_html_e( 'Noise', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="sepia"><?php esc_html_e( 'Sepia', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="contrast"><?php esc_html_e( 'Contrast', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="colorize"><?php esc_html_e( 'Colorize', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="vintage"><?php esc_html_e( 'Vintage', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="lomo"><?php esc_html_e( 'Lomo', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="emboss"><?php esc_html_e( 'Emboss', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="tiltShift"><?php esc_html_e( 'Tilt Shift', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="radialBlur"><?php esc_html_e( 'Radial Blur', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="edgeEnhance"><?php esc_html_e( 'Edge Enhance', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="posterize"><?php esc_html_e( 'Posterize', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="clarity"><?php esc_html_e( 'Clarity', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="orangePeel"><?php esc_html_e( 'Orange Peel', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="sinCity"><?php esc_html_e( 'Sin City', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="sunrise"><?php esc_html_e( 'Sunrise', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="crossProcess"><?php esc_html_e( 'Cross Process', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="hazyDays"><?php esc_html_e( 'Hazy Days', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="love"><?php esc_html_e( 'Love', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="grungy"><?php esc_html_e( 'Grungy', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="pinhole"><?php esc_html_e( 'Pinhole', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="oldBoot"><?php esc_html_e( 'Old Boot', 'easy-image-filters' ); ?></button>
				<button class="eif-preset-button mdl-button mdl-js-button mdl-button--raised mdl-js-ripple-effect mdl-button--accent" data-preset="glowingSun"><?php esc_html_e( 'Glowing Sun', 'easy-image-filters' ); ?></button>

			</div>

		</div>
	</div>
</div>
	<?php
}
