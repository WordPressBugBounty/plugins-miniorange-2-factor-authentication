<?php
/**
 * Front-end two-factor setup: [mo2f_2fa_setup] shortcode and WooCommerce My Account tab.
 *
 * @package miniorange-2-factor-authentication/handler
 */

namespace TwoFA\Handler;

use TwoFA\Traits\Instance;
use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Handler\Twofa\Google_Auth_Onpremise;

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
			echo $this->mo2f_render_setup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the renderer.
		}

		/**
		 * Renders the shortcode.
		 *
		 * @return string
		 */
		public function mo2f_render_setup() {
			global $mo2fdb_queries;
			$user = wp_get_current_user();
			if ( ! $user->ID ) {
				return '<p>' . esc_html__( 'Please log in to manage two-factor authentication.', 'miniorange-2-factor-authentication' ) . '</p>';
			}
			$current_url = ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' );
			$current_url = remove_query_arg( 'mo2f_optout', $current_url );
			$main        = new Mo2f_Main_Handler();
			$html        = '<div class="mo2f-fe-setup" style="max-width:560px;">';
			$optout      = isset( $_GET['mo2f_optout'] ) ? sanitize_key( wp_unslash( $_GET['mo2f_optout'] ) ) : ''; //phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag.
			if ( 'done' === $optout ) {
				$html .= '<p class="mo2f-fe-notice">' . esc_html__( 'Two-factor authentication has been turned off for your account.', 'miniorange-2-factor-authentication' ) . '</p>';
			}

			$method = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $user->ID );
			if ( ! empty( $method ) && $mo2fdb_queries->mo2f_user_has_completed_2fa_setup( $user->ID ) ) {
				$html .= '<p>&#x1F512; ' . esc_html(
					sprintf(
						/* translators: %s: 2FA method name. */
						__( 'Two-factor authentication is active on your account (%s).', 'miniorange-2-factor-authentication' ),
						MoWpnsConstants::mo2f_convert_method_name( $method, 'cap_to_small' )
					)
				) . '</p>';
				$html .= $main->mo2f_get_optout_form_html( $current_url );
				return $html . '</div>';
			}

			if ( ! $this->mo2f_is_available_for( $user ) ) {
				return $html . '<p>' . esc_html__( 'Two-factor authentication is not available for your account.', 'miniorange-2-factor-authentication' ) . '</p></div>';
			}

			$gauth  = new Google_Auth_Onpremise();
			$secret = $gauth->mo2f_create_secret();
			$issuer = preg_replace( '#^https?://#i', '', get_option( 'mo2f_google_appname', DEFAULT_GOOGLE_APPNAME ) );
			$email  = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_email', $user->ID );
			$email  = empty( $email ) ? $user->user_email : $email;
			$uri    = $gauth->mo2f_geturl( $secret, $issuer, $email );
			wp_enqueue_script( 'mo2f_qr_code_minjs', plugins_url( 'includes/jquery-qrcode/jquery-qrcode.min.js', __DIR__ ), array( 'jquery' ), MO2F_VERSION, true );

			$html .= '<p>' . esc_html__( 'Protect your account with an authenticator app such as Google Authenticator, Microsoft Authenticator or Authy.', 'miniorange-2-factor-authentication' ) . '</p>';
			$html .= '<ol>';
			$html .= '<li>' . esc_html__( 'Scan this QR code with your authenticator app:', 'miniorange-2-factor-authentication' ) . '<div id="mo2f_fe_qr" data-qrcode="' . esc_attr( $uri ) . '" style="margin:10px 0;"></div></li>';
			$html .= '<li>' . esc_html__( 'Or enter this key manually:', 'miniorange-2-factor-authentication' ) . ' <code id="mo2f_fe_secret" style="letter-spacing:1px;">' . esc_html( trim( chunk_split( $secret, 4, ' ' ) ) ) . '</code></li>';
			$html .= '<li><label for="mo2f_fe_code">' . esc_html__( 'Enter the 6-digit code from the app:', 'miniorange-2-factor-authentication' ) . '</label><br />';
			$html .= '<input type="text" id="mo2f_fe_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" style="width:10em;margin:8px 8px 0 0;" /> ';
			$html .= '<button type="button" class="button" id="mo2f_fe_verify">' . esc_html__( 'Verify and turn on', 'miniorange-2-factor-authentication' ) . '</button></li>';
			$html .= '</ol><p id="mo2f_fe_msg" role="status"></p></div>';

			$config = array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'mo-two-factor-ajax-nonce' ),
				'secret'  => $secret,
				'method'  => MoWpnsConstants::GOOGLE_AUTHENTICATOR,
				'busy'    => __( 'Verifying...', 'miniorange-2-factor-authentication' ),
				'done'    => __( 'Two-factor authentication is now active on your account.', 'miniorange-2-factor-authentication' ),
				'error'   => __( 'Something went wrong. Please try again.', 'miniorange-2-factor-authentication' ),
			);
			wp_add_inline_script(
				'mo2f_qr_code_minjs',
				'(function($){var c=' . wp_json_encode( $config ) . ';$(function(){var q=$("#mo2f_fe_qr");if(q.length&&$.fn.qrcode){q.qrcode({render:"image",size:180,text:q.data("qrcode")});}'
				. '$("#mo2f_fe_verify").on("click",function(){var b=$(this),m=$("#mo2f_fe_msg");b.prop("disabled",true);m.text(c.busy);'
				. '$.post(c.ajaxurl,{action:"mo_two_factor_ajax",mo_2f_two_factor_ajax:"mo2f_validate_otp_for_configuration",nonce:c.nonce,otp_token:$("#mo2f_fe_code").val(),ga_secret:c.secret,mo2f_session_id:"",redirect_to:"",mo2f_otp_based_method:c.method})'
				. '.done(function(r){if(r&&r.success){m.text(c.done);setTimeout(function(){window.location.reload();},1200);}else{b.prop("disabled",false);m.text(r&&typeof r.data==="string"?r.data:c.error);}})'
				. '.fail(function(){b.prop("disabled",false);m.text(c.error);});});});})(jQuery);'
			);
			return $html;
		}
	}
}
