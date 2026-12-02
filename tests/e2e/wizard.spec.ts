/**
 * The whole first-run journey as a non-technical user would do it.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

const rest = ( requestUtils: any, path: string, data = {} ) =>
	requestUtils.rest( { path: `/theme-guru/v1${ path }`, method: 'POST', data } );

test.describe( 'Theme Guru wizard', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		await rest( requestUtils, '/reset' );
		await rest( requestUtils, '/setup-complete', { complete: false } );
	} );

	test( 'pick a look, preview it, publish it', async ( { page, admin } ) => {
		await admin.visitAdminPage( 'admin.php', 'page=theme-guru' );

		// Step 1: starter sites.
		await expect( page.getByRole( 'heading', { name: 'Let’s design your website' } ) ).toBeVisible();
		const restaurant = page.locator( '.tg-starter', { hasText: 'Restaurant' } );
		await restaurant.getByRole( 'button', { name: 'Just the look' } ).click();

		// Step 2: colours. Picking a palette updates the preview instantly.
		await expect( page.getByRole( 'heading', { name: 'Choose your colours' } ) ).toBeVisible();
		await page.getByRole( 'radio', { name: /Forest/ } ).click();
		const frame = page.frameLocator( '.tg-preview iframe' );
		await expect
			.poll( async () =>
				frame.locator( 'html' ).evaluate( () =>
					getComputedStyle( document.documentElement ).getPropertyValue( '--wp--preset--color--primary' ).trim()
				), { timeout: 20_000 } )
			.toBe( '#2f6b3a' );

		// Steps 3-6.
		for ( const heading of [ 'Choose your fonts', 'Look and feel', 'Header and footer', 'Your details' ] ) {
			await page.getByRole( 'button', { name: 'Next', exact: true } ).click();
			await expect( page.getByRole( 'heading', { name: heading } ) ).toBeVisible();
		}
		await page.getByRole( 'textbox', { name: 'Phone' } ).fill( '+1 555 0199' );

		// Step 7: publish.
		await page.getByRole( 'button', { name: 'Next', exact: true } ).click();
		await page.getByRole( 'button', { name: 'Publish my design' } ).click();
		await expect( page.getByRole( 'heading', { name: 'Your new design is live!' } ) ).toBeVisible();

		// The public site uses the new design.
		await page.goto( '/' );
		const primary = await page.evaluate( () =>
			getComputedStyle( document.documentElement ).getPropertyValue( '--wp--preset--color--primary' ).trim()
		);
		expect( primary ).toBe( '#2f6b3a' );
		// Restaurant uses the centred header; 'Just the look' must not add a button to a page that doesn't exist.
		await expect( page.locator( 'header .wp-block-site-title.has-text-align-center' ) ).toHaveCount( 1 );
		await expect( page.locator( 'header .wp-block-button' ) ).toHaveCount( 0 );
	} );

	test( 'history restores an earlier design', async ( { page, admin, requestUtils } ) => {
		await rest( requestUtils, '/setup-complete', { complete: true } );
		await rest( requestUtils, '/publish', { settings: { colors: { primary: '#aa0000' } } } );
		await rest( requestUtils, '/publish', { settings: { colors: { primary: '#00aa00' } } } );

		await admin.visitAdminPage( 'admin.php', 'page=theme-guru' );
		await page.getByRole( 'button', { name: 'History' } ).click();
		await page.locator( '.tg-snapshot' ).first().getByRole( 'button', { name: 'Restore' } ).click();
		await page.getByRole( 'dialog' ).getByRole( 'button', { name: 'Restore' } ).click();
		await expect( page.locator( '.tg-toast' ) ).toContainText( 'Restored' );

		const state = await requestUtils.rest( { path: '/theme-guru/v1/state' } );
		expect( state.settings.colors.primary ).toBe( '#aa0000' );
	} );
} );
