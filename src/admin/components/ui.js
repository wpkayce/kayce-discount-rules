/**
 * Small presentational building blocks shared by the screens.
 */
import { useRef } from '@wordpress/element';
import { useInstanceId } from '@wordpress/compose';
import { Icon } from '@wordpress/components';
import {
	box,
	category,
	chartBar,
	currencyDollar,
	gift,
	lock,
	payment,
	percent,
	shipping,
	store,
	tag,
} from '@wordpress/icons';

export const ICONS = {
	box,
	category,
	chartBar,
	currencyDollar,
	gift,
	lock,
	payment,
	percent,
	shipping,
	store,
	tag,
};

/** Icon and accent colour for each rule type. */
export const TYPE_STYLE = {
	product: { icon: percent, tone: 'violet' },
	bulk: { icon: chartBar, tone: 'teal' },
	bogo: { icon: gift, tone: 'amber' },
	cart: { icon: payment, tone: 'amber' },
	free_gift: { icon: gift, tone: 'amber' },
	free_shipping: { icon: shipping, tone: 'teal' },
};

export function TypeIcon( { type, size = 40 } ) {
	const style = TYPE_STYLE[ type ] || { icon: tag, tone: 'gray' };
	return (
		<span
			className={ `kdr-type-icon is-${ style.tone }` }
			style={ { width: size, height: size } }
			aria-hidden="true"
		>
			<Icon icon={ style.icon } size={ Math.round( size * 0.6 ) } />
		</span>
	);
}

/**
 * Segmented control: a radio group drawn as joined buttons.
 *
 * @param {Object}   props
 * @param {string}   props.label    Accessible group label.
 * @param {string}   props.value    Selected value.
 * @param {Object[]} props.options  { value, label }.
 * @param {Function} props.onChange Receives the value.
 */
export function Segmented( { label, value, options, onChange } ) {
	const refs = useRef( [] );
	const onKeyDown = ( event, index ) => {
		const delta = {
			ArrowRight: 1,
			ArrowDown: 1,
			ArrowLeft: -1,
			ArrowUp: -1,
		}[ event.key ];
		if ( ! delta ) {
			return;
		}
		event.preventDefault();
		const next = ( index + delta + options.length ) % options.length;
		onChange( options[ next ].value );
		refs.current[ next ]?.focus();
	};

	return (
		<div className="kdr-segmented" role="radiogroup" aria-label={ label }>
			{ options.map( ( option, index ) => {
				const checked = option.value === value;
				return (
					<button
						key={ option.value }
						ref={ ( el ) => ( refs.current[ index ] = el ) }
						type="button"
						role="radio"
						aria-checked={ checked }
						tabIndex={ checked ? 0 : -1 }
						className={ checked ? 'is-selected' : '' }
						onClick={ () => onChange( option.value ) }
						onKeyDown={ ( e ) => onKeyDown( e, index ) }
					>
						{ option.label }
					</button>
				);
			} ) }
		</div>
	);
}

/**
 * Large selectable cards, one choice.
 *
 * @param {Object}   props
 * @param {string}   props.label    Accessible group label.
 * @param {string}   props.value    Selected value.
 * @param {Object[]} props.options  { value, label, description, icon }.
 * @param {Function} props.onChange Receives the value.
 * @param {number}   props.columns  Grid columns on wide screens.
 */
export function OptionCards( {
	label,
	value,
	options,
	onChange,
	columns = 3,
} ) {
	return (
		<div
			className="kdr-option-cards"
			role="radiogroup"
			aria-label={ label }
			style={ { '--kdr-columns': columns } }
		>
			{ options.map( ( option ) => {
				const checked = option.value === value;
				return (
					<button
						key={ option.value }
						type="button"
						role="radio"
						aria-checked={ checked }
						className={ `kdr-option-card${
							checked ? ' is-selected' : ''
						}` }
						onClick={ () => onChange( option.value ) }
					>
						{ option.icon && (
							<Icon icon={ option.icon } size={ 24 } />
						) }
						<span className="kdr-option-card__text">
							<strong>{ option.label }</strong>
							{ option.description && (
								<span>{ option.description }</span>
							) }
						</span>
						<span
							className="kdr-option-card__check"
							aria-hidden="true"
						/>
					</button>
				);
			} ) }
		</div>
	);
}

/**
 * A numbered step in the editor.
 *
 * @param {Object}  props
 * @param {number}  props.step     Step number.
 * @param {string}  props.title    Heading.
 * @param {string}  props.subtitle Helper line.
 * @param {boolean} props.locked   Shows a Pro lock.
 * @param {*}       props.children Body.
 */
export function Step( { step, title, subtitle, locked, children } ) {
	return (
		<section className="kdr-step">
			<header className="kdr-step__head">
				<span className="kdr-step__num" aria-hidden="true">
					{ locked ? <Icon icon={ lock } size={ 16 } /> : step }
				</span>
				<div>
					<h2>{ title }</h2>
					{ subtitle && <p>{ subtitle }</p> }
				</div>
			</header>
			<div className="kdr-step__body">{ children }</div>
		</section>
	);
}

export function StatTile( { icon, label, value, hint, tone = 'violet' } ) {
	return (
		<div className={ `kdr-stat is-${ tone }` }>
			<span className="kdr-stat__icon" aria-hidden="true">
				<Icon icon={ icon } size={ 22 } />
			</span>
			<div>
				<div className="kdr-stat__value">{ value }</div>
				<div className="kdr-stat__label">{ label }</div>
				{ hint && <div className="kdr-stat__hint">{ hint }</div> }
			</div>
		</div>
	);
}

export function Pill( { tone = 'gray', children } ) {
	return <span className={ `kdr-pill is-${ tone }` }>{ children }</span>;
}

/**
 * Number input with a prefix or suffix (currency symbol, %).
 *
 * @param {Object}   props
 * @param {string}   props.label    Label.
 * @param {*}        props.value    Value.
 * @param {Function} props.onChange Receives '' or a number.
 * @param {string}   props.prefix   Text before.
 * @param {string}   props.suffix   Text after.
 * @param {boolean}  props.large    Bigger text.
 * @param {boolean}  props.hideLabel Visually hide the label.
 * @param {string}   props.placeholder Placeholder.
 * @param {number}   props.min      Minimum.
 * @param {string}   props.step     Step.
 */
export function AffixNumber( {
	label,
	value,
	onChange,
	prefix,
	suffix,
	large,
	hideLabel,
	placeholder,
	min = 0,
	step = 'any',
} ) {
	const id = useInstanceId( AffixNumber, 'kdr-num' );
	return (
		<div className={ `kdr-affix${ large ? ' is-large' : '' }` }>
			<label
				htmlFor={ id }
				className={ hideLabel ? 'screen-reader-text' : 'kdr-label' }
			>
				{ label }
			</label>
			<div className="kdr-affix__field">
				{ prefix && <span className="kdr-affix__pre">{ prefix }</span> }
				<input
					id={ id }
					type="number"
					inputMode="decimal"
					min={ min }
					step={ step }
					value={ value === null || value === undefined ? '' : value }
					placeholder={ placeholder }
					onChange={ ( e ) =>
						onChange(
							e.target.value === ''
								? ''
								: Number( e.target.value )
						)
					}
				/>
				{ suffix && <span className="kdr-affix__suf">{ suffix }</span> }
			</div>
		</div>
	);
}
