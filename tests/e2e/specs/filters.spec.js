/**
 * External dependencies
 */
const fs = require( 'fs' );
const path = require( 'path' );

/**
 * WordPress dependencies
 */
const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );

/**
 * Internal dependencies
 */
const { axe } = require( '../utils' );

const FIXTURES = path.join( __dirname, '..', 'fixtures' );
const AUTHOR = {
	username: 'eif_e2e_author',
	email: 'eif_e2e_author@example.test',
	password: 'eif-e2e-password',
	roles: [ 'author' ],
};

/**
 * Open the filter page from the image's details in the Media Library modal.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {number}                          id   Attachment ID.
 */
async function openFiltersFromMediaModal( page, id ) {
	// Grid mode is saved per user and redirects without `item`, so set it first.
	await page.goto( '/wp-admin/upload.php?mode=grid' );
	await page.goto( `/wp-admin/upload.php?item=${ id }` );
	const button = page.locator( '.media-modal .easy-image-filters-button' );
	await expect( button ).toBeVisible();
	await button.click();
	await expect( page ).toHaveURL(
		new RegExp( `page=easy-image-filters-page&attachment_id=${ id }` )
	);
	// CamanJS marks the canvas once the image is drawn.
	await expect( page.locator( '#eif-image[data-caman-id]' ) ).toBeAttached();
}

/**
 * RGBA of one canvas pixel, as a string.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @return {Promise<string>} Pixel.
 */
function canvasPixel( page ) {
	return page.evaluate( () =>
		Array.from(
			document
				.querySelector( '#eif-image' )
				.getContext( '2d' )
				.getImageData( 40, 40, 1, 1 ).data
		).join( ',' )
	);
}

test.describe( 'Filters', () => {
	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllMedia();
		await requestUtils.deleteAllUsers();
	} );

	for ( const { file, mime, ext, magic } of [
		{
			file: 'sample.jpg',
			mime: 'image/jpeg',
			ext: 'jpg',
			magic: 'ffd8ff',
		},
		{
			file: 'sample.png',
			mime: 'image/png',
			ext: 'png',
			magic: '89504e',
		},
	] ) {
		test( `saves a filtered copy of a ${ ext.toUpperCase() } image as a new image`, async ( {
			page,
			requestUtils,
		} ) => {
			const fixture = fs.readFileSync( path.join( FIXTURES, file ) );
			const original = await requestUtils.uploadMedia(
				path.join( FIXTURES, file )
			);

			await openFiltersFromMediaModal( page, original.id );

			const before = await canvasPixel( page );
			await page
				.locator( '.eif-preset-button[data-preset="sepia"]' )
				.click();
			await expect( page.locator( '#eif-loader' ) ).toBeHidden();
			await expect.poll( () => canvasPixel( page ) ).not.toBe( before );

			await page.locator( '#eif-save' ).click();
			await expect( page ).toHaveURL( /upload\.php\?item=\d+/ );
			const copyId = Number(
				new URL( page.url() ).searchParams.get( 'item' )
			);
			expect( copyId ).not.toBe( original.id );

			const copy = await requestUtils.rest( {
				path: `/wp/v2/media/${ copyId }`,
			} );
			expect( copy.mime_type ).toBe( mime );
			expect( copy.source_url ).toMatch(
				new RegExp( `-filtered(-\\d+)?\\.${ ext }$` )
			);

			const copyBytes = await (
				await page.request.get( copy.source_url )
			).body();
			expect( copyBytes.subarray( 0, 3 ).toString( 'hex' ) ).toBe(
				magic
			);
			expect( copyBytes.equals( fixture ) ).toBe( false );

			// The original file is unchanged.
			const originalBytes = await (
				await page.request.get( original.source_url )
			).body();
			expect( originalBytes.equals( fixture ) ).toBe( true );
		} );
	}

	test( 'authors can filter their own images only', async ( {
		browser,
		requestUtils,
	} ) => {
		const author = await requestUtils.createUser( AUTHOR );
		const own = await requestUtils.uploadMedia(
			path.join( FIXTURES, 'sample.png' )
		);
		await requestUtils.rest( {
			method: 'POST',
			path: `/wp/v2/media/${ own.id }`,
			data: { author: author.id },
		} );
		const others = await requestUtils.uploadMedia(
			path.join( FIXTURES, 'sample.jpg' )
		);

		const context = await browser.newContext( {
			storageState: { cookies: [], origins: [] },
		} );
		const page = await context.newPage();
		await page.goto( '/wp-login.php' );
		await page.locator( '#user_login' ).fill( AUTHOR.username );
		await page.locator( '#user_pass' ).fill( AUTHOR.password );
		await page.locator( '#wp-submit' ).click();
		await expect( page ).toHaveURL( /wp-admin/ );

		// Own image: the button works and saving creates a copy.
		await openFiltersFromMediaModal( page, own.id );
		await page.locator( '#eif-save' ).click();
		await expect( page ).toHaveURL( /upload\.php\?item=\d+/ );

		// Someone else's image: no button, and the page refuses.
		await page.goto( `/wp-admin/upload.php?item=${ others.id }` );
		await expect( page.locator( '.media-modal' ) ).toBeVisible();
		await expect(
			page.locator( '.media-modal .easy-image-filters-button' )
		).toHaveCount( 0 );

		const response = await page.goto(
			`/wp-admin/upload.php?page=easy-image-filters-page&attachment_id=${ others.id }`
		);
		expect( response.status() ).toBe( 403 );

		await context.close();
	} );

	test( 'the filter page has no accessibility violations', async ( {
		page,
		requestUtils,
	} ) => {
		const image = await requestUtils.uploadMedia(
			path.join( FIXTURES, 'sample.png' )
		);
		await page.goto(
			`/wp-admin/upload.php?page=easy-image-filters-page&attachment_id=${ image.id }`
		);
		await expect(
			page.locator( '#eif-image[data-caman-id]' )
		).toBeAttached();

		expect( await axe( page, '#eif-wrap' ) ).toEqual( [] );

		// axe can't judge the buttons' contrast (Material Design Lite's ripple layer covers them),
		// so check text against background directly: WCAG AA needs 4.5:1 for this text size.
		const lowContrast = await page.evaluate( () => {
			const luminance = ( rgb ) => {
				const [ r, g, b ] = rgb
					.match( /\d+(\.\d+)?/g )
					.slice( 0, 3 )
					.map( ( value ) => {
						const c = Number( value ) / 255;
						return c <= 0.03928
							? c / 12.92
							: ( ( c + 0.055 ) / 1.055 ) ** 2.4;
					} );
				return 0.2126 * r + 0.7152 * g + 0.0722 * b;
			};
			return Array.from( document.querySelectorAll( '#eif-wrap button' ) )
				.map( ( button ) => {
					const style = window.getComputedStyle( button );
					const [ light, dark ] = [
						luminance( style.color ),
						luminance( style.backgroundColor ),
					].sort( ( a, b ) => b - a );
					return {
						button: button.id || button.dataset.preset,
						ratio: ( light + 0.05 ) / ( dark + 0.05 ),
					};
				} )
				.filter( ( { ratio } ) => ratio < 4.5 );
		} );
		expect( lowContrast ).toEqual( [] );
	} );
} );
