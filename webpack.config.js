/**
 * Default @wordpress/scripts config plus the admin app entry.
 * Blocks under src/blocks are discovered from their block.json.
 */
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		...( typeof defaultConfig.entry === 'function'
			? defaultConfig.entry()
			: defaultConfig.entry ),
		admin: './src/admin/index.js',
	},
};
