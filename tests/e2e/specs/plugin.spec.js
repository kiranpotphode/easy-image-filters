/**
 * External dependencies
 */
const { test, expect } = require( '@playwright/test' );

/**
 * Internal dependencies
 */
const { wp } = require( '../utils' );

test.describe( 'Plugin', () => {
	test( 'is active on the test site', async ( { page } ) => {
		expect(
			wp( 'plugin is-active easy-image-filters && echo active' )
		).toBe( 'active' );

		await page.goto( '/wp-admin/plugins.php' );
		await expect(
			page.locator( 'tr.active[data-slug="easy-image-filters"]' )
		).toBeVisible();
	} );
} );
