<?php
/**
 * Date schedule condition.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules\Conditions;

use Kayce\DiscountRules\Condition;

defined( 'ABSPATH' ) || exit;

/**
 * Active between two dates. Either end is optional. Times are in the site's
 * timezone.
 *
 * Weekdays and daily time windows belong to Pro. They stay stored when a rule
 * is saved here, but a rule that uses them does not apply without Pro.
 *
 * Config: {
 *   from: "Y-m-d\TH:i" | "", to: "Y-m-d\TH:i" | "",
 *   days: int[] (1 = Monday … 7 = Sunday; empty = every day),
 *   time_from: "H:i" | "", time_to: "H:i" | ""
 * }
 */
class Schedule extends Condition {

	/**
	 * Clock override for tests.
	 *
	 * @var \DateTimeImmutable|null
	 */
	public static $now = null;

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'schedule';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Date schedule', 'kayce-discount-rules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( array $raw ) {
		$datetime = static function ( $value ) {
			$value = is_string( $value ) ? trim( $value ) : '';
			return preg_match( '/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/', $value ) ? $value : '';
		};
		$time     = static function ( $value ) {
			return is_string( $value ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value ) ? $value : '';
		};

		$days = isset( $raw['days'] ) && is_array( $raw['days'] ) ? array_map( 'absint', $raw['days'] ) : array();
		$days = array_values(
			array_unique(
				array_filter(
					$days,
					static function ( $d ) {
						return $d >= 1 && $d <= 7;
					}
				)
			)
		);
		sort( $days );

		return array(
			'from'      => $datetime( isset( $raw['from'] ) ? $raw['from'] : '' ),
			'to'        => $datetime( isset( $raw['to'] ) ? $raw['to'] : '' ),
			'days'      => $days,
			'time_from' => $time( isset( $raw['time_from'] ) ? $raw['time_from'] : '' ),
			'time_to'   => $time( isset( $raw['time_to'] ) ? $raw['time_to'] : '' ),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( array $config, array $context ) {
		if ( $config['days'] || '' !== $config['time_from'] || '' !== $config['time_to'] ) {
			return false;
		}
		return $this->in_date_range( $config, $this->now() );
	}

	/**
	 * The current time in the site's timezone.
	 *
	 * @return \DateTimeImmutable
	 */
	protected function now() {
		return self::$now ? self::$now->setTimezone( wp_timezone() ) : current_datetime();
	}

	/**
	 * Whether a time falls between the condition's dates.
	 *
	 * @param array              $config Saved condition.
	 * @param \DateTimeImmutable $now    Time to test.
	 * @return bool
	 */
	protected function in_date_range( array $config, \DateTimeImmutable $now ) {
		$tz = wp_timezone();
		if ( '' !== $config['from'] && $now < $this->parse( $config['from'], $tz, false ) ) {
			return false;
		}
		if ( '' !== $config['to'] && $now > $this->parse( $config['to'], $tz, true ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Parse a stored date. A date without a time means the start (or end) of that day.
	 *
	 * @param string        $value  Stored value.
	 * @param \DateTimeZone $tz     Site timezone.
	 * @param bool          $is_end Whether this is the end of a range.
	 * @return \DateTimeImmutable
	 */
	private function parse( $value, $tz, $is_end ) {
		if ( false === strpos( $value, 'T' ) ) {
			$value .= $is_end ? 'T23:59:59' : 'T00:00:00';
		}
		return new \DateTimeImmutable( $value, $tz );
	}
}
