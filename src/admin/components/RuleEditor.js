import { useEffect, useRef, useState } from '@wordpress/element';
import {
	Button,
	Flex,
	FormToggle,
	Icon,
	Modal,
	Notice,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import {
	arrowLeft,
	category,
	lock,
	store,
	swatch,
	tag,
} from '@wordpress/icons';
import { displayShortcut } from '@wordpress/keycodes';

import EntityTokens from './EntityTokens';
import Preview from './Preview';
import SchedulePanel from './SchedulePanel';
import { ProductEditor, BulkEditor, CartEditor } from './TypeEditors';
import { OptionCards, Pill, Step, TypeIcon } from './ui';
import { useToast } from '../notices';
import {
	boot,
	conditionsAvailable,
	isTypeAvailable,
	saveRules,
	typeLabel,
	validateRule,
} from '../data';

/**
 * Editors for each rule type. Add-ons add theirs:
 *
 *     wp.hooks.addFilter( 'kayceDR.typeEditors', 'my-addon', ( editors ) => ( { ...editors, bogo: MyEditor } ) );
 *
 * Each editor receives { config, onChange, rule }.
 *
 * @return {Object} Editors by type ID.
 */
const typeEditors = () =>
	applyFilters( 'kayceDR.typeEditors', {
		product: ProductEditor,
		bulk: BulkEditor,
		cart: CartEditor,
	} );

const same = ( a, b ) => JSON.stringify( a ) === JSON.stringify( b );

export default function RuleEditor( {
	rule: initial,
	isNew,
	rules,
	settings,
	setRules,
	onClose,
	onSaved,
} ) {
	const [ rule, setRule ] = useState( initial );
	const [ baseline, setBaseline ] = useState( isNew ? null : initial );
	const [ busy, setBusy ] = useState( false );
	const [ confirmLeave, setConfirmLeave ] = useState( false );
	const [ sample, setSample ] = useState( null );
	const [ showErrors, setShowErrors ] = useState( false );
	const titleRef = useRef();
	const toast = useToast();

	const dirty = ! baseline || ! same( baseline, rule );
	const { errors, warnings } = validateRule( rule );
	const Editor = typeEditors()[ rule.type ];
	const available = Editor && isTypeAvailable( rule.type );

	/**
	 * Conditions panel. Pro supplies it through this filter; the free plugin
	 * shows what Pro adds.
	 */
	const ConditionsPanel = applyFilters( 'kayceDR.conditionsPanel', null );

	const set = ( patch ) => setRule( ( prev ) => ( { ...prev, ...patch } ) );
	const setFilter = ( patch ) =>
		setRule( ( prev ) => ( {
			...prev,
			filter: { ...prev.filter, ...patch },
		} ) );

	const save = async () => {
		if ( errors.length ) {
			setShowErrors( true );
			toast.error(
				__(
					'Fix the problems listed above before saving.',
					'kayce-discount-rules'
				)
			);
			return;
		}
		setBusy( true );
		const next = rules.some( ( r ) => r.id === rule.id )
			? rules.map( ( r ) => ( r.id === rule.id ? rule : r ) )
			: [ ...rules, rule ];
		try {
			const saved = await saveRules( next );
			setRules( saved );
			const mine = saved.find( ( r ) => r.id === rule.id ) || rule;
			setRule( mine );
			setBaseline( mine );
			toast.success(
				isNew
					? __( 'Rule created.', 'kayce-discount-rules' )
					: __( 'Changes saved.', 'kayce-discount-rules' )
			);
			onSaved( mine );
		} catch ( error ) {
			toast.error(
				error.message ||
					__( 'Could not save the rule.', 'kayce-discount-rules' )
			);
		} finally {
			setBusy( false );
		}
	};

	// Ctrl/Cmd + S saves; leaving the page with changes asks first.
	const saveRef = useRef( save );
	saveRef.current = save;
	useEffect( () => {
		const onKey = ( e ) => {
			if ( ( e.metaKey || e.ctrlKey ) && e.key.toLowerCase() === 's' ) {
				e.preventDefault();
				saveRef.current();
			}
		};
		window.addEventListener( 'keydown', onKey );
		return () => window.removeEventListener( 'keydown', onKey );
	}, [] );

	useEffect( () => {
		if ( ! dirty ) {
			return;
		}
		const onUnload = ( e ) => {
			e.preventDefault();
			e.returnValue = '';
		};
		window.addEventListener( 'beforeunload', onUnload );
		return () => window.removeEventListener( 'beforeunload', onUnload );
	}, [ dirty ] );

	useEffect( () => {
		if ( isNew && titleRef.current ) {
			titleRef.current.focus();
			titleRef.current.select();
		}
	}, [ isNew ] );

	const leave = () => ( dirty ? setConfirmLeave( true ) : onClose() );

	return (
		<div className="kdr-editor">
			<div className="kdr-editor__bar">
				<Button
					icon={ arrowLeft }
					onClick={ leave }
					className="kdr-editor__back"
				>
					{ __( 'All rules', 'kayce-discount-rules' ) }
				</Button>
				<div className="kdr-editor__status">
					{ dirty ? (
						<Pill tone="amber">
							{ isNew
								? __( 'Not saved yet', 'kayce-discount-rules' )
								: __(
										'Unsaved changes',
										'kayce-discount-rules'
								  ) }
						</Pill>
					) : (
						<Pill tone="green">
							{ __( 'Saved', 'kayce-discount-rules' ) }
						</Pill>
					) }
				</div>
				<label className="kdr-editor__active">
					<FormToggle
						checked={ rule.enabled }
						aria-label={ __(
							'Rule active',
							'kayce-discount-rules'
						) }
						onChange={ () => set( { enabled: ! rule.enabled } ) }
					/>
					<span>
						{ rule.enabled
							? __( 'Active', 'kayce-discount-rules' )
							: __( 'Paused', 'kayce-discount-rules' ) }
					</span>
				</label>
				<Button
					variant="primary"
					isBusy={ busy }
					disabled={ busy || ( ! dirty && ! isNew ) }
					accessibleWhenDisabled
					onClick={ save }
					shortcut={ displayShortcut.primary( 's' ) }
				>
					{ isNew
						? __( 'Create rule', 'kayce-discount-rules' )
						: __( 'Save changes', 'kayce-discount-rules' ) }
				</Button>
			</div>

			<div className="kdr-editor__title">
				<TypeIcon type={ rule.type } size={ 48 } />
				<div>
					<label
						htmlFor="kdr-rule-title"
						className="screen-reader-text"
					>
						{ __( 'Rule name', 'kayce-discount-rules' ) }
					</label>
					<input
						id="kdr-rule-title"
						ref={ titleRef }
						className="kdr-title-input"
						value={ rule.title }
						placeholder={ __(
							'Name this rule',
							'kayce-discount-rules'
						) }
						onChange={ ( e ) => set( { title: e.target.value } ) }
					/>
					<div className="kdr-muted">
						{ sprintf(
							/* translators: %s: rule type, e.g. "Bulk pricing" */
							__(
								'%s · Only you see the name',
								'kayce-discount-rules'
							),
							typeLabel( rule.type )
						) }
					</div>
				</div>
			</div>

			{ showErrors && errors.length > 0 && (
				<Notice
					status="error"
					isDismissible={ false }
					className="kdr-editor__errors"
				>
					<ul>
						{ errors.map( ( e ) => (
							<li key={ e }>{ e }</li>
						) ) }
					</ul>
				</Notice>
			) }

			<div className="kdr-editor__grid">
				<div className="kdr-editor__form">
					<Step
						step={ 1 }
						title={ __(
							'Which products?',
							'kayce-discount-rules'
						) }
						subtitle={ __(
							'Choose what this discount applies to.',
							'kayce-discount-rules'
						) }
					>
						<OptionCards
							label={ __( 'Applies to', 'kayce-discount-rules' ) }
							value={ rule.filter.scope }
							onChange={ ( scope ) => setFilter( { scope } ) }
							options={ [
								{
									value: 'all',
									icon: store,
									label: __(
										'All products',
										'kayce-discount-rules'
									),
									description: __(
										'Everything in the store',
										'kayce-discount-rules'
									),
								},
								{
									value: 'products',
									icon: tag,
									label: __(
										'Specific products',
										'kayce-discount-rules'
									),
									description: __(
										'Pick one or more',
										'kayce-discount-rules'
									),
								},
								{
									value: 'categories',
									icon: category,
									label: __(
										'Categories',
										'kayce-discount-rules'
									),
									description: __(
										'Whole product categories',
										'kayce-discount-rules'
									),
								},
								{
									value: 'tags',
									icon: tag,
									label: __( 'Tags', 'kayce-discount-rules' ),
									description: __(
										'Products with these tags',
										'kayce-discount-rules'
									),
								},
								...( boot.hasBrands
									? [
											{
												value: 'brands',
												icon: store,
												label: __(
													'Brands',
													'kayce-discount-rules'
												),
												description: __(
													'Products from these brands',
													'kayce-discount-rules'
												),
											},
										  ]
									: [] ),
								...( boot.hasAttributes
									? [
											{
												value: 'attributes',
												icon: swatch,
												label: __(
													'Attributes',
													'kayce-discount-rules'
												),
												description: __(
													'Colours, sizes and other values',
													'kayce-discount-rules'
												),
											},
										  ]
									: [] ),
							] }
						/>
						{ rule.filter.scope === 'products' && (
							<EntityTokens
								kind="products"
								label={ __(
									'Products',
									'kayce-discount-rules'
								) }
								help={ __(
									'Start typing a product name or SKU.',
									'kayce-discount-rules'
								) }
								value={ rule.filter.products }
								onChange={ ( products ) =>
									setFilter( { products } )
								}
								onResolve={ ( items ) =>
									setSample( items[ 0 ] || null )
								}
							/>
						) }
						{ rule.filter.scope === 'tags' && (
							<EntityTokens
								kind="tags"
								label={ __( 'Tags', 'kayce-discount-rules' ) }
								help={ __(
									'Start typing a tag name.',
									'kayce-discount-rules'
								) }
								value={ rule.filter.tags }
								onChange={ ( tags ) => setFilter( { tags } ) }
							/>
						) }
						{ rule.filter.scope === 'brands' && (
							<EntityTokens
								kind="brands"
								label={ __( 'Brands', 'kayce-discount-rules' ) }
								help={ __(
									'Start typing a brand name.',
									'kayce-discount-rules'
								) }
								value={ rule.filter.brands }
								onChange={ ( brands ) =>
									setFilter( { brands } )
								}
							/>
						) }
						{ rule.filter.scope === 'attributes' && (
							<EntityTokens
								kind="attributes"
								label={ __(
									'Attribute values',
									'kayce-discount-rules'
								) }
								help={ __(
									'Start typing a value, such as Red or XL. A variation counts only for the values it is set to.',
									'kayce-discount-rules'
								) }
								value={ rule.filter.attributes || [] }
								onChange={ ( attributes ) =>
									setFilter( { attributes } )
								}
							/>
						) }
						{ rule.filter.scope === 'categories' && (
							<EntityTokens
								kind="categories"
								label={ __(
									'Categories',
									'kayce-discount-rules'
								) }
								help={ __(
									'Subcategories are included automatically.',
									'kayce-discount-rules'
								) }
								value={ rule.filter.categories }
								onChange={ ( categories ) =>
									setFilter( { categories } )
								}
							/>
						) }

						<details
							className="kdr-exclusions"
							open={
								rule.filter.exclude_products.length > 0 ||
								rule.filter.exclude_categories.length > 0 ||
								rule.filter.exclude_sale
							}
						>
							<summary>
								{ __(
									'Exclusions (optional)',
									'kayce-discount-rules'
								) }
							</summary>
							<EntityTokens
								kind="products"
								label={ __(
									'Never discount these products',
									'kayce-discount-rules'
								) }
								value={ rule.filter.exclude_products }
								onChange={ ( ids ) =>
									setFilter( { exclude_products: ids } )
								}
							/>
							<EntityTokens
								kind="categories"
								label={ __(
									'Never discount these categories',
									'kayce-discount-rules'
								) }
								value={ rule.filter.exclude_categories }
								onChange={ ( ids ) =>
									setFilter( { exclude_categories: ids } )
								}
							/>
							<ToggleControl
								__nextHasNoMarginBottom
								label={ __(
									'Skip products that are already on sale',
									'kayce-discount-rules'
								) }
								checked={ rule.filter.exclude_sale }
								onChange={ ( exclude_sale ) =>
									setFilter( { exclude_sale } )
								}
							/>
						</details>
					</Step>

					<Step
						step={ 2 }
						title={
							rule.type === 'bulk'
								? __(
										'Set the quantity tiers',
										'kayce-discount-rules'
								  )
								: __( 'How much off?', 'kayce-discount-rules' )
						}
						subtitle={
							rule.type === 'bulk'
								? __(
										'Bigger quantities, bigger discounts. Watch the preview update.',
										'kayce-discount-rules'
								  )
								: __(
										'Pick a discount type and amount.',
										'kayce-discount-rules'
								  )
						}
					>
						{ available ? (
							<Editor
								rule={ rule }
								config={ rule.config }
								onChange={ ( config ) => set( { config } ) }
							/>
						) : (
							<Notice status="warning" isDismissible={ false }>
								{ __(
									'This rule type needs Kayce Discount Rules Pro. It is kept, but not applied.',
									'kayce-discount-rules'
								) }
							</Notice>
						) }
						{ warnings.length > 0 && (
							<ul className="kdr-warnings">
								{ warnings.map( ( w ) => (
									<li key={ w }>{ w }</li>
								) ) }
							</ul>
						) }
					</Step>

					<Step
						step={ 3 }
						title={
							ConditionsPanel
								? __( 'Who and when?', 'kayce-discount-rules' )
								: __( 'When?', 'kayce-discount-rules' )
						}
						subtitle={
							ConditionsPanel
								? __(
										'Limit the rule to certain customers, carts or dates.',
										'kayce-discount-rules'
								  )
								: __(
										'Run the rule between two dates.',
										'kayce-discount-rules'
								  )
						}
					>
						{ ConditionsPanel ? (
							<ConditionsPanel
								conditions={ rule.conditions }
								onChange={ ( conditions ) =>
									set( { conditions } )
								}
								rule={ rule }
							/>
						) : (
							<div className="kdr-locked">
								<SchedulePanel
									conditions={ rule.conditions }
									onChange={ ( conditions ) =>
										set( { conditions } )
									}
								/>
								{ ! conditionsAvailable( rule ) && (
									<Notice
										status="warning"
										isDismissible={ false }
									>
										{ __(
											'This rule has Pro conditions, so it is not applied without Pro.',
											'kayce-discount-rules'
										) }
									</Notice>
								) }
								<div className="kdr-locked__chips">
									{ boot.proConditions.map( ( label ) => (
										<span
											key={ label }
											className="kdr-chip is-locked"
										>
											<Icon icon={ lock } size={ 14 } />
											{ label }
										</span>
									) ) }
								</div>
								<Button
									variant="secondary"
									href={ boot.upgradeUrl }
									target="_blank"
									rel="noopener noreferrer"
								>
									{ __(
										'Unlock conditions with Pro',
										'kayce-discount-rules'
									) }
								</Button>
							</div>
						) }
					</Step>

					{ rule.type !== 'cart' && (
						<Step
							step={ 4 }
							title={ __(
								'On your storefront',
								'kayce-discount-rules'
							) }
							subtitle={ __(
								'How shoppers notice the deal.',
								'kayce-discount-rules'
							) }
						>
							<ToggleControl
								__nextHasNoMarginBottom
								label={ __(
									'Show a sale badge on discounted products',
									'kayce-discount-rules'
								) }
								help={
									settings.show_badge
										? undefined
										: __(
												'Badges are turned off for the whole store in Settings.',
												'kayce-discount-rules'
										  )
								}
								checked={ rule.badge }
								onChange={ ( badge ) => set( { badge } ) }
							/>
							{ rule.type === 'bulk' && (
								<TextControl
									__next40pxDefaultSize
									__nextHasNoMarginBottom
									label={ __(
										'Pricing table caption (optional)',
										'kayce-discount-rules'
									) }
									placeholder={ __(
										'e.g. Multipack savings',
										'kayce-discount-rules'
									) }
									value={ rule.label }
									onChange={ ( label ) => set( { label } ) }
								/>
							) }
						</Step>
					) }
				</div>

				<div className="kdr-editor__side">
					<Preview
						rule={ rule }
						settings={ settings }
						sample={ sample }
					/>
				</div>
			</div>

			{ confirmLeave && (
				<Modal
					title={ __(
						'Leave without saving?',
						'kayce-discount-rules'
					) }
					onRequestClose={ () => setConfirmLeave( false ) }
					size="small"
				>
					<p>
						{ __(
							'Your changes to this rule will be lost.',
							'kayce-discount-rules'
						) }
					</p>
					<Flex justify="flex-end">
						<Button
							variant="tertiary"
							onClick={ () => setConfirmLeave( false ) }
						>
							{ __( 'Keep editing', 'kayce-discount-rules' ) }
						</Button>
						<Button
							variant="primary"
							isDestructive
							onClick={ onClose }
						>
							{ __( 'Discard changes', 'kayce-discount-rules' ) }
						</Button>
					</Flex>
				</Modal>
			) }
		</div>
	);
}
