import { Modal, Button, Icon } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { lock } from '@wordpress/icons';

import { ICONS, TypeIcon, Pill } from './ui';
import { boot, blankRule, templates, isTypeAvailable } from '../data';

/**
 * Start a rule from a template or from scratch.
 *
 * @param {Object}   props
 * @param {Function} props.onPick  Receives the new rule.
 * @param {Function} props.onClose Close.
 */
/**
 * Template cards. Used in the new-rule window and on the empty rules list.
 *
 * @param {Object}   props
 * @param {Function} props.onPick Receives the new rule.
 */
export function TemplateGrid( { onPick } ) {
	const ready = templates().filter( ( t ) =>
		isTypeAvailable( t.make().type )
	);
	return (
		<div className="kdr-new__grid">
			{ ready.map( ( template ) => (
				<button
					type="button"
					key={ template.id }
					className="kdr-new__card"
					onClick={ () => onPick( template.make() ) }
				>
					<span className="kdr-new__icon" aria-hidden="true">
						<Icon icon={ ICONS[ template.icon ] } size={ 24 } />
					</span>
					<strong>{ template.title }</strong>
					<span>{ template.description }</span>
				</button>
			) ) }
		</div>
	);
}

export default function NewRuleModal( { onPick, onClose } ) {
	const locked = boot.isPro
		? []
		: boot.proTypes.filter( ( pro ) => ! isTypeAvailable( pro.id ) );

	return (
		<Modal
			title={ __( 'New discount rule', 'kayce-discount-rules' ) }
			onRequestClose={ onClose }
			className="kdr-modal kdr-new"
			size="large"
		>
			<h3 className="kdr-new__heading">
				{ __( 'Start from a template', 'kayce-discount-rules' ) }
			</h3>
			<TemplateGrid onPick={ onPick } />

			<h3 className="kdr-new__heading">
				{ __( 'Or start from scratch', 'kayce-discount-rules' ) }
			</h3>
			<div className="kdr-new__grid">
				{ boot.types.map( ( type ) => (
					<button
						type="button"
						key={ type.id }
						className="kdr-new__card is-type"
						onClick={ () => onPick( blankRule( type.id ) ) }
					>
						<TypeIcon type={ type.id } size={ 36 } />
						<strong>{ type.label }</strong>
						<span>{ type.description }</span>
					</button>
				) ) }
				{ locked.map( ( type ) => (
					<a
						key={ type.id }
						className="kdr-new__card is-locked"
						href={ boot.upgradeUrl }
						target="_blank"
						rel="noopener noreferrer"
					>
						<TypeIcon type={ type.id } size={ 36 } />
						<strong>
							{ type.label }{ ' ' }
							<Pill tone="amber">
								{ __( 'Pro', 'kayce-discount-rules' ) }
							</Pill>
						</strong>
						<span>{ type.description }</span>
						<span className="kdr-new__lock" aria-hidden="true">
							<Icon icon={ lock } size={ 16 } />
						</span>
					</a>
				) ) }
			</div>

			{ locked.length > 0 && (
				<p className="kdr-new__foot">
					<Button
						variant="link"
						href={ boot.upgradeUrl }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __(
							'See everything Pro adds',
							'kayce-discount-rules'
						) }
					</Button>
				</p>
			) }
		</Modal>
	);
}
