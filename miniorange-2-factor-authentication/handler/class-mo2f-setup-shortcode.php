<?php
/**
 * Front-end two-factor setup: [mo2f_2fa_setup] shortcode and WooCommerce My Account tab.
 *
 * @package miniorange-2-factor-authentication/handler
 */

namespace TwoFA\Handler;

use TwoFA\Traits\Instance;
use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Handler\Twofa\Google_Auth_Onpremise;
use TwoFA\Handler\Twofa\MO2f_Utility;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Mo2f_Setup_Shortcode' ) ) {
	/**
	 * Renders the front-end 2FA setup UI.
	 */
	class Mo2f_Setup_Shortcode {

		use Instance;

		const WC_ENDPOINT = 'two-factor-auth';

		const SETUP_DONE_TRANSIENT = 'mo2f_fe_setup_done_';

		/**
		 * Registers hooks.
		 */
		public function __construct() {
			add_shortcode( 'mo2f_2fa_setup', array( $this, 'mo2f_render_setup' ) );
			add_action( 'init', array( $this, 'mo2f_register_wc_endpoint' ) );
			add_filter( 'woocommerce_get_query_vars', array( $this, 'mo2f_wc_query_vars' ) );
			add_filter( 'woocommerce_account_menu_items', array( $this, 'mo2f_wc_menu_items' ) );
			add_filter( 'woocommerce_endpoint_' . self::WC_ENDPOINT . '_title', array( $this, 'mo2f_wc_endpoint_title' ) );
			add_action( 'woocommerce_account_' . self::WC_ENDPOINT . '_endpoint', array( $this, 'mo2f_wc_endpoint_content' ) );
			add_action( 'mo2f_user_2fa_method_configured', array( $this, 'mo2f_mark_setup_done' ), 10, 2 );
			add_action( 'wp_ajax_mo2f_fe_setup_complete', array( $this, 'mo2f_ajax_setup_complete' ) );
		}

		/**
		 * Whether 2FA can be used by this user (required by policy or self-service enabled).
		 *
		 * @param \WP_User $user User.
		 * @return bool
		 */
		private function mo2f_is_available_for( $user ) {
			if ( ! $user || ! $user->ID ) {
				return false;
			}
			$main = new Mo2f_Main_Handler();
			return (int) get_site_option( 'mo2f_allow_user_optin' ) === 1 || $main->mo2f_is_twofa_required_for_user( $user );
		}

		/**
		 * Methods this user can set up from the front end.
		 *
		 * @param \WP_User $user User.
		 * @return array
		 */
		public function mo2f_get_frontend_methods( $user ) {
			$common_helper = new Mo2f_Common_Helper();
			$methods       = $common_helper->fetch_methods( $user );
			$methods       = (array) apply_filters( 'mo2f_basic_plan_settings_filter', $methods, 'fetch_twofa_methods', array( 'user' => $user ) );
			$supported     = array( MoWpnsConstants::GOOGLE_AUTHENTICATOR, MoWpnsConstants::OTP_OVER_EMAIL, MoWpnsConstants::SECURITY_QUESTIONS, MoWpnsConstants::PASSKEY );
			$methods       = array_values( array_intersect( $supported, $methods ) );
			if ( in_array( MoWpnsConstants::PASSKEY, $methods, true ) && ! $common_helper->mo2f_get_object( MoWpnsConstants::PASSKEY )->mo2f_is_available() ) {
				$methods = array_values( array_diff( $methods, array( MoWpnsConstants::PASSKEY ) ) );
			}
			return $methods;
		}

		/**
		 * Whether backup codes are enabled for users.
		 *
		 * @return bool
		 */
		private function mo2f_backup_codes_enabled() {
			return get_site_option( 'mo2f_enable_backup_methods' ) && in_array( 'mo2f_back_up_codes', (array) get_site_option( 'mo2f_enabled_backup_methods' ), true );
		}

		/**
		 * Remembers that the logged-in user just verified a 2FA method.
		 *
		 * @param int    $user_id User id.
		 * @param string $method  Method.
		 * @return void
		 */
		public function mo2f_mark_setup_done( $user_id, $method ) {
			if ( (int) $user_id > 0 && get_current_user_id() === (int) $user_id ) {
				set_transient( self::SETUP_DONE_TRANSIENT . (int) $user_id, $method, 10 * MINUTE_IN_SECONDS );
			}
		}

		/**
		 * AJAX: finishes front-end setup and issues backup codes.
		 *
		 * @return void
		 */
		public function mo2f_ajax_setup_complete() {
			if ( ! check_ajax_referer( 'mo2f-fe-setup-nonce', 'nonce', false ) || ! is_user_logged_in() ) {
				wp_send_json_error( __( 'Unauthorized.', 'miniorange-2-factor-authentication' ) );
			}
			global $mo2fdb_queries;
			$user_id = get_current_user_id();
			$method  = get_transient( self::SETUP_DONE_TRANSIENT . $user_id );
			if ( empty( $method ) || ! $mo2fdb_queries->mo2f_user_has_completed_2fa_setup( $user_id ) ) {
				wp_send_json_error( __( 'Please complete the two-factor setup first.', 'miniorange-2-factor-authentication' ) );
			}
			delete_transient( self::SETUP_DONE_TRANSIENT . $user_id );
			$codes   = array();
			$emailed = false;
			if ( $this->mo2f_backup_codes_enabled() ) {
				$backup_code_handler = new Mo2f_Backup_Codes();
				$codes               = $backup_code_handler->mo2f_generate_local_backup_codes( $user_id );
				$codes               = apply_filters( 'mo2f_basic_plan_settings_filter', $codes, 'generate_backup_codes', array( 'user_id' => $user_id ) );
				$codes               = is_array( $codes ) ? array_values( $codes ) : array();
				if ( ! empty( $codes ) ) {
					$email = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_email', $user_id );
					$email = empty( $email ) ? wp_get_current_user()->user_email : $email;
					if ( is_email( $email ) ) {
						$emailed = (bool) MO2f_Utility::mo2f_email_backup_codes( $codes, $email );
					}
					update_user_meta( $user_id, 'mo_backup_code_generated', 1 );
					update_user_meta( $user_id, 'mo_backup_code_screen_shown', 1 );
				}
			}
			wp_send_json_success(
				array(
					'codes'   => $codes,
					'emailed' => $emailed,
					'method'  => MoWpnsConstants::mo2f_convert_method_name( $method, 'cap_to_small' ),
				)
			);
		}

		/**
		 * Registers the WooCommerce My Account endpoint.
		 *
		 * @return void
		 */
		public function mo2f_register_wc_endpoint() {
			if ( ! class_exists( 'WooCommerce' ) ) {
				return;
			}
			add_rewrite_endpoint( self::WC_ENDPOINT, EP_ROOT | EP_PAGES );
			if ( get_option( 'mo2f_wc_endpoint_flushed' ) !== self::WC_ENDPOINT ) {
				flush_rewrite_rules( false );
				update_option( 'mo2f_wc_endpoint_flushed', self::WC_ENDPOINT );
			}
		}

		/**
		 * Adds the endpoint to WooCommerce query vars.
		 *
		 * @param array $vars Query vars.
		 * @return array
		 */
		public function mo2f_wc_query_vars( $vars ) {
			$vars[ self::WC_ENDPOINT ] = self::WC_ENDPOINT;
			return $vars;
		}

		/**
		 * Adds the tab to the My Account menu, before Log out.
		 *
		 * @param array $items Menu items.
		 * @return array
		 */
		public function mo2f_wc_menu_items( $items ) {
			if ( ! $this->mo2f_is_available_for( wp_get_current_user() ) ) {
				return $items;
			}
			$logout = isset( $items['customer-logout'] ) ? $items['customer-logout'] : null;
			unset( $items['customer-logout'] );
			$items[ self::WC_ENDPOINT ] = __( 'Two-factor authentication', 'miniorange-2-factor-authentication' );
			if ( $logout ) {
				$items['customer-logout'] = $logout;
			}
			return $items;
		}

		/**
		 * Endpoint page title.
		 *
		 * @return string
		 */
		public function mo2f_wc_endpoint_title() {
			return __( 'Two-factor authentication', 'miniorange-2-factor-authentication' );
		}

		/**
		 * Endpoint page content.
		 *
		 * @return void
		 */
		public function mo2f_wc_endpoint_content() {
			echo $this->mo2f_render_setup( array( 'show_title' => 'no' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the renderer.
		}

		/**
		 * Renders the shortcode.
		 *
		 * @param array|string $atts Shortcode attributes.
		 * @return string
		 */
		public function mo2f_render_setup( $atts = array() ) {
			global $mo2fdb_queries;
			$atts = shortcode_atts(
				array(
					'redirect_after' => '',
					'show_title'     => 'yes',
				),
				is_array( $atts ) ? $atts : array(),
				'mo2f_2fa_setup'
			);
			$user = wp_get_current_user();
			if ( ! $user->ID ) {
				return '<p>' . esc_html__( 'Please log in to manage two-factor authentication.', 'miniorange-2-factor-authentication' ) . '</p>';
			}
			wp_enqueue_style( 'mo2f_setup_shortcode_css', plugins_url( 'includes/css/mo2f-setup-shortcode.css', __DIR__ ), array(), MO2F_VERSION );
			$current_url = ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' );
			$current_url = remove_query_arg( 'mo2f_optout', $current_url );
			$main        = new Mo2f_Main_Handler();
			$html        = '<div class="mo2f-fe-setup" id="mo2f_fe_setup">';
			if ( ! in_array( strtolower( trim( (string) $atts['show_title'] ) ), array( '', '0', 'no', 'false', 'off' ), true ) ) {
				$html .= '<h3 class="mo2f-fe-title">' . esc_html__( 'Two-factor authentication', 'miniorange-2-factor-authentication' ) . '</h3>';
			}
			$optout = isset( $_GET['mo2f_optout'] ) ? sanitize_key( wp_unslash( $_GET['mo2f_optout'] ) ) : ''; //phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag.
			if ( 'done' === $optout ) {
				$html .= '<p class="mo2f-fe-notice mo2f-fe-notice-success">' . esc_html__( 'Two-factor authentication has been turned off for your account.', 'miniorange-2-factor-authentication' ) . '</p>';
			}

			$method    = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $user->ID );
			$is_active = ! empty( $method ) && $mo2fdb_queries->mo2f_user_has_completed_2fa_setup( $user->ID );
			$available = $this->mo2f_is_available_for( $user );
			$methods   = $available ? $this->mo2f_get_frontend_methods( $user ) : array();

			if ( $is_active ) {
				$html .= '<div id="mo2f_fe_status" class="mo2f-fe-status"><p class="mo2f-fe-status-text">' . esc_html(
					sprintf(
						/* translators: %s: 2FA method name. */
						__( 'Two-factor authentication is active on your account (%s).', 'miniorange-2-factor-authentication' ),
						MoWpnsConstants::mo2f_convert_method_name( $method, 'cap_to_small' )
					)
				) . '</p>';
				if ( ! empty( $methods ) ) {
					$html .= '<p class="mo2f-fe-actions"><button type="button" class="button mo2f-fe-btn" id="mo2f_fe_change">' . esc_html__( 'Change method', 'miniorange-2-factor-authentication' ) . '</button></p>';
				}
				$html .= $main->mo2f_get_optout_form_html( $current_url );
				$html .= '</div>';
				if ( empty( $methods ) ) {
					return $html . '</div>';
				}
			} elseif ( ! $available ) {
				return $html . '<p>' . esc_html__( 'Two-factor authentication is not available for your account.', 'miniorange-2-factor-authentication' ) . '</p></div>';
			} elseif ( empty( $methods ) ) {
				return $html . '<p>' . esc_html__( 'No two-factor authentication method is currently available. Please contact the site administrator.', 'miniorange-2-factor-authentication' ) . '</p></div>';
			}

			$session_id = 'mo2ffe' . wp_generate_password( 32, false, false );
			$html      .= '<div id="mo2f_fe_setup_area" class="mo2f-fe-setup-area"' . ( $is_active ? ' hidden' : '' ) . '>';
			if ( $is_active ) {
				$html .= '<p>' . esc_html__( 'Your current method keeps working until the new one is verified.', 'miniorange-2-factor-authentication' ) . '</p>';
			}
			if ( count( $methods ) > 1 ) {
				$html .= '<fieldset class="mo2f-fe-methods"><legend>' . esc_html__( 'Choose a two-factor method:', 'miniorange-2-factor-authentication' ) . '</legend>';
				foreach ( $methods as $fe_method ) {
					$html .= '<label class="mo2f-fe-method"><input type="radio" name="mo2f_fe_method" value="' . esc_attr( $fe_method ) . '" /> <span>' . esc_html( MoWpnsConstants::mo2f_convert_method_name( $fe_method, 'cap_to_small' ) ) . '</span></label>';
				}
				$html .= '</fieldset>';
			} else {
				$html .= '<input type="radio" name="mo2f_fe_method" value="' . esc_attr( $methods[0] ) . '" checked hidden />';
			}
			foreach ( $methods as $fe_method ) {
				$html .= '<div class="mo2f-fe-panel" data-method="' . esc_attr( $fe_method ) . '" hidden>' . $this->mo2f_get_method_panel( $fe_method, $user ) . '</div>';
			}
			if ( $is_active ) {
				$html .= '<p class="mo2f-fe-actions"><button type="button" class="button mo2f-fe-btn" id="mo2f_fe_cancel">' . esc_html__( 'Cancel', 'miniorange-2-factor-authentication' ) . '</button></p>';
			}
			$html .= '</div>';
			$html .= '<p id="mo2f_fe_msg" class="mo2f-fe-msg" role="status" aria-live="polite"></p>';
			$html .= $this->mo2f_get_done_html();
			$html .= '</div>';

			$this->mo2f_enqueue_assets( $methods, $session_id, $this->mo2f_get_redirect_after( $atts['redirect_after'] ) );
			return $html;
		}

		/**
		 * Resolves where to send the user after a successful setup.
		 *
		 * @param string $redirect_after Shortcode attribute.
		 * @return string
		 */
		private function mo2f_get_redirect_after( $redirect_after ) {
			$redirect_after = trim( (string) $redirect_after );
			if ( '' !== $redirect_after ) {
				$redirect_after = wp_validate_redirect( esc_url_raw( $redirect_after ), '' );
				if ( '' !== $redirect_after ) {
					return $redirect_after;
				}
			}
			return Mo2f_Common_Helper::mo2f_get_after_setup_redirect_url();
		}

		/**
		 * Markup for one method's setup panel.
		 *
		 * @param string   $method Method.
		 * @param \WP_User $user   User.
		 * @return string
		 */
		private function mo2f_get_method_panel( $method, $user ) {
			global $mo2fdb_queries;
			$html = '';
			switch ( $method ) {
				case MoWpnsConstants::GOOGLE_AUTHENTICATOR:
					$gauth  = new Google_Auth_Onpremise();
					$secret = $gauth->mo2f_create_secret();
					$issuer = preg_replace( '#^https?://#i', '', get_option( 'mo2f_google_appname', DEFAULT_GOOGLE_APPNAME ) );
					$email  = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_email', $user->ID );
					$email  = empty( $email ) ? $user->user_email : $email;
					$uri    = $gauth->mo2f_geturl( $secret, $issuer, $email );
					$html  .= '<p>' . esc_html__( 'Use an authenticator app such as Google Authenticator, Microsoft Authenticator or Authy.', 'miniorange-2-factor-authentication' ) . '</p>';
					$html  .= '<ol class="mo2f-fe-steps">';
					$html  .= '<li>' . esc_html__( 'Scan this QR code with your authenticator app:', 'miniorange-2-factor-authentication' ) . '<div id="mo2f_fe_qr" class="mo2f-fe-qr" data-qrcode="' . esc_attr( $uri ) . '"></div></li>';
					$html  .= '<li>' . esc_html__( 'Or enter this key manually:', 'miniorange-2-factor-authentication' ) . ' <code id="mo2f_fe_secret" class="mo2f-fe-secret" data-secret="' . esc_attr( $secret ) . '">' . esc_html( trim( chunk_split( $secret, 4, ' ' ) ) ) . '</code></li>';
					$html  .= '<li><label for="mo2f_fe_code">' . esc_html__( 'Enter the 6-digit code from the app:', 'miniorange-2-factor-authentication' ) . '</label><span class="mo2f-fe-row">';
					$html  .= '<input type="text" id="mo2f_fe_code" class="mo2f-fe-input mo2f-fe-code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" /> ';
					$html  .= '<button type="button" class="button mo2f-fe-btn mo2f-fe-btn-primary" id="mo2f_fe_verify">' . esc_html__( 'Verify and turn on', 'miniorange-2-factor-authentication' ) . '</button></span></li>';
					$html  .= '</ol>';
					break;
				case MoWpnsConstants::OTP_OVER_EMAIL:
					$can_change = (bool) MoWpnsUtility::get_mo2f_db_option( 'mo2f_enable_email_change', 'site_option' );
					$html      .= '<p>' . esc_html__( 'We will email a one-time code to this address each time you log in.', 'miniorange-2-factor-authentication' ) . '</p>';
					$html      .= '<p><label for="mo2f_fe_email">' . esc_html__( 'Email address', 'miniorange-2-factor-authentication' ) . '</label><span class="mo2f-fe-row">';
					$html      .= '<input type="email" id="mo2f_fe_email" value="' . esc_attr( $user->user_email ) . '"' . ( $can_change ? '' : ' readonly' ) . ' class="mo2f-fe-input mo2f-fe-email" /> ';
					$html      .= '<button type="button" class="button mo2f-fe-btn" id="mo2f_fe_email_send">' . esc_html__( 'Send code', 'miniorange-2-factor-authentication' ) . '</button></span></p>';
					$html      .= '<p id="mo2f_fe_email_verify_row" hidden><label for="mo2f_fe_email_code">' . esc_html__( 'Enter the code from the email:', 'miniorange-2-factor-authentication' ) . '</label><span class="mo2f-fe-row">';
					$html      .= '<input type="text" id="mo2f_fe_email_code" class="mo2f-fe-input mo2f-fe-code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" /> ';
					$html      .= '<button type="button" class="button mo2f-fe-btn mo2f-fe-btn-primary" id="mo2f_fe_email_verify">' . esc_html__( 'Verify and turn on', 'miniorange-2-factor-authentication' ) . '</button></span></p>';
					break;
				case MoWpnsConstants::SECURITY_QUESTIONS:
					$common_helper = new Mo2f_Common_Helper();
					$html         .= '<div class="mo2f-fe-kba">' . preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $common_helper->mo2f_configure_kba_questions() ) . '</div>';
					$html         .= '<p class="mo2f-fe-actions"><button type="button" class="button mo2f-fe-btn mo2f-fe-btn-primary" id="mo2f_fe_kba_save">' . esc_html__( 'Save and turn on', 'miniorange-2-factor-authentication' ) . '</button></p>';
					break;
				case MoWpnsConstants::PASSKEY:
					$html .= '<p>' . esc_html__( 'Sign in with your fingerprint, face, screen lock or a security key.', 'miniorange-2-factor-authentication' ) . '</p>';
					$html .= '<p id="mo2f_fe_passkey_unsupported" class="mo2f-fe-notice" hidden>' . esc_html__( 'This browser does not support passkeys. Please use a modern browser or choose another method.', 'miniorange-2-factor-authentication' ) . '</p>';
					$html .= '<p class="mo2f-fe-actions"><button type="button" class="button mo2f-fe-btn mo2f-fe-btn-primary" id="mo2f_fe_passkey_add">' . esc_html__( 'Add a passkey', 'miniorange-2-factor-authentication' ) . '</button></p>';
					break;
			}
			return $html;
		}

		/**
		 * Markup for the success / backup codes screen.
		 *
		 * @return string
		 */
		private function mo2f_get_done_html() {
			$html  = '<div id="mo2f_fe_done" class="mo2f-fe-done" hidden>';
			$html .= '<p class="mo2f-fe-done-text mo2f-fe-notice mo2f-fe-notice-success"></p>';
			$html .= '<div id="mo2f_fe_codes_wrap" class="mo2f-fe-codes-wrap" hidden>';
			$html .= '<p>' . esc_html__( 'Here are your backup codes. Keep them in a safe place: each code can be used once to log in if you lose access to your 2FA method. They will not be shown again.', 'miniorange-2-factor-authentication' ) . '</p>';
			$html .= '<ol id="mo2f_fe_codes" class="mo2f-fe-codes"></ol>';
			$html .= '<p id="mo2f_fe_codes_emailed" class="mo2f-fe-codes-emailed" hidden>' . esc_html__( 'A copy of these codes has also been sent to your email address.', 'miniorange-2-factor-authentication' ) . '</p>';
			$html .= '<p class="mo2f-fe-actions mo2f-fe-code-actions">';
			$html .= '<button type="button" class="button mo2f-fe-btn" id="mo2f_fe_codes_copy">' . esc_html__( 'Copy codes', 'miniorange-2-factor-authentication' ) . '</button> ';
			$html .= '<button type="button" class="button mo2f-fe-btn" id="mo2f_fe_codes_download">' . esc_html__( 'Download', 'miniorange-2-factor-authentication' ) . '</button> ';
			$html .= '<button type="button" class="button mo2f-fe-btn" id="mo2f_fe_codes_print">' . esc_html__( 'Print', 'miniorange-2-factor-authentication' ) . '</button>';
			$html .= '</p></div>';
			$html .= '<p class="mo2f-fe-actions"><button type="button" class="button mo2f-fe-btn mo2f-fe-btn-primary" id="mo2f_fe_continue">' . esc_html__( 'Continue', 'miniorange-2-factor-authentication' ) . '</button></p>';
			$html .= '</div>';
			return $html;
		}

		/**
		 * Enqueues the front-end setup scripts.
		 *
		 * @param array  $methods    Methods shown.
		 * @param string $session_id Setup session id.
		 * @param string $redirect   Redirect URL after setup, empty to reload.
		 * @return void
		 */
		private function mo2f_enqueue_assets( $methods, $session_id, $redirect ) {
			$deps = array( 'jquery' );
			if ( in_array( MoWpnsConstants::GOOGLE_AUTHENTICATOR, $methods, true ) ) {
				wp_enqueue_script( 'mo2f_qr_code_minjs', plugins_url( 'includes/jquery-qrcode/jquery-qrcode.min.js', __DIR__ ), array( 'jquery' ), MO2F_VERSION, true );
				$deps[] = 'mo2f_qr_code_minjs';
			}
			if ( in_array( MoWpnsConstants::PASSKEY, $methods, true ) ) {
				wp_enqueue_script( 'mo2f_passkey_js', plugins_url( 'includes/js/mo2f-passkey.js', __DIR__ ), array( 'jquery' ), MO2F_VERSION, true );
				$deps[] = 'mo2f_passkey_js';
				wp_add_inline_script(
					'mo2f_passkey_js',
					'var mo2fPasskeyConfig = ' . wp_json_encode(
						array(
							'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
							'nonce'      => wp_create_nonce( 'mo-two-factor-ajax-nonce' ),
							'sessionId'  => $session_id,
							'redirectTo' => '',
							'flow'       => 'frontend',
						)
					) . ';',
					'before'
				);
			}
			$kba_count = (int) get_site_option( 'mo2f_default_kbaquestions_users', 2 ) + (int) get_site_option( 'mo2f_custom_kbaquestions_users', 1 );
			wp_enqueue_script( 'mo2f_setup_shortcode_js', plugins_url( 'includes/js/mo2f-setup-shortcode.js', __DIR__ ), $deps, MO2F_VERSION, true );
			wp_localize_script(
				'mo2f_setup_shortcode_js',
				'mo2fFeSetup',
				array(
					'ajaxurl'   => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'mo-two-factor-ajax-nonce' ),
					'feNonce'   => wp_create_nonce( 'mo2f-fe-setup-nonce' ),
					'sessionId' => $session_id,
					'redirect'  => $redirect,
					'kbaCount'  => $kba_count,
					'methods'   => array(
						'ga'      => MoWpnsConstants::GOOGLE_AUTHENTICATOR,
						'email'   => MoWpnsConstants::OTP_OVER_EMAIL,
						'kba'     => MoWpnsConstants::SECURITY_QUESTIONS,
						'passkey' => MoWpnsConstants::PASSKEY,
					),
					'i18n'      => array(
						'busy'      => __( 'Please wait...', 'miniorange-2-factor-authentication' ),
						'sending'   => __( 'Sending...', 'miniorange-2-factor-authentication' ),
						'error'     => __( 'Something went wrong. Please try again.', 'miniorange-2-factor-authentication' ),
						'locked'    => __( 'Too many failed attempts. Please try again later.', 'miniorange-2-factor-authentication' ),
						'choose'    => __( 'Please choose a method first.', 'miniorange-2-factor-authentication' ),
						/* translators: %s: 2FA method name. */
						'done'      => __( 'Two-factor authentication is now active on your account (%s).', 'miniorange-2-factor-authentication' ),
						'copied'    => __( 'Copied', 'miniorange-2-factor-authentication' ),
						'copy'      => __( 'Copy codes', 'miniorange-2-factor-authentication' ),
						'codesHead' => get_bloginfo( 'name' ) . ' - ' . __( 'Backup codes', 'miniorange-2-factor-authentication' ),
						'codesNote' => __( 'Each code can only be used once.', 'miniorange-2-factor-authentication' ),
						/* translators: %d: question number. */
						'question'  => __( 'Security question %d', 'miniorange-2-factor-authentication' ),
						/* translators: %d: question number. */
						'answer'    => __( 'Answer to security question %d', 'miniorange-2-factor-authentication' ),
					),
				)
			);
		}
	}
}
