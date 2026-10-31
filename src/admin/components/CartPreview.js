import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { AffixNumber } from './ui';
import { boot, money } from '../data';

const moneyAffix = () =>
	boot.currency.position.startsWith( 'right' )
		? { suffix: boot.currency.symbol }
		: { prefix: boot.currency.symbol };

/**
 * Cart discount simulator.
 *
 * @param {Object} props
 * @param {Object} props.rule Rule.
 */
export default function CartPreview( { rule } ) {
	const config = rule.config;
	// A Pro cart subtotal condition sets a threshold too; the higher one decides.
	const threshold = Math.max(
		Number( config.min_subtotal ) || 0,
		...( rule.conditions || [] )
			.filter(
				( c ) => c.type === 'cart_subtotal' && c.operator !== 'lt'
			)
			.map( ( c ) => Number( c.amount ) || 0 )
	);
	const below = ( rule.conditions || [] ).find(
		( c ) => c.type === 'cart_subtotal' && c.operator === 'lt'
	);
	const [ subtotal, setSubtotal ] = useState( threshold || 100 );

	const qualifies =
		subtotal >= threshold &&
		( ! below || subtotal < Number( below.amount ) );
	let amount = 0;
	if ( qualifies ) {
		amount =
			config.type === 'percent'
				? ( subtotal * Math.min( 100, Number( config.value ) || 0 ) ) /
				  100
				: Math.min( Number( config.value ) || 0, subtotal );
	}

	const rows = [
		{
			label: __( 'Subtotal', 'kayce-discount-rules' ),
			value: money( subtotal ),
		},
		{
			label: config.label || __( 'Discount', 'kayce-discount-rules' ),
			value: amount > 0 ? '−' + money( amount ) : '—',
			saving: amount > 0,
		},
		{
			label: __( 'Total', 'kayce-discount-rules' ),
			value: money( subtotal - amount ),
		},
	];

	return (
		<>
			<AffixNumber
				label={ __( 'Cart subtotal', 'kayce-discount-rules' ) }
				value={ subtotal }
				onChange={ ( v ) => setSubtotal( Number( v ) || 0 ) }
				{ ...moneyAffix() }
			/>
			<dl className="kdr-result">
				{ rows.map( ( row ) => (
					<div
						key={ row.label }
						className={ row.saving ? 'is-saving' : '' }
					>
						<dt>{ row.label }</dt>
						<dd>{ row.value }</dd>
					</div>
				) ) }
			</dl>
			{ subtotal < threshold && (
				<p className="kdr-nudge">
					{ sprintf(
						/* translators: %s: amount */
						__(
							'Spend %s more to unlock this discount.',
							'kayce-discount-rules'
						),
						money( threshold - subtotal )
					) }
				</p>
			) }
		</>
	);
}
