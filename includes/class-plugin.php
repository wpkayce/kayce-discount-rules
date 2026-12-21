<?php
/**
 * Plugin bootstrap.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the components together. One instance per request.
 */
final class Plugin {

	/**
	 * Singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Rule engine.
	 *
	 * @var Engine|null
	 */
	private $engine = null;

	/**
	 * Cart discounts for the current calculation.
	 *
	 * @var Cart_Fees|null
	 */
	private $cart_fees = null;

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Get the instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	public function boot() {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		add_action( 'init', array( $this, 'register_types' ), 5 );

		$this->cart_fees = new Cart_Fees();
		$this->cart_fees->register();

		( new Cart( $this->engine() ) )->register();
		( new Display( $this->engine() ) )->register();
		( new Rest() )->register();
		( new Blocks() )->register();
		( new Stats() )->register();

		if ( is_admin() ) {
			( new Admin() )->register();
			( new Review_Prompt() )->register();
			( new Welcome() )->register();
		}

		add_filter( 'plugin_action_links_' . plugin_basename( KAYCE_DR_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );

		/**
		 * Fires once the free plugin is loaded. Add-ons hook in here.
		 *
		 * @param Plugin $plugin This instance.
		 */
		do_action( 'kayce_dr_loaded', $this );
	}

	/**
	 * The engine.
	 *
	 * @return Engine
	 */
	public function engine() {
		if ( null === $this->engine ) {
			$this->engine = new Engine( new Rules_Repository() );
		}
		return $this->engine;
	}

	/**
	 * Register the built-in rule types. Add-ons use the `kayce_dr_register`
	 * action to add their own types and conditions.
	 */
	public function register_types() {
		Rule_Types::register( new Rule_Types\Product_Adjustment() );
		Rule_Types::register( new Rule_Types\Bulk_Pricing() );
		Rule_Types::register( new Rule_Types\Cart_Discount( $this->cart_fees ) );

		Conditions::register( new Conditions\Schedule() );

		/**
		 * Register additional rule types and conditions.
		 *
		 * Example: Rule_Types::register( new My_Type() ); Conditions::register( new My_Condition() );
		 */
		do_action( 'kayce_dr_register' );
	}

	/**
	 * Documentation and support links under the plugin's description.
	 *
	 * @param string[] $links Existing links.
	 * @param string   $file  Plugin file.
	 * @return string[]
	 */
	public function row_meta( $links, $file ) {
		if ( plugin_basename( KAYCE_DR_FILE ) !== $file ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( KAYCE_DR_DOCS_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Documentation', 'kayce-discount-rules' ) . '</a>';
		$links[] = '<a href="' . esc_url( KAYCE_DR_SUPPORT_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'kayce-discount-rules' ) . '</a>';
		return $links;
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$extra = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=kayce-discount-rules' ) ) . '">' . esc_html__( 'Rules', 'kayce-discount-rules' ) . '</a>',
		);
		if ( ! kayce_dr_is_pro() ) {
			$extra[] = '<a href="' . esc_url( kayce_dr_upgrade_url( 'plugins-list' ) ) . '" target="_blank" rel="noopener noreferrer" style="font-weight:600">' . esc_html__( 'Get Pro', 'kayce-discount-rules' ) . '</a>';
		}
		return array_merge( $extra, $links );
	}
}
