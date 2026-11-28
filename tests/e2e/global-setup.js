/**
 * External dependencies
 */
const wordpressSetup = require( '@wordpress/scripts/config/playwright/global-setup.js' );

/**
 * Internal dependencies
 */
const { wp } = require( './utils' );

/**
 * Activate the plugin on the site under test, then log in (as `@wordpress/scripts` does).
 *
 * @param {import('@playwright/test').FullConfig} config Playwright config.
 */
module.exports = async function globalSetup( config ) {
	wp( 'plugin activate easy-image-filters', { log: true } );
	await wordpressSetup( config );
};
