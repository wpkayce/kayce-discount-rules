<?php
/**
 * Review prompt.
 *
 * @package KayceDiscountRules
 */

namespace Kayce\DiscountRules;

defined( 'ABSPATH' ) || exit;

/**
 * One notice, on this plugin's own screen, once rules have discounted enough
 * orders to judge the plugin by. Dismissing it removes it for good.
 */
class Review_Prompt {

	const OPTION     = 'kayce_dr_review_dismissed';
	const ACTION     = 'kayce_dr_dismiss_review';
	const MIN_ORDERS = 10;
	const REVIEW_URL = 'https://wordpress.org/support/plugin/kayce-discount-rules/reviews/#new-post';

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'dismiss' ) );
	}

	/**
	 * Whether the notice should show on this screen.
	 *
	 * @return bool
	 */
	private function should_show() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, Admin::SLUG ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}
		if ( get_option( self::OPTION ) ) {
			return false;
		}
		$stats = Stats::get();
		return $stats['orders'] >= self::MIN_ORDERS;
	}

	/**
	 * Print the notice.
	 */
	public function notice() {
		if ( ! $this->should_show() ) {
			return;
		}
		$stats   = Stats::get();
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION );
		?>
		<div class="notice notice-info">
			<p>
				<?php
				printf(
					/* translators: %d: number of orders */
					esc_html__( 'Your discount rules were used in %d orders over the last 30 days. If the plugin has been useful, a short review on WordPress.org helps other store owners find it.', 'kayce-discount-rules' ),
					absint( $stats['orders'] )
				);
				?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'kayce-discount-rules' ); ?></a>
				<a class="button" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'kayce-discount-rules' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Remember the dismissal and return to the rules screen.
	 */
	public function dismiss() {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'kayce-discount-rules' ), 403 );
		}
		update_option( self::OPTION, 1, false );
		wp_safe_redirect( admin_url( 'admin.php?page=' . Admin::SLUG ) );
		exit;
	}
}
