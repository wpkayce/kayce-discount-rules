import { Button, Icon } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { check, starFilled } from '@wordpress/icons';

import { boot } from '../data';

export default function ProCard() {
	const features = [
		...boot.proTypes.map( ( t ) => t.label ),
		__(
			'Cart subtotal, user role and first-order conditions',
			'kayce-discount-rules'
		),
		__(
			'Sales on chosen weekdays and times of day',
			'kayce-discount-rules'
		),
		__(
			'Stack discounts or apply them by priority',
			'kayce-discount-rules'
		),
	];

	return (
		<aside className="kdr-pro">
			<div className="kdr-pro__intro">
				<span className="kdr-pro__badge">
					<Icon icon={ starFilled } size={ 16 } />
					{ __( 'Pro', 'kayce-discount-rules' ) }
				</span>
				<h2>{ __( 'Sell more with Pro', 'kayce-discount-rules' ) }</h2>
				<p>
					{ __(
						'Your free rules keep working. Pro adds the promotions shoppers look for.',
						'kayce-discount-rules'
					) }
				</p>
				<Button
					variant="primary"
					href={ boot.upgradeUrl }
					target="_blank"
					rel="noopener noreferrer"
				>
					{ __( 'Upgrade to Pro', 'kayce-discount-rules' ) }
				</Button>
			</div>
			<ul className="kdr-pro__list">
				{ features.map( ( feature ) => (
					<li key={ feature }>
						<Icon icon={ check } size={ 20 } />
						{ feature }
					</li>
				) ) }
			</ul>
		</aside>
	);
}
