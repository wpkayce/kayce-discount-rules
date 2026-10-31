import { TextControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import { boot } from '../data';

const blank = { type: 'schedule', from: '', to: '', days: [], time_from: '', time_to: '' };

/**
 * Start and end dates, stored as one `schedule` condition. Clearing both
 * removes the condition.
 *
 * @param {Object}   props
 * @param {Object[]} props.conditions Rule conditions.
 * @param {Function} props.onChange   Receives the new conditions.
 */
export default function SchedulePanel( { conditions = [], onChange } ) {
	const current = conditions.find( ( c ) => c.type === 'schedule' ) || blank;

	const set = ( patch ) => {
		const next = { ...current, ...patch };
		const others = conditions.filter( ( c ) => c.type !== 'schedule' );
		const empty =
			! next.from &&
			! next.to &&
			! ( next.days || [] ).length &&
			! next.time_from &&
			! next.time_to;
		onChange( empty ? others : [ ...others, next ] );
	};

	return (
		<div className="kdr-schedule">
			<div className="kdr-schedule__dates">
				<TextControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					type="datetime-local"
					label={ __( 'Starts', 'kayce-discount-rules' ) }
					value={ current.from }
					onChange={ ( from ) => set( { from } ) }
				/>
				<TextControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					type="datetime-local"
					label={ __( 'Ends', 'kayce-discount-rules' ) }
					value={ current.to }
					onChange={ ( to ) => set( { to } ) }
				/>
			</div>
			<p className="kdr-muted">
				{ sprintf(
					/* translators: %s: timezone name, e.g. Asia/Kathmandu */
					__(
						'Leave both empty to run the rule all the time. Times use the store’s timezone (%s).',
						'kayce-discount-rules'
					),
					boot.timezone
				) }
			</p>
		</div>
	);
}
