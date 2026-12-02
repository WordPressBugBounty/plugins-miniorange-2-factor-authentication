<?php
/**
 * This file is contains functions related to KBA method.
 *
 * @package miniOrange-2-factor-authentication/handler
 */

namespace TwoFA\Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use TwoFA\Onprem\Mo2f_KBA_Handler;
use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Handler\Mo2f_Main_Handler;
use TwoFA\Handler\Mo2f_Backup_Codes;
use TwoFA\Handler\TwofaMethods\Mo2f_GOOGLEAUTHENTICATOR_Handler;
use TwoFA\Handler\Twofa\MO2f_Utility;
use TwoFA\Helper\MoWpnsMessages;
use TwoFA\Helper\MocURL;
use TwoFA\Helper\Mo2f_Inline_Popup;
use WP_Error;
use TwoFA\Traits\Instance;

if ( ! class_exists( 'Mo2f_Common_Helper' ) ) {
	/**
	 * Class Mo2f_Common_Helper
	 */
	class Mo2f_Common_Helper {

		use Instance;

		/**
		 * Class Mo2f_Common_Helper variable
		 *
		 * @var object
		 */
		private $login_form_url;

		/**
		 * Cunstructor for Mo2f_Common_Helper
		 */
		public function __construct() {
			$this->login_form_url = MoWpnsUtility::get_current_url();
			add_action( 'admin_notices', array( $this, 'mo2f_display_test_2fa_notification' ) );
		}
		/**
		 * Checks if a premium feature file exists for the given plan and returns a tooltip if not.
		 *
		 * @param mixed  $feature Type of premium feature used to identify the corresponding file.
		 * @param string $plan_name Name of the subscription plan used for displaying the upgrade tooltip.
		 * @return string
		 */
		public static function mo2f_check_plan( $feature, $plan_name ) {
			global $mo2f_dir_name;
			$filename   = 'class-mo2f-' . $feature . '-premium-settings.php';
			$basic_path = rtrim( $mo2f_dir_name, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR . 'handler' . DIRECTORY_SEPARATOR . $filename;
			if ( file_exists( $basic_path ) ) {
				return '';
			} else {
				return self::mo2f_get_premium_tooltip( $plan_name );
			}
		}
		/**
		 * Tooltip component for displaying the upgrade message.
		 *
		 * @param mixed $plan_name Name of the subscription plan used for displaying the upgrade tooltip.
		 * @return string
		 */
		public static function mo2f_get_premium_tooltip( $plan_name ) {
			$crown_badge = self::mo2f_get_addon_crown_badge_html();
			return '<span class="mo2f_premium_tooltip mo2f-premium-marker" role="note" tabindex="0">'
				. $crown_badge
				. '<span class="mo2f_premium_tooltiptext mo2f-premium-marker__tip">'
				. '<span class="mo2f_premium_header" onclick="upgradeLink()">' . esc_html( $plan_name ) . '</span>'
				. '<span class="mo2f_premium_body">' . esc_html( MoWpnsConstants::MO2F_PREMIUM_PLAN_DESCRIPTION ) . '</span>'
				. '</span></span>';
		}

		/**
		 * Emails the account owner when they change their own 2FA method, so
		 * they notice if someone else made the change. Deliberately only covers
		 * the self-service path -- when an admin sets a method on a user's
		 * behalf, mo2f_send_twofa_setup_link_on_email() (handler/user-profile-2fa-update.php)
		 * already emails that user a "your 2FA method has been set by site
		 * admin" message, so sending this too would duplicate it.
		 *
		 * @param int    $user_id User whose method changed.
		 * @param string $method  The 2FA method constant that was just set.
		 * @return void
		 */
		public static function mo2f_notify_user_2fa_method_changed( $user_id, $method ) {
			if ( ! get_site_option( 'mo2f_enable_2fa_change_alerts', 1 ) ) {
				return;
			}
			$user = get_userdata( $user_id );
			if ( ! $user || ! is_email( $user->user_email ) ) {
				return;
			}
			$method_label = MoWpnsConstants::mo2f_convert_method_name( $method, 'cap_to_small' );
			$subject      = sprintf(
				/* Translators: %s: site name. */
				__( 'Your two-factor authentication method was changed on %s', 'miniorange-2-factor-authentication' ),
				get_bloginfo( 'name' )
			);
			$message  = '<p>' . sprintf(
				/* Translators: 1: site name, 2: 2FA method name. */
				esc_html__( 'Your two-factor authentication method on %1$s was just changed to: %2$s.', 'miniorange-2-factor-authentication' ),
				esc_html( get_bloginfo( 'name' ) ),
				esc_html( $method_label )
			) . '</p>';
			$message .= '<p>' . esc_html__( "If you made this change, you can ignore this email. If you didn't make this change, your account may be compromised -- please contact your site administrator immediately.", 'miniorange-2-factor-authentication' ) . '</p>';
			MocURL::mo2f_send_cloud_email( $user->user_email, $subject, $message );
		}

		/**
		 * Emails the account owner when an administrator resets their 2FA
		 * configuration (see miniorange_reset_save_settings() in
		 * miniorange_2_factor_settings.php). This is the case that matters most:
		 * if an attacker gains admin access and strips a victim's 2FA to make
		 * the account easier to take over, the victim finds out immediately.
		 *
		 * @param int $user_id User whose 2FA was reset.
		 * @return void
		 */
		public static function mo2f_notify_user_2fa_reset_by_admin( $user_id ) {
			if ( ! get_site_option( 'mo2f_enable_2fa_change_alerts', 1 ) ) {
				return;
			}
			$user = get_userdata( $user_id );
			if ( ! $user || ! is_email( $user->user_email ) ) {
				return;
			}
			$subject  = sprintf(
				/* Translators: %s: site name. */
				__( 'Your two-factor authentication was reset on %s', 'miniorange-2-factor-authentication' ),
				get_bloginfo( 'name' )
			);
			$message  = '<p>' . sprintf(
				/* Translators: %s: site name. */
				esc_html__( 'Your two-factor authentication configuration on %s was just reset by a site administrator. You will be asked to set up a new 2FA method the next time you log in.', 'miniorange-2-factor-authentication' ),
				esc_html( get_bloginfo( 'name' ) )
			) . '</p>';
			$message .= '<p>' . esc_html__( "If you expected this, you can ignore this email. If you didn't expect it, please contact your site administrator to confirm it was intentional.", 'miniorange-2-factor-authentication' ) . '</p>';
			MocURL::mo2f_send_cloud_email( $user->user_email, $subject, $message );
		}

		/**
		 * @param int $user_id User ID.
		 * @return bool
		 */
		public static function mo2f_user_role_allows_self_service_reset( $user_id ) {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				return false;
			}
			$excluded_roles = (array) get_site_option( 'mo2f_reconfig_link_excluded_roles', array() );
			if ( empty( $excluded_roles ) ) {
				return true;
			}
			return empty( array_intersect( $user->roles, $excluded_roles ) );
		}

		/**
		 * @param int $user_id User ID.
		 * @return void
		 */
		public static function mo2f_notify_admin_self_service_reset( $user_id ) {
			if ( ! get_site_option( 'mo2f_enable_self_service_reset_admin_alert', 1 ) ) {
				return;
			}
			$user          = get_userdata( $user_id );
			$admin_email   = get_option( 'admin_email' );
			if ( ! $user || ! is_email( $admin_email ) ) {
				return;
			}
			$subject = sprintf(
				/* Translators: %s: site name. */
				__( 'A user reset their own two-factor authentication on %s', 'miniorange-2-factor-authentication' ),
				get_bloginfo( 'name' )
			);
			$message  = '<p>' . sprintf(
				/* Translators: 1: user login, 2: site name. */
				esc_html__( 'The user "%1$s" just reset their own two-factor authentication on %2$s using the self-service "Locked out?" email recovery link. They will be asked to set up a new 2FA method the next time they log in.', 'miniorange-2-factor-authentication' ),
				esc_html( $user->user_login ),
				esc_html( get_bloginfo( 'name' ) )
			) . '</p>';
			$message .= '<p>' . esc_html__( 'If this is unexpected, you may want to check in with the user and review the Compliance Log under Reports.', 'miniorange-2-factor-authentication' ) . '</p>';
			MocURL::mo2f_send_cloud_email( $admin_email, $subject, $message );
		}

		/**
		 * Small badge for paid-plan add-ons (crown mark).
		 *
		 * @return string
		 */
		public static function mo2f_get_addon_crown_badge_html() {
			$label = esc_attr__( 'Paid plan add-on', 'miniorange-2-factor-authentication' );
			return '<span class="mo2f-addon-crown-badge" role="img" aria-label="' . $label . '" title="' . $label . '">'
				. '<span class="mo2f-addon-crown-badge__icon" aria-hidden="true">&#x1F451;</span>'
				. '</span>';
		}

		/**
		 * Inline info icon with hover tooltip for settings fields.
		 *
		 * @param string $message Tooltip message.
		 * @return string
		 */
		public static function mo2f_get_info_tooltip_html( $message ) {
			return '<span class="mo2f_tooltip mo2f-field-info-tooltip" role="note" tabindex="0">'
				. '<span class="dashicons dashicons-info mo2f_info_tab" aria-hidden="true"></span>'
				. '<span class="mo2f_tooltiptext">' . esc_html( $message ) . '</span>'
				. '</span>';
		}

		/**
		 * Returns the handler object of a 2FA method, or stops with a generic error when
		 * that method does not support the requested action.
		 *
		 * @param string $selected_method Twofa method name.
		 * @param string $handler_method  Handler method the caller is about to call.
		 * @return object
		 */
		public function mo2f_get_object_with_method( $selected_method, $handler_method ) {
			$object = $this->mo2f_get_object( $selected_method );
			if ( ! method_exists( $object, $handler_method ) ) {
				if ( wp_doing_ajax() ) {
					wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS ) );
				}
				$error_prompt = new Mo2f_Login_Popup();
				$error_prompt->mo2f_show_login_prompt_for_otp_based_methods( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS ), MoWpnsConstants::MO2F_ERROR_MESSAGE_PROMPT, wp_get_current_user(), '', '', '' );
				exit;
			}
			return $object;
		}

		/**
		 * Returns the handler object of the given 2FA method.
		 *
		 * @param string $selected_method Method name.
		 * @return object
		 */
		public function mo2f_get_object( $selected_method ) {
			$allowed_methods = array_map(
				function ( $method ) {
					return strtoupper( str_replace( ' ', '', $method ) );
				},
				array_values( MoWpnsConstants::$mo2f_pascal_to_cap )
			);
			$normalized_method = str_replace( ' ', '', $selected_method );
			if ( ! in_array( strtoupper( $normalized_method ), $allowed_methods, true ) ) {
				if ( wp_doing_ajax() ) {
					wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS ) );
				}
				$error_prompt = new Mo2f_Login_Popup();
				$current_user = wp_get_current_user();
				$error_prompt->mo2f_show_login_prompt_for_otp_based_methods( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS ), MoWpnsConstants::MO2F_ERROR_MESSAGE_PROMPT, $current_user, '', '', '' );
				exit;
			}
			$class_name = 'TwoFA\Handler\TwofaMethods\Mo2f_' . $normalized_method . '_Handler';
			if ( class_exists( $class_name ) ) {
				return new $class_name();
			} else {
				if ( wp_doing_ajax() ) {
					wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS ) );
				}
				$error_prompt = new Mo2f_Login_Popup();
				$current_user = wp_get_current_user();
				$error_prompt->mo2f_show_login_prompt_for_otp_based_methods( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS ), MoWpnsConstants::MO2F_ERROR_MESSAGE_PROMPT, $current_user, '', '', '' );
				exit;
			}
		}

		/**
		 * Gets user from username.
		 *
		 * @param string $username Username.
		 * @return mixed
		 */
		public function mo2f_get_user( $username ) {
			$user = is_email( $username ) ? get_user_by( 'email', $username ) : get_user_by( 'login', $username );
			return $user;
		}

		/**
		 * Authenticates username and password.
		 *
		 * @param string $username Username.
		 * @param string $password Password.
		 * @param object $user User.
		 * @return mixed
		 */
		public function mo2f_wp_authenticate( $username, $password = '', $user = null ) {
			if ( is_email( $username ) ) {
				$current_user = wp_authenticate_email_password( $user, $username, $password );
			} else {
				$current_user = wp_authenticate_username_password( $user, $username, $password );
			}
			return $current_user;
		}

		/**
		 * Checks for validation error.
		 *
		 * @param array $user_details User details.
		 * @return mixed
		 */
		public function mo2f_is_validation_error( $user_details ) {
			if ( empty( $user_details ) || 'MFA_COMPLETED' !== $user_details['login_status'] ) {
				MO2f_Utility::mo2f_debug_file(
					'mo2f_is_validation_error - REJECTED. user_details_empty=' . ( empty( $user_details ) ? '1' : '0' )
					. ' login_status=' . ( empty( $user_details ) ? '(n/a)' : ( isset( $user_details['login_status'] ) ? $user_details['login_status'] : '(unset)' ) )
				);
				$error = new WP_Error();
				$error->add( 'invalid_request', '<strong>' . __( 'ERROR', 'miniorange-2-factor-authentication' ) . '</strong>: ' . __( 'Invalid Request. Please try again after some time.', 'miniorange-2-factor-authentication' ) );
				return $error;
			}
			MO2f_Utility::mo2f_debug_file( 'mo2f_is_validation_error - OK, login_status=MFA_COMPLETED, user_id=' . ( isset( $user_details['user_id'] ) ? $user_details['user_id'] : '(unset)' ) );
			return false;
		}

		/**
		 * Checks if the 2FA is set for this user.
		 *
		 * @param int $current_user_id user id.
		 * @return bool
		 */
		public function mo2f_is_2fa_set( $current_user_id ) {
			global $mo2fdb_queries;
			return MoWpnsConstants::MO_2_FACTOR_PLUGIN_SETTINGS === $mo2fdb_queries->mo2f_get_user_detail( 'mo_2factor_user_registration_status', $current_user_id );
		}

		/**
		 * Checks whether a 2FA configuration/rebind request is allowed to proceed.
		 * Once a user already has a 2FA method configured, the request must target that same
		 * method, and any attacker-supplied destination (email/phone) is discarded in favour of
		 * the address already on file, so an in-flight login challenge can never be used to rebind
		 * an existing factor to attacker-controlled material.
		 *
		 * @param int    $user_id User ID.
		 * @param string $twofa_method Requested method.
		 * @param string $otp_input Requested destination (email/phone), passed by reference so it can be nulled out.
		 * @return bool True if the request may proceed.
		 */
		public function mo2f_guard_2fa_configuration_request( $user_id, $twofa_method, &$otp_input = null ) {
			global $mo2fdb_queries;
			if ( ! $this->mo2f_is_2fa_set( $user_id ) ) {
				return true;
			}
			if ( $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $user_id ) !== $twofa_method ) {
				return false;
			}
			$otp_input = null; // Always deliver to the address/number already on file; ignore any attacker-supplied destination.
			return true;
		}

		/**
		 * Single choke point for every paid OTP/verification-link send in the plugin (called from
		 * `MO2f_Cloud_Onprem_Interface::send_otp_token()` and `::mo2f_send_link()`, which every
		 * caller — configuration, real login challenge, dashboard test-send, KBA, custom
		 * registration forms — funnels through). Layers three independent throttles so no single
		 * account, IP, or destination can be used to exhaust the site's paid SMS/Email quota, and a
		 * site-wide daily ceiling bounds worst-case loss even from a distributed attack.
		 *
		 * @param string $phone Destination phone number, if any.
		 * @param string $email Destination email address, if any.
		 * @param object $current_user Current user, if known.
		 * @return string|null JSON-encoded error response if the send should be blocked, null if allowed.
		 */
		public function mo2f_check_otp_send_allowed( $phone, $email, $current_user ) {
			$phone       = is_string( $phone ) ? trim( $phone ) : $phone;
			$email       = is_string( $email ) ? trim( $email ) : $email;
			$identifiers = array();
			if ( ! empty( $current_user ) && ! empty( $current_user->ID ) ) {
				$identifiers[] = 'user_' . $current_user->ID;
			}
			$identifiers[] = 'ip_' . MoWpnsUtility::get_client_ip();
			if ( ! empty( $phone ) ) {
				// Normalize to digits only so formatting differences (+1 234-567-8900 vs (123) 456-7890)
				// don't create separate rate-limit buckets for the same destination.
				$identifiers[] = 'dest_' . md5( preg_replace( '/\D+/', '', $phone ) );
			} elseif ( ! empty( $email ) ) {
				$identifiers[] = 'dest_' . md5( strtolower( $email ) );
			}
			foreach ( $identifiers as $identifier ) {
				if ( $this->mo2f_is_otp_send_rate_limited( $identifier ) ) {
					return wp_json_encode(
						array(
							'status'  => 'ERROR',
							'message' => __( 'Too many OTP requests. Please wait a while before trying again.', 'miniorange-2-factor-authentication' ),
						)
					);
				}
			}
			if ( $this->mo2f_is_otp_daily_cap_reached() ) {
				return wp_json_encode(
					array(
						'status'  => 'ERROR',
						'message' => __( 'The daily OTP send limit for this site has been reached. Please try again later or contact the site administrator.', 'miniorange-2-factor-authentication' ),
					)
				);
			}
			return null;
		}

		/**
		 * Throttles OTP sends per identifier: a short cooldown between requests plus a per-hour cap.
		 * The hourly counter is not a sliding/rolling log — each accepted request resets its transient's
		 * TTL to a fresh hour, so the count only stops growing (and the window only starts expiring)
		 * once a request is blocked; the block then lasts until an hour passes with no further attempts.
		 *
		 * @param string $identifier Rate-limit bucket key, e.g. 'user_123', 'ip_1.2.3.4', 'dest_<hash>'.
		 * @return bool True if the request should be blocked.
		 */
		private function mo2f_is_otp_send_rate_limited( $identifier ) {
			$cooldown_seconds = (int) apply_filters( 'mo2f_otp_send_cooldown_seconds', 15 );
			$hourly_cap       = (int) apply_filters( 'mo2f_otp_send_hourly_cap', 5 );
			$cooldown_key     = 'mo2f_otp_rl_cd_' . md5( $identifier );
			if ( false !== get_transient( $cooldown_key ) ) {
				return true;
			}
			set_transient( $cooldown_key, true, $cooldown_seconds );
			$hourly_key   = 'mo2f_otp_rl_hr_' . md5( $identifier );
			$hourly_count = (int) get_transient( $hourly_key );
			if ( $hourly_count >= $hourly_cap ) {
				return true;
			}
			set_transient( $hourly_key, $hourly_count + 1, HOUR_IN_SECONDS );
			return false;
		}

		/**
		 * Site-wide ceiling on total OTP sends per day, regardless of how many distinct
		 * accounts/IPs/destinations an attack is spread across. Filterable per site's own quota.
		 *
		 * @return bool True if today's global cap has been reached.
		 */
		private function mo2f_is_otp_daily_cap_reached() {
			$daily_cap = (int) apply_filters( 'mo2f_otp_send_daily_cap', 200 );
			$daily_key = 'mo2f_otp_rl_daily_' . gmdate( 'Y-m-d' );
			$count     = (int) get_transient( $daily_key );
			if ( $count >= $daily_cap ) {
				return true;
			}
			set_transient( $daily_key, $count + 1, DAY_IN_SECONDS );
			return false;
		}

		/**
		 * It will invoke after inline registration setup success
		 *
		 * @param string $user_details It will carry the user details value .
		 * @param string $redirect_to It will carry the redirect url .
		 * @param string $session_id It will carry the session id .
		 * @return void
		 */
		public function mo2f_inline_setup_success( $user_details, $redirect_to, $session_id ) {
			global $mo2fdb_queries;
			$backup_methods  = (array) get_site_option( 'mo2f_enabled_backup_methods' );
			$current_user_id = isset( $user_details['user_id'] ) ? $user_details['user_id'] : null;
			if ( get_site_option( 'mo2f_enable_backup_methods' ) ) {
				if ( in_array( 'backup_kba', $backup_methods, true ) && MoWpnsConstants::SECURITY_QUESTIONS !== $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $current_user_id ) && ! get_transient( $session_id . 'mo2f_is_kba_backup_configured' . $current_user_id ) ) {
					do_action(
						'mo2f_basic_plan_settings_action',
						'show_kba_registration_form',
						array(
							'user_id'     => $current_user_id,
							'redirect_to' => $redirect_to,
							'session_id'  => $session_id,
						)
					);
				}
				delete_transient( $session_id . 'mo2f_is_kba_backup_configured' . $current_user_id );

				if ( in_array( 'mo2f_back_up_codes', $backup_methods, true ) ) {
					$mo2f_user_email = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_email', $current_user_id );
					if ( empty( $mo2f_user_email ) ) {
						$currentuser     = get_user_by( 'id', $current_user_id );
						$mo2f_user_email = $currentuser->user_email;
					}
					$backup_code_handler = new Mo2f_Backup_Codes();
					$codes                = $backup_code_handler->mo2f_generate_local_backup_codes( $current_user_id );
					$codes                = apply_filters( 'mo2f_basic_plan_settings_filter', $codes, 'generate_backup_codes', array( 'user_id' => $current_user_id ) );
					$inline_popup = new Mo2f_Inline_Popup();
					$emailed      = $this->mo2f_send_backupcodes_inline( $current_user_id, $codes, $mo2f_user_email );
					$inline_popup->mo2f_show_generated_backup_codes_inline( $redirect_to, $session_id, $codes, $emailed );
				}
			}
			$pass2fa = new Mo2f_Main_Handler();
			$pass2fa->mo2fa_pass2login( $redirect_to, $user_details, true );
			exit;
		}

		/**
		 * Sends backup codes on users email.
		 *
		 * @param int    $user_id User id.
		 * @param mixed  $codes Backup codes.
		 * @param string $mo2f_user_email user email.
		 * @return bool Whether the codes were emailed.
		 */
		public function mo2f_send_backupcodes_inline( $user_id, $codes, $mo2f_user_email ) {
			$result = MO2f_Utility::mo2f_email_backup_codes( $codes, $mo2f_user_email );
			update_user_meta( $user_id, 'mo_backup_code_generated', 1 );
			update_user_meta( $user_id, 'mo_backup_code_screen_shown', 1 );
			return (bool) $result;
		}

		/**
		 * Get current user id from session id
		 *
		 * @param string $session_id Session Id.
		 * @return mixed
		 */
		public function mo2f_get_current_user_id( $session_id ) {
			$user_details = get_transient( $session_id . 'mo2f_user_transaction_details' );
			if ( is_array( $user_details ) && isset( $user_details['user_id'] ) ) {
				return $user_details['user_id'];
			}
			return null;
		}

		/**
		 * Returns the user tied to a 2FA login session, or ends the request when the session is missing or expired.
		 *
		 * @param string $session_id Session id.
		 * @return \WP_User
		 */
		public function mo2f_get_session_user_or_exit( $session_id ) {
			$user_id = $this->mo2f_get_current_user_id( $session_id );
			$user    = $user_id ? get_user_by( 'id', $user_id ) : false;
			if ( ! $user ) {
				$this->mo2f_exit_on_expired_session();
			}
			return $user;
		}

		/**
		 * Sends the user back to the login page (or returns a JSON error for AJAX) when the 2FA login session has expired.
		 *
		 * @return void
		 */
		public function mo2f_exit_on_expired_session() {
			if ( wp_doing_ajax() ) {
				wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::SESSION_EXPIRED ) );
			}
			wp_safe_redirect( add_query_arg( 'mo2f_session_expired', '1', wp_login_url() ) );
			exit;
		}

		/**
		 * Update current user status
		 *
		 * @param string $session_id Session id.
		 * @return void
		 */
		public function mo2f_update_current_user_status( $session_id ) {
			$user_details = get_transient( $session_id . 'mo2f_user_transaction_details' );
			if ( is_array( $user_details ) && isset( $user_details['login_status'] ) ) {
				$user_details['login_status'] = 'MFA_COMPLETED';
				set_transient( $session_id . 'mo2f_user_transaction_details', $user_details, 300 );
			}
			if ( is_array( $user_details ) && ! empty( $user_details['user_id'] ) ) {
				MoWpnsUtility::mo2f_reset_login_attempts( $user_details['user_id'] );
			}
		}

		/**
		 * Inline invoke 2fa
		 *
		 * @param object $currentuser It will carry the current user detail .
		 * @param string $redirect_to It will carry the redirect url .
		 * @param string $session_id It will carry the session id .
		 * @return void
		 */
		public function mo2fa_inline( $currentuser, $redirect_to, $session_id ) {
			global $mo2fdb_queries;
			$current_user_id = $currentuser->ID;
			$email           = $currentuser->user_email;
			$mo2fdb_queries->mo2f_update_user_details(
				$current_user_id,
				array(
					'user_registration_with_miniorange'   => 'SUCCESS',
					'mo2f_user_email'                     => $email,
					'mo_2factor_user_registration_status' => 'MO_2_FACTOR_INITIALIZE_TWO_FACTOR',
				)
			);
			$inline_popup = new Mo2f_Inline_Popup();
			$inline_popup->prompt_user_to_select_2factor_mthod_inline( $current_user_id, '', $redirect_to, $session_id );
			exit;
		}

		/**
		 * Removing the current activity
		 *
		 * @param string $session_id It will carry the session id .
		 * @return void
		 */
		public function mo2f_remove_current_activity( $session_id ) {
			global $mo2fdb_queries;
			$session_variables = array(
				'mo2f_1stfactor_status',
				'mo_2factor_login_status',
				'mo2f-login-qrCode',
				'mo2f_transactionId',
				'mo2f_login_message',
				'mo_2_factor_kba_questions',
				'mo2f_show_qr_code',
				'mo2f_google_auth',
				'mo2f_authy_keys',
				'mo2f_user_transaction_details',
			);

			MO2f_Utility::unset_session_variables( $session_variables, $session_id );
			TwoFAMoSessions::unset_session( 'mo2f_show_error_message' );
			TwoFAMoSessions::unset_session( 'mo2f_show_defult_login_form' );
			TwoFAMoSessions::unset_session( 'mo2f_change_error_message' );
			$key             = get_site_option( 'mo2f_encryption_key' );
			$session_id      = MO2f_Utility::decrypt_data( $session_id, $key );
			$session_id_hash = md5( $session_id );
			$mo2fdb_queries->save_user_login_details(
				$session_id_hash,
				array(
					'mo2f_login_message'        => '',
					'mo2f_1stfactor_status'     => '',
					'mo2f_transactionId'        => '',
					'mo_2_factor_kba_questions' => '',
					'ts_created'                => '',
				)
			);
		}

		/**
		 * This function will return the configured method value
		 *
		 * @param string $currentuserid It will carry the current user id .
		 * @return array
		 */
		public function mo2fa_return_methods_value( $currentuserid ) {
			global $mo2fdb_queries;
			$count_methods = $mo2fdb_queries->mo2f_get_user_configured_methods( $currentuserid );
			if ( ! empty( $count_methods ) && is_array( $count_methods ) && isset( $count_methods[0] ) && is_object( $count_methods[0] ) ) {
				$value = get_object_vars( $count_methods[0] );
			} else {
				$value = array();
			}
			$configured_methods_arr = array();
			foreach ( $value as $config_status_option => $config_status ) {
				if ( strpos( $config_status_option, 'config_status' ) ) {
					$config_status_string_array = explode( '_', $config_status_option );
					$config_method              = MoWpnsConstants::mo2f_convert_method_name( $config_status_string_array[1], 'pascal_to_cap' );
					if ( (int) $value[ $config_status_option ] ) {
						array_push( $configured_methods_arr, $config_method );
					}
				}
			}
			return $configured_methods_arr;
		}

		/**
		 * Sends backup codes on email.
		 *
		 * @param array  $codes Backup codes.
		 * @param string $mo2f_user_email User email.
		 * @param int    $user_id User ID.
		 * @return string
		 */
		public function mo2f_send_backcodes_on_email( $codes, $mo2f_user_email, $user_id ) {
			$result = MO2f_Utility::mo2f_email_backup_codes( $codes, $mo2f_user_email );
			if ( $result ) {
				$mo2fa_login_message = MoWpnsMessages::mo2f_get_message( MoWpnsMessages::BACKUP_CODES_SENT_SUCCESS );
				update_user_meta( $user_id, 'mo_backup_code_generated', 1 );
			} else {
				$mo2fa_login_message = MoWpnsMessages::mo2f_get_message( MoWpnsMessages::BACKUP_CODE_SENT_ERROR );
				update_user_meta( $user_id, 'mo_backup_code_generated', 0 );
			}
			return $mo2fa_login_message;
		}

		/**
		 * Checks if mfa enabled.
		 *
		 * @param array $configure_array_method Twofa methods.
		 * @return bool
		 */
		public function mo2f_check_mfa_details( $configure_array_method ) {
			return ( count( $configure_array_method ) > 1 ) && ( (int) get_site_option( 'mo2f_multi_factor_authentication' ) === 1 );
		}

		/**
		 * It is useful for grace period
		 *
		 * @param object $currentuser It will carry the current user .
		 * @return string
		 */
		public function mo2f_is_grace_period_expired( $currentuser ) {
			$grace_period_end = $this->mo2f_get_grace_period_end_time( $currentuser );
			return $grace_period_end && $grace_period_end <= time();
		}

		/**
		 * Starts the user's grace period clock if it has not started yet.
		 *
		 * @param int $user_id User ID.
		 * @return void
		 */
		public function mo2f_start_grace_period( $user_id ) {
			if ( $user_id && ! get_user_meta( $user_id, 'mo2f_grace_period_start_time', true ) ) {
				update_user_meta( $user_id, 'mo2f_grace_period_start_time', time() );
				update_user_meta( $user_id, 'mo2f_grace_period_start_utc', 1 );
			}
		}

		/**
		 * Returns the grace period start as a Unix timestamp, converting legacy
		 * values that were stored as site-local wall-clock minutes.
		 *
		 * @param int $user_id User ID.
		 * @return int Unix timestamp, or 0 if the grace period has not started.
		 */
		public function mo2f_get_grace_period_start_time( $user_id ) {
			$start_time = (int) get_user_meta( $user_id, 'mo2f_grace_period_start_time', true );
			if ( ! $start_time ) {
				return 0;
			}
			if ( ! get_user_meta( $user_id, 'mo2f_grace_period_start_utc', true ) ) {
				try {
					$local_time = new \DateTimeImmutable( gmdate( 'Y-m-d H:i:s', $start_time ), wp_timezone() );
					$start_time = $local_time->getTimestamp();
				} catch ( \Exception $e ) {
					$start_time = $start_time - (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
				}
				update_user_meta( $user_id, 'mo2f_grace_period_start_time', $start_time );
				update_user_meta( $user_id, 'mo2f_grace_period_start_utc', 1 );
			}
			return $start_time;
		}

		/**
		 * Returns when the user's grace period ends.
		 *
		 * @param \WP_User $currentuser User.
		 * @return int Unix timestamp, or 0 if the grace period has not started.
		 */
		public function mo2f_get_grace_period_end_time( $currentuser ) {
			$start_time = $this->mo2f_get_grace_period_start_time( $currentuser->ID );
			return $start_time ? $start_time + $this->mo2f_get_effective_grace_period_seconds( $currentuser ) : 0;
		}

		/**
		 * Returns the grace reminder style ('login_page' or 'dashboard_notice').
		 *
		 * @return string
		 */
		public function mo2f_get_grace_reminder_style() {
			return MoWpnsConstants::GRACE_REMINDER_DASHBOARD_NOTICE === get_site_option( 'mo2f_grace_reminder_style' ) ? MoWpnsConstants::GRACE_REMINDER_DASHBOARD_NOTICE : MoWpnsConstants::GRACE_REMINDER_LOGIN_PAGE;
		}

		/**
		 * Formats a grace period deadline in the site timezone.
		 *
		 * @param int $timestamp Unix timestamp.
		 * @return string
		 */
		public function mo2f_format_grace_deadline( $timestamp ) {
			return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
		}

		/**
		 * Returns the "set up 2FA by" message shown during the grace period.
		 *
		 * @param \WP_User $currentuser User.
		 * @return string
		 */
		public function mo2f_get_grace_deadline_message( $currentuser ) {
			$grace_period_end = $this->mo2f_get_grace_period_end_time( $currentuser );
			if ( ! $grace_period_end ) {
				return sprintf(
					/* translators: %s: grace period duration, e.g. "2 days". */
					__( 'You must set up two-factor authentication within %s.', 'miniorange-2-factor-authentication' ),
					human_time_diff( 0, $this->mo2f_get_effective_grace_period_seconds( $currentuser ) )
				);
			}
			return sprintf(
				/* translators: 1: deadline date and time, 2: time left, e.g. "2 days". */
				__( 'You must set up two-factor authentication by %1$s (%2$s left).', 'miniorange-2-factor-authentication' ),
				$this->mo2f_format_grace_deadline( $grace_period_end ),
				human_time_diff( time(), $grace_period_end )
			);
		}

		/**
		 * Resolves the grace period duration that applies to a user. If any of the
		 * user's roles has a per-role override configured (mo2f_role_grace_period_overrides),
		 * the longest such override is used; otherwise this falls back to the
		 * site-wide mo2f_grace_period_value/mo2f_grace_period_type default, so sites
		 * with no overrides configured see identical behaviour to before.
		 *
		 * @param \WP_User $currentuser User to resolve the grace period for.
		 * @return int Grace period, in seconds.
		 */
		public function mo2f_get_effective_grace_period_seconds( $currentuser ) {
			$role_overrides = get_site_option( 'mo2f_role_grace_period_overrides', array() );
			$role_overrides = is_array( $role_overrides ) ? $role_overrides : array();

			$longest_override_seconds = null;
			foreach ( (array) $currentuser->roles as $role ) {
				if ( empty( $role_overrides[ $role ]['value'] ) ) {
					continue;
				}
				$unit    = ( isset( $role_overrides[ $role ]['type'] ) && MoWpnsConstants::GRACE_PERIOD_UNIT_HOURS === $role_overrides[ $role ]['type'] ) ? HOUR_IN_SECONDS : DAY_IN_SECONDS;
				$seconds = (int) $role_overrides[ $role ]['value'] * $unit;
				if ( null === $longest_override_seconds || $seconds > $longest_override_seconds ) {
					$longest_override_seconds = $seconds;
				}
			}

			if ( null !== $longest_override_seconds ) {
				return $longest_override_seconds;
			}

			$grace_period = (int) get_site_option( 'mo2f_grace_period_value' );
			$unit         = ( MoWpnsConstants::GRACE_PERIOD_UNIT_HOURS === get_site_option( 'mo2f_grace_period_type' ) ) ? HOUR_IN_SECONDS : DAY_IN_SECONDS;
			return $grace_period * $unit;
		}

		/**
		 * Resolves which action applies once a user's grace period has expired
		 * ('enforce_2fa' or 'block_user_login'). If any of the user's roles has a
		 * per-role action override configured, the strictest one present
		 * (block_user_login) wins over a more lenient one — unlike the duration
		 * resolver above, this is a security decision, so a conflict between two
		 * of a user's roles should not silently under-enforce whichever role an
		 * admin deliberately locked down. Falls back to the site-wide
		 * mo2f_graceperiod_action default when no role override applies, so sites
		 * with no overrides configured see identical behaviour to before.
		 *
		 * @param \WP_User $currentuser User to resolve the action for.
		 * @return string 'enforce_2fa' or 'block_user_login'.
		 */
		public function mo2f_get_effective_graceperiod_action( $currentuser ) {
			$role_overrides = get_site_option( 'mo2f_role_grace_period_overrides', array() );
			$role_overrides = is_array( $role_overrides ) ? $role_overrides : array();

			$resolved_action = null;
			foreach ( (array) $currentuser->roles as $role ) {
				if ( empty( $role_overrides[ $role ]['action'] ) ) {
					continue;
				}
				$role_action = $role_overrides[ $role ]['action'];
				if ( MoWpnsConstants::GRACE_PERIOD_ACTION_BLOCK === $role_action ) {
					return MoWpnsConstants::GRACE_PERIOD_ACTION_BLOCK;
				}
				if ( MoWpnsConstants::GRACE_PERIOD_ACTION_ENFORCE_2FA === $role_action ) {
					$resolved_action = MoWpnsConstants::GRACE_PERIOD_ACTION_ENFORCE_2FA;
				}
			}

			if ( null !== $resolved_action ) {
				return $resolved_action;
			}

			return MoWpnsConstants::GRACE_PERIOD_ACTION_BLOCK === get_site_option( 'mo2f_graceperiod_action' ) ? MoWpnsConstants::GRACE_PERIOD_ACTION_BLOCK : MoWpnsConstants::GRACE_PERIOD_ACTION_ENFORCE_2FA;
		}

		/**
		 * Gets the previous screen for inline.
		 *
		 * @param int $user_id User id.
		 * @return string
		 */
		public function mo2f_get_previous_screen_for_inline( $user_id ) {
			return ! get_user_meta( $user_id, 'mo2f_user_profile_set', true ) ? 'mo2f_inline_form' : 'mo2f_login_form';
		}

		/**
		 * Go back link form.
		 *
		 * @param string $prev_screen Previous screen.
		 * @return string
		 */
		public function mo2f_go_back_link_form( $prev_screen ) {
			$html = '	<a href="#' . esc_attr( $prev_screen ) . '" style="color:#828783;text-decoration:none;">
			<span style="float:left;" class="text-with-arrow text-with-arrow-left" >
			<svg viewBox="0 0 448 512" role="img" class="icon" data-icon="long-arrow-alt-left" data-prefix="far" focusable="false" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="12">
			<path xmlns="http://www.w3.org/2000/svg" fill="currentColor" d="M107.515 150.971L8.485 250c-4.686 4.686-4.686 12.284 0 16.971L107.515 366c7.56 7.56 20.485 2.206 20.485-8.485v-71.03h308c6.627 0 12-5.373 12-12v-32c0-6.627-5.373-12-12-12H128v-71.03c0-10.69-12.926-16.044-20.485-8.484z"></path>
			</svg>' . esc_html__( 'Go Back', 'miniorange-2-factor-authentication' ) . '
			</span>
			</a>';
			return $html;
		}

		/**
		 * Back to inline registration form.
		 *
		 * @param string $session_id_encrypt Session id.
		 * @param string $redirect_to Redirection url.
		 * @return string
		 */
		public function mo2f_backto_inline_registration_form1( $session_id_encrypt, $redirect_to ) {
			$html = '<form name="f" id="mo2f_backto_inline_registration" method="post" action="' . esc_url( $this->login_form_url ) . '" class="mo2f_display_none_forms">
				<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
				<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
				<input type="hidden" name="option" value="miniorange2f_back_to_inline_registration"> 
				<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			</form>';
			return $html;
		}

		/**
		 * Back to mfa form.
		 *
		 * @param string $session_id_encrypt Session id.
		 * @param string $redirect_to Redirection url.
		 * @return string
		 */
		public function mo2f_backto_mfa_form( $session_id_encrypt, $redirect_to ) {
			$html = '		<form name="f" id="mo2f_backto_mfa_form" method="post" action="' . esc_url( $this->login_form_url ) . '" class="mo2f_display_none_forms">
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
			<input type="hidden" name="option" value="mo2f_back_to_mfa_screen"> 
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			</form>';
			return $html;
		}

		/**
		 * Back to mfa form.
		 *
		 * @param string $session_id_encrypt Session id.
		 * @param string $redirect_to Redirection url.
		 * @return string
		 */
		public function mo2f_backto_mfa_form1( $session_id_encrypt, $redirect_to ) {
			$html = '<form name="f" id="mo2f_backto_mfa_form" method="post" action="' . esc_url( $this->login_form_url ) . '" class="mo2f_display_none_forms">
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
			<input type="hidden" name="option" value="mo2f_back_to_mfa_screen"> 
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			</form>';
			return $html;
		}

		/**
		 * Back to login form.
		 *
		 * @return string
		 */
		public function mo2f_backto_login_form() {
			$html = '<form name="f" id="mo2f_backto_mo_loginform" method="post" action="' . esc_url( $this->login_form_url ) . '" class="mo2f_display_none_forms">
		</form>';
			return $html;
		}

		/**
		 * Back to 2FA validation screen.
		 *
		 * @param string $session_id_encrypt Session id.
		 * @param string $redirect_to Redirection url.
		 * @param string $twofa_method Twofa method.
		 * @return string
		 */
		public function mo2f_backto_2fa_validation_screen_form( $session_id_encrypt, $redirect_to, $twofa_method ) {
			$html = '<form name="f" id="mo2f_backto_2fa_validation" method="post" action="" class="mo2f_display_none_forms">
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
			<input type="hidden" name="option" value="mo2f_back_to_2fa_validation_screen"> 
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			<input type="hidden" name="twofa_method" value="' . esc_attr( $twofa_method ) . '"/>
	</form>';
			return $html;
		}

		/**
		 * Gets hiddedn forms at login.
		 *
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id_encrypt Session id.
		 * @param string $login_status Login status.
		 * @param string $login_message Login message.
		 * @param string $twofa_method Twofa method.
		 * @param int    $user_id User id.
		 * @return string
		 */
		public function mo2f_get_hidden_forms_login( $redirect_to, $session_id_encrypt, $login_status, $login_message, $twofa_method, $user_id ) {
			$html  = $this->mo2f_create_backup_form( $redirect_to, $session_id_encrypt, $login_status, $login_message, $twofa_method );
			$html .= $this->mo2f_backto_inline_registration_form( $session_id_encrypt, $redirect_to );
			$html .= $this->mo2f_backto_mfa_form( $session_id_encrypt, $redirect_to );
			$html .= $this->mo2f_backto_login_form();
			$html .= $this->mo2f_backto_2fa_validation_screen_form( $session_id_encrypt, $redirect_to, $twofa_method );
			$html .= $this->mo2f_get_reconfiguration_link_hidden_forms( $redirect_to, $session_id_encrypt, $twofa_method );
			$html .= $this->mo2f_get_admin_bypass_recovery_hidden_form( $redirect_to, $session_id_encrypt );
			$html .= apply_filters(
				'mo2f_premium_common_helper',
				'',
				'mo2f_get_backup_method_hidden_form',
				array(
					'redirect_to'        => $redirect_to,
					'session_id_encrypt' => $session_id_encrypt,
					'twofa_method'       => $twofa_method,
				)
			);
			$html .= apply_filters(
				'mo2f_premium_common_helper',
				'',
				'mo2f_get_rba_consent_hidden_form',
				array(
					'redirect_to'        => $redirect_to,
					'session_id_encrypt' => $session_id_encrypt,
					'user_id'            => $user_id,
				)
			);
			$html .= apply_filters(
				'mo2f_premium_common_helper',
				'',
				'mo2f_get_rem_ip_consent_hidden_form',
				array(
					'redirect_to'        => $redirect_to,
					'session_id_encrypt' => $session_id_encrypt,
					'user_id'            => $user_id,
				)
			);
			$html .= $this->mo2f_get_validation_success_form( $redirect_to, $session_id_encrypt, $user_id );
			return $html;
		}

		/**
		 * Gets hidden for validation success.
		 *
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id Session id.
		 * @param int    $current_user_id User id.
		 * @return string
		 */
		public function mo2f_get_validation_success_form( $redirect_to, $session_id, $current_user_id ) {
			global $mo2fdb_queries;
			$html = '<form name="mo2f_inline_otp_validated_form" method="post" action="" id="mo2f_inline_otp_validated_form" style="display:none;">
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id ) . '"/>
			<input type="hidden" name="option" value="mo2f_process_validation_success"/>
			<input type="hidden" name="twofa_status" value="' . esc_attr( $mo2fdb_queries->mo2f_get_user_detail( 'mo_2factor_user_registration_status', $current_user_id ) ) . '"/> 
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
		</form>';

			return $html;
		}

		/**
		 * Reconfiguration link hidden forms
		 *
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id_encrypt Session id.
		 * @param string $twofa_method Twofa method.
		 * @return string
		 */
		public function mo2f_get_reconfiguration_link_hidden_forms( $redirect_to, $session_id_encrypt, $twofa_method ) {
			$html = '<form name="f" id="mo2f_send_reconfig_link" method="post" action="" style="display:none;">
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '" />
			<input type="hidden" name="option" value="mo2f_send_reconfig_link">
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
			<input type="hidden" name="mo2f_login_method" value="' . esc_attr( $twofa_method ) . '"/>
		</form>';
			return $html;
		}

		/**
		 * Hidden form for administrator “complete login without 2FA” recovery (when site option is enabled).
		 *
		 * @param string $redirect_to        Redirect URL after login.
		 * @param string $session_id_encrypt Session id.
		 * @return string
		 */
		public function mo2f_get_admin_bypass_recovery_hidden_form( $redirect_to, $session_id_encrypt ) {
			if ( ! (int) get_site_option( 'mo2f_admin_login_bypass_2fa' ) ) {
				return '';
			}
			return '<form name="f" id="mo2f_admin_bypass_recovery_form" method="post" action="" style="display:none;">
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '" />
			<input type="hidden" name="option" value="mo2f_admin_recovery_login_bypass" />
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '" />
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '" />
		</form>';
		}

		/**
		 * Gets hidden script for login.
		 *
		 * @return string
		 */
		public function mo2f_get_hidden_script_login() {

			$script = '<script>jQuery("a[href=\'#mo2f_backup_option\']").click(function() {
				jQuery("#mo2f_backup").submit();
			});
			jQuery("a[href=\'#mo2f_backup_generate\']").click(function() {
				jQuery("#mo2f_create_backup_codes").submit();
			});
			jQuery("a[href=\'#mo2f_send_reconfig_link\']").click(function() {
				jQuery("#mo2f_send_reconfig_link").submit();
			});
			jQuery("a[href=\'#mo2f_admin_bypass_recovery\']").click(function() {
				if (jQuery("#mo2f_admin_bypass_recovery_form").length) {
					jQuery("#mo2f_admin_bypass_recovery_form").submit();
				}
			});
			jQuery("a[href=\'#kba_backup_method_link\']").click(function() {
				jQuery("#mo2f_backup_method_form").submit();
			});
			jQuery("a[href=\'#mo2f_validation_screen\']").click(function() {
				jQuery("#mo2f_backto_2fa_validation").submit();
			});
			jQuery("a[href=\'#mo2f_inline_form\']").click(function() {
				jQuery("#mo2f_backto_inline_registration").submit();
			});
			jQuery("a[href=\'#mo2f_mfa_form\']").click(function() {
				jQuery("#mo2f_backto_mfa_form").submit();
			});
			jQuery("#miniorange_trust_device_yes").click(function() {
				jQuery("#mo2f_trust_device_confirm_form").submit();
			});
			jQuery("#miniorange_trust_device_no").click(function() {
				jQuery("#mo2f_trust_device_cancel_form").submit();
			});
			jQuery("#mo2f_remember_ip_yes").click(function() {
				jQuery("#mo2f_remember_ip_confirm_form").submit();
			});
			jQuery("#mo2f_remember_ip_no").click(function() {
				jQuery("#mo2f_remember_ip_cancel_form").submit();
			});
			jQuery("a[href=\'#mo2f_login_form\']").click(function() {
			    jQuery("#mo2f_backto_mo_loginform").submit();
			});</script>';
			return $script;
		}

		/**
		 * Reconfiguration link hidden forms
		 *
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id_encrypt Session id.
		 * @param int    $user_id User id.
		 * @return string
		 */
		public function mo2f_get_hidden_forms_for_ooba( $redirect_to, $session_id_encrypt, $user_id ) {
			global $mo2fdb_queries;
			$html = '<form name="f" id="mo2f_mobile_validation_form" method="post" class="mo2f_display_none_forms">
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce"
				value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
				<input type="hidden" name="option" value="mo2f_email_verification_success">
				<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
				<input type="hidden" name="tx_type"/>
				<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
				<input type="hidden" name="twofa_status" value="' . esc_attr( $mo2fdb_queries->mo2f_get_user_detail( 'mo_2factor_user_registration_status', $user_id ) ) . '"/>    
			</form>
			<form name="f" id="mo2f_email_verification_failed_form" method="post" action="' . esc_url( wp_login_url() ) . '"
			class="mo2f_display_none_forms">
			<input type="hidden" name="option" value="mo2f_email_verification_failed">
			<input type="hidden" name="miniorange_inline_save_2factor_method_nonce"
				value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
			<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
			<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
		</form>';
			return $html;
		}

		/**
		 * This function used for creation of backup codes
		 *
		 * @param string $redirect_to redirect url.
		 * @param string $session_id_encrypt encrypted session id.
		 * @param string $login_status login status of user.
		 * @param string $login_message message used to show success/failed login actions.
		 * @param string $login_method login method of user.
		 * @return string
		 */
		public function mo2f_create_backup_form( $redirect_to, $session_id_encrypt, $login_status, $login_message, $login_method = '' ) {
			$html  = '<form name="f" id="mo2f_backup" method="post" action="" style="display:none;">
		<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '" />
		<input type="hidden" name="option" value="mo2f_use_backup_codes">
		<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '" />
		<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '" />
		<input type="hidden" name="login_method" value="' . esc_attr( $login_method ) . '" />
	</form>';
			$html .= '<form name="f" id="mo2f_create_backup_codes" method="post" action="" style="display:none;">
		<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '" />
		<input type="hidden" name="option" value="mo2f_send_backup_codes">
		<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '" />
		<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '" />
		<input type="hidden" name="login_method" value="' . esc_attr( $login_method ) . '" />
		<input type="hidden" name="login_status" value="' . esc_attr( $login_status ) . '" />
		<input type="hidden" name="login_message" value="' . wp_kses( $login_message, array( 'b' => array() ) ) . '" />
	</form>';
			return $html;
		}

		/**
		 * Back to login form.
		 *
		 * @return string
		 */
		public function mo2f_backto_login_form1() {
			$html = '<form name="f" id="mo2f_backto_mo_loginform" method="post" action="' . esc_url( $this->login_form_url ) . '" class="mo2f_display_none_forms">
			</form>';
			return $html;
		}

		/**
		 * Returns skeleton values for OTP Over SMS.
		 *
		 * @param int $user_id User ID.
		 * @return array
		 */
		public function mo2f_sms_common_skeleton( $user_id ) {
			global $mo2fdb_queries;
			$mo2f_user_phone = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_phone', $user_id );
			$user_phone      = $mo2f_user_phone ? $mo2f_user_phone : '';
			$skeleton        = array(
				'##input_field##'  => '<br><span class="mo2f_phone_field_label">' . esc_html__( 'Enter Your Phone', 'miniorange-2-factor-authentication' ) . '</span><br><br><input class="mo2f_phone_field mb-mo-4" type="text" name="mo2f_phone_email_telegram" id="mo2f_phone_field"
                                    value="' . esc_attr( $user_phone ) . '" pattern="' . esc_attr( MoWpnsConstants::PHONE_PATTERN ) . '"
                                    title="' . esc_attr__( 'Enter phone number without any space or dashes', 'miniorange-2-factor-authentication' ) . '"/>',
				'##instructions##' => '',
			);
			return $skeleton;
		}

		/**
		 * Returns skeleton values for OTP Over Email.
		 *
		 * @param int $user_id User ID.
		 * @return array
		 */
		public function mo2f_email_common_skeleton( $user_id ) {
			global $mo2fdb_queries;
			if ( ! $user_id && is_user_logged_in() ) {
				$user    = wp_get_current_user();
				$user_id = $user->ID;
			}
			$mo2f_user_email = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_email', $user_id );
			$email           = $mo2f_user_email ? $mo2f_user_email : get_user_by( 'id', $user_id )->user_email;
			$skeleton        = array(
				'##input_field##'  => '<br><div class="modal-body" style="height:auto;">
                                    <span class="mo2f_phone_field_label">' . esc_html__( 'Enter your Email:', 'miniorange-2-factor-authentication' ) . '</span>
                                    <input type ="text" class="mo2f_phone_field" pattern="' . esc_attr( MoWpnsConstants::EMAIL_PATTERN ) . '" name="mo2f_phone_email_telegram"  size="30" required value="' . esc_attr( $email ) . '"/><br>
                                    </div>',
				'##instructions##' => '',
			);
			return $skeleton;
		}

		/**
		 * Returns skeleton values for OTP Over WhatsApp.
		 *
		 * @param int $user_id User ID.
		 * @return array
		 */
		public function mo2f_whatsapp_common_skeleton( $user_id ) {
			global $mo2fdb_queries;
			$mo2f_user_phone = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_user_whatsapp', $user_id );
			$user_phone      = $mo2f_user_phone ? $mo2f_user_phone : '';
			$skeleton        = array(
				'##input_field##'  => '<br><span class="mo2f_phone_field_label" class="mo2f_middle_text"><i>' . esc_html__( 'Enter Your Phone', 'miniorange-2-factor-authentication' ) . ':</i></span><br><br>
				                    <input class="mo2f_phone_field mb-mo-4" type="text" name="mo2f_phone_email_telegram" id="mo2f_phone_field"
                                    value="' . esc_attr( $user_phone ) . '" pattern="' . esc_attr( MoWpnsConstants::PHONE_PATTERN ) . '"
                                    title="' . esc_attr__( 'Enter phone number without any space or dashes', 'miniorange-2-factor-authentication' ) . '"/>',
				'##instructions##' => '',
			);
			return $skeleton;
		}

		/**
		 * Gets script for dashboard.
		 *
		 * @return string
		 */
		public function mo2f_get_dashboard_script_for_otp_based_methods() {
			$common_helper = new Mo2f_Common_Helper();
			$script        = '<script>
			jQuery("#verify").click(function() {
			' . $common_helper->mo2f_show_loader() . '
				var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
				var data = {
					action: "mo_two_factor_ajax",
					mo_2f_two_factor_ajax: "mo2f_send_otp_for_configuration",
					mo2f_otp_based_method: jQuery("input[name=mo2f_otp_based_method]").val(),
					mo2f_phone_email_telegram: jQuery("input[name=mo2f_phone_email_telegram]").val(),
					mo2f_session_id: jQuery("input[name=mo2f_session_id]").val(),
					nonce: nonce,
				};
				jQuery.post(ajaxurl, data, function(response) {
				    ' . $common_helper->mo2f_hide_loader() . '
					if (response.success) {
						jQuery("#go_back_verify").css("display", "none");
						jQuery("#mo2f_validateotp_form").css("display", "block");
						jQuery("#verify").css("display", "none");
						jQuery("input[name=otp_token]").focus();
						mo2f_show_message(response.data);
					} else {
						mo2f_show_message(response.data);
					}
				});
			});

			jQuery("#validate").click(function() {
			   ' . $common_helper->mo2f_show_loader() . '
				var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
				var data = {
					action: "mo_two_factor_ajax",
					mo_2f_two_factor_ajax: "mo2f_validate_otp_for_configuration",
					mo2f_otp_based_method: jQuery("input[name=mo2f_otp_based_method]").val(),
					otp_token: jQuery("input[name=otp_token]").val(),
					mo2f_session_id: jQuery("input[name=mo2f_session_id]").val(),
					mo2f_phone_email_telegram: jQuery("input[name=mo2f_phone_email_telegram]").val(),
					nonce: nonce,
				};
				jQuery.post(ajaxurl, data, function(response) {
				    ' . $common_helper->mo2f_hide_loader() . '
					if (response.success) {
						jQuery("#mo2f_2factor_test_prompt_cross").submit();
					} else {
						mo2f_show_message(response.data);
					}
				});
			});
			</script>';
			return $script;
		}

		/**
		 * Gets script for otp based methods.
		 *
		 * @param string $twofa_flow Twofa flow.
		 * @return string
		 */
		public function mo2f_get_script_for_otp_based_methods( $twofa_flow ) {
			$call_to_function = array( $this, 'mo2f_get_validate_success_response_' . $twofa_flow . '_script' );
			$common_helper    = new Mo2f_Common_Helper();
			$script           = '<script>	jQuery(document).ready(function($){
				jQuery(function(){
				var ajaxurl = "' . admin_url( 'admin-ajax.php' ) . '";
				var selected_2FA_method = jQuery("input[name=mo2f_otp_based_method]").val();
				jQuery("#verify").click(function()
				{   
				' . $common_helper->mo2f_show_loader() . '
					var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
					var data = {
						"action"  : "mo_two_factor_ajax",
						"mo_2f_two_factor_ajax"  : "mo2f_send_otp_for_configuration",
						"mo2f_otp_based_method" : selected_2FA_method,
						"mo2f_phone_email_telegram" : jQuery("input[name=mo2f_phone_email_telegram]").val(),
						"mo2f_session_id"  : jQuery("input[name=mo2f_session_id]").val(),
						"nonce"  : nonce,	
					};
					jQuery.post(ajaxurl, data, function(response) {
					    ' . $common_helper->mo2f_hide_loader() . '
						if( response["success"] ){
							if( selected_2FA_method == "' . esc_js( MoWpnsConstants::OUT_OF_BAND_EMAIL ) . '"){
								jQuery("#showPushImage").css("display","block");
								jQuery("#verify").css("display","none");
								emailVerificationPoll();
							} else{
								jQuery("#go_back_verify").css("display","none");
								jQuery("#mo2f_validateotp_form").css("display","block");
								jQuery("#verify").css("display","none");
								jQuery("input[name=otp_token]").focus();
							}
							mo2f_show_message(response["data"]);
						}else if( ! response["success"] ){
							mo2f_show_message(response["data"]);
						}else{
							mo2f_show_message("Unknown error occured. Please try again!");
						}
					});
				});
			jQuery("#validate").click(function()
			{   ' . $common_helper->mo2f_show_loader() . '
				var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
					var data = {
						"action"  : "mo_two_factor_ajax",
						"mo_2f_two_factor_ajax"   : "mo2f_validate_otp_for_configuration",
						"mo2f_otp_based_method"  : jQuery("input[name=mo2f_otp_based_method]").val(),
						"otp_token"  : jQuery("input[name=otp_token]").val(),
						"mo2f_session_id"  : jQuery("input[name=mo2f_session_id]").val(),
						"mo2f_phone_email_telegram" : jQuery("input[name=mo2f_phone_email_telegram]").val(),
						"nonce"  : nonce,	
					};
				jQuery.post(ajaxurl, data, function(response) {
				    ' . $common_helper->mo2f_hide_loader() . '
					if( response["success"] ){
						' . call_user_func( $call_to_function ) . '
					}else if( ! response["success"] ){
						mo2f_show_message(response["data"]);
					}else{
						mo2f_show_message("Unknown error occured. Please try again!");
					}
				});
			});
			jQuery(\'#mo2f_next_step3\').css(\'display\',\'none\');	
		});
	});</script>';
			return $script;
		}
		/**
		 * Gets script response for dashboard.
		 *
		 * @return string
		 */
		public function mo2f_get_validate_success_response_dashboard_script() {
			$script = 'jQuery("#mo2f_2factor_test_prompt_cross").submit();';
			return $script;
		}

		/**
		 * Gets script respnse for inline.
		 *
		 * @return string
		 */
		public function mo2f_get_validate_success_response_inline_script() {
			$script = 'jQuery("#mo2f_inline_otp_validated_form").submit();';
			return $script;
		}

		/**
		 * Get hidden forms for dashboard.
		 *
		 * @return string
		 */
		public function mo2f_get_dashboard_hidden_forms() {
			$html = '<form name="f" method="post" action="" id="mo2f_2factor_test_prompt_cross">
			<input type="hidden" name="option" value="mo2f_2factor_test_prompt_cross"/>
			<input type="hidden" name="mo2f_2factor_test_prompt_cross_nonce" value="' . esc_attr( wp_create_nonce( 'mo2f-2factor-test-prompt-cross-nonce' ) ) . '"/>
		</form>';
			return $html;
		}

		/**
		 * Back to inline registration form.
		 *
		 * @param string $session_id_encrypt Session id.
		 * @param string $redirect_to Redirection url.
		 * @return string
		 */
		public function mo2f_backto_inline_registration_form( $session_id_encrypt, $redirect_to ) {
			$html = '<form name="f" id="mo2f_backto_inline_registration" method="post" action="' . esc_url( $this->login_form_url ) . '" class="mo2f_display_none_forms">
					<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '"/>
					<input type="hidden" name="session_id" value="' . esc_attr( $session_id_encrypt ) . '"/>
					<input type="hidden" name="option" value="miniorange2f_back_to_inline_registration"> 
					<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
					</form>';
			return $html;
		}

		/**
		 * Show inline popup for OTP over SMS/Email/Telegram
		 *
		 * @param array  $skeleton Skeleton values.
		 * @param string $current_selected_method Twofa method.
		 * @param string $login_message Login message.
		 * @param int    $current_user_id User id.
		 * @param string $redirect_to Redirection Url.
		 * @param string $session_id Session id.
		 * @param string $prev_screen Previous screen.
		 * @return string
		 */
		public function mo2f_otp_based_methods_configuration_screen( $skeleton, $current_selected_method, $login_message, $current_user_id, $redirect_to, $session_id, $prev_screen ) {
			$show_validation_form = 'none';
			$common_helper        = new Mo2f_Common_Helper();
			$html                 = '<div id="mo2f_2fa_popup_dashboard_loader" class="modal" hidden></div>';
			$html                .= '<div class="mo2f-setup-popup-dashboard">';
			$html                .= '<div class="login mo_customer_validation-modal-content">';
			$html                .= '<div class="mo2f_modal-header">
			<h4 class="mo2f_modal-title">';
			$html                .=
				'<button type="button" class="mo2f_close" data-dismiss="modal" aria-label="Close" title="' . esc_attr__( 'Back to login', 'miniorange-2-factor-authentication' ) . '" onclick="mologinback();">
					<span aria-hidden="true">&times;</span>
				</button>';
				$html            .= esc_html__( 'Configure', 'miniorange-2-factor-authentication' ) . ' ' . MoWpnsConstants::mo2f_convert_method_name( $current_selected_method, 'cap_to_small' );
				$html            .= '</h4>
				</div>';
			$html                .= '<div class="mo2f_modal-body"> 
			        <div class="mo2f_login_form_border_otp">
						<div id="mo2f-otpMessagehide" class="hidden">
							<p class="mo2fa_display_message_frontend mo_feedback_text">' . wp_kses( $login_message, array( 'b' => array() ) ) . '</p>
						</div>

						<div class="mo2f_row">
							<form name="f" method="post" action="" id="mo2f_inline_verifyphone_form">
								';

					$html .= wp_kses(
						$skeleton['##instructions##'],
						array(
							'h4' => array(
								'clase' => array(),
								'style' => array(),

							),
							'b'  => array(),

						)
					);
					$html .=

						wp_kses(
							$skeleton['##input_field##'],
							array(
								'div'   => array(
									'style' => array(),
									'class' => array(),
								),
								'h2'    => array(),
								'i'     => array(),
								'br'    => array(),
								'input' => array(
									'id'      => array(),
									'class'   => array(),
									'name'    => array(),
									'type'    => array(),
									'value'   => array(),
									'style'   => array(),
									'pattern' => array(),
									'title'   => array(),
									'size'    => array(),

								),
								'a'     => array(
									'href'   => array(),
									'target' => array(),
								),
								'span'  => array(
									'title' => array(),
									'class' => array(),
									'style' => array(),
								),

							)
						);
							$html     .= '
				
								<br>
								<input type="hidden" name="option" value="mo2f_send_otp_for_configuration"/>
								<input type="hidden" name="mo2f_otp_based_method" value="' . esc_attr( $current_selected_method ) . '"/>
								<input type="hidden" name="mo2f_session_id" value="' . esc_attr( $session_id ) . '"/>
								<input type="button" id ="verify" name="verify" class="mo2f-save-settings-button" value="' . esc_attr__( 'Send ' . ( MoWpnsConstants::OUT_OF_BAND_EMAIL !== $current_selected_method ? 'OTP' : 'Link' ), 'miniorange-2-factor-authentication' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- This is a string literal.
								$html .= '" />
								<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
							</form>
						</div>  

						<form name="f" method="post" action="" id="mo2f_validateotp_form" style="display:' . esc_attr( $show_validation_form ) . '">
							<input type="hidden" name="option" value="mo2f_validate_otp_for_configuration"/>
							<input type="hidden" name="mo2f_session_id" value="' . esc_attr( $session_id ) . '"/>
							<input type="hidden" name="mo2f_otp_based_method" value="' . esc_attr( $current_selected_method ) . '"/>
							<input type="hidden" name="mo2f_validate_otp_for_configuration_nonce" value=" ' . esc_attr( wp_create_nonce( 'mo2f-configure-otp-based-methods-validate-nonce' ) ) . '"/> <div class="mo2f_phone_field_label">' . esc_html__( 'Enter One Time Passcode', 'miniorange-2-factor-authentication' ) . '</div>
							<input class="mo2f_enter_otp_field"  autofocus="true" type="text" name="otp_token" placeholder="' . esc_attr__( 'Enter OTP', 'miniorange-2-factor-authentication' ) . '"/> <a href="#resendsmslink" class="mo2f_resend_link">' . esc_html__( 'Resend OTP', 'miniorange-2-factor-authentication' ) . '</a>
							<br><br>
							<input type="button" name="validate" id="validate" class="mo2f-save-settings-button" value="' . esc_attr__( 'Validate OTP', 'miniorange-2-factor-authentication' ) . '"/>
						</form>
						';
						$html         .= ' 	<div id="showPushImage" style="display:none;">
						<div class="mo2fa_text-align-center">We are waiting for your approval...</div>
<div class="mo2fa_text-align-center">
   <img src="' . esc_url( plugins_url( 'includes/images/email-loader.gif', __DIR__ ) ) . '"/>
</div></div></div><br>';
			if ( 'mo2f_inline_form' === $prev_screen ) {
				$prev_screen = 'mo2f_inline_form';
				$html       .= $common_helper->mo2f_go_back_link_form( $prev_screen );
			}
				$html .= $common_helper->mo2f_customize_logo();
				$html .= '
					</div>
				</div>
			</div>';
			$html     .= '<script>
			jQuery(document).ready(function ($) {
				const otpInput = document.querySelector(".mo2f_enter_otp_field");
				if (otpInput) {
					otpInput.addEventListener("input", function () {
					this.value = this.value.replace(/[^a-zA-Z0-9]/g, "");
					});
				}
			});
			function mologinback() {
				jQuery("#mo2f_backto_mo_loginform").submit();
				jQuery("#mo2f_2fa_popup_dashboard").fadeOut();
				closeVerification = true;
			}';
			$html     .= 'jQuery("#mo2f_phone_field").intlTelInput();';
			$html     .= 'jQuery("#go_back").click(function () {
			jQuery("#mo2f_go_back_form").submit();
		});';
			$html     .= 'jQuery("#go_back_verify").click(function () {
			jQuery("#mo2f_go_back_form").submit();
		});';

			$html .= 'jQuery("a[href=\"#resendsmslink\"]").click(function (e) {
			jQuery("#verify").click();
		});';
			$html .= 'jQuery("input[name=mo2f_phone_email_telegram]").keypress(function(e) {
			if (e.which === 13) {
				e.preventDefault();
				jQuery("#verify").click();
				jQuery("input[name=otp_token]").focus();
			}

		});';
			$html .= 'jQuery("input[name=otp_token]").keypress(function(e) {
			if (e.which === 13) {
				e.preventDefault();
				jQuery("#validate").click();
			}

		});';
			$html .= 'jQuery("a[href=\"#mo2f_inline_form\"]").click(function() {
			jQuery("#mo2f_backto_inline_registration").submit();
		});';
			$html .= "
		function mo2f_show_message(response) {
			var html = '<div id=\"mo2f-otpMessage\"><p class=\"mo2fa_display_message_frontend\">' + response + '</p></div>';
			jQuery('#mo2f-otpMessage').remove();
			jQuery('#mo2f-otpMessagehide').after(html);
		}
		</script>";
			return $html;
		}

		/**
		 * This function shows miniorange registration screen
		 *
		 * @param string $login_message message used to show success/failed login actions.
		 * @param string $redirect_to redirect url.
		 * @param string $session_id session id.
		 * @param string $prev_screen Prev_screen.
		 * @param array  $skeleton Skeleton.
		 * @return string
		 */
		public function mo2f_get_miniorange_user_registration_prompt( $login_message, $redirect_to, $session_id, $prev_screen, $skeleton ) {
			$success_response = array( $this, 'mo2f_get_mo_login_registration_success_response_' . $prev_screen . '_script' );
			$error_response   = array( $this, 'mo2f_get_mo_login_registration_error_response_' . $prev_screen . '_script' );
			$common_helper    = new Mo2f_Common_Helper();

			$html  = '<div>';
			$html .= $skeleton['##crossbutton##'];
			$html .= '<div>';
			$html .= '<div id="mo2f-otpMessagehide" class="hidden">
						<p>' . wp_kses( $login_message, array( 'b' => array() ) ) . '</p>
					  </div>';
			$html .= '<form name="mo2f_inline_register_form" id="mo2f_inline_register_form" method="post" class="mo2f-padding-6" hidden>
						<input type="hidden" name="option" value="miniorange_inline_register" />
						<input type="hidden" name="mo2f_inline_register_nonce" value="' . esc_attr( wp_create_nonce( 'mo2f-inline-register-nonce' ) ) . '"/>
						<div class="mo2f-bg-white mo2f-rounded-xl flex flex-col">
							<p class="mo2f-heading mo2f-mb-1_5">' . esc_html__( 'Create New Account', 'miniorange-2-factor-authentication' ) . '</p>
							<p class="mo2f-setting-desc mo2f-mb-1_5">' . esc_html__( 'This creates a free account at miniOrange.com, separate from your WordPress login, used to deliver SMS/WhatsApp codes and manage your plan. The Authenticator app, Passkey, and Security Questions methods work without one.', 'miniorange-2-factor-authentication' ) . '</p>
							<div class="w-full mo-input-wrapper group">
								<label class="mo-input-label">Email</label>
								<input class="w-full mo2f-input" type="email" name="email" required placeholder="person@example.com" />
							</div>
							<div class="w-full mo-input-wrapper group">
								<label class="mo-input-label">Password</label>
								<input id="mo2f_reg_password" class="w-full mo2f-input" type="password" name="password" required placeholder="Choose your password (Min. length 6)" />
							</div>
							<div class="w-full mo-input-wrapper group">
								<label class="mo-input-label">Confirm Password</label>
								<input id="mo2f_reg_confirmPassword" class="w-full mo2f-input" type="password" name="confirmPassword" required placeholder="Confirm your password" />
							</div>
							<div class="flex">
								<input type="checkbox" class="mo2f-plugin-policy-check" id="mo2f_agree_plugin_policy" name="mo2f_customer_validation_agree_plugin_policy" value="1" />
								<label for="mo2f_agree_plugin_policy">
									' . wp_kses(
								sprintf(
									/* translators: %1$s: End User Agreement link, %2$s: Plugin Privacy Policy link */
									esc_html__( 'I have read and agree to the %1$s and %2$s', 'miniorange-2-factor-authentication' ),
									'<u><i><a target="_blank" class="mo2f-font-bold" href="https://plugins.miniorange.com/end-user-license-agreement#v5-software-warranty-refund-policy">' . esc_html__( 'refund policy', 'miniorange-2-factor-authentication' ) . '</a></i></u>',
									'<u><i><a target="_blank" class="mo2f-font-bold" href="https://plugins.miniorange.com/wp-content/uploads/2023/08/Plugins-Privacy-Policy.pdf">' . esc_html__( 'plugin privacy policy', 'miniorange-2-factor-authentication' ) . '</a></i></u>'
								),
								array(
									'a' => array(
										'target' => array(),
										'class'  => array(),
										'href'   => array(),
									),
									'u' => array(),
									'i' => array(),
								)
							) . '
								</label>
							</div>
							<div class="mo2f_login_register_button">
								<input type="button" name="submit" value="Create Account" id="mo2f_register" class="mo2f-save-settings-button" disabled />
								&nbsp;&nbsp;&nbsp;&nbsp;
								<a href="#mo2f_account_exist">
									<button class="mo2f-reset-settings-button">Already have an account?</button>
								</a>
							</div>
							<div class="mo2f-mt-1">
								<a href="' . esc_url( admin_url( 'admin.php?page=mo_2fa_dashboard' ) ) . '">' . esc_html__( 'Skip for now', 'miniorange-2-factor-authentication' ) . '</a>
							</div>
						</div>
					  </form>';
			$html .= '<form name="mo2f_inline_login_form" id="mo2f_inline_login_form" method="post" class="mo2f-padding-6 items-center">
						<input type="hidden" name="option" value="miniorange_inline_login"/>
						<input type="hidden" name="mo2f_inline_nonce" value="' . esc_attr( wp_create_nonce( 'mo2f-inline-login-nonce' ) ) . '"/>
						<div class="mo2f-bg-white mo2f-rounded-xl w-[75%] flex px-mo-32 flex-col mo2f-gap-1">
							<p class="mo2f-heading mo2f-mb-1_5">Login Using Miniorange Account</p>
							<div class="mo-input-wrapper group">
								<label class="mo-input-label">Email</label>
								<input class="w-full mo2f-input" type="email" name="miniorange_email" id="miniorange_email" required placeholder="person@example.com"/>
							</div>
							<div class="w-full mo-input-wrapper group">
								<label class="mo-input-label">Password</label>
								<input class="w-full mo2f-input" required type="password" name="miniorange_password" placeholder="Enter your miniOrange password" />
							</div>
							<div>
								<a href="' . esc_url( 'https://portal.miniorange.com/forgotpassword' ) . '" target="_blank" class="mo2f-text-right mo2f-font-bold hover:underline mo2f-float-right">Forgot Password?</a>
							</div>
							<div class="mo2f_login_register_button">
								<br>
								<input type="button" id="mo2f_login" class="mo2f-save-settings-button" value="' . esc_attr__( 'Sign In', 'miniorange-2-factor-authentication' ) . '" />
								&nbsp;&nbsp;&nbsp;&nbsp;
								<input type="button" id="mo2f_cancel_link" class="mo2f-reset-settings-button" value="' . esc_attr__( 'Go Back To Registration', 'miniorange-2-factor-authentication' ) . '" />
							</div>
							<div class="mo2f-mt-1">
								<a href="' . esc_url( admin_url( 'admin.php?page=mo_2fa_dashboard' ) ) . '">' . esc_html__( 'Skip for now', 'miniorange-2-factor-authentication' ) . '</a>
							</div>
						</div>
					  </form>';
			$html .= '<br>';
			$html .= $skeleton['##miniorangelogo##'];
			$html .= '</div></div>';
			$html .= '<div id="mo2f_2fa_popup_dashboard_loader" class="modal hidden"></div>';
			$html .= '<form name="mo2f_goto_two_factor_form" method="post" id="mo2f_goto_two_factor_form">
						<input type="hidden" name="option" value="miniorange_back_inline"/>
						<input type="hidden" name="miniorange_inline_two_factor_setup" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-setup-nonce' ) ) . '"/>
					  </form>';
			$html .= '<script>';
			$html .= 'myaccount' === $prev_screen ? 'jQuery("#mo_2fa_my_account").addClass("side-nav-active"); jQuery("#mo2f-myaccount-details").addClass("side-nav-active");jQuery("#mo2f-myaccount-submenu").css("display", "block");' : '';
			$html .= 'jQuery("#mo2f_inline_back_btn").click(function() {  
						jQuery("#mo2f_goto_two_factor_form").submit();
					});
					jQuery("a[href=\'#mo2f_account_exist\']").click(function (e) {
						e.preventDefault();
						jQuery("#mo2f_inline_register_form").hide();
						jQuery("#mo2f-otpMessage").hide();
						jQuery("#mo2f_inline_login_form").show();
						var input = jQuery("input[name=miniorange_email]");
						var len = input.val().length;
						input[0].focus();
						
					});
					jQuery("#mo2f_cancel_link").click(function(){                               
							jQuery("#mo2f_inline_register_form").show();
							jQuery("#mo2f_inline_login_form").hide();
					});     
					function mologinback(){
						jQuery("#mo2f_backto_mo_loginform").submit();
						jQuery("#mo2f_2fa_popup_dashboard").fadeOut();
						closeVerification = true;
					}
					var ajaxurl = "' . esc_url( admin_url( 'admin-ajax.php' ) ) . '";	
					jQuery("#mo2f_login").click(function() {
						var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
						' . $common_helper->mo2f_show_loader() . '
						var data = {
							action: "mo_two_factor_ajax",
							mo_2f_two_factor_ajax: "mo2f_miniorange_sign_in",
							email: jQuery("input[name=\'miniorange_email\']").val(),
							password: jQuery("input[name=\'miniorange_password\']").val(),
							nonce: nonce,
						};
						jQuery.post(ajaxurl, data, function(response) {
							' . $common_helper->mo2f_hide_loader() . '
							if (response.success) {
								' . call_user_func( $success_response ) . '
							} else {
							' . call_user_func( $error_response ) . '
							}
						});
					});
					jQuery("#mo2f_inline_login_form input").keypress(function(e) {
						if (e.which === 13) {
							e.preventDefault();
							jQuery("#mo2f_login").click();
						}
					});';
			$html .= 'jQuery("#mo2f_register").click(function() {
						var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
						' . $common_helper->mo2f_show_loader() . '
						var data = {
							action: "mo_two_factor_ajax",
							mo_2f_two_factor_ajax: "mo2f_miniorange_sign_up",
							email: jQuery("input[name=\'email\']").val(),
							password: jQuery("#mo2f_reg_password").val(),
							confirmPassword: jQuery("#mo2f_reg_confirmPassword").val(),
							nonce: nonce,
						};
						jQuery.post(ajaxurl, data, function(response) {
							' . $common_helper->mo2f_hide_loader() . '
							if (response.success) {
								' . call_user_func( $success_response ) . '
							} else {
							' . call_user_func( $error_response ) . '
							}
						});
					});';
			$html .= "
					function mo2f_show_message(response) {
						var html = '<div id=\"mo2f-otpMessage\"><p class=\"mo2fa_display_message_frontend\">' + response + '</p></div>';
						jQuery('#mo2f-otpMessage').remove();
						jQuery('#mo2f-otpMessagehide').after(html);
					}
					const checkbox = document.getElementById('mo2f_agree_plugin_policy');
					const button = document.getElementById('mo2f_register');
					if(checkbox && button){
						checkbox.addEventListener('change', function() {
							button.disabled = !this.checked;
						});
					}";
			$html .= '</script>';
			return $html;
		}

		/**
		 * Gets script response for dashboard.
		 *
		 * @return string
		 */
		public function mo2f_get_mo_login_registration_success_response_dashboard_script() {
			$script = 'prompt_2fa_popup_dashboard( "OTPOverSMS", "setup" );';
			return $script;
		}
		/**
		 * Gets script response for dashboard.
		 *
		 * @return string
		 */
		public function mo2f_get_mo_login_registration_error_response_dashboard_script() {
			$script = 'mo2f_show_message(response.data);';
			return $script;
		}

		/**
		 * Gets script response for dashboard.
		 *
		 * @return string
		 */
		public function mo2f_get_mo_login_registration_success_response_myaccount_script() {
			$script = 'jQuery("#mo2f_login_registration_div").hide();
			jQuery("#mo2f_account_details").show()';
			$script = 'window.location.href ="' . esc_url( admin_url() ) . '" + \'admin.php?page=mo_2fa_my_account\';';
			return $script;
		}

		/**
		 * Gets script response for dashboard.
		 *
		 * @return string
		 */
		public function mo2f_get_mo_login_registration_error_response_myaccount_script() {
			$script = 'error_msg(response.data);';
			return $script;
		}

		/**
		 * This function shows KBA setup screen.
		 *
		 * @param int    $user_id User id.
		 * @param string $login_message Message used to show success/failed login actions.
		 * @param string $redirect_to Redirect URL.
		 * @param string $session_id Session ID.
		 * @param string $prev_screen Previous screen.
		 * @return string
		 */
		public function prompt_user_for_kba_setup( $user_id, $login_message, $redirect_to, $session_id, $prev_screen ) {
			$html      = '<div id="mo2f_2fa_popup_dashboard_loader" class="modal" hidden></div>';
			$html     .= '<div class="mo2f_kba_setup_popup_dashboard">';
			$html     .= '<div class="login mo_customer_validation-modal-content">';
			$html     .= '<div class="mo2f_modal-header">
			<h4 class="mo2f_modal-title">';
			$html     .=
				'<button type="button" class="mo2f_close" data-dismiss="modal" aria-label="Close" title="' . esc_attr__( 'Back to login', 'miniorange-2-factor-authentication' ) . '" onclick="mologinback();">
					<span aria-hidden="true">&times;</span>
				</button>';
				$html .= esc_html__( 'Configure', 'miniorange-2-factor-authentication' ) . ' ' . MoWpnsConstants::mo2f_convert_method_name( MoWpnsConstants::SECURITY_QUESTIONS, 'cap_to_small' );
				$html .= '</h4>
				</div>';
				$html .= '<div class="mo2f_modal-body">';
				$html .= '	<div id="mo2f-otpMessagehide" class="hidden">
				<p class="mo2fa_display_message_frontend" style="text-align: left !important; ">' . wp_kses( $login_message, array( 'b' => array() ) ) . '</p>
			</div>';

			$html         .= '<form name="mo2f_configure_kba_method_form" method="post" action="" class="mo2f_kba_configure_form">
                ' . $this->mo2f_configure_kba_questions() . '
                <br/>
                <div class="row">
                    <div style="margin: 0 auto; width: 100px;">
                        <input type="button" name="validate" id="mo2f_save_kba" class="mo2f-save-settings-button" value="' . esc_attr__( 'Save', 'miniorange-2-factor-authentication' ) . '" />
                    </div>
                </div>
                <input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '"/>
                <input type="hidden" name="session_id" value="' . esc_attr( $session_id ) . '"/>
            </form>';
			$common_helper = new Mo2f_Common_Helper();
			if ( 'mo2f_inline_form' === $prev_screen && ! get_transient( $session_id . 'mo2f_is_kba_backup_configured' . $user_id ) ) {
				$prev_screen = 'mo2f_inline_form';
				$html       .= $common_helper->mo2f_go_back_link_form( $prev_screen );
			}
			$html .= $common_helper->mo2f_customize_logo();
			$html .= '</div></div></div>';
			$html .= '<script>';
			$html .= "
		function mo2f_show_message(response) {
			var html = '<div id=\"mo2f-otpMessage\"><p class=\"mo2fa_display_message_frontend\">' + response + '</p></div>';
			jQuery('#mo2f-otpMessage').remove();
			jQuery('#mo2f-otpMessagehide').after(html);
		}";
			$html .= 'function mologinback() {
				jQuery("#mo2f_backto_mo_loginform").submit();
				jQuery("#mo2f_2fa_popup_dashboard").fadeOut();
				closeVerification = true;
			}</script>';

			return $html;
		}

		/**
		 * Function to show setup wizard for configuring KBA.
		 *
		 * @return string
		 */
		public function mo2f_configure_kba_questions() {
			$default_question_count = get_site_option( 'mo2f_default_kbaquestions_users', 2 );
			$custom_question_count  = get_site_option( 'mo2f_custom_kbaquestions_users', 1 );
			$total_questions        = $default_question_count + $custom_question_count;
			$html                   = '<div class="mo2f_kba_header mo2f_kba_header_background">' . esc_html__( 'Please choose ', 'miniorange-2-factor-authentication' ) . $total_questions . esc_html__( ' questions', 'miniorange-2-factor-authentication' ) . '</div>';
			$html                  .= '<br>';
			$html                  .= '<table id="mo2f_configure_kba" cellspacing="10">';
			$html                  .= '<thead>';
			$html                  .= '<tr class="mo2f_kba_header">';
			$html                  .= '<th>' . esc_html__( 'Sr. No.', 'miniorange-2-factor-authentication' ) . '</th>';
			$html                  .= '<th class="mo2f_kba_tb_data">' . esc_html__( 'Questions', 'miniorange-2-factor-authentication' ) . '</th>';
			$html                  .= '<th>' . esc_html__( 'Answers', 'miniorange-2-factor-authentication' ) . '</th>';
			$html                  .= '</tr>';
			$html                  .= '</thead>';

			for ( $i = 1; $i <= $total_questions; $i++ ) {
				$html .= '<tr class="mo2f_kba_body">';
				$html .= '<td class="mo2f_align_center">' . $i . '.</td>';

				if ( $i <= $default_question_count ) {
					$html .= '<td class="mo2f_kba_tb_data">' . $this->mo2f_kba_question_set( $i ) . '</td>';
				} else {
					$html .= '<td class="mo2f_kba_tb_data">';
					$html .= '<input class="mo2f_kba_ques" type="text" style="width: 100%;" name="mo2f_kbaquestion_' . esc_attr( $i ) . '" id="mo2f_kbaquestion_' . esc_attr( $i ) . '" required="true" placeholder="' . esc_attr__( 'Enter your custom question here', 'miniorange-2-factor-authentication' ) . '"/>';
					$html .= '</td>';
				}

				$input_id = 'mo2f_kba_ans' . $i;
				$html    .= '<td>';
				$html    .= '<input class="mo2f_table_textbox" type="password" name="' . esc_attr( $input_id ) . '" id="' . esc_attr( $input_id ) . '"';
				$html    .= ' title="' . esc_attr__( 'Use letters, numbers, spaces, apostrophes, hyphens and the characters _@.$#&+ (up to 100 characters).', 'miniorange-2-factor-authentication' ) . '"';
				$html    .= ' pattern="(?=\\S)[\p{L}\p{M}\p{N}_@.$#&amp;+\'\u{2019}\-\s]{1,100}" required="true" placeholder="' . esc_attr__( 'Enter your answer', 'miniorange-2-factor-authentication' ) . '"/>';
				$html    .= '</td>';
				$html    .= '</tr>';
			}

			$html .= '</table>';

			$html .= '<script>';
			$html .= 'function mo_option_hide(question_no) {';
			$html .= 'var dropdowns = document.querySelectorAll(".mo2f_kba_ques");';
			$html .= 'if (!dropdowns.length) return;';
			$html .= 'var selectedOptions = [];';
			$html .= 'dropdowns.forEach(function(dropdown) {';
			$html .= 'if (dropdown && dropdown.options && dropdown.selectedIndex !== -1) {';
			$html .= 'var selectedValue = dropdown.options[dropdown.selectedIndex].value;';
			$html .= 'if (selectedValue) selectedOptions.push(selectedValue);';
			$html .= '}';
			$html .= '});';
			$html .= 'dropdowns.forEach(function(dropdown) {';
			$html .= 'if (dropdown && dropdown.options) {';
			$html .= 'for (var i = 0; i < dropdown.options.length; i++) {';
			$html .= 'dropdown.options[i].style.display = "block";';
			$html .= '}';
			$html .= '}';
			$html .= '});';
			$html .= 'dropdowns.forEach(function(dropdown) {';
			$html .= 'if (dropdown && dropdown.options) {';
			$html .= 'for (var i = 0; i < dropdown.options.length; i++) {';
			$html .= 'if (selectedOptions.includes(dropdown.options[i].value)) {';
			$html .= 'dropdown.options[i].style.display = "none";';
			$html .= '}';
			$html .= '}';
			$html .= '}';
			$html .= '});';
			$html .= '}';
			$html .= '</script>';

			return $html;
		}

		/**
		 * Show KBA question set.
		 *
		 * @param integer $question_no Question number.
		 * @return string
		 */
		public function mo2f_kba_question_set( $question_no ) {
			$question_set = isset( $GLOBALS['mo2f_default_kba_question_set'] ) ? $GLOBALS['mo2f_default_kba_question_set'] : array();
			$question_set = apply_filters( 'mo2f_enterprise_plan_settings_filter', $question_set, 'mo2f_check_for_custom_security_questions', $question_set );
			$html         = '<select name="mo2f_kbaquestion_' . esc_attr( $question_no ) . '" id="mo2f_kbaquestion_' . esc_attr( $question_no ) . '" class="mo2f_kba_ques" required onchange="mo_option_hide(' . esc_attr( $question_no ) . ')">';
			$html        .= '<option value="" selected>' . esc_html__( 'Select your question', 'miniorange-2-factor-authentication' ) . '</option>';

			foreach ( $question_set as $index => $question ) {
				$option_id = 'mq' . ( $index + 1 ) . '_' . esc_attr( $question_no );
				$html     .= '<option id="' . esc_attr( $option_id ) . '" value="' . esc_attr( $question ) . '">';
				$html     .= esc_html( $question );
				$html     .= '</option>';
			}

			$html .= '</select>';
			return $html;
		}

		/**
		 * Gets the miniOrange customer.
		 *
		 * @param string $email Email of the user.
		 * @param string $password Password of the user.
		 * @return void
		 */
		public function mo2f_get_miniorange_customer( $email, $password ) {
			$customer     = new MocURL();
			$content      = $customer->get_customer_key( $email, $password );
			$customer_key = json_decode( $content, true );
			if ( json_last_error() === JSON_ERROR_NONE ) {
				if ( 'SUCCESS' === $customer_key['status'] ) {
					if ( isset( $customer_key['phone'] ) ) {
						update_site_option( 'mo_wpns_admin_phone', $customer_key['phone'] );
					}
					update_site_option( 'mo2f_email', $email );
					$id         = isset( $customer_key['id'] ) ? $customer_key['id'] : '';
					$api_key    = isset( $customer_key['apiKey'] ) ? $customer_key['apiKey'] : '';
					$token      = isset( $customer_key['token'] ) ? $customer_key['token'] : '';
					$app_secret = isset( $customer_key['appSecret'] ) ? $customer_key['appSecret'] : '';
					$this->mo2f_save_customer_configurations( $id, $api_key, $token, $app_secret );
					update_site_option( base64_encode( 'totalUsersCloud' ), get_site_option( base64_encode( 'totalUsersCloud' ) ) + 1 ); //phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- We need to obfuscate the option as it will be stored in database.
					$mocurl = new MocURL();
					$plans  = array( 'otp_recharge_plan', 'wp_otp_verification' );
					foreach ( $plans as $plan ) {
						$content = json_decode( $mocurl->get_customer_transactions( $plan, 'PREMIUM' ), true );
						if ( isset( $content['status'] ) && 'SUCCESS' === $content['status'] ) {
							break;
						}
					}
					if ( ! isset( $content['status'] ) || 'SUCCESS' !== $content['status'] ) {
						$content = json_decode( $mocurl->get_customer_transactions( '-1', 'DEMO' ), true );
					}
					update_site_option( 'cmVtYWluaW5nT1RQVHJhbnNhY3Rpb25z', isset( $content['smsRemaining'] ) ? $content['smsRemaining'] : 0 );
					update_site_option( 'cmVtYWluaW5nT1RQ', get_site_option( 'cmVtYWluaW5nT1RQ', 30 ) );
					wp_send_json_success( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::REG_SUCCESS ) );
				} else {
					wp_send_json_error( MoWpnsMessages::mo2f_get_message( MoWpnsMessages::ACCOUNT_EXISTS ) );
				}
			} else {
				$mo2f_message = is_string( $content ) ? $content : '';
				wp_send_json_error(
					sprintf(
						/* translators: %s: error message */
						__( 'Error: %s', 'miniorange-2-factor-authentication' ),
						esc_html( $mo2f_message )
					)
				);
			}
		}

		/**
		 * It is to save the inline settings
		 *
		 * @param string $id It will carry the id .
		 * @param string $api_key It will carry the api key .
		 * @param string $token It will carry the token value .
		 * @param string $app_secret It will carry the secret data .
		 * @return void
		 */
		public function mo2f_save_customer_configurations( $id, $api_key, $token, $app_secret ) {
			update_site_option( 'mo2f_customerKey', $id );
			update_site_option( 'mo2f_api_key', $api_key );
			update_site_option( 'mo2f_customer_token', $token );
			update_site_option( 'mo2f_app_secret', $app_secret );
			update_site_option( 'mo2f_miniorange_admin', $id );
			update_site_option( 'mo_2factor_admin_registration_status', 'MO_2_FACTOR_CUSTOMER_REGISTERED_SUCCESS' );
		}

		/**
		 * Gets the script for testing.
		 *
		 * @return string
		 */
		public function mo2f_get_test_script() {
			$common_helper = new Mo2f_Common_Helper();
			$script        = '<script>			jQuery("#mo2f_validate").click(function() {
			    ' . $common_helper->mo2f_show_loader() . '
				var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
				var data = {
					action: "mo_two_factor_ajax",
					mo_2f_two_factor_ajax: "mo2f_validate_user_for_login",
					mo2f_login_method: jQuery("input[name=\'mo2f_login_method\']").val(),
					redirect_to: jQuery("input[name=\'redirect_to\']").val(),
					session_id: jQuery("input[name=\'session_id\']").val(),
					mo2fa_softtoken: jQuery("input[name=\'mo2fa_softtoken\']").val(),
					mo2f_answer_1: jQuery("input[name=\'mo2f_answer_1\']").val(),
					mo2f_answer_2: jQuery("input[name=\'mo2f_answer_2\']").val(),
					nonce: nonce,
				};
				jQuery.post(ajaxurl, data, function(response) {
				    ' . $common_helper->mo2f_hide_loader() . '
					if (response.success) {
						jQuery("#mo2f_2fa_popup_dashboard").fadeOut();
						closeVerification = true;
						success_msg("You have successfully validated your 2FA method.");
					} else if (response.data && response.data.status === "ACCOUNT_LOCKED") {
						jQuery("#mo2fa_softtoken").val("");
						jQuery("#mo2f_validate").prop("disabled", true);
						mo2f_show_message("' . esc_js( __( 'Too many incorrect attempts. Please wait a few minutes before trying again.', 'miniorange-2-factor-authentication' ) ) . '");
						setTimeout(function() { jQuery("#mo2f_validate").prop("disabled", false); }, response.data.remaining * 1000);
					} else if ( response.data == \'INVALID_OTP\' || response.data == \'LIMIT_EXCEEDED\' ){
						jQuery("#mo2fa_softtoken").val("");
						mo2f_show_message("Invalid OTP. Please enter the correct OTP.");
					} else if ( response.data == \'INVALID_ANSWERS\'){
						jQuery("#mo2f_answer_1").val("");
						jQuery("#mo2f_answer_2").val("");
						jQuery("input[name=mo2f_answer_1]").focus();
						jQuery("#mo2f_answer_1, #mo2f_answer_2").addClass("mo2f_kba_error");
						mo2f_show_message("Invalid answers. Please enter the correct answers.");
					}
				});
			});
		</script>';
			return $script;
		}

		/**
		 * Returns the JS for the 2FA lockout countdown (mo2f_start_lockout_countdown).
		 *
		 * @return string
		 */
		public function mo2f_get_lockout_countdown_js() {
			return '
			var mo2fLockoutInterval = null;
			function mo2f_start_lockout_countdown(seconds) {
				if (mo2fLockoutInterval) { clearInterval(mo2fLockoutInterval); mo2fLockoutInterval = null; }
				var remaining = Math.max(0, parseInt(seconds, 10) || 0);
				jQuery("#mo2f_validate, #mo2f_catchy_validate").prop("disabled", true);
				jQuery("#mo2fa_softtoken, .mo2f-otp-catchy, #mo2f_answer_1, #mo2f_answer_2, #mo2f_backup_code").val("").prop("disabled", true);
				jQuery("a[href=\"#mo2f_backup_option\"]").each(function() { this.style.setProperty("display", "none", "important"); });
				var attemptSpan = document.getElementById("mo2f_attempt_span");
				if (attemptSpan) { attemptSpan.textContent = "0"; }
				mo2f_show_message("' . esc_js( __( 'Too many incorrect attempts. Please wait', 'miniorange-2-factor-authentication' ) ) . ' <span id=\"mo2f_lockout_timer\"></span> ' . esc_js( __( 'before trying again.', 'miniorange-2-factor-authentication' ) ) . ' ' . esc_js( __( 'A site administrator can unlock your account sooner if needed.', 'miniorange-2-factor-authentication' ) ) . '");
				var render = function() {
					var m = Math.floor(remaining / 60);
					var s = remaining % 60;
					var label = (m > 0 ? m + "m " : "") + s + "s";
					var timerSpan = document.getElementById("mo2f_lockout_timer");
					if (timerSpan) { timerSpan.textContent = label; }
				};
				render();
				mo2fLockoutInterval = setInterval(function() {
					remaining -= 1;
					if (remaining <= 0) {
						clearInterval(mo2fLockoutInterval);
						jQuery("#mo2f_validate, #mo2f_catchy_validate").prop("disabled", false);
						jQuery("#mo2fa_softtoken, .mo2f-otp-catchy, #mo2f_answer_1, #mo2f_answer_2, #mo2f_backup_code").prop("disabled", false);
						jQuery("a[href=\"#mo2f_backup_option\"]").each(function() { this.style.removeProperty("display"); });
						mo2f_show_message("' . esc_js( __( 'You can try again now. Please enter the OTP.', 'miniorange-2-factor-authentication' ) ) . '");
					} else {
						render();
					}
				}, 1000);
			}
			';
		}

		/**
		 * Get the login script.
		 *
		 * @param string $twofa_method Twofa method.
		 * @return string
		 */
		public function mo2f_get_login_script( $twofa_method ) {
			$common_helper = new Mo2f_Common_Helper();
			$script        = '<script>
			var twofa_method = "' . esc_js( $twofa_method ) . '";
			var attemptleft = 3;
			' . $this->mo2f_get_lockout_countdown_js() . '
			jQuery("#mo2f_validate").click(function() {
				' . $common_helper->mo2f_show_loader() . '
				var nonce = "' . wp_create_nonce( 'mo-two-factor-ajax-nonce' ) . '";
				var ajaxurl = "' . esc_js( admin_url( 'admin-ajax.php' ) ) . '";

				var data = {
					action: "mo_two_factor_ajax",
					mo_2f_two_factor_ajax: "mo2f_validate_user_for_login",
					mo2f_login_method: jQuery("input[name=\'mo2f_login_method\']").val(),
					redirect_to: jQuery("input[name=\'redirect_to\']").val(),
					session_id: jQuery("input[name=\'session_id\']").val(),
					mo2fa_softtoken: jQuery("input[name=\'mo2fa_softtoken\']").val(),
					mo2f_answer_1: jQuery("input[name=\'mo2f_answer_1\']").val(),
					mo2f_answer_2: jQuery("input[name=\'mo2f_answer_2\']").val(),
					nonce: nonce,
				};
				jQuery.post(ajaxurl, data, function(response) {
				    ' . $common_helper->mo2f_hide_loader() . '
					if (response.success) {
						jQuery("#mo2f_inline_otp_validated_form").submit();
					} else if (response.data && response.data.status === "ACCOUNT_LOCKED") {
						mo2f_start_lockout_countdown(response.data.remaining);
					} else if(response.data == "LIMIT_EXCEEDED"){
						mologinback();
					} else if( response.data == \'INVALID_ANSWERS\') {
						jQuery("#mo2f_answer_1").val("");
						jQuery("#mo2f_answer_2").val("");
						jQuery("input[name=mo2f_answer_1]").focus();
						jQuery("#mo2f_answer_1, #mo2f_answer_2").addClass("mo2f_kba_error");
						mo2f_show_message("Invalid answers. Please enter the correct answers.");	
					} else{
						jQuery("#mo2fa_softtoken").val("");
						attemptleft = attemptleft - 1;
						var span = document.getElementById("mo2f_attempt_span");
						if (span) { span.textContent = attemptleft; }
						if(response.data == "ALREADY_USED"){
							mo2f_show_message("' . __( 'The OTP has already been used. Please enter new OTP.', 'miniorange-2-factor-authentication' ) . '");
						} else{
							mo2f_show_message("' . __( 'Invalid OTP. Please enter the correct OTP.', 'miniorange-2-factor-authentication' ) . '");
						}
					}

				});
			});
		</script>';
			return $script;
		}
		/**
		 * This function prints customized logo.
		 *
		 * @return string
		 */
		public function mo2f_customize_logo() {
			$custom_logo_enabled = get_site_option( 'mo2f_custom_logo', 'miniOrange2.png' );
			$html                = '<div style="float:right;"><img
							alt="logo"
							src="' . esc_url( plugins_url( 'includes/images/' . $custom_logo_enabled, __DIR__ ) ) . '"/></div>';
			return $html;
		}

		/**
		 * Returns where a user can set up or manage their own 2FA: the WooCommerce My Account
		 * two-factor tab for users who cannot use wp-admin, otherwise the Setup 2FA page.
		 *
		 * @param \WP_User $user User.
		 * @return string
		 */
		public static function mo2f_get_user_setup_url( $user ) {
			if ( function_exists( 'wc_get_account_endpoint_url' ) && ! user_can( $user, 'edit_posts' ) ) {
				return wc_get_account_endpoint_url( \TwoFA\Handler\Mo2f_Setup_Shortcode::WC_ENDPOINT );
			}
			return admin_url( 'admin.php?page=mo_2fa_my_account&subpage=setupyour2fa' );
		}

		/**
		 * Returns the HTML5 doctype once per request for the standalone 2FA pages, so they render in standards mode.
		 *
		 * @return string
		 */
		public static function mo2f_doctype() {
			static $printed = false;
			if ( $printed || is_admin() ) {
				return '';
			}
			$printed = true;
			return "<!DOCTYPE html>\n";
		}

		/**
		 * Returns the opening html tag carrying the site language attributes for the standalone 2FA pages.
		 *
		 * @return string
		 */
		public static function mo2f_html_open_tag() {
			return '<html ' . get_language_attributes() . '>';
		}

		/**
		 * This function used to include css and js files.
		 *
		 * @return void
		 */
		public function mo2f_echo_js_css_files() {
			echo self::mo2f_doctype(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static doctype.

			if ( is_user_logged_in() && ! get_site_transient( 'mo2f_page_protection_flow_1' . wp_get_current_user()->ID ) ) {
				wp_register_style( 'mo2f_style_settings', plugins_url( 'includes/css/twofa_style_settings.min.css', __DIR__ ), array(), MO2F_VERSION );
				wp_print_styles( 'mo2f_style_settings' );
			} else {
				wp_register_style( 'mo2f_bootstrap_settings', plugins_url( 'includes/css/bootstrap.min.css', __DIR__ ), array(), MO2F_VERSION );
				wp_print_styles( 'mo2f_bootstrap_settings' );
			}
			wp_register_style( 'mo2f_main_css', plugins_url( 'includes/css/mo2f-main.min.css', __DIR__ ), array(), MO2F_VERSION );
			wp_print_styles( 'mo2f_main_css' );
			wp_register_script( 'mo2f_bootstrap_js', plugins_url( 'includes/js/bootstrap.min.js', __DIR__ ), array(), MO2F_VERSION, true );
			wp_print_scripts( 'jquery' );
			wp_print_scripts( 'mo2f_bootstrap_js' );
			// Registered and printed last so it wins the cascade above without editing it.
			wp_register_style( 'mo2f_tokens', plugins_url( 'includes/css/mo2f-tokens.min.css', __DIR__ ), array(), MO2F_VERSION, false );
			wp_register_style( 'mo2f_login_popup_ui', plugins_url( 'includes/css/mo2f_login_popup_ui.min.css', __DIR__ ), array( 'mo2f_tokens' ), MO2F_VERSION, false );
			wp_register_style( 'mo2f_responsive_popup', plugins_url( 'includes/css/mo2f-responsive-popup.css', __DIR__ ), array( 'mo2f_tokens', 'mo2f_login_popup_ui' ), MO2F_VERSION, false );
			wp_register_style( 'mo2f_redesign_admin', plugins_url( 'includes/css/mo2f-redesign-admin.min.css', __DIR__ ), array( 'mo2f_tokens' ), MO2F_VERSION, false );
			wp_print_styles( 'mo2f_tokens' );
			wp_print_styles( 'mo2f_login_popup_ui' );
			wp_print_styles( 'mo2f_responsive_popup' );
			wp_print_styles( 'mo2f_redesign_admin' );
			if ( get_site_option( 'mo2f_enable_login_popup_customization' ) ) {
				$this->mo2f_output_custom_login_popup_css();
			}
		}

		/**
		 * Outputs the custom CSS for the login popup.
		 *
		 * @return void
		 */
		public function mo2f_output_custom_login_popup_css() {
			$custom_css        = '';
			$current_popup_css = array(
				'mo2f_custom_background_color'  => '.mo2f-modal-backdrop{background-color: ##custom_css## !important;}',
				'mo2f_background_image'         => '.mo2f-modal-backdrop{ background-image: url("##custom_css##") !important; background-repeat: no-repeat, repeat; background-size:cover;background-attachment: fixed;background-position: center;  }',
				'mo2f_custom_popup_bg_color'    => '.mo_customer_validation-modal-content, .mo2f_gauth_getapp, .mo2f-backup-codes-outer-container, .mo2f_dashboard_test_popup_background{background:##custom_css## !important;}',
				'mo2f_custom_otp_bg_color'      => '.mo2f-otp-catchy{background-color:##custom_css## !important;}',
				'mo2f_custom_otp_text_color'    => '.mo2f-otp-catchy{color:##custom_css## !important;}',
				'mo2f_custom_middle_text_color' => '.mo2f_middle_text, .mo2f_dashboard_test_popup_text{color:##custom_css##!important;}',
				'mo2f_custom_header_text_color' => '.mo2f_modal-title{color:##custom_css##!important;}',
				'mo2f_custom_footer_text_color' => '.mo2f_footer_text{color:##custom_css##!important;}',
				'mo2f_custom_links_text_color'  => '.pushHelpLink{color:##custom_css##!important;}',
				'mo2f_custom_notif_text_color'  => '.mo2fa_display_message_frontend{color:##custom_css##!important;}',
				'mo2f_custom_notif_bg_color'    => '#mo2f-otpMessage{background:##custom_css##!important;}',
				'mo2f_custom_button_color'      => '.mo2f-save-settings-button, .miniorange_otp_token_submit, .miniorange_kba_validate, .miniorange_button {background:##custom_css##!important;}.miniorange_otp_token_submit:hover, .miniorange_kba_validate:hover {background:##custom_css##d6 !important;}.miniorange_otp_token_submit{border-color:##custom_css##!important;}',

			);
			$updated_popup_css = get_site_option( 'mo2f_custom_2fa_popup_css', array() );
			foreach ( $current_popup_css as $element => $value ) {
				if ( isset( $updated_popup_css[ $element ] ) ) {
					$css_value   = $updated_popup_css[ $element ];
					$custom_css .= str_replace( '##custom_css##', $css_value, $value );
				}
			}
			if ( ! empty( $custom_css ) ) {
				echo wp_kses( "<style>$custom_css</style>", array( 'style' => array() ) );
			}
		}

		/**
		 * Gets html for Google authentication
		 *
		 * @param string $gauth_name Gauth name.
		 * @param string $data Qr code data.
		 * @param string $microsoft_url Microsoft qr code url.
		 * @param string $secret Secrets.
		 * @param string $prev_screen Previous screen.
		 * @param string $redirect_to Redirection url.
		 * @param string $session_id Session id.
		 * @return string
		 */
		public function mo2f_google_authenticator_popup_common_html( $gauth_name, $data, $microsoft_url, $secret, $prev_screen, $redirect_to, $session_id ) {
			$common_helper = new Mo2f_Common_Helper();
			require_once dirname( __DIR__ ) . DIRECTORY_SEPARATOR . 'helper' . DIRECTORY_SEPARATOR . 'mo2f-google-auth-app-links.php';

			$html = '<div class="mo2f_modal" tabindex="-1" role="dialog" id="myModal5">
			<div' . ( 'dashboard' !== $prev_screen ? ' class="mo2f-modal-backdrop"' : '' ) . '></div>
			<div class="mo2f_modal-dialog mo2f_modal-lg">
				<div id="mo2f_2fa_popup_dashboard_loader" class="modal" hidden></div>
				<div class="login mo_customer_validation-modal-content mo2f_authenticator_popup_size">';

			$html .= '<h4>';
			$html .= '<button type="button" class="mo2f_close" data-dismiss="modal" aria-label="Close"
				title="' . esc_attr__( 'Back to login', 'miniorange-2-factor-authentication' ) . '"
				onclick="mologinback();"><span aria-hidden="true">&times;</span></button>';
			$html .= esc_html__( 'Configure Google/Authy/Microsoft Authenticator', 'miniorange-2-factor-authentication' ) . '</h4>';

			$html .= '<hr><table class="mo2f_configure_ga"><tr><td class="mo2f_google_authy_step2">';
			$html .= '<div id="mo2f-otpMessage" class="hidden"><p id="mo2f_gauth_inline_message" class="mo2fa_display_message_frontend mo_feedback_text"></p></div>';

			$html .= '<div id="mo2f_choose_app_tour" class="mo2f-choose-app-container">
				<label for="authenticator_type"><b>' . esc_html__( '1. Choose an Authenticator App:', 'miniorange-2-factor-authentication' ) . '</b></label>
				<select id="authenticator_type" class="mo2f-select-authenticator-app">';
			foreach ( $mo2f_auth_app_links as $auth_app => $auth_app_link ) {
				$html .= '<option data-apptype="' . esc_attr( $auth_app ) . '" data-playstorelink="' . esc_attr( $auth_app_link['Android'] ) . '" data-appstorelink="' . esc_attr( $auth_app_link['Ios'] ) . '">' . esc_html( MoWpnsConstants::mo2f_convert_method_name( $auth_app_link['app_name'], 'cap_to_small' ) ) . '</option>';
			}
			$html .= '</select></div>';

			$html       .= '<div class="mo2f-auth-icons">';
			$auth_images = array(
				'google-authenticator.png',
				'microsoft-authenticator.png',
				'authy-authenticator.png',
				'duo-authenticator.png',
				'lastpass-authenticator.png',
				'freeotp-authenticator.png',
			);
			foreach ( $auth_images as $img ) {
				$html .= '<img src="' . esc_url( plugins_url( 'includes/images/' . $img, __DIR__ ) ) . '" width="34" height="34" class="mo2f-auth-icon-img" />';
			}
			$html .= '</div>';

			$html .= '<h4 class="mo2f-section-heading">' . esc_html__( '2. Scan the QR code from the Authenticator App.', 'miniorange-2-factor-authentication' ) . '</h4>';

			$html .= '<div class="mo2f-qr-section"><ol>';
			if ( empty( $secret ) ) {
				$html .= '<p class="mo2f-qr-unavailable">' . esc_html__( 'Something went wrong while generating your setup code. Please close this window and try again.', 'miniorange-2-factor-authentication' ) . '</p>';
			} else {
				$html .= '<div class="mo2f_gauth" id="mo2f_google_auth_qr_code" data-qrcode="' . esc_attr( $data ) . '"></div>
				<div class="mo2f_gauth_microsoft" id="mo2f_microsoft_auth_qr_code" data-qrcode="' . esc_attr( $microsoft_url ) . '"></div>';
			}
			$html .= '</ol></div>';

			$html .= '<div class="mo2f-gauth-otp-container">
				<form name="mo2f_validate_code_form" id="mo2f_validate_code_form" method="post" class="mo2f-gauth-otp-form">
					<span><b>' . esc_html__( '3. Enter the code from authenticator app:', 'miniorange-2-factor-authentication' ) . '</b></span><br>
					<div class="mo2f-gauth-otp-row">
						<input class="mo2f_table_textbox mo2f-gauth-otp-input" id="google_auth_code" autofocus="true" required="true" type="tel" name="google_token" placeholder="' . esc_attr__( 'Enter OTP', 'miniorange-2-factor-authentication' ) . '" />
						<button type="button" name="mo2f_validate_gauth" id="mo2f_save_otp_ga_tour" class="mo2f-save-settings-button mo2f-gauth-otp-button">' . esc_html__( 'Verify', 'miniorange-2-factor-authentication' ) . '</button>
					</div>
					<input type="hidden" name="option" value="mo2f_inline_validation_success">
					<input type="hidden" name="redirect_to" value="' . esc_attr( $redirect_to ) . '"/>
					<input type="hidden" name="session_id" value="' . esc_attr( $session_id ) . '"/>
					<input type="hidden" name="miniorange_inline_save_2factor_method_nonce" value="' . esc_attr( wp_create_nonce( 'miniorange-2-factor-inline-save-2factor-method-nonce' ) ) . '" />
				</form>
			</div>';

			if ( 'dashboard' !== $prev_screen ) {
				$html .= '<br>' . $common_helper->mo2f_go_back_link_form( $prev_screen );
			}

			$html .= '<br></td><td class="mo2f_vertical_line"></td><td class="mo2f_google_authy_step3">';

			$html .= '<div id="mo2f_secret_key" class="mo2f-secret-key-box" style="display:block;">
				<p class="mo2f-secret-key-text">' . esc_html__( 'Can\'t scan the QR code? Enter this key in your authenticator app instead.', 'miniorange-2-factor-authentication' ) . '</p>
				<div class="mo2f_google_authy_secret_outer_div mo2f-secret-outer">
					<div class="mo2f_google_authy_secret_inner_div mo2f-secret-inner" style="font-family:monospace;letter-spacing:1px;">' . esc_html( trim( chunk_split( $secret, 4, ' ' ) ) ) . '</div>
				</div>
				<button type="button" id="mo2f_copy_secret" class="mo2f-reset-settings-button" style="margin-top:8px;">' . esc_html__( 'Copy key', 'miniorange-2-factor-authentication' ) . '</button>
			</div>';

			if ( 'dashboard' === $prev_screen ) {
				$html .= '<div><a href="https://faq.miniorange.com/knowledgebase/sync-mobile-app/" target="_blank" class="mo2f-gauth-link">' . esc_html__( 'Sync your server time with authenticator app time ', 'miniorange-2-factor-authentication' ) . '' . MoWpnsConstants::MO2F_SVG_ARROW_ICON . '</a>
					<div class="mo2f-server-time-wrapper">
						<p class="mo2f-server-time-label">' . esc_html__( 'Current Server Time', 'miniorange-2-factor-authentication' ) . '</p>
						<div id="mo2f_server_time" class="mo2f-server-time-box">--</div>
					</div>
				</div>';
			}

			$html .= '<div id="links_to_apps_tour" class="mo2f-app-links-container"><span id="links_to_apps"></span></div>';

			$html .= '</td></tr></table>';
			$html .= '<div class="mo2f_customize_logo">' . $common_helper->mo2f_customize_logo() . '</div>';
			$html .= '</div></div></div><br>';

			$server_time = isset( $_SERVER['REQUEST_TIME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_TIME'] ) ) * 1000 : null;

			$html .= '<script>
				jQuery("#mo2f_copy_secret").click(function(){
					var mo2fCopyBtn = jQuery(this);
					var mo2fSecret = "' . esc_js( $secret ) . '";
					var mo2fCopied = function(){ mo2fCopyBtn.text("' . esc_js( __( 'Copied', 'miniorange-2-factor-authentication' ) ) . '"); setTimeout(function(){ mo2fCopyBtn.text("' . esc_js( __( 'Copy key', 'miniorange-2-factor-authentication' ) ) . '"); }, 2000); };
					if (navigator.clipboard && window.isSecureContext) {
						navigator.clipboard.writeText(mo2fSecret).then(mo2fCopied);
					} else {
						var mo2fTmp = jQuery("<textarea>").val(mo2fSecret).appendTo("body").select();
						document.execCommand("copy");
						mo2fTmp.remove();
						mo2fCopied();
					}
				});
				jQuery(document).ready(function () {
					var serverTime = new Date(Number(' . esc_js( $server_time ) . '));
					var server_time = serverTime.toLocaleTimeString();
					var nonce = "' . esc_js( wp_create_nonce( 'mo-two-factor-ajax-nonce' ) ) . '";
					var ajaxurl = "' . esc_url( admin_url( 'admin-ajax.php' ) ) . '";
					var ms_url = "' . esc_js( $microsoft_url ) . '";
					var gu_url = "' . esc_js( $data ) . '";
					var ga_secret = "' . esc_js( $secret ) . '";
					var session_id = "' . esc_js( $session_id ) . '";
					var redirect_to = "' . esc_js( $redirect_to ) . '";
					var twofaFlow = "' . esc_js( $prev_screen ) . '";
					var mo2fSvgArrowIcon = "<svg class=\'mo2f-gauth-link-icon\' xmlns=\'http://www.w3.org/2000/svg\' width=\'1em\' height=\'1em\' viewBox=\'0 0 512 512\' fill=\'currentColor\' aria-hidden=\'true\' focusable=\'false\'>" +
					"<path d=\'M432 320h-32a16 16 0 0 0-16 16v112H80V128h112a16 16 0 0 0 16-16V80a16 16 0 0 0-16-16H64A64 64 0 0 0 0 128v320a64 64 0 0 0 64 64h320a64 64 0 0 0 64-64V336a16 16 0 0 0-16-16zm56-320H336a24 24 0 0 0-17 41l35 35L176 309a24 24 0 0 0 0 34l22 22a24 24 0 0 0 34 0l178-178 35 35a24 24 0 0 0 41-17V32a32 32 0 0 0-32-32z\'/>" +
					"</svg>";
		
					if ( twofaFlow == "dashboard" ) {
						document.getElementById("mo2f_server_time").innerHTML = server_time;
					}
		
					jQuery("#google_auth_code").keypress(function(event) {
						if (event.which === 13) {
							event.preventDefault();
							mo2f_validate_gauth(nonce, ga_secret);
						}
					});

					jQuery("#mo2f_validate_code_form").on("submit", function(event) {
						event.preventDefault();
						mo2f_validate_gauth(nonce, ga_secret);
					});

					jQuery("#mo2f_save_otp_ga_tour").click(function(event) {
						event.preventDefault();
						mo2f_validate_gauth(nonce, ga_secret);
					});
		
					jQuery("#authenticator_type").change(function () {
						var selectedAuthenticator = jQuery(this).children("option:selected").data("apptype");
						var playStoreLink = jQuery(this).children("option:selected").data("playstorelink");
						var appStoreLink = jQuery(this).children("option:selected").data("appstorelink");
		
						jQuery("#links_to_apps").html("<p class=\'mo2f-app-links-message\'>" +
						"Get the Authenticator App - <br><a href=" + playStoreLink + " target=\'_blank\' class=\'mo2f-gauth-link\'>Android Play Store " + mo2fSvgArrowIcon + "</a> &emsp;" +
						"<a href=" + appStoreLink + " target=\'_blank\' class=\'mo2f-gauth-link\'>iOS App Store " + mo2fSvgArrowIcon + "</a></p>");
						jQuery("#links_to_apps").show();
		
						var data = {
							"action": "mo_two_factor_ajax",
							"mo_2f_two_factor_ajax": "mo2f_google_auth_set_transient",
							"auth_name": selectedAuthenticator,
							"micro_soft_url": ms_url,
							"g_auth_url": gu_url,
							"session_id": session_id,
							"nonce": nonce
						};
		
						jQuery.post(ajaxurl, data, function(response) {
							if (!response["success"] && twofaFlow == "dashboard") {
								error_msg("Unknown error occurred. Please try again!");
							}
						});
		
						if (selectedAuthenticator == "msft_authenticator") {
							jQuery("#mo2f_microsoft_auth_qr_code").css("display", "block");
							jQuery("#mo2f_google_auth_qr_code").css("display", "none");
						} else {
							jQuery("#mo2f_microsoft_auth_qr_code").css("display", "none");
							jQuery("#mo2f_google_auth_qr_code").css("display", "block");
						}
						mo2f_show_auth_methods(selectedAuthenticator);
					});
		
					try {
						jQuery(".mo2f_gauth").qrcode({
							"render": "image",
							"size": 120,
							"text": jQuery(".mo2f_gauth").data("qrcode")
						});
						jQuery(".mo2f_gauth_microsoft").qrcode({
							"render": "image",
							"size": 120,
							"text": jQuery(".mo2f_gauth_microsoft").data("qrcode")
						});
					} catch (e) {
						jQuery(".mo2f_gauth, .mo2f_gauth_microsoft").html("<p class=\'mo2f-qr-unavailable\'>QR code could not be generated. Please use the secret key below to set up your account manually.</p>");
						jQuery("#mo2f_secret_key").show();
					}
		
					jQuery(this).scrollTop(0);
					jQuery("#links_to_apps").html("<p class=\'mo2f-app-links-message\'>" +
					"Get the Authenticator App - <br><a href=\'https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2\' target=\'_blank\' class=\'mo2f-gauth-link\'>Android Play Store " + mo2fSvgArrowIcon + "</a> &emsp;" +
					"<a href=\'http://itunes.apple.com/us/app/google-authenticator/id388497605\' target=\'_blank\' class=\'mo2f-gauth-link\'>iOS App Store " + mo2fSvgArrowIcon + "</a></p>");
					jQuery("#mo2f_change_app_name").show();
					jQuery("#links_to_apps").show();
					jQuery("#mo2f_next_step3").css("display", "none");
				});
		
				function mo2f_show_auth_methods(selected_method) {
					var auth_methods = ["google_authenticator", "msft_authenticator", "authy_authenticator", "last_pass_auth", "free_otp_auth", "duo_auth"];
					auth_methods.forEach(function(method) {
						if (method == selected_method) {
							jQuery("#mo2f_" + method + "_instructions").css("display", "block");
						} else {
							jQuery("#mo2f_" + method + "_instructions").css("display", "none");
						}
					});
				}
		
				function mologinback() {
					jQuery("#mo2f_backto_mo_loginform").submit();
					jQuery("#mo2f_2fa_popup_dashboard").fadeOut();
				}
			</script>';

			return $html;
		}
		/**
		 * Whether the setup-success modal has already been echoed for this request.
		 * This class is instantiated with `new` in many places across the codebase,
		 * so this guards against rendering the modal more than once per page load.
		 *
		 * @var bool
		 */
		private static $test_2fa_notification_shown = false;

		/**
		 * The method is used to display notification in the plugin .
		 *
		 * @param object $user used to get customer email and id.
		 * @return void
		 */
		public function mo2f_display_test_2fa_notification( $user = null ) {
			global $mo2fdb_queries;
			$user = wp_get_current_user();
			if ( get_site_transient( 'mo2f_show_setup_success_prompt' . $user->ID ) ) {
				if ( self::$test_2fa_notification_shown ) {
					return;
				}
				self::$test_2fa_notification_shown = true;
				$mo2f_configured_2_f_a_method = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $user->ID );
				wp_print_scripts( 'jquery' );
				echo '<div id="twoFAtestAlertModal" class="modal" role="dialog">
		<div class="mo2f_modal-dialog">
			<div class="modal-content mo2f_dashboard_test_popup_background">
			<div class="mo2fa_text-align-center">
				<div class="modal-header">
					<h2 class="mo2f_modal-title" style="color: #2271b1;">2FA Setup Successful</h2>
					<span type="button" id="test-methods" class="modal-span-close" data-dismiss="modal">&times;</span>
				</div>
				<div class="mo2f_modal-body mo2f_dashboard_test_popup_text">
					<p style="font-size:14px;"><b>' . esc_attr( MoWpnsConstants::mo2f_convert_method_name( $mo2f_configured_2_f_a_method, 'cap_to_small' ) ) . '</b> has been set as your 2-factor authentication method.
					<br>
					<br>Please test the login flow once with 2nd factor in another browser or in an incognito window of the same browser to ensure you don\'t get locked out of your site.</p>
				</div>
				<div class="mo2f_modal-footer">
					<button type="button" id="test-methods-button" class="mo2f-save-settings-button" data-dismiss="modal">Test</button>
				</div>
					</div>
			</div>
		</div>
	</div>';

				echo '<script>
		jQuery("#twoFAtestAlertModal").css("display", "block");
		jQuery("#test-methods").click(function(){
			jQuery("#twoFAtestAlertModal").css("display", "none");
		});
		jQuery("#test-methods-button").click(function(){
			jQuery("#twoFAtestAlertModal").css("display", "none");
			var twofa_method = "' . esc_js( $mo2f_configured_2_f_a_method ) . '";
			twofa_method = twofa_method.replace(/\s/g, "");
			testAuthenticationMethod(twofa_method);
		});
	</script>';
			}
			delete_site_transient( 'mo2f_show_setup_success_prompt' . $user->ID );
		}

		/**
		 * This function includes css,js scripts.
		 *
		 * @return void
		 */
		public function mo2f_inline_css_and_js() {
			echo self::mo2f_doctype(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static doctype.

			wp_register_style( 'mo2f_bootstrap', plugins_url( 'includes/css/bootstrap.min.css', __DIR__ ), array(), MO2F_VERSION, false );
			wp_register_style( 'mo2f_front_end_login', plugins_url( 'includes/css/front_end_login.min.css', __DIR__ ), array(), MO2F_VERSION, false );
			wp_register_style( 'mo2f_style_setting', plugins_url( 'includes/css/style_settings.min.css', __DIR__ ), array(), MO2F_VERSION, false );
			if ( file_exists( plugin_dir_path( __DIR__ ) . 'includes/css/hide-login.min.css' ) ) {
				wp_register_style( 'mo2f_hide-login', plugins_url( 'includes/css/hide-login.min.css', __DIR__ ), array(), MO2F_VERSION, false );
			}
			wp_print_styles( 'mo2f_bootstrap' );
			wp_print_styles( 'mo2f_front_end_login' );
			wp_print_styles( 'mo2f_style_setting' );
			wp_print_styles( 'mo2f_hide-login' );
			wp_register_script( 'mo2f_bootstrap_js', plugins_url( 'includes/js/bootstrap.min.js', __DIR__ ), array(), MO2F_VERSION, false );
			wp_print_scripts( 'jquery' );
			wp_print_scripts( 'mo2f_bootstrap_js' );
			wp_register_script( 'mo2f_phone_js', plugins_url( 'includes/js/phone.min.js', __DIR__ ), array(), MO2F_VERSION, false );
			wp_print_scripts( 'mo2f_phone_js' );
			wp_register_style( 'mo2f_phone', plugins_url( 'includes/css/phone.min.css', __DIR__ ), array(), MO2F_VERSION, false );
			wp_print_styles( 'mo2f_phone' );
			// Registered and printed last so it wins the cascade above without editing it.
			wp_register_style( 'mo2f_tokens', plugins_url( 'includes/css/mo2f-tokens.min.css', __DIR__ ), array(), MO2F_VERSION, false );
			wp_register_style( 'mo2f_login_popup_ui', plugins_url( 'includes/css/mo2f_login_popup_ui.min.css', __DIR__ ), array( 'mo2f_tokens' ), MO2F_VERSION, false );
			wp_register_style( 'mo2f_responsive_popup', plugins_url( 'includes/css/mo2f-responsive-popup.css', __DIR__ ), array( 'mo2f_tokens', 'mo2f_login_popup_ui' ), MO2F_VERSION, false );
			wp_register_style( 'mo2f_redesign_admin', plugins_url( 'includes/css/mo2f-redesign-admin.min.css', __DIR__ ), array( 'mo2f_tokens' ), MO2F_VERSION, false );
			wp_print_styles( 'mo2f_tokens' );
			wp_print_styles( 'mo2f_login_popup_ui' );
			wp_print_styles( 'mo2f_responsive_popup' );
			wp_print_styles( 'mo2f_redesign_admin' );
			if ( get_site_option( 'mo2f_enable_login_popup_customization' ) ) {
				$this->mo2f_output_custom_login_popup_css();
			}
		}

		/**
		 * This function returns array of methods.
		 *
		 * The free plan allows unlimited users but only exposes Authenticator
		 * app, OTP over email and Security Questions. SMS, the email
		 * verification link, WhatsApp and Duo are premium-only, gated the same
		 * way as the existing WhatsApp check (mo2f_is_lv_needed).
		 *
		 * @param object $current_user object containing user details.
		 * @return array
		 */
		public function fetch_methods( $current_user = null ) {

			$methods = array( MoWpnsConstants::GOOGLE_AUTHENTICATOR, MoWpnsConstants::SECURITY_QUESTIONS, MoWpnsConstants::OTP_OVER_EMAIL, MoWpnsConstants::PASSKEY );
			if ( apply_filters( 'mo2f_is_lv_needed', false ) ) {
				array_push( $methods, MoWpnsConstants::OTP_OVER_SMS, MoWpnsConstants::OUT_OF_BAND_EMAIL, MoWpnsConstants::OTP_OVER_WHATSAPP );
			}
			if ( get_site_option( 'duo_credentials_save_successfully' ) ) {
				array_push( $methods, 'DUO' );
			}
			if ( ! apply_filters( 'mo2f_is_lv_needed', false ) ) {
				$disabled_methods = array_diff( self::mo2f_get_free_methods(), self::mo2f_get_enabled_free_methods() );
				$methods          = array_values( array_diff( $methods, $disabled_methods ) );
			}
			return $methods;
		}

		/**
		 * Returns the methods available in the free plan.
		 *
		 * @return array
		 */
		public static function mo2f_get_free_methods() {
			return array( MoWpnsConstants::GOOGLE_AUTHENTICATOR, MoWpnsConstants::OTP_OVER_EMAIL, MoWpnsConstants::SECURITY_QUESTIONS, MoWpnsConstants::PASSKEY );
		}

		/**
		 * Returns the free methods the admin allowed users to choose from.
		 *
		 * All free methods are allowed until a selection is saved from the setup wizard.
		 *
		 * @return array
		 */
		public static function mo2f_get_enabled_free_methods() {
			$free_methods = self::mo2f_get_free_methods();
			if ( ! get_site_option( 'mo2f_free_methods_selection_saved' ) ) {
				return $free_methods;
			}
			$enabled = array_values( array_intersect( $free_methods, (array) get_site_option( 'mo2f_auth_methods_for_users', array() ) ) );
			return empty( $enabled ) ? $free_methods : $enabled;
		}

		/**
		 * Returns the free methods the admin turned off for users.
		 *
		 * @return array
		 */
		public static function mo2f_get_disabled_free_methods() {
			if ( apply_filters( 'mo2f_is_lv_needed', false ) ) {
				return array();
			}
			return array_values( array_diff( self::mo2f_get_free_methods(), self::mo2f_get_enabled_free_methods() ) );
		}

		/**
		 * Checks whether a user may configure or use the given method.
		 *
		 * A turned-off free method stays allowed for the user who already has it as the active method.
		 *
		 * @param int    $user_id User ID.
		 * @param string $method  Method name.
		 * @return bool
		 */
		public static function mo2f_is_method_allowed_for_user( $user_id, $method ) {
			global $mo2fdb_queries;
			$normalize = static function ( $name ) {
				return strtoupper( str_replace( ' ', '', (string) $name ) );
			};
			$method    = $normalize( $method );
			$disabled  = array_map( $normalize, self::mo2f_get_disabled_free_methods() );
			if ( ! in_array( $method, $disabled, true ) ) {
				return true;
			}
			return ! empty( $user_id ) && $normalize( $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $user_id ) ) === $method;
		}

		/**
		 * Removes account details.
		 *
		 * @return void
		 */
		public function mo2f_remove_account_details() {
			delete_site_option( 'mo2f_customerKey' );
			delete_site_option( 'mo2f_api_key' );
			delete_site_option( 'mo2f_customer_token' );
			delete_site_option( 'mo_wpns_transactionId' );
			delete_site_option( 'mo_wpns_registration_status' );
			delete_site_option( 'mo_2factor_admin_registration_status' );
			delete_site_option( 'cmVtYWluaW5nT1RQVHJhbnNhY3Rpb25z' );
		}

		/**
		 * Shows message.
		 *
		 * @param boolean $is_ajax Ajax call.
		 * @return bool
		 */
		public function mo2f_ilvn( $is_ajax = true ) {
			$data         = apply_filters( 'mo2f_is_lv_needed', false );
			$show_message = new MoWpnsMessages();
			if ( $data && ! get_site_option( 'mo2fa_lk' ) ) {
				if ( current_user_can( 'manage_options' ) ) {
					$message = sprintf(
						/* translators: %s: admin url */
						__( 'Please <a href="%s" target="_blank">click here</a> to verify your license before configuring the plugin.', 'miniorange-2-factor-authentication' ),
						esc_url( admin_url( 'admin.php?page=mo_2fa_my_account' ) )
					);
				} else {
					$message = $show_message->mo2f_get_message( MoWpnsMessages::ERROR_DURING_PROCESS );
				}
				if ( $is_ajax ) {
					wp_send_json_error( $message );
				} else {
					$show_message->mo2f_show_message( $message, 'ERROR' );
					return true;
				}
			}
		}

		/**
		 * Function to show Login Transactions
		 *
		 * @param array $usertranscations - Database entries that needs to be shown.
		 * @return void
		 */
		public function mo2f_show_login_transactions_report( $usertranscations ) {
			foreach ( $usertranscations as $usertranscation ) {
					echo '<tr><td>' . esc_html( $usertranscation->ip_address ) . '</td><td>' . esc_html( $usertranscation->username ) . '</td><td>';
				if ( MoWpnsConstants::FAILED === $usertranscation->status || MoWpnsConstants::PAST_FAILED === $usertranscation->status ) {
					echo '<span style=color:red>' . esc_html__( 'failed', 'miniorange-2-factor-authentication' ) . '</span>';
				} elseif ( MoWpnsConstants::SUCCESS === $usertranscation->status ) {
					echo '<span style=color:green>' . esc_html__( 'success', 'miniorange-2-factor-authentication' ) . '</span>';
				} else {
					esc_html_e( 'N/A', 'miniorange-2-factor-authentication' );
				}
				echo '</td><td>' . esc_html( gmdate( 'M j, Y, g:i:s a', $usertranscation->created_timestamp ) ) . '</td></tr>';
			}
		}

		/**
		 * Function to show the Compliance Log (admin resets, method changes, enrollment, etc.)
		 *
		 * @param array $mo2f_compliance_events - Database entries that need to be shown.
		 * @return void
		 */
		public function mo2f_show_compliance_log_report( $mo2f_compliance_events ) {
			foreach ( $mo2f_compliance_events as $mo2f_event ) {
				$mo2f_actor = $mo2f_event->actor_id ? get_userdata( $mo2f_event->actor_id ) : false;
				echo '<tr>';
				echo '<td>' . esc_html( gmdate( 'M j, Y, g:i:s a', $mo2f_event->created_timestamp ) ) . '</td>';
				echo '<td><span class="mo2f-log-badge">' . esc_html( $mo2f_event->type ) . '</span></td>';
				echo '<td>' . esc_html( $mo2f_event->username ) . '</td>';
				echo '<td>' . esc_html( $mo2f_actor ? $mo2f_actor->user_login : '—' ) . '</td>';
				echo '<td>' . ( $mo2f_event->method ? '<span class="mo2f-log-badge mo2f-log-badge-method">' . esc_html( $mo2f_event->method ) . '</span>' : esc_html( '—' ) ) . '</td>';
				echo '<td>' . esc_html( $mo2f_event->ip_address ) . '</td>';
				echo '</tr>';
			}
		}

		/**
		 * URL to send users to after they finish setting up 2FA, empty for the default.
		 *
		 * @return string
		 */
		public static function mo2f_get_after_setup_redirect_url() {
			$url = trim( (string) get_site_option( 'mo2f_redirect_after_setup_url', '' ) );
			return '' === $url ? '' : wp_validate_redirect( $url, '' );
		}

		/**
		 * This function redirect user to given url.
		 *
		 * @param object $user object containing user details.
		 * @param string $redirect_to redirect url.
		 * @param bool   $after_setup Whether the user just finished setting up 2FA.
		 * @return void
		 */
		public function mo2f_redirect_user_to( $user, $redirect_to, $after_setup = false ) {
			$roles            = $user->roles;
			$current_role     = array_shift( $roles );
			$redirection_type = get_site_option( 'mo2f_redirect_url_for_users', 'redirect_all' );
			$after_setup_url  = $after_setup ? self::mo2f_get_after_setup_redirect_url() : '';
			if ( '' !== $after_setup_url ) {
				$redirect_url = $after_setup_url;
			} elseif ( get_site_option( 'mo2f_enable_custom_redirect' ) ) {
				if ( 'redirect_all' === $redirection_type ) {
					$redirect_url = get_option( 'mo2f_custom_redirect_url', ! empty( $redirect_to ) ? $redirect_to : home_url() );
				} else {
					$redirect_url = isset( get_option( 'mo2f_custom_login_urls' )[ 'mo2fa_' . $current_role ] ) ? get_option( 'mo2f_custom_login_urls' )[ 'mo2fa_' . $current_role ] : ( ! empty( $redirect_to ) ? $redirect_to : home_url() );
				}
			} elseif ( is_multisite() && is_super_admin( $user->ID ) ) {
					$redirect_url = isset( $redirect_to ) && ! empty( $redirect_to ) ? $redirect_to : admin_url();
			} elseif ( 'administrator' === $current_role ) {
					$redirect_url = isset( $redirect_to ) && ! empty( $redirect_to ) ? $redirect_to : admin_url();
			} else {
				$redirect_url = isset( $redirect_to ) && ! empty( $redirect_to ) ? $redirect_to : home_url();
			}
			$redirect_url = wp_validate_redirect( $redirect_url, home_url() );
			$is_ajax_flag  = MO2f_Utility::get_index_value( 'GLOBALS', 'mo2f_is_ajax_request' );
			MO2f_Utility::mo2f_debug_file(
				'mo2f_redirect_user_to - User_Id-' . $user->ID . ' redirect_url=' . $redirect_url
				. ' mo2f_is_ajax_request=' . ( $is_ajax_flag ? '1' : '0' )
				. ' taking_branch=' . ( $is_ajax_flag ? 'wp_send_json_success(JSON)' : 'wp_safe_redirect(real HTTP redirect)' )
			);
			if ( $is_ajax_flag ) {
				$redirect = array(
					'redirect' => wp_validate_redirect( $redirect_url, home_url() ),
				);
				wp_send_json_success( $redirect );
			} else {
				wp_safe_redirect( $redirect_url );
				exit();
			}
		}

		/**
		 * CheckS url validation.
		 *
		 * @param string $url Url.
		 * @return bool
		 */
		public function mo2f_check_url_validation( $url ) {
			$path = wp_parse_url( $url, PHP_URL_PATH );
			$path = rtrim( $path, '/' );
			$slug = basename( $path );
			$page = get_page_by_path( $slug );
			if ( $page || rtrim( home_url(), '/' ) === rtrim( $url, '/' ) || rtrim( admin_url(), '/' ) === rtrim( $url, '/' ) ) {
				return true;
			}
			return false;
		}

		/**
		 * Gets default page.
		 *
		 * @param bool $is_lv_needed LV needed.
		 * @return string
		 */
		public function mo2f_get_default_page( $is_lv_needed ) {
			$page = ( $is_lv_needed && ! get_site_option( 'mo2f_customerKey' ) ) || ! current_user_can( 'manage_options' ) ? 'mo_2fa_my_account' : 'mo_2fa_dashboard';
			return $page;
		}

		/**
		 * Sends a server-side DataTables response for reports, dispatched by
		 * report_type. DataTables' serverSide mode calls this once per page
		 * turn / search / sort instead of the whole report being rendered
		 * into the page up front.
		 *
		 * @param array $post Request payload (draw, start, length, search, order, report_type).
		 * @return void
		 */
		public function mo2f_reports_datatable_response( $post ) {
			$report_type = isset( $post['report_type'] ) ? sanitize_text_field( wp_unslash( $post['report_type'] ) ) : '';
			$draw        = isset( $post['draw'] ) ? absint( $post['draw'] ) : 0;
			$start       = isset( $post['start'] ) ? absint( $post['start'] ) : 0;
			$length      = isset( $post['length'] ) ? (int) $post['length'] : 10;
			$length      = -1 === $length ? 100 : max( 1, min( 100, $length ) );
			$search      = isset( $post['search']['value'] ) ? sanitize_text_field( wp_unslash( $post['search']['value'] ) ) : '';
			$order_col   = isset( $post['order'][0]['column'] ) ? absint( $post['order'][0]['column'] ) : 0;
			$order_dir   = isset( $post['order'][0]['dir'] ) ? sanitize_key( wp_unslash( $post['order'][0]['dir'] ) ) : 'asc';

			if ( 'login_report' === $report_type ) {
				$this->mo2f_send_login_report_datatable_response( $draw, $start, $length, $search, $order_col, $order_dir );
			}

			if ( in_array( $report_type, array( 'registered_users', 'unregistered_users' ), true ) ) {
				$this->mo2f_send_user_status_datatable_response( $report_type, $draw, $start, $length, $search, $order_col, $order_dir );
			}

			wp_send_json_error( __( 'Invalid report type.', 'miniorange-2-factor-authentication' ) );
		}

		/**
		 * Sends paged login report rows.
		 *
		 * @param int    $draw DataTables draw counter.
		 * @param int    $start Start offset.
		 * @param int    $length Page length.
		 * @param string $search Search term.
		 * @param int    $order_col Order column.
		 * @param string $order_dir Order direction.
		 * @return void
		 */
		private function mo2f_send_login_report_datatable_response( $draw, $start, $length, $search, $order_col, $order_dir ) {
			global $mo2f_wpns_db_queries;

			$result = $mo2f_wpns_db_queries->mo2f_get_login_transaction_report_page( $start, $length, $search, $order_col, $order_dir );
			$rows   = array();

			foreach ( $result['rows'] as $transaction ) {
				$status = esc_html__( 'N/A', 'miniorange-2-factor-authentication' );
				if ( MoWpnsConstants::FAILED === $transaction->status || MoWpnsConstants::PAST_FAILED === $transaction->status ) {
					$status = '<span style="color:red">' . esc_html__( 'failed', 'miniorange-2-factor-authentication' ) . '</span>';
				} elseif ( MoWpnsConstants::SUCCESS === $transaction->status ) {
					$status = '<span style="color:green">' . esc_html__( 'success', 'miniorange-2-factor-authentication' ) . '</span>';
				}

				$rows[] = array(
					esc_html( $transaction->ip_address ),
					esc_html( $transaction->username ),
					$status,
					esc_html( gmdate( 'M j, Y, g:i:s a', $transaction->created_timestamp ) ),
				);
			}

			wp_send_json(
				array(
					'draw'            => $draw,
					'recordsTotal'    => (int) $result['total'],
					'recordsFiltered' => (int) $result['filtered'],
					'data'            => $rows,
				)
			);
		}

		/**
		 * Sends paged registered or unregistered user status rows.
		 *
		 * @param string $report_type 'registered_users' or 'unregistered_users'.
		 * @param int    $draw DataTables draw counter.
		 * @param int    $start Start offset.
		 * @param int    $length Page length.
		 * @param string $search Search term.
		 * @param int    $order_col Order column.
		 * @param string $order_dir Order direction.
		 * @return void
		 */
		private function mo2f_send_user_status_datatable_response( $report_type, $draw, $start, $length, $search, $order_col, $order_dir ) {
			global $wpdb, $mo2fdb_queries;

			$order_map   = array(
				0 => 'u.user_login',
				1 => 'u.user_email',
				2 => 'u.user_login',
				3 => 'u.user_login',
				4 => 'u.ID',
			);
			$order_by    = isset( $order_map[ $order_col ] ) ? $order_map[ $order_col ] : 'u.user_login';
			$order_dir   = 'desc' === strtolower( $order_dir ) ? 'DESC' : 'ASC';
			$reg_like    = '%' . $wpdb->esc_like( MoWpnsConstants::MO_2_FACTOR_PLUGIN_SETTINGS ) . '%';
			$query_args  = array( MoWpnsConstants::USER_DEATIL_META_KEY, $reg_like );
			$join        = "INNER JOIN {$wpdb->usermeta} mo2f_status ON u.ID = mo2f_status.user_id AND mo2f_status.meta_key = %s AND mo2f_status.meta_value LIKE %s";
			$where       = 'WHERE 1=1';

			if ( 'unregistered_users' === $report_type ) {
				$join  = "LEFT JOIN {$wpdb->usermeta} mo2f_status ON u.ID = mo2f_status.user_id AND mo2f_status.meta_key = %s AND mo2f_status.meta_value LIKE %s";
				$where = 'WHERE mo2f_status.user_id IS NULL';
			}

			if ( '' !== $search ) {
				$search_like  = '%' . $wpdb->esc_like( $search ) . '%';
				$where       .= ' AND (u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s)';
				$query_args[] = $search_like;
				$query_args[] = $search_like;
				$query_args[] = $search_like;
			}

			$total_args  = array( MoWpnsConstants::USER_DEATIL_META_KEY, $reg_like );
			$total_where = 'registered_users' === $report_type ? 'WHERE 1=1' : 'WHERE mo2f_status.user_id IS NULL';

			$total = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Server-side report count; $join/$total_where are developer-controlled, not user input.
				$wpdb->prepare(
					"SELECT COUNT(DISTINCT u.ID) FROM {$wpdb->users} u {$join} {$total_where}", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Table names are WordPress globals; $join's 2 %s always match $total_args.
					$total_args
				)
			);

			$filtered = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Server-side report count; $join/$where are developer-controlled, not user input.
				$wpdb->prepare(
					"SELECT COUNT(DISTINCT u.ID) FROM {$wpdb->users} u {$join} {$where}", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Table names are WordPress globals; placeholder count always matches $query_args.
					$query_args
				)
			);

			$query_args[] = $length;
			$query_args[] = $start;

			$user_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Server-side report page; dynamic pieces are allow-listed above.
				$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $query_args' element count always matches the placeholder count.
					"SELECT DISTINCT u.ID FROM {$wpdb->users} u {$join} {$where} ORDER BY {$order_by} {$order_dir} LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Dynamic pieces are allow-listed above.
					$query_args
				)
			);

			$rows = array();
			foreach ( $user_ids as $user_id ) {
				$user = get_user_by( 'id', (int) $user_id );
				if ( ! $user ) {
					continue;
				}
				$user_role            = ! empty( $user->roles ) ? reset( $user->roles ) : '';
				$mo2f_method_selected = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_configured_2FA_method', $user->ID );
				$method_label         = empty( $mo2f_method_selected ) ? __( 'None', 'miniorange-2-factor-authentication' ) : $mo2f_method_selected;
				$role_cell            = esc_html( $user_role );
				if ( Mo2f_Main_Handler::mo2f_is_user_excluded_from_2fa( $user ) ) {
					$role_cell .= ' <span class="mo2f-excluded-badge" style="display:inline-block;margin-left:4px;padding:0 6px;border-radius:8px;background:#f0f0f1;color:#50575e;font-size:11px;">' . esc_html__( 'Excluded from 2FA', 'miniorange-2-factor-authentication' ) . '</span>';
				}

				if ( 'registered_users' === $report_type ) {
					$rows[] = array(
						esc_html( $user->user_login ),
						esc_html( $user->user_email ),
						$role_cell,
						'<span>' . esc_html( $method_label ) . '</span>',
						$this->mo2f_get_reset_2fa_button_html( $user->ID ),
					);
				} else {
					$rows[] = array(
						esc_html( $user->user_login ),
						esc_html( $user->user_email ),
						$role_cell,
						'<span>' . esc_html( $method_label ) . '</span>',
						$this->mo2f_get_unblock_user_button_html( $user ),
					);
				}
			}

			wp_send_json(
				array(
					'draw'            => $draw,
					'recordsTotal'    => $total,
					'recordsFiltered' => $filtered,
					'data'            => $rows,
				)
			);
		}

		/**
		 * Builds reset-2FA button HTML for one row of the registered-users report.
		 *
		 * @param int $user_id User ID.
		 * @return string
		 */
		private function mo2f_get_reset_2fa_button_html( $user_id ) {
			$reset_url = wp_nonce_url( 'users.php?page=reset&action=reset_edit&user_id=' . (int) $user_id, 'reset_edit', 'mo2f_reset-2fa' );
			return '<form action="' . esc_url( $reset_url ) . '" method="post" name="reset2fa" class="mo2f-reset-2fa-report-form"><input type="submit" name="mo2f_reset_2fa" value="' . esc_attr__( 'Reset 2FA', 'miniorange-2-factor-authentication' ) . '" class="mo2f-reset-settings-button" /></form>';
		}

		/**
		 * Builds the unblock-user button HTML for one report row.
		 *
		 * @param \WP_User $user User.
		 * @return string
		 */
		private function mo2f_get_unblock_user_button_html( $user ) {
			if ( get_site_option( 'mo2f_grace_period' ) && $this->mo2f_is_grace_period_expired( $user ) && MoWpnsConstants::GRACE_PERIOD_ACTION_BLOCK === $this->mo2f_get_effective_graceperiod_action( $user ) ) {
				return '<button onclick="mo2f_unblock_user(' . esc_js( $user->ID ) . ')" id="unblock-button-' . esc_attr( $user->ID ) . '" class="mo2f-reset-settings-button">' . esc_html__( 'Unblock User', 'miniorange-2-factor-authentication' ) . '</button>';
			}
			return '';
		}

		/**
		 * Table skeleton for the unregistered-users report.
		 *
		 * @return void
		 */
		public function mo2f_show_unregistered_user_details() {
			echo ' <table  id="mo2f_unregistered_user_details" class="display" cellspacing="0" width="100%" style="display:none">
      <thead>
        <tr>
			<th>' . esc_html__( 'Username', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Email', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Role', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Method Selected', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Blocked User', 'miniorange-2-factor-authentication' ) . '</th>
        </tr>
      </thead><tbody></tbody></table>';
		}

		/**
		 * Table skeleton for the registered-users report.
		 *
		 * @return void
		 */
		public function mo2f_show_registered_user_details() {
			echo ' <table  id="mo2f_registered_user_details" class="display" cellspacing="0" width="100%" style="display:none">
      <thead >
        <tr>
			<th>' . esc_html__( 'Username', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Email', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Role', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Method Selected', 'miniorange-2-factor-authentication' ) . '</th>
			<th>' . esc_html__( 'Reset 2FA', 'miniorange-2-factor-authentication' ) . '</th>
        </tr>
      </thead><tbody></tbody></table>';
		}

		/**
		 * Return Loader html.
		 *
		 * @return string
		 */
		public function mo2f_show_loader() {
			return 'jQuery("#mo2f_2fa_popup_dashboard_loader").html("<span class=\'mo2f_loader\' id=\'mo2f_loader\'></span>");
				jQuery("#mo2f_2fa_popup_dashboard_loader").css("display", "block");';
		}

		/**
		 * Return Loader html.
		 *
		 * @return string
		 */
		public function mo2f_hide_loader() {
			return 'jQuery("#mo2f_2fa_popup_dashboard_loader").css("display", "none");';
		}

		/**
		 * ISO 3166-1 alpha-2 code => country name, for the Geo Blocking picker.
		 *
		 * @return array
		 */
		public static function mo2f_get_country_list() {
			return array(
				'AF' => 'Afghanistan',
				'AX' => 'Åland Islands',
				'AL' => 'Albania',
				'DZ' => 'Algeria',
				'AS' => 'American Samoa',
				'AD' => 'Andorra',
				'AO' => 'Angola',
				'AI' => 'Anguilla',
				'AQ' => 'Antarctica',
				'AG' => 'Antigua and Barbuda',
				'AR' => 'Argentina',
				'AM' => 'Armenia',
				'AW' => 'Aruba',
				'AU' => 'Australia',
				'AT' => 'Austria',
				'AZ' => 'Azerbaijan',
				'BS' => 'Bahamas',
				'BH' => 'Bahrain',
				'BD' => 'Bangladesh',
				'BB' => 'Barbados',
				'BY' => 'Belarus',
				'BE' => 'Belgium',
				'BZ' => 'Belize',
				'BJ' => 'Benin',
				'BM' => 'Bermuda',
				'BT' => 'Bhutan',
				'BO' => 'Bolivia',
				'BA' => 'Bosnia and Herzegovina',
				'BW' => 'Botswana',
				'BR' => 'Brazil',
				'BN' => 'Brunei',
				'BG' => 'Bulgaria',
				'BF' => 'Burkina Faso',
				'BI' => 'Burundi',
				'KH' => 'Cambodia',
				'CM' => 'Cameroon',
				'CA' => 'Canada',
				'CV' => 'Cape Verde',
				'KY' => 'Cayman Islands',
				'CF' => 'Central African Republic',
				'TD' => 'Chad',
				'CL' => 'Chile',
				'CN' => 'China',
				'CO' => 'Colombia',
				'KM' => 'Comoros',
				'CG' => 'Congo',
				'CD' => 'Congo (DRC)',
				'CR' => 'Costa Rica',
				'CI' => "Côte d'Ivoire",
				'HR' => 'Croatia',
				'CU' => 'Cuba',
				'CY' => 'Cyprus',
				'CZ' => 'Czechia',
				'DK' => 'Denmark',
				'DJ' => 'Djibouti',
				'DM' => 'Dominica',
				'DO' => 'Dominican Republic',
				'EC' => 'Ecuador',
				'EG' => 'Egypt',
				'SV' => 'El Salvador',
				'GQ' => 'Equatorial Guinea',
				'ER' => 'Eritrea',
				'EE' => 'Estonia',
				'SZ' => 'Eswatini',
				'ET' => 'Ethiopia',
				'FJ' => 'Fiji',
				'FI' => 'Finland',
				'FR' => 'France',
				'GA' => 'Gabon',
				'GM' => 'Gambia',
				'GE' => 'Georgia',
				'DE' => 'Germany',
				'GH' => 'Ghana',
				'GI' => 'Gibraltar',
				'GR' => 'Greece',
				'GL' => 'Greenland',
				'GD' => 'Grenada',
				'GU' => 'Guam',
				'GT' => 'Guatemala',
				'GN' => 'Guinea',
				'GW' => 'Guinea-Bissau',
				'GY' => 'Guyana',
				'HT' => 'Haiti',
				'HN' => 'Honduras',
				'HK' => 'Hong Kong',
				'HU' => 'Hungary',
				'IS' => 'Iceland',
				'IN' => 'India',
				'ID' => 'Indonesia',
				'IR' => 'Iran',
				'IQ' => 'Iraq',
				'IE' => 'Ireland',
				'IL' => 'Israel',
				'IT' => 'Italy',
				'JM' => 'Jamaica',
				'JP' => 'Japan',
				'JO' => 'Jordan',
				'KZ' => 'Kazakhstan',
				'KE' => 'Kenya',
				'KI' => 'Kiribati',
				'KP' => 'North Korea',
				'KR' => 'South Korea',
				'KW' => 'Kuwait',
				'KG' => 'Kyrgyzstan',
				'LA' => 'Laos',
				'LV' => 'Latvia',
				'LB' => 'Lebanon',
				'LS' => 'Lesotho',
				'LR' => 'Liberia',
				'LY' => 'Libya',
				'LI' => 'Liechtenstein',
				'LT' => 'Lithuania',
				'LU' => 'Luxembourg',
				'MO' => 'Macao',
				'MG' => 'Madagascar',
				'MW' => 'Malawi',
				'MY' => 'Malaysia',
				'MV' => 'Maldives',
				'ML' => 'Mali',
				'MT' => 'Malta',
				'MH' => 'Marshall Islands',
				'MR' => 'Mauritania',
				'MU' => 'Mauritius',
				'MX' => 'Mexico',
				'FM' => 'Micronesia',
				'MD' => 'Moldova',
				'MC' => 'Monaco',
				'MN' => 'Mongolia',
				'ME' => 'Montenegro',
				'MA' => 'Morocco',
				'MZ' => 'Mozambique',
				'MM' => 'Myanmar',
				'NA' => 'Namibia',
				'NR' => 'Nauru',
				'NP' => 'Nepal',
				'NL' => 'Netherlands',
				'NZ' => 'New Zealand',
				'NI' => 'Nicaragua',
				'NE' => 'Niger',
				'NG' => 'Nigeria',
				'MK' => 'North Macedonia',
				'NO' => 'Norway',
				'OM' => 'Oman',
				'PK' => 'Pakistan',
				'PW' => 'Palau',
				'PS' => 'Palestine',
				'PA' => 'Panama',
				'PG' => 'Papua New Guinea',
				'PY' => 'Paraguay',
				'PE' => 'Peru',
				'PH' => 'Philippines',
				'PL' => 'Poland',
				'PT' => 'Portugal',
				'PR' => 'Puerto Rico',
				'QA' => 'Qatar',
				'RO' => 'Romania',
				'RU' => 'Russia',
				'RW' => 'Rwanda',
				'WS' => 'Samoa',
				'SM' => 'San Marino',
				'SA' => 'Saudi Arabia',
				'SN' => 'Senegal',
				'RS' => 'Serbia',
				'SC' => 'Seychelles',
				'SL' => 'Sierra Leone',
				'SG' => 'Singapore',
				'SK' => 'Slovakia',
				'SI' => 'Slovenia',
				'SB' => 'Solomon Islands',
				'SO' => 'Somalia',
				'ZA' => 'South Africa',
				'SS' => 'South Sudan',
				'ES' => 'Spain',
				'LK' => 'Sri Lanka',
				'SD' => 'Sudan',
				'SR' => 'Suriname',
				'SE' => 'Sweden',
				'CH' => 'Switzerland',
				'SY' => 'Syria',
				'TW' => 'Taiwan',
				'TJ' => 'Tajikistan',
				'TZ' => 'Tanzania',
				'TH' => 'Thailand',
				'TL' => 'Timor-Leste',
				'TG' => 'Togo',
				'TO' => 'Tonga',
				'TT' => 'Trinidad and Tobago',
				'TN' => 'Tunisia',
				'TR' => 'Türkiye',
				'TM' => 'Turkmenistan',
				'TV' => 'Tuvalu',
				'UG' => 'Uganda',
				'UA' => 'Ukraine',
				'AE' => 'United Arab Emirates',
				'GB' => 'United Kingdom',
				'US' => 'United States',
				'UY' => 'Uruguay',
				'UZ' => 'Uzbekistan',
				'VU' => 'Vanuatu',
				'VA' => 'Vatican City',
				'VE' => 'Venezuela',
				'VN' => 'Vietnam',
				'YE' => 'Yemen',
				'ZM' => 'Zambia',
				'ZW' => 'Zimbabwe',
			);
		}
	}

	Mo2f_Common_Helper::instance();
}
