import { useState } from '@wordpress/element';
import {
	Button,
	Icon,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { seen } from '@wordpress/icons';

import { OptionCards } from './ui';
import { useToast } from '../notices';
import {
	boot,
	discountSummary,
	money,
	quantityRange,
	saveSettings,
} from '../data';

/**
 * Schematic product page showing where the table goes.
 *
 * @param {Object} props
 * @param {Object} props.draft Settings being edited.
 */
function PagePreview( { draft } ) {
	const table = (
		<div
			className={
				draft.table_style === 'cards'
					? 'kdr-page__table is-cards'
					: 'kdr-page__table'
			}
		>
			<strong>{ draft.table_title }</strong>
			{ [
				{ min: 5, max: 9, type: 'percent', value: 10 },
				{ min: 10, max: 0, type: 'percent', value: 20 },
			].map( ( tier ) => (
				<span key={ tier.min }>
					{ sprintf(
						/* translators: 1: quantity range, e.g. 5–9, 2: discount, e.g. 10% off */
						__( 'Buy %1$s: %2$s', 'kayce-discount-rules' ),
						quantityRange( tier ),
						discountSummary( tier.type, tier.value )
					) }
				</span>
			) ) }
		</div>
	);
	const badge =
		draft.show_badge && draft.badge_text
			? draft.badge_text.replace( '{percent}', '20' )
			: null;

	return (
		<aside
			className="kdr-preview"
			aria-label={ __( 'Preview', 'kayce-discount-rules' ) }
		>
			<div className="kdr-preview__head">
				<Icon icon={ seen } size={ 20 } />
				<h2>
					{ __( 'Product page preview', 'kayce-discount-rules' ) }
				</h2>
			</div>
			<div className="kdr-page">
				<div className="kdr-page__image">
					{ badge && (
						<span className="kdr-product__badge">{ badge }</span>
					) }
				</div>
				<div className="kdr-page__summary">
					<div className="kdr-page__line is-title" />
					<div className="kdr-product__price">
						<del>{ money( 50 ) }</del> <ins>{ money( 40 ) }</ins>
					</div>
					<div className="kdr-page__line" />
					<div className="kdr-page__line is-short" />
					{ draft.table_position === 'before_add_to_cart' && table }
					<div className="kdr-page__cart">
						<span className="kdr-page__qty">1</span>
						<span className="kdr-page__button">
							{ __( 'Add to cart', 'kayce-discount-rules' ) }
						</span>
					</div>
					{ draft.table_position === 'after_add_to_cart' && table }
				</div>
				{ draft.table_position === 'after_summary' && (
					<div className="kdr-page__below">{ table }</div>
				) }
			</div>
			{ draft.table_position === 'none' && (
				<p className="kdr-muted">
					{ __(
						'The table is hidden. Add the “Quantity Pricing Table” block or the [kayce_discount_table] shortcode where you want it.',
						'kayce-discount-rules'
					) }
				</p>
			) }
		</aside>
	);
}

export default function SettingsScreen( { settings, setSettings } ) {
	const [ draft, setDraft ] = useState( settings );
	const [ busy, setBusy ] = useState( false );
	const toast = useToast();
	const set = ( patch ) => setDraft( ( prev ) => ( { ...prev, ...patch } ) );
	const dirty = JSON.stringify( draft ) !== JSON.stringify( settings );

	const save = async () => {
		setBusy( true );
		try {
			const saved = await saveSettings( draft );
			setSettings( saved );
			setDraft( saved );
			toast.success( __( 'Settings saved.', 'kayce-discount-rules' ) );
		} catch ( error ) {
			toast.error(
				error.message ||
					__( 'Could not save settings.', 'kayce-discount-rules' )
			);
		} finally {
			setBusy( false );
		}
	};

	return (
		<div className="kdr-settings">
			<div className="kdr-settings__form">
				<section className="kdr-card">
					<h2>{ __( 'Product page', 'kayce-discount-rules' ) }</h2>
					<p className="kdr-muted">
						{ __(
							'Where should the quantity pricing table appear?',
							'kayce-discount-rules'
						) }
					</p>
					<OptionCards
						columns={ 2 }
						label={ __(
							'Pricing table position',
							'kayce-discount-rules'
						) }
						value={ draft.table_position }
						onChange={ ( table_position ) =>
							set( { table_position } )
						}
						options={ boot.positions }
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Table heading', 'kayce-discount-rules' ) }
						value={ draft.table_title }
						onChange={ ( table_title ) => set( { table_title } ) }
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'kayce-discount-rules' ) }
						help={ __(
							'Tier cards show each quantity as a box, which suits stores with two to four tiers.',
							'kayce-discount-rules'
						) }
						value={ draft.table_style || 'table' }
						options={ boot.tableStyles || [] }
						onChange={ ( table_style ) => set( { table_style } ) }
					/>
				</section>

				<section className="kdr-card">
					<h2>
						{ __( 'Badges and prices', 'kayce-discount-rules' ) }
					</h2>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show sale badges on discounted products',
							'kayce-discount-rules'
						) }
						checked={ !! draft.show_badge }
						onChange={ ( show_badge ) => set( { show_badge } ) }
					/>
					{ draft.show_badge && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Badge text', 'kayce-discount-rules' ) }
							help={ __(
								'{percent} becomes the discount, e.g. “-{percent}%” shows “-20%”.',
								'kayce-discount-rules'
							) }
							value={ draft.badge_text }
							onChange={ ( badge_text ) => set( { badge_text } ) }
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Strike through the original price in the cart',
							'kayce-discount-rules'
						) }
						checked={ !! draft.show_strikethrough }
						onChange={ ( show_strikethrough ) =>
							set( { show_strikethrough } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show “You save” in cart and checkout totals',
							'kayce-discount-rules'
						) }
						help={ __(
							'The Cart and Checkout blocks show their own savings badge on each item.',
							'kayce-discount-rules'
						) }
						checked={ !! draft.show_cart_savings }
						onChange={ ( show_cart_savings ) =>
							set( { show_cart_savings } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Tell shoppers how to reach the next discount',
							'kayce-discount-rules'
						) }
						help={ __(
							'“Add 2 more to get 15% off” on product pages and in the cart.',
							'kayce-discount-rules'
						) }
						checked={ !! draft.show_offers }
						onChange={ ( show_offers ) => set( { show_offers } ) }
					/>
				</section>

				<section className="kdr-card">
					<h2>
						{ __( 'When rules overlap', 'kayce-discount-rules' ) }
					</h2>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'If several rules match one item',
							'kayce-discount-rules'
						) }
						value={ draft.strategy }
						options={ boot.strategies }
						onChange={ ( strategy ) => set( { strategy } ) }
						help={
							boot.isPro
								? undefined
								: __(
										'Pro adds “apply by priority” and “stack all discounts”.',
										'kayce-discount-rules'
								  )
						}
					/>
				</section>

				<div className="kdr-savebar">
					<Button
						variant="primary"
						isBusy={ busy }
						disabled={ busy || ! dirty }
						accessibleWhenDisabled
						onClick={ save }
					>
						{ __( 'Save settings', 'kayce-discount-rules' ) }
					</Button>
					{ dirty && (
						<Button
							variant="tertiary"
							onClick={ () => setDraft( settings ) }
						>
							{ __( 'Discard changes', 'kayce-discount-rules' ) }
						</Button>
					) }
				</div>
			</div>
			<div className="kdr-settings__side">
				<PagePreview draft={ draft } />
			</div>
		</div>
	);
}
