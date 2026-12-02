<?php
/**
 * Grace period reminder notice shown in wp-admin and WooCommerce My Account
 * when the "dashboard notice" reminder style is selected.
 *
 * @package miniorange-2-factor-authentication/handler
 */

namespace TwoFA\Handler;

use TwoFA\Traits\Instance;
use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Helper\MoWpnsConstants;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Mo2f_Grace_Period_Notice' ) ) {

	/**
	 * Class Mo2f_Grace_Period_Notice
	 */
	class Mo2f_Grace_Period_Notice {

		use Instance;

		/**
		 * Mo2f_Grace_Period_Notice class constructor.
		 */
		private function __construct() {
			add_action( 'init', array( $this, 'mo2f_handle_grace_notice_action' ) );
			add_action( 'admin_notices', array( $this, 'mo2f_render_admin_grace_notice' ) );
			add_action( 'woocommerce_account_content', array( $this, 'mo2f_render_wc_grace_notice' ), 5 );
		}

		/**
		 * Hides the notice until the user's next login.
		 *
		 * @return void
		 */
		public function mo2f_handle_grace_notice_action() {
			if ( ! isset( $_GET['mo2f_grace_notice'] ) || 'remind_later' !== sanitize_text_field( wp_unslash( $_GET['mo2f_grace_notice'] ) ) || ! is_user_logged_in() ) {
				return;
			}
			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'mo2f_grace_notice_nonce' ) ) {
				return;
			}
			update_user_meta( get_current_user_id(), 'mo2f_grace_notice_hidden_session', $this->mo2f_session_hash() );
			wp_safe_redirect( remove_query_arg( array( 'mo2f_grace_notice', '_wpnonce' ) ) );
			exit;
		}

		/**
		 * Renders the notice in wp-admin.
		 *
		 * @return void
		 */
		public function mo2f_render_admin_grace_notice() {
			$this->mo2f_render_grace_notice( 'notice notice-warning' );
		}

		/**
		 * Renders the notice on the WooCommerce My Account page.
		 *
		 * @return void
		 */
		public function mo2f_render_wc_grace_notice() {
			$this->mo2f_render_grace_notice( 'woocommerce-info' );
		}

		/**
		 * Renders the notice if the current user is in an active grace period.
		 *
		 * @param string $css_class Notice wrapper class.
		 * @return void
		 */
		private function mo2f_render_grace_notice( $css_class ) {
			$user          = wp_get_current_user();
			$common_helper = new Mo2f_Common_Helper();
			$end_time      = $this->mo2f_get_notice_end_time( $user, $common_helper );
			if ( ! $end_time ) {
				return;
			}
			$deadline   = $common_helper->mo2f_format_grace_deadline( $end_time );
			$remind_url = add_query_arg(
				array(
					'mo2f_grace_notice' => 'remind_later',
					'_wpnonce'          => wp_create_nonce( 'mo2f_grace_notice_nonce' ),
				)
			);
			?>
			<div class="<?php echo esc_attr( $css_class ); ?> mo2f-grace-period-notice">
				<p>
					<?php
					/* translators: %s: deadline date and time. */
					echo esc_html( sprintf( __( 'Your account requires two-factor authentication. Set it up by %s.', 'miniorange-2-factor-authentication' ), $deadline ) );
					?>
				</p>
				<p>
					<a href="<?php echo esc_url( Mo2f_Common_Helper::mo2f_get_user_setup_url( $user ) ); ?>" class="button button-primary"><?php esc_html_e( 'Set up now', 'miniorange-2-factor-authentication' ); ?></a>
					<a href="<?php echo esc_url( $remind_url ); ?>" class="button"><?php esc_html_e( 'Remind me on next login', 'miniorange-2-factor-authentication' ); ?></a>
				</p>
			</div>
			<?php
		}

		/**
		 * Returns the grace period end time when the notice applies to the user right now, or 0.
		 *
		 * @param \WP_User           $user          User.
		 * @param Mo2f_Common_Helper $common_helper Common helper.
		 * @return int
		 */
		private function mo2f_get_notice_end_time( $user, $common_helper ) {
			if ( ! $user || ! $user->ID || ! get_site_option( 'mo2f_grace_period' ) || get_site_option( 'mo2f_disable_inline_registration' ) ) {
				return 0;
			}
			if ( MoWpnsConstants::GRACE_REMINDER_DASHBOARD_NOTICE !== $common_helper->mo2f_get_grace_reminder_style() ) {
				return 0;
			}
			$session_hash = $this->mo2f_session_hash();
			if ( $session_hash && get_user_meta( $user->ID, 'mo2f_grace_notice_hidden_session', true ) === $session_hash ) {
				return 0;
			}
			$main_handler = new Mo2f_Main_Handler();
			if ( ! $main_handler->mo2f_check_if_twofa_is_enabled( $user ) || $common_helper->mo2f_is_2fa_set( $user->ID ) ) {
				return 0;
			}
			$end_time = (int) $common_helper->mo2f_get_grace_period_end_time( $user );
			return $end_time && ! $common_helper->mo2f_is_grace_period_expired( $user ) ? $end_time : 0;
		}

		/**
		 * Hash of the current login session token.
		 *
		 * @return string
		 */
		private function mo2f_session_hash() {
			$token = wp_get_session_token();
			return $token ? hash( 'sha256', $token ) : '';
		}
	}
}
