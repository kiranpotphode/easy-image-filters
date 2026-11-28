=== Easy Image Filters ===
Contributors: kiranpotphode
Tags: image, filters, photo effects, media library, image editor
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Apply filters and effects to Media Library images and save the result as a new image, without changing the original.

== Description ==

Easy Image Filters adds filters and effects to the images in your Media Library. Adjust colours, brightness and contrast, or pick a preset, and save the result as a new image. The original image is never changed.

### Features ###

1. Edit images without leaving the WordPress admin.
1. Adjust red, green and blue, brightness, contrast, vibrance, saturation, exposure, hue, sepia, gamma, noise and clip.
1. Choose from more than 20 presets, such as Vintage, Lomo, Sin City and Tilt Shift.
1. Save the result to the Media Library as a new image, in the same format as the original.
1. The filters run in your browser; the plugin adds nothing to the front end of your site.

### How to use ###

Open an image in the Media Library and click **Add** next to "Add Image effects". Adjust the image or pick a preset, then click **Save**. The new image opens in the Media Library.

The filters are available to every user who can upload files and edit that image: administrators and editors for any image, and authors for their own images.

This plugin is implemented using [CamanJS](https://github.com/meltingice/CamanJS).

== Installation ==

1. In the WordPress admin, go to Plugins → Add New, search for "Easy Image Filters", then click Install and Activate.
1. Or upload the `easy-image-filters` folder to the `/wp-content/plugins/` directory, then activate the plugin on the Plugins screen.

== Frequently Asked Questions ==

= Which image formats are supported? =

JPEG and PNG. The new image is saved in the same format as the original.

= Does the plugin change my original image? =

No. The result is saved as a new image named after the original, for example `photo-filtered.jpg`. The original stays as it was.

= Who can use the filters? =

Users who can upload files and edit the image: administrators and editors for any image, and authors for their own images.

= Does the plugin store data or contact other services? =

No. The plugin has no settings and stores nothing except the new images you save, which are normal Media Library items. The filters run in your browser; the plugin makes no external requests and sets no cookies. Images you saved stay in the Media Library if you uninstall the plugin.

= I deleted an image saved with version 1.0.3 or earlier, but its files are still on the server. Why? =

Images saved with those versions were stored with an incomplete file reference, so deleting them in the Media Library left their files behind. Images saved with version 1.1.0 or later are deleted completely. Leftover files can be removed with your hosting file manager or an FTP client.

= Where is the source code of the bundled libraries? =

See "Third-party libraries" below. The plugin's own source is on [GitHub](https://github.com/kiranpotphode/easy-image-filters).

== Screenshots ==

1. The "Add Image effects" button in the Media Library image details.
2. The filter page with adjustments and presets, here with the Vintage preset applied.

== Third-party libraries ==

Easy Image Filters bundles these libraries (minified):

* [CamanJS](https://github.com/meltingice/CamanJS/tree/v4.1.1) 4.1.1, BSD 3-Clause License: image filters and presets.
* [Material Design Lite](https://github.com/google/material-design-lite/tree/v1.0.6) 1.0.6, Apache License 2.0: buttons, sliders and progress bar on the filter page.
* [Roboto](https://github.com/googlefonts/roboto-2) font, Apache License 2.0.

== Changelog ==

= 1.1.0 =
* Security hardening of image saving.
* Editors, and authors for their own images, can now apply filters (previously administrators only). The "Add Image effects" button shows only to users who can use it.
* New images keep the original's format (JPEG or PNG) and are named after it, for example `photo-filtered.jpg`.
* Deleting a saved image now also deletes its files.
* Errors while saving are shown on the filter page.
* The plugin no longer loads files on the front end of the site.
* Compatibility with PHP 8 and WordPress 7.1. Requires WordPress 6.6 and PHP 7.4.
* Translation template and coding standards updates.

= 1.0.3 =
* PHPCS fixes.

= 1.0.2 =
* Fix image generation.
* Improve security.

= 1.0.1 =
* Tested up to WordPress 4.8.

= 1.0 =
* Plugin released.

== Upgrade Notice ==

= 1.1.0 =
Security hardening of image saving, and compatibility with WordPress 7.1 and PHP 8. Update recommended. Requires WordPress 6.6 and PHP 7.4.
