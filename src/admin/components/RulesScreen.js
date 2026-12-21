import { useMemo, useState } from '@wordpress/element';
import {
	Button,
	DropdownMenu,
	FormToggle,
	MenuGroup,
	MenuItem,
	Modal,
	SearchControl,
	Flex,
	Icon,
} from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	plus,
	moreVertical,
	copy,
	trash,
	chevronUp,
	chevronDown,
	dragHandle,
	pencil,
	check,
	payment,
	people,
} from '@wordpress/icons';

import NewRuleModal, { TemplateGrid } from './NewRuleModal';
import ProCard from './ProCard';
import { Pill, Segmented, StatTile, TypeIcon } from './ui';
import { useToast } from '../notices';
import {
	boot,
	saveRules,
	typeLabel,
	ruleChips,
	scopeSummary,
	isLocked,
	duplicateRule,
	money,
} from '../data';

export default function RulesScreen( { rules, setRules, onEdit, onCreate } ) {
	const [ picking, setPicking ] = useState( false );
	const [ deleting, setDeleting ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ query, setQuery ] = useState( '' );
	const [ filter, setFilter ] = useState( 'all' );
	const [ dragging, setDragging ] = useState( null );
	const [ dropIndex, setDropIndex ] = useState( null );
	const toast = useToast();
	const stats = boot.stats || { rules: {} };

	const persist = async ( next, message, actions ) => {
		const previous = rules;
		setRules( next ); // Optimistic.
		setBusy( true );
		try {
			const saved = await saveRules( next );
			setRules( saved );
			if ( message ) {
				toast.success( message, actions );
			}
			return saved;
		} catch ( error ) {
			setRules( previous );
			toast.error(
				error.message ||
					__( 'Could not save the rules.', 'kayce-discount-rules' )
			);
			return null;
		} finally {
			setBusy( false );
		}
	};

	const counts = useMemo(
		() => ( {
			all: rules.length,
			active: rules.filter( ( r ) => r.enabled ).length,
			paused: rules.filter( ( r ) => ! r.enabled ).length,
		} ),
		[ rules ]
	);

	const visible = rules.filter( ( rule ) => {
		if ( filter === 'active' && ! rule.enabled ) {
			return false;
		}
		if ( filter === 'paused' && rule.enabled ) {
			return false;
		}
		if ( query ) {
			const haystack = (
				rule.title +
				' ' +
				typeLabel( rule.type )
			).toLowerCase();
			return haystack.includes( query.toLowerCase() );
		}
		return true;
	} );
	const canReorder = ! query && filter === 'all' && ! busy;

	const move = ( from, to ) => {
		if ( from === to || to < 0 || to >= rules.length ) {
			return;
		}
		const next = [ ...rules ];
		const [ item ] = next.splice( from, 1 );
		next.splice( to, 0, item );
		persist( next, __( 'Order saved.', 'kayce-discount-rules' ) );
	};

	const toggle = ( rule ) =>
		persist(
			rules.map( ( r ) =>
				r.id === rule.id ? { ...r, enabled: ! r.enabled } : r
			),
			rule.enabled
				? __( 'Rule paused.', 'kayce-discount-rules' )
				: __( 'Rule activated.', 'kayce-discount-rules' )
		);

	const remove = ( rule ) => {
		const before = rules; // Undo restores the rule in its old position.
		persist(
			rules.filter( ( r ) => r.id !== rule.id ),
			__( 'Rule deleted.', 'kayce-discount-rules' ),
			[
				{
					label: __( 'Undo', 'kayce-discount-rules' ),
					onClick: () =>
						persist(
							before,
							__( 'Rule restored.', 'kayce-discount-rules' )
						),
				},
			]
		);
	};

	return (
		<div className="kdr-rules">
			<div className="kdr-stats">
				<StatTile
					icon={ check }
					tone="violet"
					value={ counts.active }
					label={ _n(
						'Active rule',
						'Active rules',
						counts.active,
						'kayce-discount-rules'
					) }
					hint={ sprintf(
						/* translators: %d: total number of rules */
						_n(
							'of %d rule',
							'of %d rules',
							counts.all,
							'kayce-discount-rules'
						),
						counts.all
					) }
				/>
				<StatTile
					icon={ people }
					tone="teal"
					value={ stats.orders || 0 }
					label={ _n(
						'Discounted order',
						'Discounted orders',
						stats.orders || 0,
						'kayce-discount-rules'
					) }
					hint={ sprintf(
						/* translators: %d: number of days */
						_n(
							'Last %d day',
							'Last %d days',
							stats.days || 30,
							'kayce-discount-rules'
						),
						stats.days || 30
					) }
				/>
				<StatTile
					icon={ payment }
					tone="amber"
					value={ money( stats.savings || 0 ) }
					label={ __( 'Saved by customers', 'kayce-discount-rules' ) }
					hint={ sprintf(
						/* translators: %d: number of days */
						_n(
							'Last %d day',
							'Last %d days',
							stats.days || 30,
							'kayce-discount-rules'
						),
						stats.days || 30
					) }
				/>
			</div>

			{ rules.length > 0 && (
				<div className="kdr-toolbar">
					<SearchControl
						__nextHasNoMarginBottom
						className="kdr-toolbar__search"
						label={ __( 'Search rules', 'kayce-discount-rules' ) }
						placeholder={ __(
							'Search rules…',
							'kayce-discount-rules'
						) }
						value={ query }
						onChange={ setQuery }
					/>
					<Segmented
						label={ __(
							'Filter by status',
							'kayce-discount-rules'
						) }
						value={ filter }
						onChange={ setFilter }
						options={ [
							{
								value: 'all',
								/* translators: %d: number of rules */
								label: sprintf(
									__( 'All (%d)', 'kayce-discount-rules' ),
									counts.all
								),
							},
							{
								value: 'active',
								/* translators: %d: number of rules */
								label: sprintf(
									__( 'Active (%d)', 'kayce-discount-rules' ),
									counts.active
								),
							},
							{
								value: 'paused',
								/* translators: %d: number of rules */
								label: sprintf(
									__( 'Paused (%d)', 'kayce-discount-rules' ),
									counts.paused
								),
							},
						] }
					/>
					<Button
						variant="primary"
						icon={ plus }
						onClick={ () => setPicking( true ) }
						className="kdr-toolbar__add"
					>
						{ __( 'Add rule', 'kayce-discount-rules' ) }
					</Button>
				</div>
			) }

			{ ! rules.length && (
				<div className="kdr-empty">
					<div className="kdr-empty__art" aria-hidden="true">
						<span>%</span>
					</div>
					<h2>
						{ __(
							'Create your first discount',
							'kayce-discount-rules'
						) }
					</h2>
					<p>
						{ __(
							'Run a store-wide sale, discount a category, or reward customers who buy more. Pick a template below and adjust it in seconds. Nothing changes in your shop until you save.',
							'kayce-discount-rules'
						) }
					</p>
					<div className="kdr-empty__templates">
						<TemplateGrid onPick={ onCreate } />
					</div>
					<Button
						variant="secondary"
						icon={ plus }
						onClick={ () => setPicking( true ) }
					>
						{ __( 'Start from scratch', 'kayce-discount-rules' ) }
					</Button>
				</div>
			) }

			{ rules.length > 0 && ! visible.length && (
				<p className="kdr-muted kdr-noresults">
					{ __(
						'No rules match your search.',
						'kayce-discount-rules'
					) }
				</p>
			) }

			<ul className="kdr-rule-list">
				{ visible.map( ( rule ) => {
					const index = rules.findIndex( ( r ) => r.id === rule.id );
					const locked = isLocked( rule );
					const usage = stats.rules && stats.rules[ rule.id ];
					return (
						<li
							key={ rule.id }
							className={ [
								'kdr-rule',
								rule.enabled ? 'is-on' : 'is-off',
								dragging === index ? 'is-dragging' : '',
								dropIndex === index && dragging !== index
									? 'is-drop-target'
									: '',
							].join( ' ' ) }
							draggable={ canReorder }
							onDragStart={ ( e ) => {
								setDragging( index );
								e.dataTransfer.effectAllowed = 'move';
							} }
							onDragOver={ ( e ) => {
								if ( dragging !== null ) {
									e.preventDefault();
									setDropIndex( index );
								}
							} }
							onDragEnd={ () => {
								setDragging( null );
								setDropIndex( null );
							} }
							onDrop={ ( e ) => {
								e.preventDefault();
								if ( dragging !== null ) {
									move( dragging, index );
								}
								setDragging( null );
								setDropIndex( null );
							} }
						>
							{ canReorder && (
								<span
									className="kdr-rule__handle"
									title={ __(
										'Drag to reorder',
										'kayce-discount-rules'
									) }
									aria-hidden="true"
								>
									<Icon icon={ dragHandle } />
								</span>
							) }
							<TypeIcon type={ rule.type } />
							<div className="kdr-rule__main">
								<div className="kdr-rule__title">
									<button
										type="button"
										className="kdr-rule__name"
										onClick={ () => onEdit( rule ) }
									>
										{ rule.title ||
											__(
												'Untitled rule',
												'kayce-discount-rules'
											) }
									</button>
									{ locked ? (
										<Pill tone="amber">
											{ __(
												'Needs Pro',
												'kayce-discount-rules'
											) }
										</Pill>
									) : rule.enabled ? (
										<Pill tone="green">
											{ __(
												'Active',
												'kayce-discount-rules'
											) }
										</Pill>
									) : (
										<Pill>
											{ __(
												'Paused',
												'kayce-discount-rules'
											) }
										</Pill>
									) }
								</div>
								<div className="kdr-rule__meta">
									<span>{ typeLabel( rule.type ) }</span>
									<span aria-hidden="true">·</span>
									<span>{ scopeSummary( rule.filter ) }</span>
									{ usage && (
										<>
											<span aria-hidden="true">·</span>
											<span className="kdr-rule__usage">
												{ sprintf(
													/* translators: 1: number of orders, 2: amount saved */
													_n(
														'%1$d order, %2$s saved',
														'%1$d orders, %2$s saved',
														usage.orders,
														'kayce-discount-rules'
													),
													usage.orders,
													money( usage.savings )
												) }
											</span>
										</>
									) }
								</div>
								<div className="kdr-rule__chips">
									{ ruleChips( rule ).map( ( chip, i ) => (
										<span key={ i } className="kdr-chip">
											{ chip }
										</span>
									) ) }
								</div>
							</div>
							<div className="kdr-rule__actions">
								<FormToggle
									checked={ rule.enabled }
									disabled={ busy }
									aria-label={ sprintf(
										/* translators: %s: rule name */
										__(
											'Active: %s',
											'kayce-discount-rules'
										),
										rule.title ||
											__(
												'Untitled rule',
												'kayce-discount-rules'
											)
									) }
									onChange={ () => toggle( rule ) }
								/>
								<Button
									icon={ pencil }
									label={ __(
										'Edit',
										'kayce-discount-rules'
									) }
									onClick={ () => onEdit( rule ) }
								/>
								<DropdownMenu
									icon={ moreVertical }
									label={ __(
										'More actions',
										'kayce-discount-rules'
									) }
									popoverProps={ { placement: 'bottom-end' } }
								>
									{ ( { onClose } ) => (
										<>
											<MenuGroup>
												<MenuItem
													icon={ copy }
													disabled={ busy }
													onClick={ () => {
														onClose();
														persist(
															[
																...rules.slice(
																	0,
																	index + 1
																),
																duplicateRule(
																	rule
																),
																...rules.slice(
																	index + 1
																),
															],
															__(
																'Rule duplicated. The copy is paused.',
																'kayce-discount-rules'
															)
														);
													} }
												>
													{ __(
														'Duplicate',
														'kayce-discount-rules'
													) }
												</MenuItem>
												<MenuItem
													icon={ chevronUp }
													disabled={
														busy || index === 0
													}
													onClick={ () => {
														onClose();
														move(
															index,
															index - 1
														);
													} }
												>
													{ __(
														'Move up',
														'kayce-discount-rules'
													) }
												</MenuItem>
												<MenuItem
													icon={ chevronDown }
													disabled={
														busy ||
														index ===
															rules.length - 1
													}
													onClick={ () => {
														onClose();
														move(
															index,
															index + 1
														);
													} }
												>
													{ __(
														'Move down',
														'kayce-discount-rules'
													) }
												</MenuItem>
											</MenuGroup>
											<MenuGroup>
												<MenuItem
													icon={ trash }
													isDestructive
													onClick={ () => {
														onClose();
														setDeleting( rule );
													} }
												>
													{ __(
														'Delete',
														'kayce-discount-rules'
													) }
												</MenuItem>
											</MenuGroup>
										</>
									) }
								</DropdownMenu>
							</div>
						</li>
					);
				} ) }
			</ul>

			{ rules.length > 1 && canReorder && (
				<p className="kdr-muted kdr-hint">
					{ __(
						'Drag rules to reorder. When two rules give the same price, the higher one wins; otherwise the customer always gets the best price.',
						'kayce-discount-rules'
					) }
				</p>
			) }

			{ ! boot.isPro && <ProCard /> }

			{ picking && (
				<NewRuleModal
					onClose={ () => setPicking( false ) }
					onPick={ ( rule ) => {
						setPicking( false );
						onCreate( rule );
					} }
				/>
			) }

			{ deleting && (
				<Modal
					title={ __( 'Delete this rule?', 'kayce-discount-rules' ) }
					onRequestClose={ () => setDeleting( null ) }
					size="small"
				>
					<p>
						{ sprintf(
							/* translators: %s: rule name */
							__(
								'“%s” will stop applying right away. Orders already placed keep their prices.',
								'kayce-discount-rules'
							),
							deleting.title ||
								__( 'Untitled rule', 'kayce-discount-rules' )
						) }
					</p>
					<Flex justify="flex-end">
						<Button
							variant="tertiary"
							onClick={ () => setDeleting( null ) }
						>
							{ __( 'Cancel', 'kayce-discount-rules' ) }
						</Button>
						<Button
							variant="primary"
							isDestructive
							onClick={ () => {
								const rule = deleting;
								setDeleting( null );
								remove( rule );
							} }
						>
							{ __( 'Delete rule', 'kayce-discount-rules' ) }
						</Button>
					</Flex>
				</Modal>
			) }
		</div>
	);
}
