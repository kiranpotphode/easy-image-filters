/* global jQuery, Caman, ajaxurl, easyImageFilters */
/**
 * Filter page: apply CamanJS filters and presets to the image, then save a copy.
 *
 * @param {typeof jQuery} $ jQuery.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		const $image = $( '#eif-image' );

		if ( ! $image.length ) {
			return;
		}

		const imageUrl = $image.data( 'img' );

		Caman( '#eif-image', imageUrl, function () {
			this.render();
		} );

		$( '#eif-presets' ).on( 'click', '.eif-preset-button', function () {
			$( '#eif-loader' ).show();
			const preset = $( this ).data( 'preset' );

			Caman( '#eif-image', imageUrl, function () {
				this.revert( true );

				switch ( preset ) {
					case 'brightness':
						this.brightness( 30 );
						break;

					case 'noise':
						this.noise( 10 );
						break;

					case 'contrast':
						this.contrast( 10 );
						break;

					case 'sepia':
						this.sepia( 10 );
						break;

					case 'colorize':
						this.colorize( 60, 105, 218, 10 );
						break;

					case 'tiltShift':
						this.tiltShift( {
							angle: 90,
							focusWidth: 600,
						} );
						break;

					case 'posterize':
						this.posterize( 8, 8 );
						break;

					default:
						this[ preset ]();
						break;
				}

				this.render( function () {
					$( '#eif-loader' ).hide();
				} );
			} );
		} );

		$( '#eif-filters' ).on( 'change', 'input', function () {
			const filter = $( this ).data( 'filter' );
			const value = this.value;

			Caman( '#eif-image', imageUrl, function () {
				this.revert( false );

				switch ( filter ) {
					case 'red':
					case 'green':
					case 'blue':
						this.channels( { [ filter ]: value } );
						break;

					case 'gamma':
						this.gamma( parseFloat( value ) );
						break;

					default:
						this[ filter ]( parseInt( value, 10 ) );
				}

				this.render();
			} );
		} );

		/**
		 * Show why saving failed, as a WordPress admin notice above the image.
		 *
		 * @param {Object} [response] JSON response from the save request.
		 */
		const showSaveError = function ( response ) {
			$( '#eif-loader' ).hide();

			const message =
				response &&
				response.data &&
				'string' === typeof response.data.message
					? response.data.message
					: easyImageFilters.saveError;

			$( '.eif-save-error' ).remove();

			// Built from nodes, with the message as text (never parsed as HTML).
			const notice = document.createElement( 'div' );
			notice.className = 'notice notice-error eif-save-error';
			notice.setAttribute( 'role', 'alert' );
			const paragraph = document.createElement( 'p' );
			paragraph.textContent = message;
			notice.appendChild( paragraph );

			$( '#eif-image-wrapper' ).before( notice );
		};

		$( '#eif-save' ).on( 'click', function () {
			// Save in the source's own format: JPEG stays JPEG, PNG stays PNG.
			const type =
				'image/jpeg' === $image.data( 'mime' ) ? 'jpeg' : 'png';

			Caman( '#eif-image', imageUrl, function () {
				$( '#eif-loader' ).show();

				const data = {
					action: 'eif_save_image',
					attachment_id: $image.data( 'attachment-id' ),
					new_image: this.toBase64( type ),
					_nonce_check: easyImageFilters.ajaxNonce,
				};

				// ajaxurl is defined in the admin header and points to admin-ajax.php.
				$.post( ajaxurl, data )
					.done( function ( response ) {
						// Go to the new copy in the Media Library (URL built by the server).
						if (
							response &&
							response.success &&
							response.data &&
							'string' === typeof response.data.url
						) {
							window.location.href = response.data.url;
						} else {
							showSaveError( response );
						}
					} )
					.fail( function ( xhr ) {
						showSaveError( xhr.responseJSON );
					} );
			} );
		} );

		$( '#eif-reset' ).on( 'click', function () {
			Caman( '#eif-image', imageUrl, function () {
				this.revert( true );

				$( '#eif-filters .mdl-slider' ).each( function () {
					this.MaterialSlider.change( 0 );
				} );
			} );
		} );
	} );
} )( jQuery );
