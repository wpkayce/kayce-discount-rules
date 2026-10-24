import { useEffect, useRef, useState } from '@wordpress/element';
import { FormTokenField } from '@wordpress/components';

import { search } from '../data';

/**
 * Token field that stores IDs but shows names.
 *
 * @param {Object}   props
 * @param {string}   props.kind      products | categories.
 * @param {number[]} props.value     Selected IDs.
 * @param {Function} props.onChange  Receives the new ID list.
 * @param {string}   props.label     Field label.
 * @param {string}   props.help      Help text.
 * @param {Function} props.onResolve Optional; receives the selected items ({ id, label, price }).
 */
export default function EntityTokens( {
	kind,
	value = [],
	onChange,
	label,
	help,
	onResolve,
} ) {
	const [ known, setKnown ] = useState( {} ); // id -> { id, label, price }
	const [ suggestions, setSuggestions ] = useState( [] );
	const timer = useRef();

	const remember = ( items ) =>
		setKnown( ( prev ) => {
			const next = { ...prev };
			items.forEach( ( item ) => ( next[ item.id ] = item ) );
			return next;
		} );

	useEffect( () => {
		const missing = value.filter( ( id ) => ! known[ id ] );
		if ( missing.length ) {
			search( kind, { include: missing } ).then( remember );
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ kind, value.join( ',' ) ] );

	useEffect( () => {
		if ( onResolve ) {
			onResolve( value.map( ( id ) => known[ id ] ).filter( Boolean ) );
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ known, value.join( ',' ) ] );

	const onInput = ( text ) => {
		clearTimeout( timer.current );
		timer.current = setTimeout( () => {
			search( kind, { search: text } ).then( ( found ) => {
				remember( found );
				setSuggestions( found.map( ( item ) => item.label ) );
			} );
		}, 250 );
	};

	const labelFor = ( id ) => ( known[ id ] ? known[ id ].label : `#${ id }` );

	return (
		<FormTokenField
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ value.map( labelFor ) }
			suggestions={ suggestions }
			onInputChange={ onInput }
			onFocus={ () => ! suggestions.length && onInput( '' ) }
			onChange={ ( tokens ) => {
				const ids = tokens
					.map( ( token ) => {
						const text =
							typeof token === 'string' ? token : token.value;
						const hit = Object.values( known ).find(
							( item ) => item.label === text
						);
						if ( hit ) {
							return hit.id;
						}
						const raw = /^#(\d+)$/.exec( text );
						return raw ? parseInt( raw[ 1 ], 10 ) : null;
					} )
					.filter( Boolean );
				onChange( [ ...new Set( ids ) ] );
			} }
			__experimentalExpandOnFocus
			__experimentalAutoSelectFirstMatch
			__experimentalShowHowTo={ false }
			__experimentalValidateInput={ ( text ) =>
				Object.values( known ).some( ( item ) => item.label === text )
			}
			help={ help }
		/>
	);
}
