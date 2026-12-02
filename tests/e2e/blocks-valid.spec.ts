/**
 * Every Guru Base pattern and template must parse as valid blocks in the real
 * editor; otherwise non-technical users would see "unexpected content" errors.
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test( 'all Guru Base patterns and templates are valid blocks', async ( { admin, page, requestUtils } ) => {
	await admin.createNewPost( { postType: 'page' } );

	const patterns = ( await requestUtils.rest( { path: '/wp/v2/block-patterns/patterns' } ) ) as Array<{ name: string; content: string }>;
	const ours = patterns.filter( ( p ) => p.name.startsWith( 'guru-base/' ) );
	expect( ours.length ).toBeGreaterThan( 25 );

	const templates = [
		...( ( await requestUtils.rest( { path: '/wp/v2/templates', params: { context: 'edit', per_page: 100 } } ) ) as any[] ),
		...( ( await requestUtils.rest( { path: '/wp/v2/template-parts', params: { context: 'edit', per_page: 100 } } ) ) as any[] ),
	].filter( ( t ) => t.theme === 'guru-base' );
	expect( templates.length ).toBeGreaterThan( 5 );

	const items = [
		...ours.map( ( p ) => ( { name: p.name, content: p.content } ) ),
		...templates.map( ( t ) => ( { name: t.id, content: t.content.raw } ) ),
	];

	const invalid = await page.evaluate( ( list ) => {
		const wp = ( window as any ).wp;
		const problems: string[] = [];
		const walk = ( blocks: any[], name: string ) => {
			for ( const block of blocks ) {
				if ( block.name === 'core/missing' || block.isValid === false ) {
					problems.push( `${ name }: ${ block.name } ${ ( block.validationIssues || [] ).map( ( i: any ) => i.args?.join?.( ' ' ) ).join( ' | ' ) }` );
				}
				walk( block.innerBlocks || [], name );
			}
		};
		for ( const item of list ) {
			walk( wp.blocks.parse( item.content ), item.name );
		}
		return problems;
	}, items );

	expect( invalid ).toEqual( [] );
} );
