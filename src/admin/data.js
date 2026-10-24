/**
 * Boot data, API calls and rule helpers.
 */
import apiFetch from '@wordpress/api-fetch';
import { __, _n, sprintf } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';

export const boot = window.kayceDR || {
	rules: [],
	settings: {},
	types: [],
	conditions: [],
	strategies: [],
	positions: [],
	proTypes: [],
	proConditions: [],
	isPro: false,
	upgradeUrl: '',
	stats: { days: 30, orders: 0, savings: 0, rules: {} },
	version: '',
	currency: {
		symbol: '$',
		position: 'left',
		decimals: 2,
		decimal: '.',
		thousand: ',',
	},
};

export const TEXT_DOMAIN = 'kayce-discount-rules';

/* -------------------------------------------------------------------------
 * API
 * ---------------------------------------------------------------------- */

export const saveRules = ( rules ) =>
	apiFetch( { path: '/kayce-dr/v1/rules', method: 'PUT', data: { rules } } );

export const saveSettings = ( settings ) =>
	apiFetch( {
		path: '/kayce-dr/v1/settings',
		method: 'PUT',
		data: { settings },
	} );

export const fetchStats = () => apiFetch( { path: '/kayce-dr/v1/stats' } );

export const search = ( kind, params ) =>
	apiFetch( {
		path:
			`/kayce-dr/v1/search?kind=${ kind }` +
			( params.search
				? `&search=${ encodeURIComponent( params.search ) }`
				: '' ) +
			( params.include || [] )
				.map( ( id ) => `&include[]=${ id }` )
				.join( '' ),
	} );

/* -------------------------------------------------------------------------
 * Formatting
 * ---------------------------------------------------------------------- */

/**
 * Format a number with the store's separators.
 *
 * @param {number} value    Number.
 * @param {number} decimals Decimal places; defaults to the store setting.
 * @return {string} Formatted number.
 */
export const formatNumber = ( value, decimals = boot.currency.decimals ) => {
	const fixed = Math.abs( Number( value ) || 0 ).toFixed( decimals );
	const [ whole, fraction ] = fixed.split( '.' );
	const grouped = whole.replace(
		/\B(?=(\d{3})+(?!\d))/g,
		boot.currency.thousand
	);
	const sign = Number( value ) < 0 ? '-' : '';
	return (
		sign + grouped + ( fraction ? boot.currency.decimal + fraction : '' )
	);
};

/**
 * Format an amount the way the store displays prices.
 *
 * @param {number} value Amount.
 * @return {string} Price.
 */
export const money = ( value ) => {
	const { symbol, position } = boot.currency;
	const amount = formatNumber( value );
	switch ( position ) {
		case 'right':
			return amount + symbol;
		case 'right_space':
			return `${ amount } ${ symbol }`;
		case 'left_space':
			return `${ symbol } ${ amount }`;
		default:
			return symbol + amount;
	}
};

/**
 * Percentage without trailing zeros: 12.5, 10.
 *
 * @param {number} value Percentage.
 * @return {string} Formatted.
 */
export const percent = ( value ) =>
	formatNumber( value, Number.isInteger( Number( value ) ) ? 0 : 1 );

/* -------------------------------------------------------------------------
 * Types
 * ---------------------------------------------------------------------- */

export const typeLabel = ( id ) => {
	const type =
		boot.types.find( ( t ) => t.id === id ) ||
		boot.proTypes.find( ( t ) => t.id === id );
	return type ? type.label : id;
};

export const isTypeAvailable = ( id ) =>
	boot.types.some( ( t ) => t.id === id );

export const conditionsAvailable = ( rule ) =>
	( rule.conditions || [] ).every( ( c ) =>
		boot.conditions.some( ( known ) => known.id === c.type )
	);

export const isLocked = ( rule ) =>
	! isTypeAvailable( rule.type ) || ! conditionsAvailable( rule );

/* -------------------------------------------------------------------------
 * Pricing maths (mirrors Rule_Type::discount in PHP)
 * ---------------------------------------------------------------------- */

export const applyDiscount = ( price, type, value ) => {
	price = Number( price ) || 0;
	value = Number( value ) || 0;
	if ( value <= 0 && type !== 'fixed_price' ) {
		return price;
	}
	let next = price;
	if ( type === 'percent' ) {
		next = price * ( 1 - Math.min( value, 100 ) / 100 );
	} else if ( type === 'fixed' ) {
		next = price - value;
	} else if ( type === 'fixed_price' ) {
		next = value;
	}
	next = Math.max( 0, next );
	return next < price ? next : price;
};

export const tierFor = ( tiers, quantity ) => {
	let found = null;
	( tiers || [] ).forEach( ( tier ) => {
		if ( quantity >= tier.min && ( ! tier.max || quantity <= tier.max ) ) {
			found = tier;
		}
	} );
	return found;
};

/**
 * Unit price a rule gives at a quantity.
 *
 * @param {Object} rule     Rule.
 * @param {number} price    Base unit price.
 * @param {number} quantity Quantity.
 * @return {{price:number, tier:Object|null}} Result.
 */
export const priceAt = ( rule, price, quantity ) => {
	const config = rule.config || {};
	if ( rule.type === 'product' ) {
		return {
			price: applyDiscount( price, config.type, config.value ),
			tier: null,
		};
	}
	if ( rule.type === 'bulk' ) {
		const tier = tierFor( sortTiers( config.tiers ), quantity );
		return {
			price: tier ? applyDiscount( price, tier.type, tier.value ) : price,
			tier,
		};
	}
	return { price, tier: null };
};

export const sortTiers = ( tiers = [] ) =>
	[ ...tiers ].sort( ( a, b ) => ( a.min || 0 ) - ( b.min || 0 ) );

/* -------------------------------------------------------------------------
 * Summaries
 * ---------------------------------------------------------------------- */

export const discountSummary = ( type, value ) => {
	if ( type === 'fixed' ) {
		return sprintf(
			/* translators: %s: amount, e.g. $5.00 */
			__( '%s off', 'kayce-discount-rules' ),
			money( value )
		);
	}
	if ( type === 'fixed_price' ) {
		return sprintf(
			/* translators: %s: price, e.g. $5.00 */
			__( '%s each', 'kayce-discount-rules' ),
			money( value )
		);
	}
	return sprintf(
		/* translators: %s: percentage number */
		__( '%s%% off', 'kayce-discount-rules' ),
		percent( value )
	);
};

export const quantityRange = ( tier ) => {
	if ( ! tier.max ) {
		return sprintf(
			/* translators: %d: minimum quantity */
			__( '%d+', 'kayce-discount-rules' ),
			tier.min
		);
	}
	if ( tier.max === tier.min ) {
		return String( tier.min );
	}
	return sprintf(
		/* translators: 1: minimum quantity, 2: maximum quantity */
		__( '%1$d – %2$d', 'kayce-discount-rules' ),
		tier.min,
		tier.max
	);
};

export const scopeSummary = ( filter = {} ) => {
	if ( filter.scope === 'products' ) {
		const count = ( filter.products || [] ).length;
		return sprintf(
			/* translators: %d: number of products */
			_n( '%d product', '%d products', count, 'kayce-discount-rules' ),
			count
		);
	}
	if ( filter.scope === 'categories' ) {
		const count = ( filter.categories || [] ).length;
		return sprintf(
			/* translators: %d: number of categories */
			_n( '%d category', '%d categories', count, 'kayce-discount-rules' ),
			count
		);
	}
	return __( 'All products', 'kayce-discount-rules' );
};

/**
 * Short chips describing what a rule does.
 *
 * @param {Object} rule Rule.
 * @return {string[]} Chips.
 */
export const ruleChips = ( rule ) => {
	const config = rule.config || {};
	let chips = [];
	if ( rule.type === 'product' ) {
		chips = [ discountSummary( config.type, config.value ) ];
	} else if ( rule.type === 'bulk' ) {
		chips = sortTiers( config.tiers ).map( ( t ) =>
			sprintf(
				/* translators: 1: quantity range, e.g. 5–9, 2: discount, e.g. 10% off */
				__( 'Buy %1$s: %2$s', 'kayce-discount-rules' ),
				quantityRange( t ),
				discountSummary( t.type, t.value )
			)
		);
	}
	/**
	 * Chips for add-on rule types and conditions.
	 *
	 * @param {string[]} chips Chips so far.
	 * @param {Object}   rule  Rule.
	 */
	return applyFilters( 'kayceDR.ruleChips', chips, rule );
};

/* -------------------------------------------------------------------------
 * Validation
 * ---------------------------------------------------------------------- */

/**
 * Problems with a rule. Errors block saving; warnings do not.
 *
 * @param {Object} rule Rule.
 * @return {{errors:string[], warnings:string[]}} Problems.
 */
export const validateRule = ( rule ) => {
	const errors = [];
	const warnings = [];
	const filter = rule.filter || {};
	const config = rule.config || {};

	if ( filter.scope === 'products' && ! ( filter.products || [] ).length ) {
		errors.push(
			__( 'Choose at least one product.', 'kayce-discount-rules' )
		);
	}
	if (
		filter.scope === 'categories' &&
		! ( filter.categories || [] ).length
	) {
		errors.push(
			__( 'Choose at least one category.', 'kayce-discount-rules' )
		);
	}

	const checkAmount = ( type, value, where ) => {
		const n = Number( value );
		if ( value === '' || Number.isNaN( n ) || n < 0 ) {
			errors.push(
				where
					? sprintf(
							/* translators: %s: tier, e.g. "5–9" */
							__(
								'Tier %s: enter a discount.',
								'kayce-discount-rules'
							),
							where
					  )
					: __( 'Enter a discount amount.', 'kayce-discount-rules' )
			);
			return;
		}
		if ( type === 'percent' && n > 100 ) {
			errors.push(
				__(
					'A percentage discount cannot be more than 100%.',
					'kayce-discount-rules'
				)
			);
		}
		if ( type !== 'fixed_price' && n === 0 ) {
			warnings.push(
				__(
					'A discount of 0 does not change the price.',
					'kayce-discount-rules'
				)
			);
		}
	};

	if ( rule.type === 'product' ) {
		checkAmount( config.type, config.value );
	}

	if ( rule.type === 'bulk' ) {
		const tiers = sortTiers( config.tiers );
		if ( ! tiers.length ) {
			errors.push(
				__( 'Add at least one quantity tier.', 'kayce-discount-rules' )
			);
		}
		tiers.forEach( ( tier, i ) => {
			const label = quantityRange( tier );
			if ( ! tier.min || tier.min < 1 ) {
				errors.push(
					__(
						'Every tier needs a minimum quantity of 1 or more.',
						'kayce-discount-rules'
					)
				);
			}
			if ( tier.max && tier.max < tier.min ) {
				errors.push(
					sprintf(
						/* translators: %s: tier, e.g. "5–9" */
						__(
							'Tier %s: the maximum is lower than the minimum.',
							'kayce-discount-rules'
						),
						label
					)
				);
			}
			checkAmount( tier.type, tier.value, label );
			const next = tiers[ i + 1 ];
			if ( next && ( ! tier.max || tier.max >= next.min ) ) {
				warnings.push(
					sprintf(
						/* translators: 1: tier, 2: next tier */
						__(
							'Tiers %1$s and %2$s overlap. The higher tier wins.',
							'kayce-discount-rules'
						),
						label,
						quantityRange( next )
					)
				);
			}
			if ( next && tier.max && next.min > tier.max + 1 ) {
				warnings.push(
					sprintf(
						/* translators: 1: first quantity with no discount, 2: last quantity with no discount */
						__(
							'Quantities %1$d–%2$d get no discount.',
							'kayce-discount-rules'
						),
						tier.max + 1,
						next.min - 1
					)
				);
			}
		} );
	}

	/**
	 * Validate add-on rule types and conditions.
	 *
	 * @param {Object} result { errors, warnings }.
	 * @param {Object} rule   Rule.
	 */
	const result = applyFilters(
		'kayceDR.validateRule',
		{ errors, warnings },
		rule
	);
	return {
		errors: [ ...new Set( result.errors ) ],
		warnings: [ ...new Set( result.warnings ) ],
	};
};

/* -------------------------------------------------------------------------
 * Factories and templates
 * ---------------------------------------------------------------------- */

const newId = () => 'r' + Math.random().toString( 36 ).slice( 2, 12 );

const baseRule = ( type ) => ( {
	id: newId(),
	title: '',
	enabled: true,
	type,
	filter: {
		scope: 'all',
		products: [],
		categories: [],
		exclude_products: [],
		exclude_categories: [],
		exclude_sale: false,
	},
	config:
		type === 'bulk'
			? {
					count: 'product',
					tiers: [
						{ min: 5, max: 9, type: 'percent', value: 10 },
						{ min: 10, max: 0, type: 'percent', value: 20 },
					],
			  }
			: { type: 'percent', value: 10 },
	conditions: [],
	badge: true,
	label: '',
} );

/**
 * A new rule of a type. Add-ons set defaults for their types through the
 * `kayceDR.blankRule` filter.
 *
 * @param {string} type Rule type.
 * @return {Object} Rule.
 */
export const blankRule = ( type ) =>
	applyFilters( 'kayceDR.blankRule', baseRule( type ), type );

/**
 * Ready-made starting points shown when adding a rule.
 *
 * @return {Object[]} Templates.
 */
export const templates = () =>
	/**
	 * Templates in the "New discount rule" gallery. Each has id, icon (a key
	 * of ICONS), title, description and make() returning a rule.
	 *
	 * @param {Object[]} list Templates.
	 */
	applyFilters( 'kayceDR.templates', builtInTemplates() );

const builtInTemplates = () => [
	{
		id: 'sitewide',
		icon: 'store',
		title: __( 'Store-wide sale', 'kayce-discount-rules' ),
		description: __(
			'10% off everything, e.g. for a weekend sale.',
			'kayce-discount-rules'
		),
		make: () => ( {
			...baseRule( 'product' ),
			title: __( 'Store-wide sale', 'kayce-discount-rules' ),
			config: { type: 'percent', value: 10 },
		} ),
	},
	{
		id: 'category',
		icon: 'category',
		title: __( 'Category sale', 'kayce-discount-rules' ),
		description: __(
			'20% off one or more categories.',
			'kayce-discount-rules'
		),
		make: () => {
			const rule = baseRule( 'product' );
			return {
				...rule,
				title: __( 'Category sale', 'kayce-discount-rules' ),
				filter: { ...rule.filter, scope: 'categories' },
				config: { type: 'percent', value: 20 },
			};
		},
	},
	{
		id: 'volume',
		icon: 'chartBar',
		title: __( 'Buy more, save more', 'kayce-discount-rules' ),
		description: __(
			'5% off 3+, 10% off 6+, 15% off 12+.',
			'kayce-discount-rules'
		),
		make: () => ( {
			...baseRule( 'bulk' ),
			title: __( 'Buy more, save more', 'kayce-discount-rules' ),
			config: {
				count: 'product',
				tiers: [
					{ min: 3, max: 5, type: 'percent', value: 5 },
					{ min: 6, max: 11, type: 'percent', value: 10 },
					{ min: 12, max: 0, type: 'percent', value: 15 },
				],
			},
		} ),
	},
	{
		id: 'mix',
		icon: 'box',
		title: __( 'Mix and match', 'kayce-discount-rules' ),
		description: __(
			'Any 4 items from a category get 10% off.',
			'kayce-discount-rules'
		),
		make: () => {
			const rule = baseRule( 'bulk' );
			return {
				...rule,
				title: __( 'Mix and match', 'kayce-discount-rules' ),
				filter: { ...rule.filter, scope: 'categories' },
				config: {
					count: 'rule',
					tiers: [ { min: 4, max: 0, type: 'percent', value: 10 } ],
				},
			};
		},
	},
	{
		id: 'wholesale',
		icon: 'shipping',
		title: __( 'Wholesale pricing', 'kayce-discount-rules' ),
		description: __(
			'15% off 10–49 units, 25% off 50 or more.',
			'kayce-discount-rules'
		),
		make: () => ( {
			...baseRule( 'bulk' ),
			title: __( 'Wholesale pricing', 'kayce-discount-rules' ),
			config: {
				count: 'product',
				tiers: [
					{ min: 10, max: 49, type: 'percent', value: 15 },
					{ min: 50, max: 0, type: 'percent', value: 25 },
				],
			},
		} ),
	},
	{
		id: 'clearance',
		icon: 'tag',
		title: __( 'Clearance price', 'kayce-discount-rules' ),
		description: __(
			'Set a fixed sale price on chosen products.',
			'kayce-discount-rules'
		),
		make: () => {
			const rule = baseRule( 'product' );
			return {
				...rule,
				title: __( 'Clearance', 'kayce-discount-rules' ),
				filter: { ...rule.filter, scope: 'products' },
				config: { type: 'fixed_price', value: 9.99 },
			};
		},
	},
];

export const duplicateRule = ( rule ) => ( {
	...JSON.parse( JSON.stringify( rule ) ),
	id: newId(),
	enabled: false,
	title: sprintf(
		/* translators: %s: rule title */
		__( '%s (copy)', 'kayce-discount-rules' ),
		rule.title || __( 'Untitled rule', 'kayce-discount-rules' )
	),
} );
