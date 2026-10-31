import { useEffect, useState } from '@wordpress/element';
import { Button, Icon } from '@wordpress/components';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf } from '@wordpress/i18n';
import { plus, lineSolid, seen } from '@wordpress/icons';

import CartPreview from './CartPreview';
import { AffixNumber } from './ui';
import {
	boot,
	discountSummary,
	money,
	percent,
	priceAt,
	quantityRange,
	sortTiers,
} from '../data';

/**
 * Live "what the customer sees" panel with a quantity simulator.
 *
 * @param {Object}      props
 * @param {Object}      props.rule     Rule being edited.
 * @param {Object}      props.settings Plugin settings.
 * @param {Object|null} props.sample   First selected product { label, price }.
 */
export default function Preview( { rule, settings, sample } ) {
	const [ price, setPrice ] = useState( 100 );
	const [ qty, setQty ] = useState( 1 );
	const tiers = rule.type === 'bulk' ? sortTiers( rule.config.tiers ) : [];

	useEffect( () => {
		if ( sample && sample.price ) {
			setPrice( sample.price );
		}
	}, [ sample ] );

	/**
	 * Replace the simulator for rule types that work on the whole cart.
	 * Return an element to show instead, or null to keep the default.
	 *
	 * @param {null}   note     Default: null.
	 * @param {Object} rule     Rule.
	 * @param {Object} settings Settings.
	 */
	const custom =
		applyFilters( 'kayceDR.preview', null, rule, settings ) ||
		( rule.type === 'cart' ? <CartPreview rule={ rule } /> : null );
	if ( custom ) {
		return (
			<aside
				className="kdr-preview"
				aria-label={ __( 'Live preview', 'kayce-discount-rules' ) }
			>
				<div className="kdr-preview__head">
					<Icon icon={ seen } size={ 20 } />
					<h2>{ __( 'Live preview', 'kayce-discount-rules' ) }</h2>
				</div>
				{ custom }
			</aside>
		);
	}

	const base = Number( price ) || 0;
	const at = priceAt( rule, base, qty );
	const catalog = priceAt( rule, base, 1 ).price;
	const saved = base - at.price;
	const savedPct = base > 0 ? ( saved / base ) * 100 : 0;
	const catalogPct =
		base > 0 ? Math.round( ( 1 - catalog / base ) * 100 ) : 0;
	const showBadge =
		settings.show_badge &&
		rule.badge &&
		catalogPct > 0 &&
		settings.badge_text;
	const nextTier = tiers.find( ( t ) => t.min > qty );
	const maxQty = Math.max(
		10,
		...tiers.map( ( t ) => ( t.max || t.min ) + 3 )
	);
	const name =
		( sample && sample.label ) ||
		__( 'Sample product', 'kayce-discount-rules' );

	return (
		<aside
			className="kdr-preview"
			aria-label={ __( 'Live preview', 'kayce-discount-rules' ) }
		>
			<div className="kdr-preview__head">
				<Icon icon={ seen } size={ 20 } />
				<h2>{ __( 'Live preview', 'kayce-discount-rules' ) }</h2>
			</div>

			{ ! rule.enabled && (
				<p className="kdr-preview__paused">
					{ __(
						'This rule is paused. Customers will see this once you activate it.',
						'kayce-discount-rules'
					) }
				</p>
			) }

			<div className="kdr-product">
				<div className="kdr-product__image" aria-hidden="true">
					{ showBadge && (
						<span className="kdr-product__badge">
							{ settings.badge_text.replace(
								'{percent}',
								String( catalogPct )
							) }
						</span>
					) }
				</div>
				<div className="kdr-product__body">
					<div className="kdr-product__name">{ name }</div>
					<div className="kdr-product__price">
						{ catalog < base ? (
							<>
								<del>{ money( base ) }</del>{ ' ' }
								<ins>{ money( catalog ) }</ins>
							</>
						) : (
							<span>{ money( base ) }</span>
						) }
					</div>
				</div>
			</div>

			{ ! sample && (
				<AffixNumber
					label={ __(
						'Try with a price of',
						'kayce-discount-rules'
					) }
					value={ price }
					onChange={ setPrice }
					{ ...( boot.currency.position.startsWith( 'right' )
						? { suffix: boot.currency.symbol }
						: { prefix: boot.currency.symbol } ) }
				/>
			) }

			<div className="kdr-sim">
				<div className="kdr-label" id="kdr-sim-qty">
					{ __( 'Quantity in cart', 'kayce-discount-rules' ) }
				</div>
				<div
					className="kdr-stepper"
					role="group"
					aria-labelledby="kdr-sim-qty"
				>
					<Button
						icon={ lineSolid }
						size="compact"
						label={ __(
							'Decrease quantity',
							'kayce-discount-rules'
						) }
						disabled={ qty <= 1 }
						onClick={ () => setQty( Math.max( 1, qty - 1 ) ) }
					/>
					<output aria-live="polite">{ qty }</output>
					<Button
						icon={ plus }
						size="compact"
						label={ __(
							'Increase quantity',
							'kayce-discount-rules'
						) }
						onClick={ () => setQty( qty + 1 ) }
					/>
				</div>
				<input
					type="range"
					className="kdr-range"
					min="1"
					max={ maxQty }
					value={ Math.min( qty, maxQty ) }
					aria-label={ __(
						'Quantity in cart',
						'kayce-discount-rules'
					) }
					onChange={ ( e ) => setQty( Number( e.target.value ) ) }
				/>
			</div>

			<dl className="kdr-result">
				<div>
					<dt>{ __( 'Price each', 'kayce-discount-rules' ) }</dt>
					<dd>
						{ at.price < base && <del>{ money( base ) }</del> }{ ' ' }
						{ money( at.price ) }
					</dd>
				</div>
				<div>
					<dt>{ __( 'Line total', 'kayce-discount-rules' ) }</dt>
					<dd>{ money( at.price * qty ) }</dd>
				</div>
				<div className={ saved > 0 ? 'is-saving' : '' }>
					<dt>{ __( 'Customer saves', 'kayce-discount-rules' ) }</dt>
					<dd>
						{ saved > 0
							? sprintf(
									/* translators: 1: amount saved, 2: percentage saved */
									__(
										'%1$s (%2$s%%)',
										'kayce-discount-rules'
									),
									money( saved * qty ),
									percent( Math.round( savedPct * 10 ) / 10 )
							  )
							: '—' }
					</dd>
				</div>
			</dl>

			{ nextTier && (
				<p className="kdr-nudge">
					{ sprintf(
						/* translators: 1: number of extra items, 2: discount, e.g. "10% off" */
						_n(
							'Add %1$d more to get %2$s.',
							'Add %1$d more to get %2$s.',
							nextTier.min - qty,
							'kayce-discount-rules'
						),
						nextTier.min - qty,
						discountSummary( nextTier.type, nextTier.value )
					) }
				</p>
			) }

			{ tiers.length > 0 && (
				<table className="kdr-preview__tiers">
					<caption>
						{ rule.label ||
							settings.table_title ||
							__(
								'Buy more, save more',
								'kayce-discount-rules'
							) }
					</caption>
					<thead>
						<tr>
							<th scope="col">
								{ __( 'Quantity', 'kayce-discount-rules' ) }
							</th>
							<th scope="col">
								{ __( 'Discount', 'kayce-discount-rules' ) }
							</th>
							<th scope="col">
								{ __( 'Price each', 'kayce-discount-rules' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ tiers.map( ( tier, i ) => (
							<tr
								key={ i }
								className={
									at.tier === tier ? 'is-active' : ''
								}
							>
								<td>{ quantityRange( tier ) }</td>
								<td>
									{ discountSummary( tier.type, tier.value ) }
								</td>
								<td>
									{ money(
										priceAt(
											{
												...rule,
												config: {
													...rule.config,
													tiers: [ tier ],
												},
											},
											base,
											tier.min
										).price
									) }
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) }
		</aside>
	);
}
