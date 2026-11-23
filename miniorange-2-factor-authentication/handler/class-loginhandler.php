<?php
/**
 * File contains function related to login flow.
 *
 * @package miniOrange-2-factor-authentication/handler
 */

namespace TwoFA\Handler;

use TwoFA\Handler\Twofa\Miniorange_Password_2Factor_Login;
use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Helper\MoWpnsHandler;
use TwoFA\Handler\Mo2f_Main_Handler;
use TwoFA\Traits\Instance;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'LoginHandler' ) ) {
	/**
	 * Class LoginHandler
	 */
	class LoginHandler {

		use Instance;

		/**
		 * Class LoginHandler constructor
		 */
		public function __construct() {
			add_action( 'init', array( $this, 'mo_wpns_init' ) );
			if ( get_site_option( 'mo2f_restrict_restAPI' ) ) {
				add_action( 'rest_api_init', array( $this, 'mo_block_rest_api' ) );
			}

			if ( get_site_option( 'mo2f_enable_xmlrpc' ) ) {
				add_filter( 'xmlrpc_enabled', '__return_false' );
				add_action( 'init', array( $this, 'mo2f_block_xmlrpc_requests' ), 1 );
			}

			add_action( 'wp_login', array( $this, 'mo_wpns_login_success' ) );
			add_action( 'wp_login_failed', array( $this, 'mo_wpns_login_failed' ) );

			if ( get_site_option( 'mo_wpns_activate_recaptcha_for_woocommerce_registration' ) ) {
				add_action( 'woocommerce_register_post', array( $this, 'wooc_validate_user_captcha_register' ), 1, 3 );
			}

			add_action( 'woocommerce_account_dashboard', array( $this, 'mo2f_render_wc_account_trust_badge' ) );
		}

		/**
		 * Shows a short 2FA status note on the WooCommerce "My Account" dashboard.
		 *
		 * The "Manage two-factor authentication" link points at a wp-admin page.
		 * WooCommerce redirects any user without the `edit_posts` capability
		 * (e.g. the Customer/Subscriber roles) away from wp-admin entirely by
		 * default (WC_Admin::prevent_admin_access()), before our page ever
		 * loads -- so linking there for a plain customer is a dead end. Only
		 * show the link to users who can actually reach it; everyone else gets
		 * the status message without a link that would just bounce them.
		 *
		 * @return void
		 */
		public function mo2f_render_wc_account_trust_badge() {
			$current_user = wp_get_current_user();
			if ( ! $current_user || 0 === $current_user->ID ) {
				return;
			}
			$main_handler       = new Mo2f_Main_Handler();
			$twofa_required     = $main_handler->mo2f_check_if_twofa_is_enabled( $current_user );
			$can_reach_wp_admin = current_user_can( 'edit_posts' );
			$box_style          = 'margin:0 0 20px;padding:12px 16px;border:1px solid #d9dde1;border-left:4px solid #1f6f64;border-radius:4px;background:#f7faf9;font-size:14px;line-height:1.5;';

			if ( $twofa_required ) {
				$message = esc_html__( 'Your account requires two-factor authentication for sign-in.', 'miniorange-2-factor-authentication' );
			} else {
				$message = esc_html__( 'Want extra security? You can turn on optional two-factor authentication for your account.', 'miniorange-2-factor-authentication' );
			}

			echo '<div class="mo2f-wc-trust-badge" style="' . esc_attr( $box_style ) . '">'
				. '&#x1F512; ' . $message . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $message is esc_html__() output, escaped at assignment above.

			if ( $can_reach_wp_admin ) {
				$account_url = admin_url( 'admin.php?page=mo_2fa_my_account' );
				echo '<a href="' . esc_url( $account_url ) . '">' . esc_html__( 'Manage two-factor authentication', 'miniorange-2-factor-authentication' ) . '</a>';
			} else {
				echo esc_html__( 'Contact the site administrator to set this up for your account.', 'miniorange-2-factor-authentication' );
			}

			echo '</div>';
		}

		/**
		 * Blocks the rest api and show 403 error screen.
		 *
		 * @return void
		 */
		public function mo_block_rest_api() {
			if ( isset( $_SERVER['REQUEST_URI'] ) && strpos( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '/wp-json/wp/v2/users' ) ) {
				include_once 'mo-block.html';
				exit;
			}
		}

		/**
		 * Hard-blocks any request to xmlrpc.php. The xmlrpc_enabled filter alone
		 * only turns off a handful of methods (pingbacks, wp_xmlrpc_server::login)
		 * -- it doesn't stop the endpoint from responding to system.listMethods,
		 * wp.getUsersBlogs, and other calls still usable for credential stuffing
		 * or pingback-based DDoS amplification.
		 *
		 * @return void
		 */
		public function mo2f_block_xmlrpc_requests() {
			if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
				status_header( 403 );
				include_once 'mo-block.html';
				exit;
			}
		}

		/**
		 * Initiates network security flow.
		 *
		 * @return void
		 */
		public function mo_wpns_init() {
			add_action( 'show_user_profile', array( $this, 'twofa_on_user_profile' ), 10, 3 );
			add_action( 'edit_user_profile', array( $this, 'twofa_on_user_profile' ), 10, 3 );
			add_action( 'show_user_profile', array( $this, 'mo2f_render_recent_logins_on_profile' ), 10, 3 );
			add_action( 'personal_options_update', array( $this, 'user_two_factor_options_update' ), 10, 3 );
			add_action( 'edit_user_profile_update', array( $this, 'user_two_factor_options_update' ), 10, 3 );
			global $mo2f_mo_wpns_utility, $mo2f_dir_name;
			$w_a_f_enabled = get_site_option( 'WAFEnabled' );
			$waflevel      = get_site_option( 'WAF' );
			if ( 1 === $w_a_f_enabled ) {
				if ( 'PluginLevel' === $waflevel ) {
					if ( file_exists( $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'WAF' . DIRECTORY_SEPARATOR . 'mo-waf-plugin.php' ) ) {
						include_once $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'WAF' . DIRECTORY_SEPARATOR . 'mo-waf-plugin.php';
					}
				}
			}

			if ( $this->mo2f_is_login_related_request() ) {
				$user_ip        = $mo2f_mo_wpns_utility->get_client_ip();
				$user_ip        = sanitize_text_field( $user_ip );
				$mo_wpns_config = new MoWpnsHandler();
				$is_whitelisted = $mo_wpns_config->mo2f_is_whitelisted( $user_ip );
				$is_ip_blocked  = false;
				if ( ! $is_whitelisted ) {
					$is_ip_blocked = $mo_wpns_config->is_ip_blocked_in_anyway( $user_ip );
				}
				if ( $is_ip_blocked ) {
					include_once 'mo-block.html';
					exit;
				}
			}
		}

		/**
		 * Whether the current request is an authentication entry point (the
		 * login page or XML-RPC) rather than an ordinary front-end/admin page
		 * view. IP blocking is meant to stop login attempts, not take the
		 * whole site offline for every visitor -- which is what happened when
		 * this ran on every request: on any site behind a reverse proxy or
		 * CDN, every visitor shares the same REMOTE_ADDR, so ordinary bot
		 * traffic against wp-login.php could get that one shared "IP"
		 * blocked and lock out the entire site, admins included.
		 *
		 * @return bool
		 */
		private function mo2f_is_login_related_request() {
			global $pagenow;
			if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
				return true;
			}
			return isset( $pagenow ) && 'wp-login.php' === $pagenow;
		}

		/**
		 * Includes user-profile-2fa.php file if exists.
		 *
		 * @param object $user User object.
		 * @return void
		 */
		public function twofa_on_user_profile( $user ) {
			global $mo2f_dir_name;
			$main_handler  = new Mo2f_Main_Handler();
			$twofa_enabled = $main_handler->mo2f_check_if_twofa_is_enabled( $user );
			if ( $twofa_enabled && file_exists( $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'user-profile-2fa.php' ) ) {
				include_once $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'user-profile-2fa.php';
			}
		}

		/**
		 * Renders a "Recent Logins" panel on a user's profile page.
		 *
		 * @param \WP_User $user Profile being viewed.
		 * @return void
		 */
		public function mo2f_render_recent_logins_on_profile( $user ) {
			global $mo2f_dir_name;
			if ( ! current_user_can( 'edit_user', $user->ID ) ) {
				return;
			}
			if ( file_exists( $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'user-profile-recent-logins.php' ) ) {
				include $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'user-profile-recent-logins.php';
			}
		}

		/**
		 * Includes user-profile-2fa-update.php file if exists.
		 *
		 * @param integer $user_id User Id.
		 * @return void
		 */
		public function user_two_factor_options_update( $user_id ) {
			global $mo2f_dir_name;
			if ( file_exists( $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'user-profile-2fa-update.php' ) ) {
				include_once $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'user-profile-2fa-update.php';
			}
		}

		/**
		 * Adds transaction report to network transaction table and updates the users with password option in the options table.
		 *
		 * @param string $username Username of the user.
		 * @return mixed
		 */
		public function mo_wpns_login_success( $username ) {
			global $mo2f_mo_wpns_utility, $mo2fdb_queries;
			$mo_wpns_config = new MoWpnsHandler();
			$user_ip        = $mo2f_mo_wpns_utility->get_client_ip();
			$mo_wpns_config->move_failed_transactions_to_past_failed( $user_ip );
			$user              = get_user_by( 'login', $username );
			$user_roles        = get_userdata( $user->ID )->roles;
			$user_role_enabled = 0;
			foreach ( $user_roles as $user_role ) {
				if ( get_site_option( 'mo2fa_' . $user_role ) ) {
					$user_role_enabled = 1;
					break;
				}
			}
			$is_customer_registered = 'SUCCESS' === $mo2fdb_queries->mo2f_get_user_detail( 'user_registration_with_miniorange', $user->ID );
			if ( $user_role_enabled && $is_customer_registered && get_site_option( 'mo_wpns_enable_unusual_activity_email_to_user' ) ) {
				$mo2f_mo_wpns_utility->send_notification_to_user_for_unusual_activities( $username, $user_ip, MoWpnsConstants::LOGGED_IN_FROM_NEW_IP );
			}
			if ( 'true' === get_site_option( 'mo2f_enable_login_report' ) ) {
				global $mo2f_wpns_db_queries;
				$mo2f_wpns_db_queries->mo2f_insert_transaction_audit( $user_ip, $username, MoWpnsConstants::LOGIN_TRANSACTION, MoWpnsConstants::SUCCESS );
			}
		}

		/**
		 * Adds the failed login entry in network transactions table and sends the notification regarding the same on administrator's email ID.
		 *
		 * @param string $username Username of the user.
		 * @return void
		 */
		public function mo_wpns_login_failed( $username ) {
			global $mo2f_mo_wpns_utility, $mo2fdb_queries;
			$user_ip = $mo2f_mo_wpns_utility->get_client_ip();
			if ( empty( $user_ip ) || empty( $username ) ) {
				return;
			}
			$mo_wpns_config = new MoWpnsHandler();
			$is_whitelisted = $mo_wpns_config->mo2f_is_whitelisted( $user_ip );
			if ( ! $is_whitelisted ) {
				$this->mo2f_track_failed_login_for_lockout( $user_ip );
			}
			if ( ! MoWpnsUtility::get_mo2f_db_option( 'mo2f_enable_brute_force', 'site_option' ) ) {
				return;
			}
			if ( 'true' === get_site_option( 'mo2f_enable_login_report' ) ) {
				global $mo2f_wpns_db_queries;
				$mo2f_wpns_db_queries->mo2f_insert_transaction_audit( $user_ip, $username, MoWpnsConstants::LOGIN_TRANSACTION, MoWpnsConstants::FAILED );
			}
			if ( ! $is_whitelisted ) {
				$user = get_user_by( 'login', $username );
				if ( ! $user ) {
					return;
				}
				$user_roles        = get_userdata( $user->ID )->roles;
				$user_role_enabled = 0;
				foreach ( $user_roles as $user_role ) {
					if ( get_site_option( 'mo2fa_' . $user_role ) ) {
						$user_role_enabled = 1;
						break;
					}
				}
				$is_customer_registered = 'SUCCESS' === $mo2fdb_queries->mo2f_get_user_detail( 'user_registration_with_miniorange', $user->ID );
				if ( get_site_option( 'mo_wpns_enable_unusual_activity_email_to_user' ) && $user_role_enabled && $is_customer_registered ) {
					$mo2f_mo_wpns_utility->send_notification_to_user_for_unusual_activities( $username, $user_ip, MoWpnsConstants::FAILED_LOGIN_ATTEMPTS_FROM_NEW_IP );
				}
			}
		}

		/**
		 * Counts failed logins per IP in a fixed window and auto-blocks the IP
		 * once the configured threshold is reached. Caller already excludes
		 * whitelisted IPs.
		 *
		 * The counter and its window-expiry live together in one wp_options row
		 * (a JSON blob) so "reset if the window expired, then increment" can be
		 * done as a single read-modify-write under `SELECT ... FOR UPDATE`
		 * inside a transaction. A bare atomic `UPDATE ... SET value = value + 1`
		 * is not enough here: this counter also has to conditionally reset on
		 * window expiry, and two concurrent requests racing into that reset
		 * branch at once (e.g. right as the window turns over) can each wipe
		 * out increments the other just landed -- row-level locking is what
		 * actually closes that race, not just the increment being atomic.
		 * (The same class of bug -- a transient read-then-write -- was fixed
		 * for the per-account OTP-attempt counter in
		 * MoWpnsUtility::mo2f_decrement_login_attempts(); a plain option is
		 * used here instead of a transient for the same reason given there:
		 * transients can live purely in an external object cache and never
		 * touch the options table at all.)
		 *
		 * @param string $user_ip IP address of the failed login attempt.
		 * @return void
		 */
		private function mo2f_track_failed_login_for_lockout( $user_ip ) {
			$settings = get_site_option( 'mo2f_brute_force_lockout_settings', array() );
			if ( empty( $settings['enabled'] ) ) {
				return;
			}
			$max_attempts = isset( $settings['max_attempts'] ) ? (int) $settings['max_attempts'] : 5;
			$time_window  = isset( $settings['time_window'] ) ? (int) $settings['time_window'] : 300;
			$lockout_time = isset( $settings['lockout_time'] ) ? (int) $settings['lockout_time'] : 1800;

			global $wpdb;
			$option_name = 'mo2f_bf_attempts_' . md5( 'ip_' . $user_ip );
			$now         = time();

			// Make sure the row exists before we try to lock it. The unique index
			// on option_name makes this safe under concurrency: if two requests
			// race here, the loser's INSERT just no-ops instead of erroring.
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- atomic upsert, see docblock above.
				$wpdb->prepare(
					"INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')
						ON DUPLICATE KEY UPDATE option_name = option_name",
					$option_name,
					wp_json_encode( array( 'count' => 0, 'expiry' => 0 ) )
				)
			);

			$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- row lock needs a real transaction.
			$raw  = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s FOR UPDATE", $option_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- SELECT ... FOR UPDATE can't go through the options cache.
			$data = json_decode( (string) $raw, true );
			if ( ! is_array( $data ) || ! isset( $data['count'], $data['expiry'] ) || (int) $data['expiry'] < $now ) {
				$data = array(
					'count'  => 0,
					'expiry' => $now + $time_window,
				);
			}
			++$data['count'];
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- writing back inside the locked transaction.
				$wpdb->prepare(
					"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s",
					wp_json_encode( $data ),
					$option_name
				)
			);
			$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- closes the transaction started above.
			wp_cache_delete( $option_name, 'options' );

			if ( $data['count'] >= $max_attempts ) {
				delete_option( $option_name );
				$mo_wpns_config = new MoWpnsHandler();
				$mo_wpns_config->mo_wpns_block_ip(
					$user_ip,
					sprintf( 'Brute-force: %d failed login attempts within %d seconds', $max_attempts, $time_window ),
					false,
					$lockout_time
				);
			}
		}
	}
}
