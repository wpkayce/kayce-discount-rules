/**
 * Discount Rules admin app.
 */
import { createRoot, useEffect, useState } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import { __ } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { starFilled } from '@wordpress/icons';

import RulesScreen from './components/RulesScreen';
import RuleEditor from './components/RuleEditor';
import SettingsScreen from './components/SettingsScreen';
import EntityTokens from './components/EntityTokens';
import {
	AffixNumber,
	ICONS,
	OptionCards,
	Pill,
	Segmented,
	TypeIcon,
} from './components/ui';
import { Snackbars } from './notices';
import * as data from './data';
import './admin.scss';

const { boot } = data;

/**
 * Building blocks for add-ons, so their screens match this one. Available
 * once this script has run; add-on scripts list `kayce-dr-admin` as a
 * dependency and register their wp.hooks filters before the app renders.
 */
window.kayceDRAdmin = {
	components: {
		AffixNumber,
		EntityTokens,
		OptionCards,
		Pill,
		Segmented,
		TypeIcon,
	},
	icons: ICONS,
	data,
};

const readHash = () => {
	const hash = window.location.hash.replace( /^#\/?/, '' );
	if ( hash === 'settings' ) {
		return { screen: 'settings' };
	}
	const edit = /^edit\/([a-z0-9]+)$/.exec( hash );
	if ( edit ) {
		return { screen: 'edit', id: edit[ 1 ] };
	}
	return { screen: 'rules' };
};

const writeHash = ( hash ) => {
	const next = hash ? `#/${ hash }` : '';
	if ( window.location.hash !== next ) {
		window.history.pushState(
			null,
			'',
			next || window.location.pathname + window.location.search
		);
	}
};

function App() {
	const [ rules, setRules ] = useState( boot.rules );
	const [ settings, setSettings ] = useState( boot.settings );
	const [ route, setRoute ] = useState( readHash );
	const [ draft, setDraft ] = useState( null ); // A new, unsaved rule.

	useEffect( () => {
		const onPop = () => {
			setRoute( readHash() );
			setDraft( null );
		};
		window.addEventListener( 'popstate', onPop );
		return () => window.removeEventListener( 'popstate', onPop );
	}, [] );

	const go = ( next ) => {
		setRoute( next );
		writeHash(
			next.screen === 'settings'
				? 'settings'
				: next.screen === 'edit' && next.id
				? `edit/${ next.id }`
				: ''
		);
		window.scrollTo( 0, 0 );
	};

	const editing =
		route.screen === 'edit'
			? draft || rules.find( ( r ) => r.id === route.id )
			: null;

	if ( editing ) {
		return (
			<div className="kdr-app">
				<RuleEditor
					key={ editing.id }
					rule={ editing }
					isNew={ !! draft }
					rules={ rules }
					settings={ settings }
					setRules={ setRules }
					onClose={ () => {
						setDraft( null );
						go( { screen: 'rules' } );
					} }
					onSaved={ ( saved ) => {
						if ( draft ) {
							setDraft( null );
							go( { screen: 'edit', id: saved.id } );
						}
					} }
				/>
				<Snackbars />
			</div>
		);
	}

	const tabs = [
		{ id: 'rules', label: __( 'Rules', 'kayce-discount-rules' ) },
		{ id: 'settings', label: __( 'Settings', 'kayce-discount-rules' ) },
	];
	const current = route.screen === 'settings' ? 'settings' : 'rules';

	return (
		<div className="kdr-app">
			<header className="kdr-header">
				<div className="kdr-header__title">
					<h1>{ __( 'Discount Rules', 'kayce-discount-rules' ) }</h1>
					{ boot.version && (
						<span className="kdr-header__version">
							{ boot.version }
						</span>
					) }
					<a
						className="kdr-header__link"
						href={ boot.docsUrl }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __( 'Documentation', 'kayce-discount-rules' ) }
					</a>
					<a
						className="kdr-header__link"
						href={ boot.supportUrl }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __( 'Support', 'kayce-discount-rules' ) }
					</a>
				</div>
				{ ! boot.isPro && (
					<Button
						variant="secondary"
						icon={ starFilled }
						href={ boot.upgradeUrl }
						target="_blank"
						rel="noopener noreferrer"
						className="kdr-header__pro"
					>
						{ __( 'Upgrade to Pro', 'kayce-discount-rules' ) }
					</Button>
				) }
			</header>

			<nav
				className="kdr-tabs"
				role="tablist"
				aria-label={ __(
					'Discount Rules sections',
					'kayce-discount-rules'
				) }
			>
				{ tabs.map( ( tab ) => (
					<button
						key={ tab.id }
						type="button"
						role="tab"
						aria-selected={ current === tab.id }
						className={ current === tab.id ? 'is-active' : '' }
						onClick={ () => go( { screen: tab.id } ) }
					>
						{ tab.label }
					</button>
				) ) }
			</nav>

			{ current === 'rules' ? (
				<RulesScreen
					rules={ rules }
					setRules={ setRules }
					onEdit={ ( rule ) => go( { screen: 'edit', id: rule.id } ) }
					onCreate={ ( rule ) => {
						setDraft( rule );
						setRoute( { screen: 'edit', id: rule.id } );
						window.scrollTo( 0, 0 );
					} }
				/>
			) : (
				<SettingsScreen
					settings={ settings }
					setSettings={ setSettings }
				/>
			) }
			<Snackbars />
		</div>
	);
}

domReady( () => {
	const root = document.getElementById( 'kayce-dr-app' );
	if ( root ) {
		createRoot( root ).render( <App /> );
	}
} );
