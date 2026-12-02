<?php
/**
 * This includes functions regarding the login flow.
 *
 * @package miniOrange-2-factor-authentication/handler
 */

namespace TwoFA\Handler;

use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Helper\MocURL;
use TwoFA\Helper\MoWpnsMessages;
use TwoFA\Handler\Twofa\MO2f_Utility;
use TwoFA\Database\Mo2fDB;
use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Handler\Twofa\MO2f_Cloud_Onprem_Interface;
use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Handler\Twofa\Miniorange_Authentication;
use TwoFA\Handler\Twofa\Miniorange_Mobile_Login;
use TwoFA\Handler\Twofa\Miniorange_Password_2Factor_Login;
use TwoFA\Helper\Mo2f_Login_Popup;
use TwoFA\Helper\Mo2f_Inline_Popup;
use WP_Error;
use TwoFA\Helper\TwoFAMoSessions;
use TwoFA\Handler\Mo2f_Reconfigure_Link;
use TwoFA\Handler\Mo2f_Backup_Codes;
use TwoFA\Handler\TwofaMethods\Mo2f_PASSKEY_Handler;
use TwoFA\Traits\Instance;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( 'Mo2f_Main_Handler' ) ) {
	/**
	 * Class for log login transactions
	 */
	class Mo2f_Main_Handler {

		use Instance;

		/**
		 * Shared passkey handler instance.
		 *
		 * @var Mo2f_PASSKEY_Handler|null
		 */
		private $passkey_handler = null;


		/**
		 * For user id variable
		 *
		 * @var string
		 */
		private $mo2f_user_id;

		/**
		 * First 2FA
		 *
		 * @var string .
		 */
		private $fstfactor;

		/**
		 * Class Mo2f_Cloud_Onprem_Interface object
		 *
		 * @var object
		 */
		private $mo2f_onprem_cloud_obj;

		/**
		 * Whether the magic-link hooks have already been registered for this request.
		 * This class is instantiated with `new` in several places across the codebase
		 * (not only via the Instance trait), so hook registration must be guarded here
		 * to avoid registering the same callback multiple times per request.
		 *
		 * @var bool
		 */
		private static $magic_link_hooks_registered = false;

		/**
		 * Cunstructor for Mo2f_Main_Handler
		 */
		public function __construct() {
			$this->mo2f_onprem_cloud_obj = MO2f_Cloud_Onprem_Interface::instance();

			if ( ! self::$magic_link_hooks_registered ) {
				self::$magic_link_hooks_registered = true;
				add_action( 'init', array( $this, 'miniorange_pass2login_redirect' ) );
				add_action( 'wp_ajax_mo_two_factor_ajax', array( $this, 'mo_two_factor_ajax' ) );
				add_action( 'wp_ajax_nopriv_mo_two_factor_ajax', array( $this, 'mo_two_factor_ajax' ) );
				add_filter( 'login_errors', array( $this, 'mo2f_show_error_on_wp_login_form' ) );
				add_filter( 'login_message', array( $this, 'mo2f_show_on_wp_login_form' ) );
				add_action( 'login_init', array( $this, 'mo2f_handle_magic_link_login' ) );
				add_action( 'login_form', array( $this, 'mo2f_render_magic_link_option' ) );
				add_action( 'login_head', array( $this, 'mo2f_magic_link_mandatory_login_css' ) );
				add_action( 'login_enqueue_scripts', array( $this, 'mo2f_magic_link_enqueue_assets' ) );
				add_action( 'login_form', array( $this, 'mo2f_render_passkey_login_button' ) );
				add_action( 'woocommerce_login_form_end', array( $this, 'mo2f_render_wc_passkey_login_button' ) );
				add_filter( 'authenticate', array( $this, 'mo2f_block_password_login_if_mandatory' ), 30, 3 );
				add_action( 'admin_notices', array( $this, 'mo2f_show_enforcement_disabled_notice' ) );
			}
		}

		/**
		 * Warns site admins while MO2F_DISABLE_2FA_ENFORCEMENT is active, so the
		 * emergency switch can't become a silent, forgotten state after the lockout
		 * that prompted it is resolved.
		 *
		 * @return void
		 */
		public function mo2f_show_enforcement_disabled_notice() {
			if ( ! defined( 'MO2F_DISABLE_2FA_ENFORCEMENT' ) || ! MO2F_DISABLE_2FA_ENFORCEMENT || ! current_user_can( 'manage_options' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'miniOrange 2-Factor: 2FA enforcement is currently disabled site-wide because MO2F_DISABLE_2FA_ENFORCEMENT is set in wp-config.php. Remove it once you no longer need the emergency login bypass.', 'miniorange-2-factor-authentication' ) . '</p></div>';
		}

		/**
		 * Handles ajax calls.
		 *
		 * @return void
		 */
		public function mo_two_factor_ajax() {
			$GLOBALS['mo2f_is_ajax_request'] = true;
			if ( ! check_ajax_referer( 'mo-two-factor-ajax-nonce', 'nonce', false ) ) {
				wp_send_json_error( 'class-mo2f-ajax' );
			}
			$option = isset( $_POST['mo_2f_two_factor_ajax'] ) ? sanitize_text_field( wp_unslash( $_POST['mo_2f_two_factor_ajax'] ) ) : '';
			switch ( $option ) {
				case 'mo2f_send_otp_for_configuration':
					$this->mo2f_send_otp_for_configuration( $_POST );
					break;
				case 'mo2f_validate_otp_for_configuration':
					$this->mo2f_validate_otp_for_configuration( $_POST );
					break;
				case 'mo2f_start_setup_2fa_dashboard':
					$this->mo2f_start_setup_2fa_dashboard( $_POST );
					break;
				case 'mo2f_set_kba':
					$this->mo2f_set_kba( $_POST );
					break;
				case 'mo2f_validate_user_for_login':
					$this->mo2f_validate_user_for_login( $_POST );
					break;
				case 'mo2f_validate_backup_codes':
					$this->mo2f_validate_backup_codes( $_POST );
					break;
				case 'mo2f_skiptwofactor_wizard':
					$this->mo2f_skiptwofactor_wizard( $_POST );
					break;
				case 'mo2f_resend_otp_login':
					$this->mo2f_resend_otp_login( $_POST );
					break;
				case 'mo2f_passkey_get_registration_options':
					$this->mo2f_passkey_get_registration_options( $_POST );
					break;
				case 'mo2f_passkey_get_authentication_options':
					$this->mo2f_passkey_get_authentication_options( $_POST );
					break;
				case 'mo2f_passkey_delete_credential':
					$this->mo2f_passkey_delete_credential( $_POST );
					break;
				case 'mo2f_passkey_log_client_error':
					$this->mo2f_passkey_log_client_error( $_POST );
					break;
				case 'mo2f_passkey_login_options':
					$this->mo2f_passkey_passwordless_login( 'options', $_POST );
					break;
				case 'mo2f_passkey_login_verify':
					$this->mo2f_passkey_passwordless_login( 'verify', $_POST );
					break;
				case 'mo2f_request_magic_link':
					$this->mo2f_request_magic_link( $_POST );
					break;
			}
		}

		/**
		 * Handles form data in login flow.
		 *
		 * @return void
		 */
		public function miniorange_pass2login_redirect() {
			if ( isset( $_GET['Txid'] ) && isset( $_GET['accessToken'] ) ) {
				$inline_popup    = new Mo2f_Common_Helper();
				$out_of_band_obj = $inline_popup->mo2f_get_object( MoWpnsConstants::OUT_OF_BAND_EMAIL );
				$useridget       = isset( $_GET['userID'] ) ? sanitize_text_field( wp_unslash( $_GET['userID'] ) ) : '';
				$txidget         = isset( $_GET['Txid'] ) ? sanitize_text_field( wp_unslash( $_GET['Txid'] ) ) : '';
				$accesstokenget  = isset( $_GET['accessToken'] ) ? sanitize_text_field( wp_unslash( $_GET['accessToken'] ) ) : '';
				$out_of_band_obj->mo2f_process_link_validation( $useridget, $txidget, $accesstokenget );
			}
			if ( isset( $_POST['mo2f_out_of_band_email'] ) && check_ajax_referer( 'mo2f-out-of-band-ajax-nonce', 'nonce', false ) ) {
				$inline_popup    = new Mo2f_Common_Helper();
				$session_id      = isset( $_POST['session_id'] ) ? sanitize_text_field( wp_unslash( $_POST['session_id'] ) ) : '';
				$out_of_band_obj = $inline_popup->mo2f_get_object( MoWpnsConstants::OUT_OF_BAND_EMAIL );
				$txidpost        = get_transient( $session_id . 'mo2f_transactionId' );
				$out_of_band_obj->mo2f_handle_polling( $txidpost );
			}
			$nonce = isset( $_POST['miniorange_inline_save_2factor_method_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['miniorange_inline_save_2factor_method_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) {
				return;
			}
			$option = isset( $_POST['option'] ) ? sanitize_text_field( wp_unslash( $_POST['option'] ) ) : '';
			switch ( $option ) {
				case 'miniorange_inline_save_2factor_method':
					$this->save_inline_2fa_method( $_POST );
					break;
				case 'mo2f_process_validation_success':
					return $this->mo2f_process_validation_success( $_POST );
				case 'mo2f_backup_code_validation_success':
					return $this->mo2f_backup_code_validation_success( $_POST );
				case 'mo2f_send_reconfig_link':
					$this->mo2f_send_reconfig_link( $_POST );
					break;
				case 'mo2f_admin_recovery_login_bypass':
					$this->mo2f_admin_recovery_login_bypass( $_POST );
					break;
				case 'mo2f_email_verification_success':
					return $this->mo2f_email_verification_success( $_POST );
				case 'mo2f_email_verification_failed':
					$this->mo2f_email_verification_failed( $_POST );
					break;
				case 'mo2f_use_backup_codes':
					$this->mo2f_use_backup_codes( $_POST );
					break;
				case 'mo2f_send_backup_codes':
					$this->mo2f_send_backup_codes( $_POST );
					break;
				case 'miniorange2f_back_to_inline_registration':
					$this->miniorange2f_back_to_inline_registration( $_POST );
					exit;
				case 'mo2f_back_to_mfa_screen':
					$this->mo2f_back_to_mfa_screen( $_POST );
					exit;
				case 'miniorange_mfactor_method':
					$this->mo2f_select_mfa_method( $_POST );
					break;
				case 'mo2f_back_to_2fa_validation_screen':
					$this->mo2f_twofa_validation_screen( $_POST );
					break;
				case 'mo2f_skip_2fa_setup':
					$this->mo2f_skip_2fa_setup( $_POST );
					break;
				case 'mo2f_download_backup_codes_inline':
					$this->mo2f_download_backup_codes_inline( $_POST );
					break;
				case 'mo2f_finish_inline_and_login':
					$this->mo2f_finish_inline_and_login( $_POST );
					break;
				case 'mo2f_show_backup_method':
					$this->mo2f_show_backup_method( $_POST );
					break;
				case 'mo2f_remeber_device_true':
					do_action( 'mo2f_enterprise_plan_settings_action', 'mo2f_remeber_device_true', $_POST );
					break;
				case 'mo2f_remeber_device_false':
					do_action( 'mo2f_enterprise_plan_settings_action', 'mo2f_remeber_device_false', $_POST );
					break;
				case 'mo2f_remember_ip_true':
					do_action( 'mo2f_all_inclusive_plan_settings_action', 'mo2f_remember_ip_true', $_POST );
					break;
				case 'mo2f_remember_ip_false':
					do_action( 'mo2f_all_inclusive_plan_settings_action', 'mo2f_remember_ip_false', $_POST );
					break;
			}
		}

		/**
		 * Calls to validate backup codes function.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_validate_backup_codes( $post ) {
			$backup_code_handler = new Mo2f_Backup_Codes();
			$backup_code_handler->mo2f_validate_backup_codes( $post );
		}

		/**
		 * Calls to validate backup codes function.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_show_backup_method( $post ) {
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$mo2f_second_factor = MoWpnsConstants::SECURITY_QUESTIONS;
			$common_helper      = new Mo2f_Common_Helper();
			$currentuser        = $common_helper->mo2f_get_session_user_or_exit( $session_id_encrypt );
			$this->mo2f_select_method_for_login( $currentuser, $mo2f_second_factor, $session_id_encrypt, $redirect_to );
		}

		/**
		 * Shows error message on login form.
		 *
		 * @param object $error Error.
		 * @return mixed
		 */
		public function mo2f_show_error_on_wp_login_form( $error ) {
			if ( isset( $_SESSION['email_transaction_denied_error'] ) ) {
				$error = sanitize_text_field( wp_unslash( $_SESSION['email_transaction_denied_error'] ) );
				unset( $_SESSION['email_transaction_denied_error'] );
			}
			if ( TwoFAMoSessions::get_session_var( 'mo2f_change_error_message' ) ) {
				$error = TwoFAMoSessions::get_session_var( 'mo2f_change_error_message' );
				TwoFAMoSessions::unset_session( 'mo2f_change_error_message' );
			}
			return $error;
		}

		/**
		 * Shows error message on login form.
		 *
		 * @param object $error Error.
		 * @return mixed
		 */
		public function mo2f_show_on_wp_login_form( $error ) {
			if ( TwoFAMoSessions::get_session_var( 'mo2f_show_error_message' ) ) {
				$error = "<div id='login_error1'> <p>" . TwoFAMoSessions::get_session_var( 'mo2f_show_error_message' ) . '</p></div>';
				TwoFAMoSessions::unset_session( 'mo2f_show_error_message' );
			}
			return $error;
		}

		/**
		 * Processes the flow after successful backup code validation.
		 *
		 * @param array $post Post data.
		 * @return mixed
		 */
		public function mo2f_backup_code_validation_success( $post ) {
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$common_helper      = new Mo2f_Common_Helper();
			$user_details       = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			$error              = $common_helper->mo2f_is_validation_error( $user_details );
			if ( ! empty( $error ) ) {
				return $error;
			}
			$backup_code_handler = new Mo2f_Backup_Codes();
			$backup_code_handler->mo2f_backup_code_validation_success( $post );
		}

		/**
		 * Process the flow when click on use backup codes link.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_use_backup_codes( $post ) {
			$backup_code_handler = new Mo2f_Backup_Codes();
			$backup_code_handler->mo2f_use_backup_codes( $post );
		}

		/**
		 * Sends the backup codes on email.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_send_backup_codes( $post ) {
			$backup_code_handler = new Mo2f_Backup_Codes();
			$backup_code_handler->mo2f_send_backup_codes( $post );
		}

		/**
		 * Sends the reconfiguration link on email.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_send_reconfig_link( $post ) {
			Mo2f_Reconfigure_Link::instance()->mo2f_send_reconfig_link( $post );
		}

		/**
		 * Complete login without 2FA for administrators (only when site option is enabled and explicit recovery action is used).
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_admin_recovery_login_bypass( $post ) {
			if ( ! (int) get_site_option( 'mo2f_admin_login_bypass_2fa' ) ) {
				wp_safe_redirect( wp_login_url() );
				exit;
			}
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			if ( '' === $session_id_encrypt ) {
				wp_safe_redirect( wp_login_url() );
				exit;
			}
			$user_details = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			if ( empty( $user_details ) || empty( $user_details['user_id'] ) ) {
				wp_safe_redirect( wp_login_url() );
				exit;
			}
			$user_id = (int) $user_details['user_id'];
			if ( ! user_can( $user_id, 'manage_options' ) ) {
				wp_safe_redirect( wp_login_url() );
				exit;
			}
			$login_status = isset( $user_details['login_status'] ) ? $user_details['login_status'] : '';
			if ( in_array( $login_status, array( 'MFA_COMPLETED', 'MFA_SKIPPED' ), true ) ) {
				wp_safe_redirect( wp_login_url() );
				exit;
			}
			$completed = array(
				'session_id'   => $session_id_encrypt,
				'user_id'      => $user_id,
				'login_status' => 'MFA_COMPLETED',
				'remember'     => ! empty( $user_details['remember'] ),
			);
			set_transient( $session_id_encrypt . 'mo2f_user_transaction_details', $completed, 600 );
			$this->mo2fa_pass2login( $redirect_to, $completed );
			exit;
		}

		/**
		 * Resend the OTP for login.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_resend_otp_login( $post ) {
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$user_details       = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			$method_name        = isset( $post['auth_method'] ) ? sanitize_text_field( wp_unslash( $post['auth_method'] ) ) : null;
			$inline_popup       = new Mo2f_Common_Helper();
			if ( empty( $user_details ) ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::SESSION_EXPIRED ) );
				return;
			}
			if ( 'PASSWORD_VALIDATED' === $user_details['login_status']
				&& ! $inline_popup->mo2f_guard_2fa_configuration_request( $user_details['user_id'], $method_name ) ) {
				wp_send_json_error( 'Unauthorized.' );
				return;
			}
			$process_login = $inline_popup->mo2f_get_object_with_method( $method_name, 'mo2f_send_otp' );
			$message       = MoWpnsMessages::mo2f_get_message( MoWpnsMessages::NEW_OTP_SENT );
			$process_login->mo2f_send_otp( null, $session_id_encrypt, $user_details, $message );
		}

		/**
		 * Sets the status for skip button in setupwizard.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_skiptwofactor_wizard( $post ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( 'Unauthorized.' );
				return;
			}
			$skip_wizard_2fa_stage = isset( $post['twofactorskippedon'] ) ? sanitize_text_field( wp_unslash( $post['twofactorskippedon'] ) ) : null;
			update_site_option( 'mo2f_wizard_skipped', $skip_wizard_2fa_stage );
			delete_site_option( 'mo2f_wizard_skipped_notice_dismissed' );
			wp_send_json_success();
		}

		/**
		 * Shows inline selected method.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function save_inline_2fa_method( $post ) {
			global $mo2fdb_queries;
			MO2f_Utility::mo2f_start_session();
			$mo2fa_login_message = '';
			$session_id_encrypt  = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$common_helper       = new Mo2f_Common_Helper();
			$user_id             = $common_helper->mo2f_get_current_user_id( $session_id_encrypt );

			$redirect_to                       = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : null;
			$current_user                      = $common_helper->mo2f_get_session_user_or_exit( $session_id_encrypt );
			$user_registration_with_miniorange = $mo2fdb_queries->mo2f_get_user_detail( 'user_registration_with_miniorange', $current_user->ID );
			if ( 'SUCCESS' === $user_registration_with_miniorange ) {
				$selected_method = isset( $post['mo2f_selected_2factor_method'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_selected_2factor_method'] ) ) : 'NONE';
				$allowed_methods = apply_filters( 'mo2f_basic_plan_settings_filter', $common_helper->fetch_methods( $current_user ), 'fetch_twofa_methods', array( 'user' => $current_user ) );
				if ( ! in_array( $selected_method, (array) $allowed_methods, true ) ) {
					$inline_popup = new Mo2f_Inline_Popup();
					$inline_popup->prompt_user_to_select_2factor_mthod_inline( $user_id, '', $redirect_to, $session_id_encrypt );
					exit;
				}
				$inline_popup    = new Mo2f_Common_Helper();
				$show_method     = $inline_popup->mo2f_get_object( $selected_method );
				$show_method->mo2f_prompt_2fa_setup_inline( $session_id_encrypt, $redirect_to, $user_id, $mo2fa_login_message );
			} else {
				$inline_popup = new Mo2f_Inline_Popup();
				$inline_popup->prompt_user_to_select_2factor_mthod_inline( $user_id, '', $redirect_to, $session_id_encrypt );
			}
			exit;
		}

		/**
		 * This function will help to redirect back to inline form
		 *
		 * @param string $post It will carry the post data .
		 * @return void
		 */
		public function miniorange2f_back_to_inline_registration( $post ) {
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$redirect_to        = esc_url_raw( $post['redirect_to'] );
			$common_helper      = new Mo2f_Common_Helper();
			$user_id            = $common_helper->mo2f_get_session_user_or_exit( $session_id_encrypt )->ID;
			$inline_popup       = new Mo2f_Inline_Popup();
			$inline_popup->prompt_user_to_select_2factor_mthod_inline( $user_id, '', $redirect_to, $session_id_encrypt );
			exit;
		}
		/**
		 * This function will help to redirect back to mfa form
		 *
		 * @param string $post It will carry the post data .
		 * @return void
		 */
		public function mo2f_back_to_mfa_screen( $post ) {
			$session_id_encrypt     = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$redirect_to            = esc_url_raw( $post['redirect_to'] );
			$common_helper          = new Mo2f_Common_Helper();
			$user_id                = $common_helper->mo2f_get_session_user_or_exit( $session_id_encrypt )->ID;
			$configure_array_method = $common_helper->mo2fa_return_methods_value( $user_id );
			$login_popup            = new Mo2f_Login_Popup();
			$login_popup->mo2fa_prompt_mfa_form_for_user( $configure_array_method, $session_id_encrypt, $redirect_to );
			exit;
		}

		/**
		 * Calls to send otp funciton of twofa method.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_send_otp_for_configuration( $post ) {
			$twofa_method       = isset( $post['mo2f_otp_based_method'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_otp_based_method'] ) ) : '';
			$otp_input          = isset( $post['mo2f_phone_email_telegram'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_phone_email_telegram'] ) ) : null;
			$session_id_encrypt = isset( $post['mo2f_session_id'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_session_id'] ) ) : null;
			if ( MO2f_Utility::mo2f_check_empty_or_null( $otp_input ) ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::INVALID_ENTRY ) );
			}
			$otp_input = str_replace( ' ', '', $otp_input );
			$user      = wp_get_current_user();
			if ( ! $user->ID ) {
				$user_details = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
				if ( empty( $user_details ) ) {
					( new Mo2f_Common_Helper() )->mo2f_exit_on_expired_session();
				}
				// MFA_COMPLETED is a valid state here too -- e.g. right after a backup code is used.
				if ( ! is_array( $user_details )
					|| ! isset( $user_details['login_status'] )
					|| ! in_array( $user_details['login_status'], array( 'PASSWORD_VALIDATED', 'MFA_COMPLETED' ), true ) ) {
					wp_send_json_error( 'Unauthorized.' );
					return;
				}
				$inline_popup = new Mo2f_Common_Helper();
				if ( ! $inline_popup->mo2f_guard_2fa_configuration_request( $user_details['user_id'], $twofa_method, $otp_input ) ) {
					wp_send_json_error( 'Unauthorized.' );
					return;
				}
			} else {
				$user_details = array(
					'user_id'      => $user->ID,
					'login_status' => 'LOGGED_IN',
				);
			}
			if ( ! Mo2f_Common_Helper::mo2f_is_method_allowed_for_user( $user_details['user_id'], $twofa_method ) ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::METHOD_TURNED_OFF ) );
				return;
			}
			if ( MoWpnsConstants::OUT_OF_BAND_EMAIL === $twofa_method
				&& ! Miniorange_Authentication::mo2f_is_customer_registered() ) {
				wp_send_json_error(
					user_can( $user_details['user_id'], 'manage_options' )
						? MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ADD_MINIORANGE_ACCOUNT ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=mo_2fa_my_account' ) ) . '">' . esc_html__( 'Go to My Account', 'miniorange-2-factor-authentication' ) . '</a>'
						: MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS )
				);
				return;
			}
			// When the site hasn't explicitly allowed users to send email OTPs to a custom address,
			// always deliver to the account's own WordPress email, regardless of what was posted.
			if ( MoWpnsConstants::OTP_OVER_EMAIL === $twofa_method
				&& ! MoWpnsUtility::get_mo2f_db_option( 'mo2f_enable_email_change', 'site_option' ) ) {
				$bound_user = get_user_by( 'id', $user_details['user_id'] );
				if ( $bound_user ) {
					$otp_input = $bound_user->user_email;
				}
			}
			$inline_popup = new Mo2f_Common_Helper();
			$send_otp     = $inline_popup->mo2f_get_object_with_method( $twofa_method, 'mo2f_send_otp' );
			$message      = MoWpnsMessages::mo2f_get_message( MoWpnsMessages::OTP_SENT );
			$send_otp->mo2f_send_otp( $otp_input, $session_id_encrypt, $user_details, $message );
		}

		/**
		 * This function will invoke for back up code validation
		 *
		 * @param string $post It will carry the post data .
		 * @return void
		 */
		public function mo2f_twofa_validation_screen( $post ) {
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			$session_id         = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$mo2f_second_factor = isset( $post['twofa_method'] ) ? sanitize_text_field( wp_unslash( $post['twofa_method'] ) ) : '';
			$common_helper      = new Mo2f_Common_Helper();
			$currentuser        = $common_helper->mo2f_get_session_user_or_exit( $session_id );
			$this->mo2f_select_method_for_login( $currentuser, $mo2f_second_factor, $session_id, $redirect_to );
			exit;
		}

		/**
		 * Calls to validate otp function of a twofa method.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_validate_otp_for_configuration( $post ) {
			global $mo2f_mo_wpns_utility;
			$otp_token          = isset( $post['otp_token'] ) ? sanitize_text_field( wp_unslash( $post['otp_token'] ) ) : '';
			$session_id_encrypt = isset( $post['mo2f_session_id'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_session_id'] ) ) : null;
			$user               = wp_get_current_user();
			if ( ! $user->ID ) {
				$user_details = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
				if ( empty( $user_details ) ) {
					( new Mo2f_Common_Helper() )->mo2f_exit_on_expired_session();
				}
				if ( ! is_array( $user_details )
					|| ! isset( $user_details['login_status'] )
					|| ! in_array( $user_details['login_status'], array( 'PASSWORD_VALIDATED', 'MFA_COMPLETED' ), true ) ) {
					wp_send_json_error( 'Unauthorized.' );
					return;
				}
			} else {
				$user_details = array(
					'user_id'      => $user->ID,
					'login_status' => 'LOGGED_IN',
				);
			}
			if ( ! empty( $user_details['user_id'] ) ) {
				$lockout_remaining = $mo2f_mo_wpns_utility->mo2f_get_login_lockout_remaining( $user_details['user_id'] );
				if ( $lockout_remaining > 0 ) {
					wp_send_json_error(
						array(
							'status'    => MoWpnsConstants::MO2F_ACCOUNT_LOCKED,
							'remaining' => $lockout_remaining,
						)
					);
					return;
				}
			}
			if ( MO2f_Utility::mo2f_check_empty_or_null( $otp_token ) ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::INVALID_ENTRY ) );
			}
			$twofa_method = isset( $post['mo2f_otp_based_method'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_otp_based_method'] ) ) : '';
			$prev_input   = isset( $post['mo2f_phone_email_telegram'] ) ? str_replace( ' ', '', sanitize_text_field( wp_unslash( $post['mo2f_phone_email_telegram'] ) ) ) : '';
			if ( ! Mo2f_Common_Helper::mo2f_is_method_allowed_for_user( $user_details['user_id'], $twofa_method ) ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::METHOD_TURNED_OFF ) );
				return;
			}
			$inline_popup = new Mo2f_Common_Helper();
			if ( in_array( $user_details['login_status'], array( 'PASSWORD_VALIDATED', 'MFA_COMPLETED' ), true )
				&& ! $inline_popup->mo2f_guard_2fa_configuration_request( $user_details['user_id'], $twofa_method ) ) {
				wp_send_json_error( 'Unauthorized.' );
				return;
			}
			$validate_otp = $inline_popup->mo2f_get_object_with_method( $twofa_method, 'mo2f_validate_otp' );
			$validate_otp->mo2f_validate_otp( $otp_token, $session_id_encrypt, $user_details, $prev_input, $post );
		}

		/**
		 * Choose method for 2FA validation.
		 *
		 * @param array $post Post data.
		 * @return mixed
		 */
		public function mo2f_validate_user_for_login( $post ) {
			global $mo2f_mo_wpns_utility;
			$twofa_method       = isset( $post['mo2f_login_method'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_login_method'] ) ) : null;
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : null;
			$otp_token          = isset( $post['mo2fa_softtoken'] ) ? sanitize_text_field( wp_unslash( $post['mo2fa_softtoken'] ) ) : '';
			$inline_common_helper = new Mo2f_Common_Helper();
			$user_id              = $inline_common_helper->mo2f_get_current_user_id( $session_id_encrypt );
			if ( ! is_user_logged_in() && ( ! $user_id || ! get_user_by( 'id', $user_id ) ) ) {
				$inline_common_helper->mo2f_exit_on_expired_session();
			}
			if ( $user_id ) {
				$lockout_remaining = $mo2f_mo_wpns_utility->mo2f_get_login_lockout_remaining( $user_id );
				if ( $lockout_remaining > 0 ) {
					wp_send_json_error(
						array(
							'status'    => MoWpnsConstants::MO2F_ACCOUNT_LOCKED,
							'remaining' => $lockout_remaining,
						)
					);
					return;
				}
			}
			if ( ! $inline_common_helper->mo2f_guard_2fa_configuration_request( $user_id, $twofa_method ) ) {
				wp_send_json_error( 'Unauthorized.' );
				return;
			}
			$method_handler = $inline_common_helper->mo2f_get_object( $twofa_method );
			$method_handler->mo2f_login_validate( $otp_token, $redirect_to, $session_id_encrypt );
		}

		/**
		 * Handles flow after successful otp validation in Inline.
		 *
		 * @param array $post Post data.
		 * @return mixed
		 */
		public function mo2f_process_validation_success( $post ) {
			global $mo2fdb_queries;
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$common_helper      = new Mo2f_Common_Helper();
			$user_details       = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			MO2f_Utility::mo2f_debug_file(
				'mo2f_process_validation_success - session_id=' . ( $session_id_encrypt ? substr( $session_id_encrypt, 0, 12 ) . '...' : '(empty)' )
				. ' user_details_found=' . ( $user_details ? '1' : '0' )
				. ' login_status=' . ( is_array( $user_details ) && isset( $user_details['login_status'] ) ? $user_details['login_status'] : '(n/a)' )
				. ' post_twofa_status=' . ( isset( $post['twofa_status'] ) ? sanitize_text_field( wp_unslash( $post['twofa_status'] ) ) : '(n/a)' )
			);
			$error = $common_helper->mo2f_is_validation_error( $user_details );
			if ( ! empty( $error ) ) {
				MO2f_Utility::mo2f_debug_file( 'mo2f_process_validation_success - ABORTED with validation error: ' . ( is_wp_error( $error ) ? $error->get_error_message() : wp_json_encode( $error ) ) );
				return $error;
			}
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			$mo2fa_login_status = isset( $post['twofa_status'] ) ? sanitize_text_field( wp_unslash( $post['twofa_status'] ) ) : '';
			$user_id            = isset( $user_details['user_id'] ) ? $user_details['user_id'] : null;
			if ( MoWpnsConstants::MO_2_FACTOR_PLUGIN_SETTINGS !== $mo2fa_login_status || get_transient( $session_id_encrypt . 'mo2f_is_kba_backup_configured' . $user_id ) ) {
				MO2f_Utility::mo2f_debug_file( 'mo2f_process_validation_success - User_Id-' . $user_id . ' routed to mo2f_inline_setup_success (twofa_status=' . $mo2fa_login_status . ')' );
				$inline_helper = new Mo2f_Common_Helper();
				$inline_helper->mo2f_inline_setup_success( $user_details, $redirect_to, $session_id_encrypt );
			} else {
				MO2f_Utility::mo2f_debug_file( 'mo2f_process_validation_success - User_Id-' . $user_id . ' routed to mo2fa_pass2login' );
				if ( get_site_option( 'mo2f_remember_device' ) ) {
					do_action(
						'mo2f_enterprise_plan_settings_action',
						'mo2f_remember_device_details',
						array(
							'user_id'     => $user_id,
							'session_id'  => $session_id_encrypt,
							'redirect_to' => $redirect_to,
						)
					);
				}
				$remember_ip_configurations = (array) get_site_option( 'mo2f_remember_ip_configurations' );
				if ( isset( $remember_ip_configurations['mo2f_remember_ip_feature'] ) && $remember_ip_configurations['mo2f_remember_ip_feature'] ) {
					do_action(
						'mo2f_all_inclusive_plan_settings_action',
						'mo2f_remember_ip_details',
						array(
							'user_id'       => $user_id,
							'session_id'    => $session_id_encrypt,
							'redirect_to'   => $redirect_to,
							'rem_ip_choice' => isset( $remember_ip_configurations['mo2f_give_rem_ip_choice'] ) ? $remember_ip_configurations['mo2f_give_rem_ip_choice'] : 0,
						)
					);
				}
				$this->mo2fa_pass2login( $redirect_to, $user_details );
			}
		}

		/**
		 * Pass2 login method
		 *
		 * @param string $redirect_to It will carry the redirect url.
		 * @param string $user_details It will carry the user details.
		 * @param bool   $after_setup Whether the user just finished setting up 2FA.
		 * @return void
		 */
		public function mo2fa_pass2login( $redirect_to = null, $user_details = null, $after_setup = false ) {
			global $mo2f_mo_wpns_utility;
			$common_helper           = new Mo2f_Common_Helper();
			$user_id                 = $user_details['user_id'];
			$mo2f_1stfactor_status   = $user_details['login_status'];
			$session_id_encrypted    = $user_details['session_id'];
			$is_page_protection_flow = get_site_transient( 'mo2f_page_protection_flow_' . $user_id );
			MO2f_Utility::mo2f_debug_file(
				'mo2fa_pass2login - User_Id-' . $user_id . ' login_status=' . $mo2f_1stfactor_status
				. ' is_page_protection_flow=' . ( empty( $is_page_protection_flow ) ? '0' : '1' )
				. ' redirect_to=' . ( $redirect_to ? $redirect_to : '(empty)' )
			);
			if ( ! empty( $is_page_protection_flow ) ) {
				$page_protection_addon = apply_filters( 'mo2f_page_protection_addon_filter', false, 'mo2f_page_protection_update_details', array( 'user_id' => $user_id ) );
				$redirect_url          = $mo2f_mo_wpns_utility->get_current_url();
				MO2f_Utility::mo2f_debug_file( 'mo2fa_pass2login - User_Id-' . $user_id . ' took page-protection branch, redirecting to ' . $redirect_url . ' WITHOUT setting auth cookie here' );
				wp_safe_redirect( $redirect_url );
				exit;
			}
			if ( $user_id && $mo2f_1stfactor_status && ( 'MFA_COMPLETED' === $mo2f_1stfactor_status || 'MFA_SKIPPED' === $mo2f_1stfactor_status ) ) {
				$currentuser = get_user_by( 'id', $user_id );
				wp_set_current_user( $user_id, $currentuser->user_login );
				$common_helper->mo2f_remove_current_activity( $session_id_encrypted );
				delete_expired_transients( true );
				if ( 'MFA_COMPLETED' === $mo2f_1stfactor_status && get_site_option( 'mo2f_enable_trusted_device' ) ) {
					$this->mo2f_set_trusted_device_cookie( $user_id );
				}
				wp_set_auth_cookie( $user_id, ! empty( $user_details['remember'] ) );
				MO2f_Utility::mo2f_debug_file( 'mo2fa_pass2login - User_Id-' . $user_id . ' auth cookie set, about to redirect via mo2f_redirect_user_to' );
				if ( 'MFA_COMPLETED' === $mo2f_1stfactor_status && apply_filters( 'mo2f_skip_other_2fa_after_login', true, $currentuser ) ) {
					remove_action( 'wp_login', array( 'WP2FA\Authenticator\Login', 'wp_login' ), 20 );
				}
				do_action( 'wp_login', $currentuser->user_login, $currentuser ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
				$common_helper->mo2f_redirect_user_to( $currentuser, $redirect_to, $after_setup );
				exit;
			} else {
				MO2f_Utility::mo2f_debug_file( 'mo2fa_pass2login - User_Id-' . $user_id . ' took the ELSE branch (no auth cookie set) -- login_status did not match MFA_COMPLETED/MFA_SKIPPED, or user_id was empty' );
				$common_helper->mo2f_remove_current_activity( $session_id_encrypted );
			}
		}

		/**
		 * Marks the current browser as trusted for 7 days.
		 *
		 * @param int $user_id User ID.
		 * @return void
		 */
		public function mo2f_set_trusted_device_cookie( $user_id ) {
			$token      = bin2hex( openssl_random_pseudo_bytes( 32 ) );
			$token_hash = hash( 'sha256', $token );
			$expires    = time() + ( 7 * DAY_IN_SECONDS );

			$trusted_devices = (array) get_user_meta( $user_id, 'mo2f_trusted_devices', true );
			$trusted_devices = array_filter(
				$trusted_devices,
				function ( $device ) {
					return isset( $device['expires'] ) && $device['expires'] > time();
				}
			);
			if ( count( $trusted_devices ) >= 10 ) {
				array_shift( $trusted_devices );
			}
			$trusted_devices[] = array(
				'token_hash' => $token_hash,
				'expires'    => $expires,
			);
			update_user_meta( $user_id, 'mo2f_trusted_devices', array_values( $trusted_devices ) );

			setcookie(
				'mo2f_trusted_device',
				$token,
				array(
					'expires'  => $expires,
					'path'     => defined( 'COOKIEPATH' ) ? COOKIEPATH : '/',
					'domain'   => defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '',
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}

		/**
		 * Checks whether the current request's mo2f_trusted_device cookie is a
		 * valid, unexpired trusted device for the given user.
		 *
		 * @param int $user_id User ID.
		 * @return bool
		 */
		public function mo2f_is_trusted_device( $user_id ) {
			if ( empty( $_COOKIE['mo2f_trusted_device'] ) ) {
				return false;
			}
			$token           = sanitize_text_field( wp_unslash( $_COOKIE['mo2f_trusted_device'] ) );
			$token_hash      = hash( 'sha256', $token );
			$trusted_devices = (array) get_user_meta( $user_id, 'mo2f_trusted_devices', true );
			foreach ( $trusted_devices as $device ) {
				if ( isset( $device['token_hash'], $device['expires'] ) && $device['expires'] > time() && hash_equals( $device['token_hash'], $token_hash ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Calls to validate kba in inline.
		 *
		 * @param array $post Post value.
		 * @return void
		 */
		public function mo2f_set_kba( $post ) {
			$inline_popup = new Mo2f_Common_Helper();
			$validate_kba = $inline_popup->mo2f_get_object( MoWpnsConstants::SECURITY_QUESTIONS );
			$validate_kba->mo2f_set_kba( $post );
		}

		/**
		 * Builds WebAuthn registration options for the Passkey setup ceremony.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_passkey_get_registration_options( $post ) {
			$this->mo2f_passkey_handler()->mo2f_get_registration_options( $post );
		}

		/**
		 * Builds WebAuthn authentication options for the Passkey login/test ceremony.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_passkey_get_authentication_options( $post ) {
			$this->mo2f_passkey_handler()->mo2f_get_authentication_options( $post );
		}

		/**
		 * Removes one of the current user's registered passkeys.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_passkey_delete_credential( $post ) {
			$this->mo2f_passkey_handler()->mo2f_delete_credential( $post );
		}

		/**
		 * Records a client-side WebAuthn ceremony failure (e.g. navigator.credentials
		 * rejecting before any verification request ever reaches the server - the
		 * common case for a cross-device/QR hybrid transport failure) into the same
		 * debug log used by the rest of the Passkey flow, so both sides of the
		 * ceremony are diagnosable from one place.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_passkey_log_client_error( $post ) {
			$this->mo2f_passkey_handler()->mo2f_log_client_error( $post );
		}

		/**
		 * Returns the shared passkey handler instance.
		 *
		 * @return Mo2f_PASSKEY_Handler
		 */
		private function mo2f_passkey_handler() {
			if ( null === $this->passkey_handler ) {
				$this->passkey_handler = new Mo2f_PASSKEY_Handler();
			}
			return $this->passkey_handler;
		}

		/**
		 * Renders the "Log in with a passkey" button on wp-login.php.
		 *
		 * @return void
		 */
		public function mo2f_render_passkey_login_button() {
			if ( get_site_option( 'mo2f_passkey_login_button' ) ) {
				$this->mo2f_passkey_handler()->mo2f_render_login_button();
			}
		}

		/**
		 * Renders the "Log in with a passkey" button on the WooCommerce login form.
		 *
		 * @return void
		 */
		public function mo2f_render_wc_passkey_login_button() {
			if ( get_site_option( 'mo2f_passkey_login_button' ) ) {
				$this->mo2f_passkey_handler()->mo2f_render_wc_login_button();
			}
		}

		/**
		 * Dispatches the passwordless passkey login AJAX steps.
		 *
		 * @param string $step Either 'options' or 'verify'.
		 * @param array  $post Post data.
		 * @return void
		 */
		public function mo2f_passkey_passwordless_login( $step, $post ) {
			$passkey = $this->mo2f_passkey_handler();
			if ( 'options' === $step ) {
				$passkey->mo2f_passwordless_login_options( $post );
			} else {
				$passkey->mo2f_passwordless_login_verify( $post );
			}
		}

		/**
		 * It will call at the time of authentication. Runs at priority 40 on the
		 * `authenticate` filter, after WordPress's own password check (20) -- so
		 * $user is normally already a WP_User or a WP_Error by the time this runs,
		 * and any earlier-priority plugin's decision is respected as-is instead of
		 * being overridden. The direct wp_authenticate_username_password() call is
		 * kept only as a fallback for the rare case this is invoked outside the
		 * normal filter chain (e.g. the miniorange_pre_authenticate_user_login
		 * action some integrations call directly) with $user still null.
		 *
		 * @param object $user It will carry the user detail.
		 * @param string $username It will carry the username .
		 * @param string $password It will carry the password .
		 * @param string $redirect_to It will carry the redirect url .
		 * @return string
		 */
		public function mo2f_check_username_password( $user, $username, $password, $redirect_to = null ) {
			global $mo2f_mo_wpns_utility;
			$is_ajax_request = MO2f_Utility::get_index_value( 'GLOBALS', 'mo2f_is_ajax_request' );
			if ( is_wp_error( $user ) ) {
				if ( $is_ajax_request ) {
					$data = MO2f_Utility::mo2f_show_error_on_login( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::INVALID_CREDS ) );
					wp_send_json_success( $data );
				}
				return $user;
			}
			$currentuser = ( $user instanceof \WP_User ) ? $user : wp_authenticate_username_password( $user, $username, $password );
			if ( is_wp_error( $currentuser ) ) {
				if ( $is_ajax_request ) {
					$data = MO2f_Utility::mo2f_show_error_on_login( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::INVALID_CREDS ) );
					wp_send_json_success( $data );
				} else {
					MO2f_Utility::mo2f_debug_file( 'Invalid username and password. User_IP-' . $mo2f_mo_wpns_utility->get_client_ip() );
					return $currentuser;
				}
			} else {
				$session_limit_reached = apply_filters( 'mo2f_enterprise_plan_settings_filter', false, 'mo2f_check_session_details', array( 'user_id' => $currentuser->ID ) );
				if ( $session_limit_reached ) {
					return new WP_Error( 'session_limit_exceeded', MoWpnsMessages::mo2f_get_message( MoWpnsMessages::SESSION_LIMIT_REACHED ) );
				}
				$pass2login = new Miniorange_Password_2Factor_Login();
				MO2f_Utility::mo2f_debug_file( 'Username and password  validate successfully User_IP-' . $mo2f_mo_wpns_utility->get_client_ip() . ' User_Id-' . $currentuser->ID . ' Email-' . $currentuser->user_email );
				$session_id  = $pass2login->create_session();
				$redirect_to = $pass2login->mo2f_get_redirect_url();
				$error       = $this->miniorange_initiate_2nd_factor( $currentuser, $redirect_to, $session_id );
				return $error;
			}
		}

		/**
		 * It will initiate 2nd factor
		 *
		 * @param object $currentuser It will carry the current user detail .
		 * @param string $redirect_to It will carry the redirect url .
		 * @param string $session_id_encrypt It will carry the session id .
		 * @return string
		 */
		public function miniorange_initiate_2nd_factor( $currentuser, $redirect_to = '', $session_id_encrypt = null ) {
			// Emergency escape hatch: lets an admin who's locked out restore password-only
			// login by defining this in wp-config.php (FTP/hosting file-manager access is
			// enough -- no working login required), without needing to have enabled
			// anything in advance. See the "Help, I'm locked out" FAQ entry in readme.txt.
			if ( defined( 'MO2F_DISABLE_2FA_ENFORCEMENT' ) && MO2F_DISABLE_2FA_ENFORCEMENT ) {
				return $currentuser;
			}
			global $mo2fdb_queries, $mo2f_mo_wpns_utility, $mo2f_onprem_cloud_obj;
			$pass2login = new Miniorange_Password_2Factor_Login();
			MO2f_Utility::mo2f_debug_file( 'MO initiate 2nd factor User_IP-' . $mo2f_mo_wpns_utility->get_client_ip() . ' User_Id-' . $currentuser->ID . ' Email-' . $currentuser->user_email );
			MO2f_Utility::mo2f_start_session();
			if ( is_null( $session_id_encrypt ) ) {
				$session_id_encrypt = $pass2login->create_session();
			}
			$redirect_to = class_exists( 'UM_Functions' ) ? $pass2login->mo2f_redirect_url_for_um( $currentuser ) : $redirect_to;
			$remember_me = ! empty( $_POST['rememberme'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Value read from the WordPress login form submission.
			set_transient(
				$session_id_encrypt . 'mo2f_user_transaction_details',
				array(
					'session_id'   => $session_id_encrypt,
					'user_id'      => $currentuser->ID,
					'login_status' => 'PASSWORD_VALIDATED',
					'remember'     => $remember_me,
				),
				600
			);
			if ( $this->mo2f_check_if_twofa_is_enabled( $currentuser ) ) {
				$common_helper = new Mo2f_Common_Helper();
				if ( get_site_option( 'mo2f_enable_trusted_device' ) && $this->mo2f_is_trusted_device( $currentuser->ID ) ) {
					return $currentuser;
				}
				if ( apply_filters( 'mo2f_basic_plan_settings_filter', $mo2fdb_queries->check_alluser_limit_exceeded( $currentuser->ID ), 'is_user_limit_exceeded', array() ) ) {
					return $currentuser;
				}
				if ( false === get_site_option( 'mo2f_disable_inline_registration' ) ) {
					update_site_option( 'mo2f_disable_inline_registration', get_site_option( 'mo2f_inline_registration', 1 ) ? null : 1 );
				}
				if ( $common_helper->mo2f_is_2fa_set( $currentuser->ID ) ) { // checking if user has configured any 2nd factor method.
					$attributes = isset( $_POST['miniorange_rba_attribures'] ) ? sanitize_text_field( $_POST['miniorange_rba_attribures'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fetching browser attributes, doesn't require nonce verification.
					do_action(
						'mo2f_enterprise_plan_settings_action',
						'mo2f_check_rba_details',
						array(
							'user_id'     => $currentuser->ID,
							'attributes'  => $attributes,
							'session_id'  => $session_id_encrypt,
							'redirect_to' => $redirect_to,
						)
					);
					do_action(
						'mo2f_all_inclusive_plan_settings_action',
						'mo2f_check_remember_ip_details',
						array(
							'user_id'     => $currentuser->ID,
							'session_id'  => $session_id_encrypt,
							'redirect_to' => $redirect_to,
						)
					);
					$this->mo2f_remove_miniorange_auth_entries( $currentuser->ID ); // To do- remove this in next to next release.
					$mo2f_second_factor     = $mo2f_onprem_cloud_obj->mo2f_get_user_2ndfactor( $currentuser );
					$configure_array_method = $common_helper->mo2fa_return_methods_value( $currentuser->ID );
					if ( $common_helper->mo2f_check_mfa_details( $configure_array_method ) ) {
						$login_popup = new Mo2f_Login_Popup();
						update_site_option( 'mo2f_login_with_mfa_use', '1' );
						$login_popup->mo2fa_prompt_mfa_form_for_user( $configure_array_method, $session_id_encrypt, $redirect_to );
						exit;
					} else {
						$this->mo2f_select_method_for_login( $currentuser, $mo2f_second_factor, $session_id_encrypt, $redirect_to );
						// mo2f_select_method_for_login() always exits from within the dispatched
						// method handler's mo2f_prompt_2fa_login(); reaching this line means no
						// method handler ran, so fail explicitly instead of silently returning
						// null (which the authenticate filter chain would read as "no opinion"
						// and fall through to a generic, misleading auth-failure message).
						return new WP_Error( 'mo2f_no_method_handler', __( 'Unable to start two-factor authentication for this account. Please contact your site administrator.', 'miniorange-2-factor-authentication' ) );
					}
				} elseif ( ! get_site_option( 'mo2f_disable_inline_registration' ) ) {
					if ( get_site_option( 'mo2f_grace_period' ) && $common_helper->mo2f_is_grace_period_expired( $currentuser ) && MoWpnsConstants::GRACE_PERIOD_ACTION_BLOCK === $common_helper->mo2f_get_effective_graceperiod_action( $currentuser ) ) {
						$mo2fa_login_message = 'Your grace period to setup the 2FA has expired. Please contact site admin to unblock yourself.';
						$mo2fa_login_status  = MoWpnsConstants::MO2F_USER_BLOCKED_PROMPT;
						$login_popup         = new Mo2f_Login_Popup();
						$login_popup->mo2f_show_login_prompt_for_otp_based_methods( $mo2fa_login_message, $mo2fa_login_status, $currentuser, $redirect_to, $session_id_encrypt, '' );
						exit;
					} elseif ( get_site_option( 'mo2f_grace_period' ) && ! $common_helper->mo2f_is_grace_period_expired( $currentuser ) && MoWpnsConstants::GRACE_REMINDER_DASHBOARD_NOTICE === $common_helper->mo2f_get_grace_reminder_style() ) {
						$common_helper->mo2f_start_grace_period( $currentuser->ID );
						$user_details                 = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
						$user_details['login_status'] = 'MFA_SKIPPED';
						set_transient( $session_id_encrypt . 'mo2f_user_transaction_details', $user_details, 300 );
						$this->mo2fa_pass2login( $redirect_to, $user_details );
						exit;
					} else {
						$this->mo2f_start_inline_2fa( $currentuser, $redirect_to, $session_id_encrypt );
					}
				} else {
					return $currentuser;
				}
			} else {
				return $currentuser;
			}
		}

		/**
		 * True mandatory mode, unless MO2F_DISABLE_MAGIC_LINK_MANDATORY or the broader
		 * MO2F_DISABLE_2FA_ENFORCEMENT is set truthy in wp-config.php -- an escape hatch
		 * so a site can't be fully locked out of password login if outbound email breaks
		 * while mandatory mode is on. An admin reaching for the emergency switch shouldn't
		 * have to know there are two different constants for two different enforcement
		 * paths, so the broader one satisfies this narrower check too.
		 *
		 * @return string
		 */
		private function mo2f_magic_link_mode() {
			if ( ( defined( 'MO2F_DISABLE_MAGIC_LINK_MANDATORY' ) && MO2F_DISABLE_MAGIC_LINK_MANDATORY )
				|| ( defined( 'MO2F_DISABLE_2FA_ENFORCEMENT' ) && MO2F_DISABLE_2FA_ENFORCEMENT ) ) {
				return 'optional';
			}
			return get_site_option( 'mo2f_magic_link_login_mode', 'optional' );
		}

		/**
		 * @return string
		 */
		private function mo2f_magic_link_generic_message() {
			return __( 'If that account exists, a login link has been sent to its registered email address.', 'miniorange-2-factor-authentication' );
		}

		/**
		 * Enqueues the magic-link panel's JS/CSS on wp-login.php.
		 *
		 * @return void
		 */
		public function mo2f_magic_link_enqueue_assets() {
			if ( ! get_site_option( 'mo2f_enable_magic_link_login' ) ) {
				return;
			}
			wp_enqueue_style( 'mo2f-magic-link', plugins_url( 'includes/css/mo2f-magic-link.css', __DIR__ ), array(), MO2F_VERSION );
			wp_enqueue_script( 'mo2f-magic-link', plugins_url( 'includes/js/mo2f-magic-link.js', __DIR__ ), array(), MO2F_VERSION, true );
			wp_localize_script(
				'mo2f-magic-link',
				'mo2fMagicLink',
				array(
					'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( 'mo-two-factor-ajax-nonce' ),
					'isMandatory'    => 'mandatory' === $this->mo2f_magic_link_mode(),
					'sendingText'    => __( 'Sending...', 'miniorange-2-factor-authentication' ),
					'errorText'      => __( 'Something went wrong. Please try again.', 'miniorange-2-factor-authentication' ),
					'genericMessage' => $this->mo2f_magic_link_generic_message(),
				)
			);
		}

		/**
		 * Renders the "log in with a magic link" option on the standard login form.
		 * Behavior lives in mo2f_magic_link_enqueue_assets() and includes/js/mo2f-magic-link.js.
		 *
		 * @return void
		 */
		public function mo2f_render_magic_link_option() {
			if ( ! get_site_option( 'mo2f_enable_magic_link_login' ) ) {
				return;
			}
			$is_mandatory = 'mandatory' === $this->mo2f_magic_link_mode();
			?>
			<div id="mo2f_magic_link_wrap" class="mo2f-magic-link-wrap">
				<?php if ( ! $is_mandatory ) : ?>
					<p class="mo2f-magic-link-toggle-p">
						<a href="#" id="mo2f_magic_link_toggle"><?php esc_html_e( 'Email me a login link instead', 'miniorange-2-factor-authentication' ); ?></a>
					</p>
				<?php endif; ?>
				<div id="mo2f_magic_link_panel" class="mo2f-magic-link-panel" style="display:<?php echo $is_mandatory ? 'block' : 'none'; ?>;">
					<?php if ( $is_mandatory ) : ?>
						<p class="mo2f-magic-link-intro"><?php esc_html_e( 'Enter your username or email above, then request a login link:', 'miniorange-2-factor-authentication' ); ?></p>
					<?php else : ?>
						<label for="mo2f_magic_link_identifier" class="mo2f-magic-link-label"><?php esc_html_e( 'Username or Email', 'miniorange-2-factor-authentication' ); ?></label>
						<input type="text" id="mo2f_magic_link_identifier" class="input mo2f-magic-link-field" autocomplete="username" />
					<?php endif; ?>
					<input type="button" id="mo2f_magic_link_send" class="button button-primary mo2f-magic-link-send" value="<?php esc_attr_e( 'Send login link', 'miniorange-2-factor-authentication' ); ?>" />
					<p id="mo2f_magic_link_status" role="status" class="mo2f-magic-link-status" style="display:none;"></p>
				</div>
			</div>
			<?php
		}

		/**
		 * Hides the password field/Log In button when mandatory mode is active.
		 * UI only -- mo2f_block_password_login_if_mandatory() enforces it server-side.
		 *
		 * @return void
		 */
		public function mo2f_magic_link_mandatory_login_css() {
			if ( ! get_site_option( 'mo2f_enable_magic_link_login' ) ) {
				return;
			}
			if ( 'mandatory' !== $this->mo2f_magic_link_mode() ) {
				return;
			}
			?>
			<style>
				#loginform #user_pass,
				#loginform label[for="user_pass"],
				#loginform .forgetmenot,
				#loginform #wp-submit,
				#loginform p.submit,
				#loginform .user-pass-wrap { display: none !important; }
			</style>
			<?php
		}

		/**
		 * Rejects a successful password login when mandatory mode is active, so
		 * posting wp-login.php directly can't bypass the UI. A wrong password is
		 * left alone so WordPress's own invalid-credentials error still shows.
		 *
		 * @param \WP_User|\WP_Error|null $user     User if authenticated, WP_Error otherwise.
		 * @param string                  $username Username or email.
		 * @param string                  $password Password.
		 * @return \WP_User|\WP_Error|null
		 */
		public function mo2f_block_password_login_if_mandatory( $user, $username, $password ) {
			if ( empty( $password ) || ! ( $user instanceof \WP_User ) ) {
				return $user;
			}
			if ( ! get_site_option( 'mo2f_enable_magic_link_login' ) ) {
				return $user;
			}
			if ( 'mandatory' !== $this->mo2f_magic_link_mode() ) {
				return $user;
			}
			return new WP_Error(
				'mo2f_magic_link_required',
				__( '<strong>Error:</strong> Password login is disabled on this site. Please use the "Email me a login link" option on the login page.', 'miniorange-2-factor-authentication' )
			);
		}

		/**
		 * Handles a magic-link login request: looks up the account, generates a
		 * single-use token good for 15 minutes, and emails a login link. Always
		 * responds with the same generic message to avoid user enumeration.
		 * Rate-limited per IP.
		 *
		 * @param array $post $_POST data.
		 * @return void
		 */
		public function mo2f_request_magic_link( $post ) {
			global $mo2f_mo_wpns_utility;
			$generic_message = $this->mo2f_magic_link_generic_message();

			if ( ! get_site_option( 'mo2f_enable_magic_link_login' ) ) {
				wp_send_json_error( __( 'Magic link login is not enabled on this site.', 'miniorange-2-factor-authentication' ) );
				return;
			}

			$ip             = $mo2f_mo_wpns_utility->get_client_ip();
			$rate_limit_key = 'mo2f_magic_link_rl_' . md5( $ip );
			$attempts       = (int) get_transient( $rate_limit_key );
			if ( $attempts >= 5 ) {
				// Falls back to generic wording if the transient's expiry isn't readable this way
				// (e.g. an external object cache, which doesn't store it as an option).
				$expires_at        = (int) get_option( '_transient_timeout_' . $rate_limit_key );
				$remaining_minutes = $expires_at > time() ? (int) ceil( ( $expires_at - time() ) / MINUTE_IN_SECONDS ) : 0;
				if ( $remaining_minutes > 0 ) {
					$rate_limit_message = sprintf(
						/* translators: %d: minutes remaining until the rate limit resets */
						_n(
							'Too many login link requests from this network. Please wait %d minute and try again.',
							'Too many login link requests from this network. Please wait %d minutes and try again.',
							$remaining_minutes,
							'miniorange-2-factor-authentication'
						),
						$remaining_minutes
					);
				} else {
					$rate_limit_message = __( 'Too many login link requests from this network. Please wait a few minutes and try again.', 'miniorange-2-factor-authentication' );
				}
				wp_send_json_error( $rate_limit_message );
				return;
			}
			set_transient( $rate_limit_key, $attempts + 1, 10 * MINUTE_IN_SECONDS );

			$identifier = isset( $post['mo2f_magic_link_identifier'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_magic_link_identifier'] ) ) : '';
			if ( empty( $identifier ) ) {
				wp_send_json_success( $generic_message );
				return;
			}

			$user = is_email( $identifier ) ? get_user_by( 'email', $identifier ) : get_user_by( 'login', $identifier );
			if ( $user instanceof \WP_User ) {
				$token      = bin2hex( openssl_random_pseudo_bytes( 32 ) );
				$token_hash = hash( 'sha256', $token );
				$latest_key = 'mo2f_magic_link_latest_' . $user->ID;
				$previous   = get_transient( $latest_key );
				if ( $previous ) {
					delete_transient( 'mo2f_magic_link_' . $previous ); // Only the latest requested link should work.
				}
				set_transient( $latest_key, $token_hash, 15 * MINUTE_IN_SECONDS );
				set_transient( 'mo2f_magic_link_' . $token_hash, $user->ID, 15 * MINUTE_IN_SECONDS );

				$login_url = add_query_arg( 'mo2f_magic_link', $token, wp_login_url() );
				$subject   = sprintf(
					/* translators: %s: site name */
					__( 'Your login link for %s', 'miniorange-2-factor-authentication' ),
					get_bloginfo( 'name' )
				);
				$message  = '<p>' . esc_html__( 'Click the link below to log in. This link is single-use and expires in 15 minutes.', 'miniorange-2-factor-authentication' ) . '</p>';
				$message .= '<p><a href="' . esc_url( $login_url ) . '">' . esc_html__( 'Log in', 'miniorange-2-factor-authentication' ) . '</a></p>';
				$message .= '<p>' . esc_html__( "If you didn't request this, you can safely ignore this email.", 'miniorange-2-factor-authentication' ) . '</p>';
				MocURL::mo2f_send_cloud_email( $user->user_email, $subject, $message );
			}

			wp_send_json_success( $generic_message );
		}

		/**
		 * Verifies a magic-link token and signs the user in (or hands off to 2FA).
		 *
		 * @return void
		 */
		public function mo2f_handle_magic_link_login() {
			if ( isset( $_GET['mo2f_magic_link'] ) && 'expired' === $_GET['mo2f_magic_link'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only token lookup, not a state-changing action; the token itself is the credential.
				wp_die(
					esc_html__( 'This login link has expired or was already used. Please request a new one.', 'miniorange-2-factor-authentication' ),
					esc_html__( 'Link expired', 'miniorange-2-factor-authentication' ),
					array(
						'link_url'  => esc_url( wp_login_url() ),
						'link_text' => esc_html__( 'Back to login', 'miniorange-2-factor-authentication' ),
					)
				);
			}
			if ( ! isset( $_GET['mo2f_magic_link'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
				return;
			}
			$token     = sanitize_text_field( wp_unslash( $_GET['mo2f_magic_link'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
			$token_key = 'mo2f_magic_link_' . hash( 'sha256', $token );
			$user_id   = get_transient( $token_key );
			delete_transient( $token_key );
			if ( $user_id ) {
				delete_transient( 'mo2f_magic_link_latest_' . $user_id );
			}

			$user = $user_id ? get_userdata( $user_id ) : false;
			if ( ! $user ) {
				wp_safe_redirect( add_query_arg( 'mo2f_magic_link', 'expired', wp_login_url() ) );
				exit;
			}

			$result = $this->miniorange_initiate_2nd_factor( $user, admin_url() );
			if ( $result instanceof \WP_User ) {
				wp_set_current_user( $result->ID );
				wp_set_auth_cookie( $result->ID );
				do_action( 'wp_login', $result->user_login, $result ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
				wp_safe_redirect( admin_url() );
				exit;
			}
		}

		/**
		 * Checks if the 2FA is enabled for this user.
		 *
		 * @param object $currentuser Current user.
		 * @return bool
		 */
		public function mo2f_check_if_twofa_is_enabled( $currentuser ) {
			if ( $this->mo2f_is_twofa_required_for_user( $currentuser ) ) {
				return 1;
			}
			return self::mo2f_user_has_opted_in( $currentuser->ID ) ? 1 : 0;
		}

		/**
		 * Checks if the site's 2FA policy (roles, super admin, per-user rules) requires 2FA for this user.
		 *
		 * @param object $currentuser Current user.
		 * @return bool
		 */
		public function mo2f_is_twofa_required_for_user( $currentuser ) {
			if ( self::mo2f_is_user_excluded_from_2fa( $currentuser ) ) {
				return 0;
			}
			$roles             = (array) $currentuser->roles;
			$twofactor_enabled = 0;
			foreach ( $roles as $role ) {
				if ( (int) get_site_option( 'mo2fa_' . $role ) ) {
					$twofactor_enabled = 1;
					break;
				}
			}
			if ( 1 !== $twofactor_enabled && is_super_admin( $currentuser->ID ) && (int) get_site_option( 'mo2fa_superadmin' ) === 1 ) {
				$twofactor_enabled = 1;
			}
			return apply_filters( 'mo2f_basic_plan_settings_filter', $twofactor_enabled, 'is_twofa_enabled', array( 'user' => $currentuser ) );
		}

		/**
		 * Whether the user, or every role the user has, is excluded from 2FA in Access Rules.
		 *
		 * @param object $user User.
		 * @return bool
		 */
		public static function mo2f_is_user_excluded_from_2fa( $user ) {
			if ( ! $user || empty( $user->ID ) ) {
				return false;
			}
			$excluded_users = array_map( 'absint', (array) get_site_option( 'mo2f_excluded_users', array() ) );
			if ( in_array( (int) $user->ID, $excluded_users, true ) ) {
				return true;
			}
			$excluded_roles = array_map( 'strval', (array) get_site_option( 'mo2f_excluded_roles', array() ) );
			$roles = array_values( (array) $user->roles );
			return ! empty( $excluded_roles ) && ! empty( $roles ) && empty( array_diff( $roles, $excluded_roles ) );
		}

		/**
		 * Whether self-service 2FA is allowed and the user has set up 2FA on their own.
		 *
		 * @param int $user_id User id.
		 * @return bool
		 */
		public static function mo2f_user_has_opted_in( $user_id ) {
			global $mo2fdb_queries;
			return (int) get_site_option( 'mo2f_allow_user_optin' ) === 1 && $mo2fdb_queries->mo2f_user_has_completed_2fa_setup( $user_id );
		}

		/**
		 * Whether the current user may turn off 2FA they set up themselves.
		 *
		 * @param object $user User.
		 * @return bool
		 */
		public function mo2f_user_can_opt_out( $user ) {
			return $user && $user->ID && self::mo2f_user_has_opted_in( $user->ID ) && ! $this->mo2f_is_twofa_required_for_user( $user );
		}

		/**
		 * Returns the "Turn off two-factor authentication" form for users who opted in.
		 *
		 * @param string $redirect_to Where to return after turning 2FA off.
		 * @return string
		 */
		public function mo2f_get_optout_form_html( $redirect_to ) {
			$user = wp_get_current_user();
			if ( ! $this->mo2f_user_can_opt_out( $user ) ) {
				return '';
			}
			return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mo2f-optout-form" onsubmit="return confirm(\'' . esc_js( __( 'Turn off two-factor authentication for your account?', 'miniorange-2-factor-authentication' ) ) . '\');">'
				. '<input type="hidden" name="action" value="mo2f_user_optout" />'
				. '<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '" />'
				. wp_nonce_field( 'mo2f-user-optout', '_wpnonce', true, false )
				. '<button type="submit" class="button">' . esc_html__( 'Turn off two-factor authentication', 'miniorange-2-factor-authentication' ) . '</button>'
				. '</form>';
		}

		/**
		 * Removes miniOrange authenticator entries from the database.
		 *
		 * @param int $user_id User id.
		 * @return void
		 */
		public function mo2f_remove_miniorange_auth_entries( $user_id ) {
			global $mo2fdb_queries;
			if ( $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_miniOrangeSoftToken_config_status', $user_id ) || $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_miniOrangeQRCodeAuthentication_config_status', $user_id ) || $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_miniOrangePushNotification_config_status', $user_id ) ) {
				$mo2fdb_queries->mo2f_delete_user_details( $user_id );
			}
		}
		/**
		 * Starts inline flow.
		 *
		 * @param object $currentuser Current user.
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id_encrypt Session id.
		 * @return void
		 */
		public function mo2f_start_inline_2fa( $currentuser, $redirect_to, $session_id_encrypt ) {
			global $mo2fdb_queries, $mo2f_mo_wpns_utility;
			$lockout_remaining = $mo2f_mo_wpns_utility->mo2f_get_login_lockout_remaining( $currentuser->ID );
			if ( $lockout_remaining > 0 ) {
				$login_popup = new Mo2f_Login_Popup();
				$login_popup->mo2f_show_lockout_page( $lockout_remaining );
				exit;
			}
			$common_helper = new Mo2f_Common_Helper();
			if ( get_user_meta( $currentuser->ID, 'mo2f_user_profile_set', true ) ) {
				$selected_method = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $currentuser->ID );
				$inline_popup    = new Mo2f_Common_Helper();
				$show_method     = $inline_popup->mo2f_get_object( $selected_method );
				$show_method->mo2f_prompt_2fa_setup_inline( $session_id_encrypt, $redirect_to, $currentuser->ID, '' );
			} else {
				$common_helper->mo2fa_inline( $currentuser, $redirect_to, $session_id_encrypt );
			}
			exit;
		}

		/**
		 * Calls to google authentication validation function in inline.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_start_setup_2fa_dashboard( $post ) {
			$common_helper = new Mo2f_Common_Helper();
			$common_helper->mo2f_ilvn();
			$auth_method      = isset( $post['auth_method'] ) ? sanitize_text_field( wp_unslash( $post['auth_method'] ) ) : '';
			$request_type     = isset( $post['requesttype'] ) ? sanitize_text_field( wp_unslash( $post['requesttype'] ) ) : '';
			$auth_method      = MoWpnsConstants::mo2f_convert_method_name( $auth_method, 'pascal_to_cap' );
			if ( ! Mo2f_Common_Helper::mo2f_is_method_allowed_for_user( get_current_user_id(), $auth_method ) ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::METHOD_TURNED_OFF ) );
				return;
			}
			$mo2f_plugin_root_fs     = dirname( __DIR__ );
			$whatsapp_premium_locked = ! file_exists( $mo2f_plugin_root_fs . DIRECTORY_SEPARATOR . 'handler' . DIRECTORY_SEPARATOR . 'class-mo2f-all-inclusive-premium-settings.php' );
			if ( $whatsapp_premium_locked && MoWpnsConstants::OTP_OVER_WHATSAPP === $auth_method && ! current_user_can( 'manage_options' ) ) {
				return;
			}
			if ( MoWpnsConstants::OUT_OF_BAND_EMAIL === $auth_method
				&& ! Miniorange_Authentication::mo2f_is_customer_registered() ) {
				wp_send_json_error(
					current_user_can( 'manage_options' )
						? MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ADD_MINIORANGE_ACCOUNT ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=mo_2fa_my_account' ) ) . '">' . esc_html__( 'Go to My Account', 'miniorange-2-factor-authentication' ) . '</a>'
						: MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS )
				);
				return;
			}
			$method_handler   = $common_helper->mo2f_get_object( $auth_method );
			$call_to_function = array( $method_handler, 'mo2f_prompt_2fa_' . $request_type . '_dashboard' );
				if ( ! is_object( $method_handler ) || ! is_callable( $call_to_function ) ) {
					wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS ) );
					return;
				}
			$pass2fa_login    = new Miniorange_Password_2Factor_Login();
			$session_id       = $pass2fa_login->create_session();
			if ( ! empty( $call_to_function ) ) {
				call_user_func( $call_to_function, $session_id );
			}
		}

		/**
		 * Selects the method for login.
		 *
		 * @param object $currentuser Current user.
		 * @param string $mo2f_second_factor Twofa method.
		 * @param string $session_id_encrypt Session id.
		 * @param string $redirect_to Redirection url.
		 * @return void
		 */
		public function mo2f_select_method_for_login( $currentuser, $mo2f_second_factor, $session_id_encrypt, $redirect_to ) {
			global $mo2f_mo_wpns_utility;
			$lockout_remaining = $mo2f_mo_wpns_utility->mo2f_get_login_lockout_remaining( $currentuser->ID );
			if ( $lockout_remaining > 0 ) {
				$login_popup = new Mo2f_Login_Popup();
				$login_popup->mo2f_show_lockout_page( $lockout_remaining );
				return;
			}
			$inline_popup  = new Mo2f_Common_Helper();
			$process_login = $inline_popup->mo2f_get_object( $mo2f_second_factor );
			$process_login->mo2f_prompt_2fa_login( $currentuser, $session_id_encrypt, $redirect_to );
		}

		/**
		 * Selects the mfa method.
		 *
		 * @param array $post Post value.
		 * @return void
		 */
		public function mo2f_select_mfa_method( $post ) {
			$session_id                   = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$mo2f_selected_mfactor_method = isset( $post['mo2f_selected_mfactor_method'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_selected_mfactor_method'] ) ) : '';
			$redirect_to                  = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : null;
			$common_helper                = new Mo2f_Common_Helper();
			$currentuser                  = $common_helper->mo2f_get_session_user_or_exit( $session_id );
			$this->mo2f_select_method_for_login( $currentuser, $mo2f_selected_mfactor_method, $session_id, $redirect_to );
			exit;
		}

		/**
		 * This will invoke on mobile validation
		 *
		 * @param string $post It will carry the post data .
		 * @return mixed
		 */
		public function mo2f_email_verification_success( $post ) {
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( $post['session_id'] ) : null;
			$twofa_status       = isset( $post['twofa_status'] ) ? sanitize_text_field( $post['twofa_status'] ) : '';
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( $post['redirect_to'] ) : null;
			$user_details       = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			$user_id            = isset( $user_details['user_id'] ) ? $user_details['user_id'] : null;
			$common_helper      = new Mo2f_Common_Helper();
			$error              = $common_helper->mo2f_is_validation_error( $user_details );
			if ( ! empty( $error ) ) {
				return $error;
			}
			if ( MoWpnsConstants::MO_2_FACTOR_PLUGIN_SETTINGS !== $twofa_status || get_transient( $session_id_encrypt . 'mo2f_is_kba_backup_configured' . $user_id ) ) {
				$inline_helper = new Mo2f_Common_Helper();
				$inline_helper->mo2f_inline_setup_success( $user_details, $redirect_to, $session_id_encrypt );
			} else {
				if ( get_site_option( 'mo2f_remember_device' ) ) {
					do_action(
						'mo2f_enterprise_plan_settings_action',
						'mo2f_remember_device_details',
						array(
							'user_id'     => $user_id,
							'session_id'  => $session_id_encrypt,
							'redirect_to' => $redirect_to,
						)
					);
				}
				$remember_ip_configurations = (array) get_site_option( 'mo2f_remember_ip_configurations' );
				if ( isset( $remember_ip_configurations['mo2f_remember_ip_feature'] ) && $remember_ip_configurations['mo2f_remember_ip_feature'] ) {
					do_action(
						'mo2f_all_inclusive_plan_settings_action',
						'mo2f_remember_ip_details',
						array(
							'user_id'       => $user_id,
							'session_id'    => $session_id_encrypt,
							'redirect_to'   => $redirect_to,
							'rem_ip_choice' => isset( $remember_ip_configurations['mo2f_give_rem_ip_choice'] ) ? $remember_ip_configurations['mo2f_give_rem_ip_choice'] : 0,
						)
					);
				}
				$this->mo2fa_pass2login( $redirect_to, $user_details );
			}
			exit;
		}

		/**
		 * Handles Skip 2 Factor flow.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_skip_2fa_setup( $post ) {
			global $mo2fdb_queries;
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			$user_details       = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			$user_id            = isset( $user_details['user_id'] ) ? $user_details['user_id'] : null;
			if ( ! $user_id || ! get_user_by( 'id', $user_id ) ) {
				( new Mo2f_Common_Helper() )->mo2f_exit_on_expired_session();
			}
			$common_helper           = new Mo2f_Common_Helper();
			$common_helper->mo2f_start_grace_period( $user_id );
			$currentuser             = get_user_by( 'id', $user_id );
			$mo2f_configured_method  = $user_id ? $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $user_id ) : '';
			if ( $user_id && empty( $mo2f_configured_method ) && get_site_option( 'mo2f_grace_period' ) && ! $common_helper->mo2f_is_grace_period_expired( $currentuser ) ) {
				$user_details['login_status'] = 'MFA_SKIPPED';
				set_transient( $session_id_encrypt . 'mo2f_user_transaction_details', $user_details, 300 );
				$this->mo2fa_pass2login( $redirect_to, $user_details );
			}
		}

		/**
		 * This will invoke email verification failed.
		 *
		 * @param string $post It will carry the post data .
		 * @return void
		 */
		public function mo2f_email_verification_failed( $post ) {
			MO2f_Utility::mo2f_debug_file( 'MO QR-code/push notification auth denied.' );
			$_SESSION['email_transaction_denied_error'] = 'Your transaction has been denied!';
		}

		/**
		 * Signs in miniOrange user.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_download_backup_codes_inline( $post ) {
			$backups       = isset( $post['mo2f_inline_backup_codes'] ) ? sanitize_text_field( wp_unslash( $post['mo2f_inline_backup_codes'] ) ) : '';
			$codes         = explode( ',', $backups );
			$session_id    = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$common_helper = new Mo2f_Common_Helper();
			$user_id       = $common_helper->mo2f_get_session_user_or_exit( $session_id )->ID;
			MO2f_Utility::mo2f_download_backup_codes( $user_id, $codes );
		}

		/**
		 * Finishe inline and logs in.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_finish_inline_and_login( $post ) {
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : null;
			$user_details       = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			if ( empty( $user_details ) || empty( $user_details['user_id'] ) ) {
				wp_safe_redirect( wp_login_url() );
				exit;
			}
			$this->mo2fa_pass2login( $redirect_to, $user_details, true );
			exit;
		}
	}
	new Mo2f_Main_Handler();
}
