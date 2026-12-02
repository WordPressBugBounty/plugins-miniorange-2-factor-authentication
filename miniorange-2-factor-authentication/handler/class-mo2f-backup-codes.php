<?php
/**
 * This file is part of reconfigure link feature.
 *
 * @package miniOrange-2-factor-authentication/handler
 */

namespace TwoFA\Handler;

use TwoFA\Handler\Twofa\MO2f_Utility;
use TwoFA\Helper\Mo2f_Login_Popup;
use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Helper\MoWpnsMessages;
use TwoFA\Helper\Mo2f_Common_Helper;
use WP_REST_Request;
use TwoFA\Handler\Twofa\Miniorange_Authentication;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'Mo2f_Backup_Codes' ) ) {
	/**
	 * Class Mo2f_Backup_Codes
	 */
	class Mo2f_Backup_Codes {

		/**
		 * This will validate or Use the backcode
		 *
		 * @param string $post It will carry the post data .
		 * @return void
		 */
		public function mo2f_use_backup_codes( $post ) {
			$session_id_encrypt  = isset( $post['session_id'] ) ? sanitize_text_field( $post['session_id'] ) : null;
			$redirect_to         = isset( $post['redirect_to'] ) ? esc_url_raw( $post['redirect_to'] ) : null;
			$login_method        = isset( $post['login_method'] ) ? sanitize_text_field( $post['login_method'] ) : '';
			$mo2fa_login_message = __( 'Please provide your backup codes.', 'miniorange-2-factor-authentication' );
			$this->mo2f_call_backup_code_validation_form( $mo2fa_login_message, $redirect_to, $session_id_encrypt, $login_method );
		}


		/**
		 * Creates and send backup codes on email.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_send_backup_codes( $post ) {
			global $mo2fdb_queries;
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			$session_id         = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$mo2fa_login_status = isset( $post['login_status'] ) ? sanitize_text_field( wp_unslash( $post['login_status'] ) ) : '';
			$mo2fa_login_method = isset( $post['login_method'] ) ? sanitize_text_field( wp_unslash( $post['login_method'] ) ) : '';
			$common_helper      = new Mo2f_Common_Helper();
			$currentuser        = $common_helper->mo2f_get_session_user_or_exit( $session_id );
			$user_id            = $currentuser->ID;
			$mo2f_user_email    = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_email', $user_id ) ?? $currentuser->user_email;
			// Check before generating, not just before emailing -- generation overwrites the
			// user's stored codes, so a spammed click would invalidate them even when blocked.
			$rate_limit_error = $common_helper->mo2f_check_otp_send_allowed( null, $mo2f_user_email, $currentuser );
			if ( null !== $rate_limit_error ) {
				$rate_limit_error = json_decode( $rate_limit_error, true );
				$mo2f_message     = $rate_limit_error['message'];
			} else {
				$codes        = $this->mo2f_generate_local_backup_codes( $user_id );
				$codes        = apply_filters( 'mo2f_basic_plan_settings_filter', $codes, 'generate_backup_codes', array( 'user_id' => $currentuser->ID ) );
				$mo2f_message = $common_helper->mo2f_send_backcodes_on_email( $codes, $mo2f_user_email, $user_id );
			}
			$this->mo2f_show_backup_code_sent_message( $mo2f_message, $mo2fa_login_status, $currentuser, $redirect_to, $session_id, $mo2fa_login_method );
		}

		/**
		 * Generates and stores a fresh set of backup codes for the user.
		 *
		 * @param int $user_id User id to generate codes for.
		 * @return array Plaintext codes.
		 */
		public function mo2f_generate_local_backup_codes( $user_id ) {
			$codes  = array();
			$hashes = array();
			for ( $i = 0; $i < 8; $i++ ) {
				$code = '';
				for ( $j = 0; $j < 10; $j++ ) {
					$code .= (string) random_int( 0, 9 );
				}
				$codes[]  = $code;
				$hashes[] = wp_hash_password( $code );
			}
			update_user_meta( $user_id, 'mo2f_backup_codes', $hashes );
			return $codes;
		}

		/**
		 * Validates and consumes a submitted backup code.
		 *
		 * @param string $submitted_code Code entered by the user.
		 * @param int    $user_id User id.
		 * @return bool
		 */
		public function mo2f_validate_local_backup_code( $submitted_code, $user_id ) {
			$submitted_code = trim( (string) $submitted_code );
			if ( '' === $submitted_code ) {
				return false;
			}
			$hashes = get_user_meta( $user_id, 'mo2f_backup_codes', true );
			if ( empty( $hashes ) || ! is_array( $hashes ) ) {
				return false;
			}
			foreach ( $hashes as $index => $hash ) {
				if ( wp_check_password( $submitted_code, $hash ) ) {
					unset( $hashes[ $index ] );
					update_user_meta( $user_id, 'mo2f_backup_codes', array_values( $hashes ) );
					return true;
				}
			}
			return false;
		}

		/**
		 * This function will invoke for back up code validation
		 *
		 * @param string $post It will carry the post data .
		 * @return void
		 */
		public function mo2f_validate_backup_codes( $post ) {
			global $mo2fdb_queries;
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( $post['session_id'] ) : null;
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( $post['redirect_to'] ) : null;
			$mo2f_backup_code   = isset( $post['mo2f_backup_code'] ) ? sanitize_text_field( $post['mo2f_backup_code'] ) : null;
			$twofa_method       = isset( $post['twofa_method'] ) ? sanitize_text_field( $post['twofa_method'] ) : '';
			$common_helper      = new Mo2f_Common_Helper();
			$currentuser_id     = $common_helper->mo2f_get_current_user_id( $session_id_encrypt );
			if ( is_null( $currentuser_id ) ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::INVALID_SESSION ) );
				return;
			}
			global $mo2f_mo_wpns_utility;
			$lockout_remaining = $mo2f_mo_wpns_utility->mo2f_get_login_lockout_remaining( $currentuser_id );
			if ( $lockout_remaining > 0 ) {
				wp_send_json_error(
					array(
						'status'    => MoWpnsConstants::MO2F_ACCOUNT_LOCKED,
						'remaining' => $lockout_remaining,
					)
				);
				return;
			}
			$mo2f_user_email = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_email', $currentuser_id );
			$this->mo2f_handle_backupcode_validation( $mo2f_backup_code, $currentuser_id, $redirect_to, $session_id_encrypt, $mo2f_user_email, $twofa_method );
		}

		/**
		 * Shows backup code sent message.
		 *
		 * @param string $mo2f_message Message.
		 * @param string $mo2fa_login_status Login status.
		 * @param object $currentuser Current user.
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id Session ID.
		 * @param string $mo2fa_login_method Twofa method.
		 * @return void
		 */
		public function mo2f_show_backup_code_sent_message( $mo2f_message, $mo2fa_login_status, $currentuser, $redirect_to, $session_id, $mo2fa_login_method ) {
			$common_helper  = new Mo2f_Common_Helper();
			$method_handler = $common_helper->mo2f_get_object( $mo2fa_login_method );
			$method_handler->mo2f_show_login_prompt( $mo2f_message, $mo2fa_login_status, $currentuser, $redirect_to, $session_id );
		}

		/**
		 * Shows error prompt at login.
		 *
		 * @param string $mo2fa_login_message Login message.
		 * @param object $current_user Current user.
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id Session id.
		 * @param string $twofa_method Twofa method.
		 * @return void
		 */
		public function mo2f_show_error_prompt( $mo2fa_login_message, $current_user, $redirect_to, $session_id, $twofa_method ) {
			$login_popup        = new Mo2f_Login_Popup();
			$mo2fa_login_status = MoWpnsConstants::MO2F_ERROR_MESSAGE_PROMPT;
			$skeleton_values    = $login_popup->mo2f_twofa_login_prompt_skeleton_values( $mo2fa_login_message, $mo2fa_login_status, null, null, $current_user->ID, '', '', $session_id );
			$html               = $login_popup->mo2f_get_twofa_skeleton_html( $mo2fa_login_status, $mo2fa_login_message, '', $session_id, $skeleton_values, $twofa_method, '' );
			$html              .= $login_popup->mo2f_get_validation_popup_script( '', $twofa_method, '', '' );
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}

		/**
		 * Calls to backup code validation form.
		 *
		 * @param string $mo2fa_login_message Login message.
		 * @param string $redirect_to Redirection Url.
		 * @param string $session_id_encrypt Session ID.
		 * @param string $login_method Twofa method.
		 * @return void
		 */
		public function mo2f_call_backup_code_validation_form( $mo2fa_login_message, $redirect_to, $session_id_encrypt, $login_method ) {
			$login_popup   = new Mo2f_Login_Popup();
			$common_helper = new Mo2f_Common_Helper();
			$user_id       = $common_helper->mo2f_get_session_user_or_exit( $session_id_encrypt )->ID;
			$common_helper->mo2f_echo_js_css_files();
			$mo2fa_login_status = MoWpnsConstants::MO_2_FACTOR_USE_BACKUP_CODES;
			$skeleton_values    = $login_popup->mo2f_twofa_login_prompt_skeleton_values( $mo2fa_login_message, $mo2fa_login_status, null, null, $user_id, '', '', $session_id_encrypt );
			$html               = $login_popup->mo2f_twofa_authentication_login_prompt( $mo2fa_login_status, $mo2fa_login_message, $redirect_to, $session_id_encrypt, $skeleton_values, $login_method );
			$html              .= $common_helper->mo2f_get_hidden_forms_login( $redirect_to, $session_id_encrypt, $mo2fa_login_status, $mo2fa_login_message, $login_method, $user_id );
			$html              .= $common_helper->mo2f_get_hidden_script_login();
			$html              .= $this->mo2f_get_validation_hidden_form( $redirect_to, $session_id_encrypt );
			$html              .= $this->mo2f_get_login_script();
			echo $html;// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped the necessary in the definition.
			exit;
		}

		/**
		 * Gets hidden for validation success.
		 *
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id Session id.
		 * @return string
		 */
		public function mo2f_get_validation_hidden_form( $redirect_to, $session_id ) {
			$html = '<form name="mo2f_backup_code_validation_form" method="post" action="" id="mo2f_backup_code_validation_form" style="display:none;">
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id ) . '"/>
			<input type="hidden" name="option" value="mo2f_backup_code_validation_success"/>
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
		</form>';
			return $html;
		}



		/**
		 * Gets the script for login.
		 *
		 * @return string
		 */
		public function mo2f_get_login_script() {
			$common_helper = new Mo2f_Common_Helper();
			$script        = '<script>' . $common_helper->mo2f_get_lockout_countdown_js() . 'jQuery("#mo2f_validate").click(function() {' . $common_helper->mo2f_show_loader() . '
				var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
				var ajaxurl = "' . esc_js( admin_url( 'admin-ajax.php' ) ) . '";
				var data = {
					action: "mo_two_factor_ajax",
					mo_2f_two_factor_ajax: "mo2f_validate_backup_codes",
					twofa_method: jQuery("input[name=\'mo2f_login_method\']").val(),
					redirect_to: jQuery("input[name=\'redirect_to\']").val(),
					session_id: jQuery("input[name=\'session_id\']").val(),
					mo2f_backup_code: jQuery("input[name=\'mo2f_backup_code\']").val(),
					nonce: nonce,
				};
				jQuery.post(ajaxurl, data, function(response) {
				' . $common_helper->mo2f_hide_loader() . '
					if (response.success) {
						jQuery("#mo2f_backup_code_validation_form").submit();
					} else {
						mo2f_show_message(response.data);
					}
				});
			});
			jQuery("input[name=\'mo2f_backup_code\']").keypress(function(e) {
				if (e.which === 13) {
					e.preventDefault();
					jQuery("#mo2f_validate").click();
				}
			});
		</script>';
			return $script;
		}

		/**
		 * Handles backup code validation.
		 *
		 * @param string $mo2f_backup_code Entered backup code.
		 * @param int    $currentuser_id User id.
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id_encrypt Session ID.
		 * @param string $mo2f_user_email User email.
		 * @param string $twofa_method Twofa method.
		 * @return void
		 */
		public function mo2f_handle_backupcode_validation( $mo2f_backup_code, $currentuser_id, $redirect_to, $session_id_encrypt, $mo2f_user_email, $twofa_method ) {
			do_action(
				'mo2f_basic_plan_settings_action',
				'handle_backupcode_validation',
				array(
					'user_id'     => $currentuser_id,
					'backup_code' => $mo2f_backup_code,
				)
			);
			if ( isset( $mo2f_backup_code ) ) {
				// Distinguish "no codes left" from "wrong code" -- and don't burn a login attempt
				// on it, since retrying can't fix having zero codes.
				$existing_codes = get_user_meta( $currentuser_id, 'mo2f_backup_codes', true );
				if ( empty( $existing_codes ) || ! is_array( $existing_codes ) ) {
					wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::USED_ALL_BACKUP_CODES ) );
					return;
				}
				$is_valid = $this->mo2f_validate_local_backup_code( $mo2f_backup_code, $currentuser_id );
				if ( $is_valid ) {
					// mo2f_validate_local_backup_code() already consumed only this one code, leaving
					// the rest of the set usable -- don't also wipe the user's whole 2FA config here,
					// that would strand the remaining codes by forcing a reconfigure on every use.
					$common_helper = new Mo2f_Common_Helper();
					$common_helper->mo2f_update_current_user_status( $session_id_encrypt );
					wp_send_json_success( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::BACKUPCODE_VALIDATED ) );
				} else {
					global $mo2f_mo_wpns_utility;
					$mo2f_mo_wpns_utility->mo2f_handle_attempt_validation( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::INVALID_BACKUPCODE ), $currentuser_id );
				}
			} else {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ENTER_BACKUP_CODES ) );
			}
		}

		/**
		 * Handles flow after successful backup code validation.
		 *
		 * @param array $post Post data.
		 * @return void
		 */
		public function mo2f_backup_code_validation_success( $post ) {
			$session_id_encrypt = isset( $post['session_id'] ) ? sanitize_text_field( wp_unslash( $post['session_id'] ) ) : '';
			$redirect_to        = isset( $post['redirect_to'] ) ? esc_url_raw( wp_unslash( $post['redirect_to'] ) ) : '';
			$user_details       = get_transient( $session_id_encrypt . 'mo2f_user_transaction_details' );
			// Just log the user in -- a valid backup code is a normal successful 2FA, not an
			// account-recovery event, and the user's other unused codes should stay usable.
			$pass2fa = new Mo2f_Main_Handler();
			$pass2fa->mo2fa_pass2login( $redirect_to, $user_details );
			exit;
		}
	}
	new Mo2f_Backup_Codes();
}
