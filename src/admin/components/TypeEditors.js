import { Button, DropdownMenu, TextControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { plus, trash, box, layout, people } from '@wordpress/icons';

import { AffixNumber, OptionCards, Segmented } from './ui';
import { boot, quantityRange, sortTiers } from '../data';

export const discountTypes = () => [
	{ value: 'percent', label: __( '% off', 'kayce-discount-rules' ) },
	{ value: 'fixed', label: __( 'Amount off', 'kayce-discount-rules' ) },
	{
		value: 'fixed_price',
		label: __( 'Fixed price', 'kayce-discount-rules' ),
	},
];

const affixFor = ( type ) => {
	if ( type === 'percent' ) {
		return { suffix: '%' };
	}
	return boot.currency.position.startsWith( 'right' )
		? { suffix: boot.currency.symbol }
		: { prefix: boot.currency.symbol };
};

const valueLabel = ( type ) => {
	if ( type === 'percent' ) {
		return __( 'Percentage off', 'kayce-discount-rules' );
	}
	if ( type === 'fixed' ) {
		return __( 'Amount off each item', 'kayce-discount-rules' );
	}
	return __( 'New price for each item', 'kayce-discount-rules' );
};

const moneyAffix = () => affixFor( 'fixed' );

/**
 * Cart discount: one amount off the items the rule covers.
 *
 * @param {Object}   props
 * @param {Object}   props.config   { type, value, label, min_subtotal }.
 * @param {Function} props.onChange Receives the new config.
 */
export function CartEditor( { config, onChange } ) {
	const set = ( patch ) => onChange( { ...config, ...patch } );
	return (
		<div className="kdr-product-editor">
			<Segmented
				label={ __( 'Discount type', 'kayce-discount-rules' ) }
				value={ config.type }
				options={ [
					{
						value: 'percent',
						label: __( '% off', 'kayce-discount-rules' ),
					},
					{
						value: 'fixed',
						label: __( 'Amount off', 'kayce-discount-rules' ),
					},
				] }
				onChange={ ( type ) => set( { type } ) }
			/>
			<AffixNumber
				large
				label={
					config.type === 'percent'
						? __(
								'Percentage off the cart',
								'kayce-discount-rules'
						  )
						: __( 'Amount off the cart', 'kayce-discount-rules' )
				}
				value={ config.value }
				onChange={ ( value ) => set( { value } ) }
				{ ...affixFor( config.type ) }
			/>
			<AffixNumber
				label={ __(
					'Minimum cart subtotal (optional)',
					'kayce-discount-rules'
				) }
				value={ config.min_subtotal || '' }
				onChange={ ( min_subtotal ) => set( { min_subtotal } ) }
				{ ...moneyAffix() }
			/>
			<p className="kdr-muted">
				{ __(
					'For offers like “10% off orders over 100”. Compared with the subtotal before any discount rule.',
					'kayce-discount-rules'
				) }
			</p>
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __(
					'Name shown in the cart',
					'kayce-discount-rules'
				) }
				placeholder={ __( 'Discount', 'kayce-discount-rules' ) }
				help={ __(
					'Shoppers see this next to the amount, e.g. “Spring sale”.',
					'kayce-discount-rules'
				) }
				value={ config.label || '' }
				onChange={ ( label ) => set( { label } ) }
			/>
		</div>
	);
}

/**
 * Product discount: one discount for every matching item.
 *
 * @param {Object}   props
 * @param {Object}   props.config   { type, value }.
 * @param {Function} props.onChange Receives the new config.
 */
export function ProductEditor( { config, onChange } ) {
	const quick = config.type === 'percent' ? [ 5, 10, 15, 20, 25, 50 ] : [];
	return (
		<div className="kdr-product-editor">
			<Segmented
				label={ __( 'Discount type', 'kayce-discount-rules' ) }
				value={ config.type }
				options={ discountTypes() }
				onChange={ ( type ) => onChange( { ...config, type } ) }
			/>
			<AffixNumber
				large
				label={ valueLabel( config.type ) }
				value={ config.value }
				onChange={ ( value ) => onChange( { ...config, value } ) }
				{ ...affixFor( config.type ) }
			/>
			{ quick.length > 0 && (
				<div
					className="kdr-quick"
					role="group"
					aria-label={ __(
						'Common percentages',
						'kayce-discount-rules'
					) }
				>
					{ quick.map( ( n ) => (
						<button
							type="button"
							key={ n }
							aria-pressed={ Number( config.value ) === n }
							className={
								Number( config.value ) === n
									? 'is-selected'
									: ''
							}
							onClick={ () =>
								onChange( { ...config, value: n } )
							}
						>
							{ sprintf(
								/* translators: %d: percentage number */
								__( '%d%%', 'kayce-discount-rules' ),
								n
							) }
						</button>
					) ) }
				</div>
			) }
		</div>
	);
}

const presets = () => [
	{
		title: __(
			'Buy more, save more (3+, 6+, 12+)',
			'kayce-discount-rules'
		),
		tiers: [
			{ min: 3, max: 5, type: 'percent', value: 5 },
			{ min: 6, max: 11, type: 'percent', value: 10 },
			{ min: 12, max: 0, type: 'percent', value: 15 },
		],
	},
	{
		title: __( 'Pairs and packs (2+, 5+)', 'kayce-discount-rules' ),
		tiers: [
			{ min: 2, max: 4, type: 'percent', value: 10 },
			{ min: 5, max: 0, type: 'percent', value: 20 },
		],
	},
	{
		title: __( 'Wholesale (10+, 50+, 100+)', 'kayce-discount-rules' ),
		tiers: [
			{ min: 10, max: 49, type: 'percent', value: 10 },
			{ min: 50, max: 99, type: 'percent', value: 20 },
			{ min: 100, max: 0, type: 'percent', value: 30 },
		],
	},
];

/**
 * Bulk pricing: quantity tiers.
 *
 * @param {Object}   props
 * @param {Object}   props.config   { count, tiers }.
 * @param {Function} props.onChange Receives the new config.
 */
export function BulkEditor( { config, onChange } ) {
	const tiers = config.tiers || [];
	const setTier = ( index, patch ) =>
		onChange( {
			...config,
			tiers: tiers.map( ( t, i ) =>
				i === index ? { ...t, ...patch } : t
			),
		} );

	const addTier = () => {
		const sorted = sortTiers( tiers );
		const last = sorted[ sorted.length - 1 ];
		const min = last ? ( last.max || last.min ) + 1 : 2;
		const next = sorted.map( ( t, i ) =>
			i === sorted.length - 1 && ! t.max ? { ...t, max: min - 1 } : t
		);
		let value = 10;
		if ( last ) {
			value =
				last.type === 'percent'
					? Math.min( 100, Number( last.value ) + 5 )
					: last.value;
		}
		next.push( { min, max: 0, type: last ? last.type : 'percent', value } );
		onChange( { ...config, tiers: next } );
	};

	return (
		<div className="kdr-bulk">
			<div className="kdr-label">
				{ __(
					'How should quantity be counted?',
					'kayce-discount-rules'
				) }
			</div>
			<OptionCards
				label={ __(
					'How should quantity be counted?',
					'kayce-discount-rules'
				) }
				value={ config.count }
				onChange={ ( count ) => onChange( { ...config, count } ) }
				options={ [
					{
						value: 'product',
						icon: box,
						label: __( 'Per product', 'kayce-discount-rules' ),
						description: __(
							'Sizes and colours of one product add up.',
							'kayce-discount-rules'
						),
					},
					{
						value: 'variation',
						icon: layout,
						label: __( 'Per variation', 'kayce-discount-rules' ),
						description: __(
							'Each size or colour counts on its own.',
							'kayce-discount-rules'
						),
					},
					{
						value: 'rule',
						icon: people,
						label: __( 'Mix and match', 'kayce-discount-rules' ),
						description: __(
							'Every item this rule covers adds up.',
							'kayce-discount-rules'
						),
					},
				] }
			/>

			<div className="kdr-tiers-head">
				<div className="kdr-label">
					{ __( 'Quantity tiers', 'kayce-discount-rules' ) }
				</div>
				<DropdownMenu
					icon={ null }
					text={ __( 'Use a preset', 'kayce-discount-rules' ) }
					label={ __( 'Use a preset', 'kayce-discount-rules' ) }
					toggleProps={ { variant: 'tertiary', size: 'compact' } }
					controls={ presets().map( ( preset ) => ( {
						title: preset.title,
						onClick: () =>
							onChange( { ...config, tiers: preset.tiers } ),
					} ) ) }
				/>
			</div>

			<ol className="kdr-tiers">
				{ tiers.map( ( tier, index ) => (
					<li key={ index } className="kdr-tier">
						<span className="kdr-tier__badge" aria-hidden="true">
							{ quantityRange( tier ) }
						</span>
						<div className="kdr-tier__qty">
							<AffixNumber
								label={ __( 'From', 'kayce-discount-rules' ) }
								min={ 1 }
								step="1"
								value={ tier.min }
								onChange={ ( v ) =>
									setTier( index, { min: v } )
								}
							/>
							<AffixNumber
								label={ __( 'To', 'kayce-discount-rules' ) }
								min={ 0 }
								step="1"
								placeholder={ __(
									'No limit',
									'kayce-discount-rules'
								) }
								value={ tier.max || '' }
								onChange={ ( v ) =>
									setTier( index, { max: v || 0 } )
								}
							/>
						</div>
						<div className="kdr-tier__discount">
							<Segmented
								label={ sprintf(
									/* translators: %s: tier, e.g. "5–9" */
									__(
										'Discount type for %s',
										'kayce-discount-rules'
									),
									quantityRange( tier )
								) }
								value={ tier.type }
								options={ discountTypes() }
								onChange={ ( type ) =>
									setTier( index, { type } )
								}
							/>
							<AffixNumber
								hideLabel
								label={ valueLabel( tier.type ) }
								value={ tier.value }
								onChange={ ( v ) =>
									setTier( index, { value: v } )
								}
								{ ...affixFor( tier.type ) }
							/>
						</div>
						<Button
							className="kdr-tier__remove"
							icon={ trash }
							isDestructive
							size="compact"
							label={ __(
								'Remove tier',
								'kayce-discount-rules'
							) }
							onClick={ () =>
								onChange( {
									...config,
									tiers: tiers.filter(
										( t, i ) => i !== index
									),
								} )
							}
						/>
					</li>
				) ) }
			</ol>
			<Button variant="secondary" icon={ plus } onClick={ addTier }>
				{ __( 'Add tier', 'kayce-discount-rules' ) }
			</Button>
		</div>
	);
}
