const wpConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...( Array.isArray( wpConfig ) ? wpConfig : [ wpConfig ] ),
	{
		rules: {
			// @wordpress/* packages are provided by WordPress at runtime (webpack externals).
			'import/no-extraneous-dependencies': 'off',
			'import/no-unresolved': [ 'error', { ignore: [ '^@wordpress/' ] } ],
		},
	},
	{ ignores: [ '**/build/**', '**/vendor/**', 'node_modules/**' ] },
];
