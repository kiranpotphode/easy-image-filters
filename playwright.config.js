/**
 * End-to-end tests (Playwright) against the wp-env test site on port 8885.
 *
 * Extends the `@wordpress/scripts` config: logged in as admin, reduced motion, one worker.
 * WP_BASE_URL must be set before that config (and the e2e utils) are loaded, as both default to
 * port 8889.
 */
process.env.WP_BASE_URL ??= 'http://localhost:8885';

const path = require( 'path' );
const { defineConfig } = require( '@playwright/test' );
const baseConfig = require( '@wordpress/scripts/config/playwright.config.js' );

module.exports = defineConfig( {
	...baseConfig,
	testDir: './tests/e2e/specs',
	globalSetup: path.resolve( __dirname, 'tests/e2e/global-setup.js' ),
	webServer: {
		...baseConfig.webServer,
		command: 'npm run test-env:start',
	},
} );
