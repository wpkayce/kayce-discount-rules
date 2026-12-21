<?php
/**
 * Welcome notice after activation.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * After activation on a store with no rules yet, one notice on the Plugins
 * screen points to the rule templates. It shows once and never again, and
 * opening the Discount Rules screen clears it too. No redirect.
 */
class Welcome {

	const OPTION = 'kayce_dr_welcome';

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	/**
	 * Print the notice on the Plugins screen, once.
	 */
	public function notice() {
		if ( ! get_option( self::OPTION ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( false !== strpos( (string) $screen->id, Admin::SLUG ) ) {
			delete_option( self::OPTION );
			return;
		}
		if ( 'plugins' !== $screen->id || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		delete_option( self::OPTION );
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Kayce Discount Rules is ready.', 'kayce-discount-rules' ); ?></strong>
				<?php esc_html_e( 'Pick a template, such as a store-wide sale or Buy more, save more, and your first discount is live in a minute.', 'kayce-discount-rules' ); ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Admin::SLUG ) ); ?>"><?php esc_html_e( 'Create a discount', 'kayce-discount-rules' ); ?></a>
			</p>
		</div>
		<?php
	}
}
