import apiFetch from '@wordpress/api-fetch';

const NS = '/theme-guru/v1';

const post = ( path, data = {} ) =>
	apiFetch( { path: NS + path, method: 'POST', data } );

export const api = {
	state: () => apiFetch( { path: NS + '/state' } ),
	draft: ( settings ) => post( '/draft', { settings } ),
	publish: ( settings, completeSetup = false ) =>
		post( '/publish', { settings, complete_setup: completeSetup } ),
	setupComplete: ( complete ) => post( '/setup-complete', { complete } ),
	createSnapshot: ( label ) => post( '/snapshots/create', { label } ),
	restoreSnapshot: ( id ) => post( `/snapshots/${ id }/restore` ),
	deleteSnapshot: ( id ) =>
		apiFetch( { path: `${ NS }/snapshots/${ id }`, method: 'DELETE' } ),
	reset: () => post( '/reset' ),
	importStarter: ( id ) => post( `/starters/${ id }/import` ),
	removeStarterContent: () => post( '/starters/remove' ),
	exportSettings: () => apiFetch( { path: NS + '/export' } ),
	importSettings: ( data ) => post( '/import', { data } ),
	activateTheme: () => post( '/theme/activate' ),
	resetOverride: ( target ) => post( `/overrides/${ target }/reset` ),
	saveSite: ( data ) =>
		apiFetch( { path: '/wp/v2/settings', method: 'POST', data } ),
};

/**
 * A friendly message from any API error.
 *
 * @param {Object} error Error from apiFetch.
 * @return {string} Message.
 */
export function errorMessage( error ) {
	return error?.message || String( error );
}
