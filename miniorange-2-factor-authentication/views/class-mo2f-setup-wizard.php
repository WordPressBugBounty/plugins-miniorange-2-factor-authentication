<?php
/**
 * This file contains all the functions and views regarding setup wizard flow
 *
 * @package miniorange-2-factor-authentication/views
 */

// Needed in both.

namespace TwoFA\Views;

use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Handler\Twofa\MO2f_Cloud_Onprem_Interface;
use TwoFA\Handler\Twofa\Miniorange_Authentication;
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'Mo2f_Setup_Wizard' ) ) {
	/**
	 * Includes all the functions and views regarding setup wizard flow
	 */
	class Mo2f_Setup_Wizard {

		/**
		 * Total steps present in the setup wizard.
		 *
		 * @var array
		 */
		private $wizard_steps;

		/**
		 * Step on which user is present during setup wizard.
		 *
		 * @var string
		 */
		private $current_step;

		/**
		 * Includes styles , scripts and redirected URLs.
		 *
		 * @return void
		 */
		public function mo2f_setup_page() {
			// Get page argument from $_GET array.

			$page = ( isset( $_GET['page'] ) ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Reading GET parameter from the URL for checking the tab name, doesn't require nonce verification.
			if ( empty( $page ) || 'mo2f-setup-wizard' !== $page ) {
				return;
			}
			if ( get_site_option( 'mo2f_setup_complete' ) === 1 ) {
				$this->mo2f_redirect_to_2fa_dashboard();
			}
			$wizard_steps       = array(
				'welcome'                => array(
					'content' => array( $this, 'mo2f_step_welcome' ),
				),
				'login_methods'          => array(
					'content' => array( $this, 'mo2f_step_login_methods' ),
					'save'    => array( $this, 'mo2f_step_login_methods_save' ),
				),
				'settings_configuration' => array(
					'content' => array( $this, 'mo2f_step_global_2fa_methods' ),
					'save'    => array( $this, 'mo2f_step_global_2fa_methods_save' ),
				),
				'secure_account'         => array(
					'content' => array( $this, 'mo2f_step_secure_account' ),
				),
				'finish'                 => array(
					'content' => array( $this, 'mo_2fa_setup_wizard_completed' ),
				),
			);
			$this->wizard_steps = apply_filters( 'mo2f_wizard_default_steps', $wizard_steps );

			// Set current step.
			$current_step       = ( isset( $_GET['current-step'] ) ) ? sanitize_text_field( wp_unslash( $_GET['current-step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Reading GET parameter from the URL for checking the tab name, doesn't require nonce verification.
			$this->current_step = ! empty( $current_step ) && isset( $this->wizard_steps[ $current_step ] ) ? $current_step : current( array_keys( $this->wizard_steps ) );
			if ( isset( $_GET['mo2f_skip_wizard'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified in mo2f_skip_wizard().
				$this->mo2f_skip_wizard();
			}
			wp_register_style( 'mo_2fa_admin_setupWizard', plugins_url( 'includes' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'setup-wizard.min.css', __DIR__ ), array(), MO2F_VERSION );
			wp_register_style( 'mo_2fa_admin_wp_skin_style', plugins_url( 'includes' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'mo2f-admin-wp-skin.css', __DIR__ ), array( 'mo_2fa_admin_setupWizard' ), MO2F_VERSION );
			wp_enqueue_script( 'mo2f_setup_wizard', plugins_url( 'includes' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'setup-wizard.min.js', __DIR__ ), array( 'jquery' ), MO2F_VERSION, false );
			$save_step = ( isset( $_POST['save_step'] ) ) ? sanitize_text_field( wp_unslash( $_POST['save_step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Reading POST parameter for checking the saved step, doesn't require nonce verification for the 1st window.
			if ( ! empty( $save_step ) && ! empty( $this->wizard_steps[ $this->current_step ]['save'] ) ) {
				call_user_func( $this->wizard_steps[ $this->current_step ]['save'] );
			}
			wp_enqueue_script( 'jquery' );
			$this->mo2f_setup_page_header();
			wp_register_script( 'mo2f_qr_code_minjs', plugins_url( '/includes/jquery-qrcode/jquery-qrcode.min.js', __DIR__ ), array(), MO2F_VERSION, true );
			wp_register_script( 'mo2f_phone_js', plugins_url( '/includes/js/phone.min.js', __DIR__ ), array(), MO2F_VERSION, true );
			wp_register_style( 'mo_2fa_admin_setupWizard', plugins_url( 'includes/css/setup-wizard.min.css', __DIR__ ), array(), MO2F_VERSION );
			wp_register_style( 'mo2f_phone_css', plugins_url( 'includes/css/phone.min.css', __DIR__ ), array(), MO2F_VERSION );
			echo '<head>';
			wp_print_scripts( 'mo2f_qr_code_minjs' );
			wp_print_scripts( 'mo2f_phone_js' );
			wp_print_styles( 'mo2f_phone_css' );
			wp_print_styles( 'mo_2fa_admin_setupWizard' );
			wp_print_styles( 'dashicons' );
			echo '</head>';
			$this->mo2f_setup_page_content();
			?>
			<?php
			exit();
		}

		/**
		 * Shows congratulations message.
		 *
		 * @return void
		 */
		public function mo_2fa_setup_wizard_completed() {
			?>
			<div class="mo2f-wizard-finish">
				<p class="mo2f-step-show"> <?php esc_html_e( 'Setup complete', 'miniorange-2-factor-authentication' ); ?></p>
				<h3><?php esc_html_e( 'Congratulations!', 'miniorange-2-factor-authentication' ); ?></h3>
				<p><?php esc_html_e( 'You have successfully configured two-factor authentication.', 'miniorange-2-factor-authentication' ); ?></p>
				<input type="button" name="mo2f_next_step4" id="mo2f_next_step4" class="mo2f-modal__btn button button-primary" value="<?php echo esc_attr__( 'Go to plugin dashboard', 'miniorange-2-factor-authentication' ); ?>" />
			</div>
			<script>
				jQuery('#mo2f_next_step4').click(function(e) {

					localStorage.setItem("last_tab", 'unlimittedUser_2fa');
					window.location.href = '<?php echo esc_js( admin_url() ); ?>' + 'admin.php?page=mo_2fa_dashboard';
				});
			</script>
			<?php
		}

		/**
		 * Load script in header on setup wizard.
		 *
		 * @return void
		 */
		public function mo2f_setup_wizard_header() {
			// both.
			?>
			<!DOCTYPE html>
			<html <?php language_attributes(); ?>>

			<head>
				<meta name="viewport" content="width=device-width" />
				<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
				<title><?php esc_html_e( 'miniOrange 2-factor Setup Wizard', 'miniorange-2-factor-authentication' ); ?></title>
				<?php do_action( 'admin_print_styles' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook. ?>
				<?php do_action( 'admin_print_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook. ?>
				<?php do_action( 'admin_head' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook. ?>
			</head>

			<body class="mo2f_setup_wizard">
			<?php
		}
		/**
		 * Header of the setup wizard
		 *
		 * @return void
		 */
		private function mo2f_setup_page_header() {
			?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta name="viewport" content="width=device-width" />
			<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
			<title><?php esc_html_e( 'miniOrange 2FA &rsaquo; Setup Wizard', 'miniorange-2-factor-authentication' ); ?></title>
			<?php
			wp_print_styles( 'mo_2fa_admin_setupWizard' );
			wp_print_styles( 'mo_2fa_admin_wp_skin_style' );
			wp_print_scripts( 'jquery' );
			wp_print_scripts( 'jquery-ui-core' );
			wp_print_scripts( 'mo2f_setup_wizard' );
			?>
		</head>
		<body class="mo2f_body">
				<header class="mo2f-setup-wizard-header">
					<img width="70px" height="auto" src="<?php echo esc_url( plugin_dir_url( __DIR__ ) . 'includes/images/miniorange-new-logo.png' ); ?>" alt="<?php esc_attr_e( 'miniOrange 2-factor Logo', 'miniorange-2-factor-authentication' ); ?>" >
					<h1><?php esc_html_e( 'miniOrange 2-factor authentication Setup', 'miniorange-2-factor-authentication' ); ?></h1>
					<span class="mo2f_loader" id="mo2f_loader" style="display: none;"></span>
				</header>
			<?php
		}
		/**
		 * To redirect to the dashboard.
		 *
		 * @return void
		 */
		private function mo2f_redirect_to_2fa_dashboard() {
			wp_safe_redirect(
				add_query_arg(
					array( 'page' => 'mo_2fa_dashboard' ),
					admin_url( 'admin.php' )
				)
			);
			exit();
		}
		/**
		 * Get the next setup during setup wizard.
		 *
		 * @return string
		 */
		private function mo2f_get_next_step() {
			// Get current step.
			$current_step = $this->current_step;

			// Array of step keys.
			$keys = array_keys( $this->wizard_steps );
			if ( end( $keys ) === $current_step ) { // If last step is active then return WP Admin URL.
				return admin_url();
			}

			// Search for step index in step keys.
			$step_index = array_search( $current_step, $keys, true );
			if ( false === $step_index ) { // If index is not found then return empty string.
				return '';
			}

			// Return next step.
			return add_query_arg( 'current-step', $keys[ $step_index + 1 ] );
		}
		/**
		 * Call respective function based on current step.
		 *
		 * @return void
		 */
		private function mo2f_setup_page_content() {
			?>
		<div class="mo2f-setup-content">
			<?php
			if ( ! empty( $this->wizard_steps[ $this->current_step ]['content'] ) ) {
				call_user_func( $this->wizard_steps[ $this->current_step ]['content'] );
			}
			?>
		</div>
			<?php
		}
		/**
		 * Step View of welcome Page
		 *
		 * @return void
		 */
		private function mo2f_step_welcome() {
			$this->mo2f_welcome_step( $this->mo2f_get_next_step() );
		}
		/**
		 * Welcome step
		 *
		 * @param array $next_step url of the next step.
		 * @return void
		 */
		public function mo2f_welcome_step( $next_step ) {
			$redirect  = 'enforce-2fa';

			?>
		<h3><?php esc_html_e( 'Let us help you get started', 'miniorange-2-factor-authentication' ); ?></h3>
		<p class="mo2f-setup-wizard-font"><?php esc_html_e( 'This wizard will assist you with plugin configuration and the 2FA settings for you and the users on this website.', 'miniorange-2-factor-authentication' ); ?></p>

		<div class="mo2f-setup-actions">
			<a class="button button-primary"
				href="<?php echo esc_url( $next_step ); ?>">
				<?php esc_html_e( 'Let’s get started!', 'miniorange-2-factor-authentication' ); ?>
			</a>
			<a class="button button-secondary mo2f-first-time-wizard"
				href="<?php echo esc_url( $this->mo2f_get_skip_url() ); ?>">
				<?php esc_html_e( 'Skip Setup Wizard', 'miniorange-2-factor-authentication' ); ?>
			</a>
		</div>
			<?php
		}

		/**
		 * Returns the nonce protected URL that skips the wizard from the current step.
		 *
		 * @return string
		 */
		private function mo2f_get_skip_url() {
			return wp_nonce_url(
				add_query_arg(
					array(
						'page'             => 'mo2f-setup-wizard',
						'current-step'     => $this->current_step,
						'mo2f_skip_wizard' => 1,
					),
					admin_url( 'admin.php' )
				),
				'mo2f-skip-setup-wizard'
			);
		}

		/**
		 * Records the step on which the wizard was skipped and leaves the settings untouched.
		 *
		 * @return void
		 */
		private function mo2f_skip_wizard() {
			check_admin_referer( 'mo2f-skip-setup-wizard' );
			$stages = array(
				'welcome'                => 'Welcome',
				'login_methods'          => 'Login Methods',
				'settings_configuration' => 'Settings Configuration',
				'secure_account'         => 'Secure Your Account',
			);
			$stage  = isset( $stages[ $this->current_step ] ) ? $stages[ $this->current_step ] : 'Welcome';
			update_site_option( 'mo2f_wizard_skipped', $stage );
			delete_site_option( 'mo2f_wizard_skipped_notice_dismissed' );
			$this->mo2f_redirect_to_2fa_dashboard();
		}

		/**
		 * Login methods step.
		 *
		 * @return void
		 */
		private function mo2f_step_login_methods() {
			$methods_details = MO2f_Cloud_Onprem_Interface::instance()->mo2f_plan_methods();
			$free_methods    = Mo2f_Common_Helper::mo2f_get_free_methods();
			$enabled_methods = Mo2f_Common_Helper::mo2f_get_enabled_free_methods();
			$backup_codes_on = get_site_option( 'mo2f_enable_backup_methods' ) && in_array( 'mo2f_back_up_codes', (array) get_site_option( 'mo2f_enabled_backup_methods' ), true );
			$is_registered   = Miniorange_Authentication::mo2f_is_customer_registered();
			$premium_methods = array();
			foreach ( $methods_details as $method => $details ) {
				if ( ! in_array( $method, $free_methods, true ) && ! empty( $details['crown'] ) ) {
					$premium_methods[] = $method;
				}
			}
			$show_error = isset( $_GET['mo2f_wizard_error'] ) && 'methods' === sanitize_key( wp_unslash( $_GET['mo2f_wizard_error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag.
			?>
			<form method="post" class="mo2f-setup-form mo2f-form-styles" id="mo2f_wizard_login_methods_form" autocomplete="off">
				<?php wp_nonce_field( 'mo2f-step-login-methods' ); ?>
				<div class="mo2f-step-setting-wrapper active" data-step-title="<?php esc_attr_e( 'Login methods', 'miniorange-2-factor-authentication' ); ?>">
					<h3><?php esc_html_e( 'Which 2FA methods can your users choose from?', 'miniorange-2-factor-authentication' ); ?></h3>
					<p class="mo2f_description"><?php esc_html_e( 'Users pick one of the selected methods when they set up 2FA. Select at least one method.', 'miniorange-2-factor-authentication' ); ?></p>
					<p id="mo2f_wizard_methods_error" class="mo2f_setup_font_color" <?php echo $show_error ? '' : 'hidden'; ?>><?php esc_html_e( 'Please select at least one method.', 'miniorange-2-factor-authentication' ); ?></p>
					<fieldset class="mo2f-wizard-methods">
						<?php foreach ( $free_methods as $method ) : ?>
							<label class="mo2f-wizard-method">
								<input type="checkbox" name="mo2f_login_methods[]" value="<?php echo esc_attr( $method ); ?>" <?php checked( in_array( $method, $enabled_methods, true ) ); ?> />
								<span class="mo2f-wizard-method-text">
									<b><?php echo esc_html( MoWpnsConstants::mo2f_convert_method_name( $method, 'cap_to_small' ) ); ?></b>
									<span><?php echo esc_html( isset( MoWpnsConstants::$mo2f_method_hints[ $method ] ) ? MoWpnsConstants::$mo2f_method_hints[ $method ] : '' ); ?></span>
									<?php if ( MoWpnsConstants::OTP_OVER_EMAIL === $method && ! $is_registered ) : ?>
										<em><?php esc_html_e( 'Offered to users once you log in to your miniOrange account.', 'miniorange-2-factor-authentication' ); ?></em>
									<?php endif; ?>
								</span>
							</label>
						<?php endforeach; ?>
						<?php foreach ( $premium_methods as $method ) : ?>
							<label class="mo2f-wizard-method mo2f-wizard-method--premium" title="<?php esc_attr_e( 'Available in the premium plans.', 'miniorange-2-factor-authentication' ); ?>">
								<input type="checkbox" disabled aria-disabled="true" />
								<span class="mo2f-wizard-method-text">
									<b><?php echo esc_html( MoWpnsConstants::mo2f_convert_method_name( $method, 'cap_to_small' ) ); ?> <span aria-hidden="true">&#128081;</span></b>
									<span><?php esc_html_e( 'Premium', 'miniorange-2-factor-authentication' ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<h3 class="mo2f-wizard-subheading"><?php esc_html_e( 'Backup codes', 'miniorange-2-factor-authentication' ); ?></h3>
					<fieldset>
						<label for="mo2f_wizard_backup_codes" class="mo2f-wizard-method">
							<input type="hidden" name="mo2f_backup_codes" value="0" />
							<input type="checkbox" name="mo2f_backup_codes" id="mo2f_wizard_backup_codes" value="1" <?php checked( $backup_codes_on ); ?> />
							<span class="mo2f-wizard-method-text">
								<b><?php esc_html_e( 'Allow users to log in with backup codes', 'miniorange-2-factor-authentication' ); ?></b>
								<span><?php esc_html_e( 'One-time codes users can download and use if they lose access to their 2FA method.', 'miniorange-2-factor-authentication' ); ?></span>
							</span>
						</label>
					</fieldset>
					<div class="mo2f-setup-actions">
						<button class="button button-primary" type="submit" name="save_step" value="1"><?php esc_html_e( 'Continue Setup', 'miniorange-2-factor-authentication' ); ?></button>
						<a href="<?php echo esc_url( $this->mo2f_get_skip_url() ); ?>" class="mo2f_setup_wizard_footer_buttons" style="float:right;"><?php esc_html_e( 'Skip Setup', 'miniorange-2-factor-authentication' ); ?></a>
					</div>
				</div>
			</form>
			<script>
				jQuery('#mo2f_wizard_login_methods_form').on('submit', function(e) {
					if ( ! jQuery('input[name="mo2f_login_methods[]"]:checked').length ) {
						e.preventDefault();
						jQuery('#mo2f_wizard_methods_error').removeAttr('hidden');
					}
				});
			</script>
			<?php
		}

		/**
		 * Saves the login methods step.
		 *
		 * @return void
		 */
		private function mo2f_step_login_methods_save() {
			check_admin_referer( 'mo2f-step-login-methods' );
			$posted   = isset( $_POST['mo2f_login_methods'] ) && is_array( $_POST['mo2f_login_methods'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['mo2f_login_methods'] ) ) : array();
			$selected = array_values( array_intersect( Mo2f_Common_Helper::mo2f_get_free_methods(), $posted ) );
			if ( empty( $selected ) ) {
				wp_safe_redirect( add_query_arg( 'mo2f_wizard_error', 'methods' ) );
				exit();
			}
			update_site_option( 'mo2f_auth_methods_for_users', $selected );
			update_site_option( 'mo2f_free_methods_selection_saved', 1 );

			$backup_methods = array_values( array_diff( (array) get_site_option( 'mo2f_enabled_backup_methods', array() ), array( 'mo2f_back_up_codes' ) ) );
			if ( ! empty( $_POST['mo2f_backup_codes'] ) ) {
				$backup_methods[] = 'mo2f_back_up_codes';
			}
			update_site_option( 'mo2f_enabled_backup_methods', $backup_methods );
			update_site_option( 'mo2f_enable_backup_methods', empty( $backup_methods ) ? 0 : 1 );
			wp_safe_redirect( esc_url_raw( remove_query_arg( 'mo2f_wizard_error', $this->mo2f_get_next_step() ) ) );
			exit();
		}

		/**
		 * Step that helps the admin set up 2FA for their own account.
		 *
		 * @return void
		 */
		private function mo2f_step_secure_account() {
			$common_helper = new Mo2f_Common_Helper();
			$user_id       = get_current_user_id();
			$finish_url    = $this->mo2f_get_next_step();
			?>
			<div class="mo2f-step-setting-wrapper active" data-step-title="<?php esc_attr_e( 'Secure your account', 'miniorange-2-factor-authentication' ); ?>">
			<?php
			if ( $common_helper->mo2f_is_2fa_set( $user_id ) ) {
				?>
				<h3><?php esc_html_e( 'Your account is protected', 'miniorange-2-factor-authentication' ); ?></h3>
				<p class="mo2f-setup-wizard-font"><?php esc_html_e( 'You have already set up two-factor authentication for your own account.', 'miniorange-2-factor-authentication' ); ?></p>
				<div class="mo2f-setup-actions">
					<a class="button button-primary" href="<?php echo esc_url( $finish_url ); ?>"><?php esc_html_e( 'Continue', 'miniorange-2-factor-authentication' ); ?></a>
				</div>
				<?php
			} else {
				$enabled_methods = Mo2f_Common_Helper::mo2f_get_enabled_free_methods();
				$setup_method    = in_array( MoWpnsConstants::GOOGLE_AUTHENTICATOR, $enabled_methods, true ) ? MoWpnsConstants::GOOGLE_AUTHENTICATOR : reset( $enabled_methods );
				$setup_url       = add_query_arg(
					array(
						'page'           => 'mo_2fa_my_account',
						'subpage'        => 'setupyour2fa',
						'mo2f_autosetup' => MoWpnsConstants::mo2f_get_method_slug( $setup_method ),
					),
					admin_url( 'admin.php' )
				);
				?>
				<h3><?php esc_html_e( 'Secure your own account', 'miniorange-2-factor-authentication' ); ?></h3>
				<p class="mo2f-setup-wizard-font">
					<?php
					printf(
						/* translators: %s: 2FA method name */
						esc_html__( 'Administrator accounts are the most valuable target on your site. Set up %s for your account now so your next login is protected by a second factor.', 'miniorange-2-factor-authentication' ),
						'<b>' . esc_html( MoWpnsConstants::mo2f_convert_method_name( $setup_method, 'cap_to_small' ) ) . '</b>'
					);
					?>
				</p>
				<div class="mo2f-setup-actions">
					<a class="button button-primary" id="mo2f_wizard_setup_own_2fa" href="<?php echo esc_url( $setup_url ); ?>"><?php esc_html_e( 'Set up 2FA for my account', 'miniorange-2-factor-authentication' ); ?></a>
					<a class="button button-secondary mo2f-first-time-wizard" href="<?php echo esc_url( $finish_url ); ?>"><?php esc_html_e( 'Do it later', 'miniorange-2-factor-authentication' ); ?></a>
				</div>
				<?php
			}
			?>
			</div>
			<?php
		}

		/**
		 * Setup Wizard settings
		 *
		 * @return void
		 */
		private function mo2f_step_global_2fa_methods() {
			?>
			<form method="post" class="mo2f-setup-form mo2f-form-styles" autocomplete="off">
				<?php wp_nonce_field( 'mo2f-step-choose-method' ); ?>
			<div class="mo2f-step-setting-wrapper active" data-step-title="<?php esc_html_e( 'Inline Registration', 'miniorange-2-factor-authentication' ); ?>">
				<?php $this->mo2f_inline_registration(); ?>
				<div class="mo2f-setup-actions">
					<button class="button button-primary" type="button" name="next_step_setting" onclick="mo2f_change_settings()" value="<?php esc_attr_e( 'Continue Setup', 'miniorange-2-factor-authentication' ); ?>"><?php esc_html_e( 'Continue Setup', 'miniorange-2-factor-authentication' ); ?></button>
					<a href="#skipwizard" class="mo2f_setup_wizard_footer_buttons" style="float:right;"><?php esc_html_e( 'Skip Setup', 'miniorange-2-factor-authentication' ); ?></a>
				</div>
			</div>
			<div class="mo2f-step-setting-wrapper" data-step-title="<?php esc_html_e( 'Choose User roles', 'miniorange-2-factor-authentication' ); ?>">
				<?php $this->mo2f_select_user_roles(); ?>
				<div class="mo2f-setup-actions">
					<a href="#inlinereg" onclick="mo2f_go_back_settings()">
						<span class="text-with-arrow text-with-arrow-left mo2f_setup_wizard_footer_buttons" style="float:left;">
							<svg viewBox="0 0 448 512" role="img" class="icon" data-icon="long-arrow-alt-left" data-prefix="far" focusable="false" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="12">
									<path xmlns="http://www.w3.org/2000/svg" fill="currentColor" d="M107.515 150.971L8.485 250c-4.686 4.686-4.686 12.284 0 16.971L107.515 366c7.56 7.56 20.485 2.206 20.485-8.485v-71.03h308c6.627 0 12-5.373 12-12v-32c0-6.627-5.373-12-12-12H128v-71.03c0-10.69-12.926-16.044-20.485-8.484z"></path>
							</svg> <?php esc_html_e( 'Go Back', 'miniorange-2-factor-authentication' ); ?>
						</span>
					</a>
					<button class="button button-primary" type="button" name="next_step_setting" onclick="mo2f_change_settings()" value="<?php esc_attr_e( 'Continue Setup', 'miniorange-2-factor-authentication' ); ?>"><?php esc_html_e( 'Continue Setup', 'miniorange-2-factor-authentication' ); ?></button>
					<a href="#skipwizard" class="mo2f_setup_wizard_footer_buttons" style="float:right;"><?php esc_html_e( 'Skip Setup', 'miniorange-2-factor-authentication' ); ?></a>
				</div>
			</div>

			<div class="mo2f-step-setting-wrapper" data-step-title="<?php esc_html_e( 'Grace period', 'miniorange-2-factor-authentication' ); ?>">
			<?php $this->mo2f_grace_period(); ?>
				<div class="mo2f-setup-actions">
					<a href="#chooseuserroles" onclick="mo2f_go_back_settings()">
						<span class="text-with-arrow text-with-arrow-left mo2f_setup_wizard_footer_buttons" style="float:left;">
							<svg viewBox="0 0 448 512" role="img" class="icon" data-icon="long-arrow-alt-left" data-prefix="far" focusable="false" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="12">
									<path xmlns="http://www.w3.org/2000/svg" fill="currentColor" d="M107.515 150.971L8.485 250c-4.686 4.686-4.686 12.284 0 16.971L107.515 366c7.56 7.56 20.485 2.206 20.485-8.485v-71.03h308c6.627 0 12-5.373 12-12v-32c0-6.627-5.373-12-12-12H128v-71.03c0-10.69-12.926-16.044-20.485-8.484z"></path>
							</svg> <?php esc_html_e( 'Go Back', 'miniorange-2-factor-authentication' ); ?>
						</span>
					</a>
					<button class="button button-primary save-wizard" type="submit" name="save_step" value="<?php esc_attr_e( 'All done', 'miniorange-2-factor-authentication' ); ?>"><?php esc_html_e( 'All Done', 'miniorange-2-factor-authentication' ); ?></button>
					<a href="#skipwizard" class="mo2f_setup_wizard_footer_buttons" style="float:right;"><?php esc_html_e( 'Skip Setup', 'miniorange-2-factor-authentication' ); ?></a>
				</div>
			</div>
			</form>
			<script>
				jQuery('a[href="#skipwizard"]').click(function() {
					localStorage.setItem("last_tab", 'setup_2fa');
					var nonce = "<?php echo esc_js( wp_create_nonce( 'mo-two-factor-ajax-nonce' ) ); ?>";
					var skiptwofactorstage = 'Settings Configuration';
					var data = {
						'action': 'mo_two_factor_ajax',
						'mo_2f_two_factor_ajax': 'mo2f_skiptwofactor_wizard',
						'nonce': nonce,
						'twofactorskippedon': skiptwofactorstage,
					};
					var ajax_url = "<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>";
					jQuery.post(ajax_url, data, function(response) {
						window.location.href = "<?php echo esc_url( admin_url() . 'admin.php?page=mo_2fa_dashboard' ); ?>";
					});
				});
			</script>
			<?php
		}

		/**
		 * Inline registration UI in setup Wizard
		 *
		 * @return void
		 */
		public function mo2f_inline_registration() {
			?>
		<h3 id="mo2f_login_with_mfa_settings"><?php esc_html_e( 'Prompt users to set up 2FA after login?', 'miniorange-2-factor-authentication' ); ?></h3>
		<p class="mo2f_description">
			<?php esc_html_e( 'When you enable this, users are prompted to set up a 2FA method after entering their username and password. They choose from your allowed methods, complete setup, and then finish logging in.', 'miniorange-2-factor-authentication' ); ?> <a href="<?php echo esc_url( MoWpnsConstants::MO2F_PLUGINS_PAGE_URL ) . '/step-by-step-guide-for-wordpress-2-factor-authentication'; ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more.', 'miniorange-2-factor-authentication' ); ?></a>
		</p>
		<fieldset class="mo2f-contains-hidden-inputs">
			<label for="mo2f-wizard-enable-inline-registration" style="margin-bottom: 10px; display: block;">
				<input type="hidden" name="mo2f_policy[mo2f_disable_inline_registration]" value="1" />
				<input type="checkbox" name="mo2f_policy[mo2f_disable_inline_registration]" id="mo2f-wizard-enable-inline-registration" value="0" <?php checked( ! get_site_option( 'mo2f_disable_inline_registration' ) ); ?> />
				<span><?php esc_html_e( 'Prompt users to set up 2FA after first login', 'miniorange-2-factor-authentication' ); ?></span>
			</label>
		</fieldset>
			<?php
		}

		/**
		 * Select user roles settings
		 *
		 * @return void
		 */
		public function mo2f_select_user_roles() {
			?>
		<h3 id="mo2f_enforcement_settings"><?php esc_html_e( 'Please select the user roles for which you would like to enable Two-Factor Authentication (2FA)', 'miniorange-2-factor-authentication' ); ?></h3>
		<fieldset class="mo2f-contains-hidden-inputs">
			<div onclick="mo2f_toggle_select_roles_and_users()">
				<label for="mo2f-all-users" style="margin:.35em 0 .5em !important; display: block;">
					<input type="radio" name="mo2f_policy[mo2f-enforcement-policy]" id="mo2f-all-users" value="mo2f-all-users"
					<?php checked( get_site_option( 'mo2f-enforcement-policy' ), 'mo2f-all-users' ); ?>
					>
					<span><?php esc_html_e( 'All users', 'miniorange-2-factor-authentication' ); ?></span>
				</label>
			</div>
			<div onclick="mo2f_toggle_select_roles_and_users()">
				<label for="mo2f-certain-roles-only" style="margin:.35em 0 .5em !important; display: block;">
					<?php $checked = in_array( get_site_option( 'mo2f-enforcement-policy' ), array( 'mo2f-certain-roles-only', 'certain-users-only' ), true ); ?>
					<input type="radio" name="mo2f_policy[mo2f-enforcement-policy]" id="mo2f-certain-roles-only" value="mo2f-certain-roles-only"
					data-unhide-when-checked=".mo2f-grace-period-inputs"
					<?php checked( get_site_option( 'mo2f-enforcement-policy' ), 'mo2f-certain-roles-only' ); ?>
					>
					<span><?php esc_html_e( 'Only for specific roles', 'miniorange-2-factor-authentication' ); ?></span>
				</label>
			</div>
			<div id='mo2f-show-certain-roles-only' style="display:none;">
				<fieldset class="hidden mo2f-certain-roles-only-inputs">
					<div class="mo2f-line-height">
						<?php $this->mo2f_display_user_roles(); ?>
					</div>
				</fieldset>
			</div>
		</fieldset>
			<div class="my-mo-3" style="margin-top:1em;">
				<label for="mo2f_admin_bypass_2fa_login_wizard" style="display:block;">
					<input type="checkbox" name="mo2f_policy[mo2f_admin_login_bypass_2fa]" id="mo2f_admin_bypass_2fa_login_wizard" value="1" <?php checked( (int) get_site_option( 'mo2f_admin_login_bypass_2fa' ) ); ?> />
					<?php esc_html_e( 'Allow administrators to skip 2FA from the login screen if needed', 'miniorange-2-factor-authentication' ); ?>
				</label>
				<p class="mo2f_description">
					<?php
					printf(
						/* translators: %1$s: opening bold tag, %2$s: closing bold tag */
						esc_html__( '%1$sNote:%2$s When enabled, admins still see the normal second-factor step, with a link to complete login without 2FA only if they choose it. Leave off to remove that option.', 'miniorange-2-factor-authentication' ),
						'<b>',
						'</b>'
					);
					?>
				</p>
			</div>
			<?php
		}

		/**
		 * Display User roles settings
		 *
		 * @return void
		 */
		public function mo2f_display_user_roles() {
			global $wp_roles;
			if ( is_multisite() ) {
				$first_role           = array( 'superadmin' => 'Superadmin' );
				$wp_roles->role_names = array_merge( $first_role, $wp_roles->role_names );
			}
			$mo2f_wizard_roles_all = true;
			$mo2f_wizard_roles_any = false;
			foreach ( $wp_roles->role_names as $id => $name ) {
				if ( get_site_option( 'mo2fa_' . $id ) ) {
					$mo2f_wizard_roles_any = true;
				} else {
					$mo2f_wizard_roles_all = false;
				}
			}
			?>
			<div class="mo2f-wizard-select-all-roles" style="margin:.35em 0 .75em;">
				<label for="mo2f_select_all_roles" style="display:inline-flex;align-items:center;gap:.4em;font-weight:500;">
					<input type="checkbox" id="mo2f_select_all_roles" <?php checked( $mo2f_wizard_roles_all ); ?> <?php echo ( $mo2f_wizard_roles_any && ! $mo2f_wizard_roles_all ) ? 'data-mo2f-indeterminate="1"' : ''; ?> />
					<?php esc_html_e( 'Select all', 'miniorange-2-factor-authentication' ); ?>
				</label>
			</div>
			<?php
			foreach ( $wp_roles->role_names as $id => $name ) {
				?>
				<div>
					<input type="checkbox" name="mo2f_policy[mo2f-enforce-roles][]" value="<?php echo 'mo2fa_' . esc_html( $id ); ?>"
					<?php checked( (bool) get_site_option( 'mo2fa_' . $id ) ); ?>
						/>
					<?php
					echo esc_html( $name );
					?>
				</div>
				<?php
			}
		}
		/**
		 * Save the setup wizard settings
		 *
		 * @return void
		 */
		private function mo2f_step_global_2fa_methods_save() {
			// Check nonce.
			check_admin_referer( 'mo2f-step-choose-method' );
			$posted_policy = isset( $_POST['mo2f_policy'] ) && is_array( $_POST['mo2f_policy'] ) ? wp_unslash( $_POST['mo2f_policy'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Values are sanitized below by key.
			$array         = array();
			foreach ( $posted_policy as $setting => $value ) {
				if ( is_array( $value ) ) {
					continue;
				}
				$array[ sanitize_key( $setting ) ] = sanitize_text_field( $value );
			}
			$array['mo2f-enforce-roles']               = isset( $posted_policy['mo2f-enforce-roles'] ) && is_array( $posted_policy['mo2f-enforce-roles'] ) ? array_map( 'sanitize_text_field', $posted_policy['mo2f-enforce-roles'] ) : array();
			$array['mo2f_admin_login_bypass_2fa']      = ! empty( $_POST['mo2f_policy']['mo2f_admin_login_bypass_2fa'] ) ? '1' : '0';
			$inline_reg_post                           = isset( $posted_policy['mo2f_disable_inline_registration'] ) ? sanitize_text_field( $posted_policy['mo2f_disable_inline_registration'] ) : '1';
			$array['mo2f_disable_inline_registration'] = ( '0' === $inline_reg_post ) ? '0' : '1';
			$this->mo2f_update_plugin_settings( $array );
			delete_site_option( 'mo2f_wizard_skipped' );
			wp_safe_redirect( esc_url_raw( $this->mo2f_get_next_step() ) );
			exit();
		}
		/**
		 * Save the setup wizard settings in database
		 *
		 * @param array $settings Setup wizard settings that needs to be saved.
		 * @return void
		 */
		private function mo2f_update_plugin_settings( $settings ) {
			global $wp_roles;
			foreach ( $settings as $setting => $value ) {
				if ( is_array( $value ) ) {
					continue;
				}
				$setting = sanitize_text_field( $setting );
				$value   = sanitize_text_field( $value );
				if ( 'mo2f_grace_period_value' === $setting ) {
					update_site_option( $setting, ( $value > 0 ) ? floor( $value ) : 1 );
				} elseif ( 'mo2f_graceperiod_action' === $setting ) {
					$allowed_actions = array( 'enforce_2fa', 'block_user_login' );
					update_site_option( $setting, in_array( $value, $allowed_actions, true ) ? $value : 'enforce_2fa' );
				} else {
					update_site_option( $setting, $value );
				}
			}
			if ( isset( $settings['mo2f-enforcement-policy'] ) && 'mo2f-all-users' === $settings['mo2f-enforcement-policy'] ) {
				if ( isset( $wp_roles ) ) {
					update_site_option( 'mo2f_activate_plugin', 1 );
					foreach ( $wp_roles->role_names as $role => $name ) {
						update_site_option( 'mo2fa_' . $role, 1 );
					}
				}
			} elseif ( isset( $settings['mo2f-enforcement-policy'] ) && 'mo2f-certain-roles-only' === $settings['mo2f-enforcement-policy'] && isset( $settings['mo2f-enforce-roles'] ) && is_array( $settings['mo2f-enforce-roles'] ) ) {
				foreach ( $wp_roles->role_names as $role => $name ) {
					if ( in_array( 'mo2fa_' . $role, $settings['mo2f-enforce-roles'], true ) ) {
						update_site_option( 'mo2f_activate_plugin', 1 );
						update_site_option( 'mo2fa_' . $role, 1 );
					} else {
						update_site_option( 'mo2fa_' . $role, 0 );
					}
				}
			}
		}
		/**
		 * Display Grace period settings
		 *
		 * @return void
		 */
		private function mo2f_grace_period() {
			?>
		<h3><?php esc_html_e( 'Please choose how you would like to enforce Two-Factor Authentication (2FA) setup for users:', 'miniorange-2-factor-authentication' ); ?></h3>
			<p class="mo2f_description"><?php esc_html_e( 'When 2FA policies are configured, you can either enforce users to set up 2FA immediately or allow them a grace period to complete the setup.', 'miniorange-2-factor-authentication' ); ?></p>
		<fieldset class="mo2f-contains-hidden-inputs">
			<div >
		<input type="radio" style="margin-bottom: 10px;" name="mo2f_policy[mo2f_grace_period]" id="mo2f-no-grace-period" value="0" <?php checked( MoWpnsUtility::get_mo2f_db_option( 'mo2f_grace_period', 'site_option' ), null ); ?>>
			<?php esc_html_e( 'Enforce 2FA immediately.', 'miniorange-2-factor-authentication' ); ?>
			</div>
			<div style="display:inline-flex;">
				<div>
					<input type="radio" name="mo2f_policy[mo2f_grace_period]" id="mo2f-use-grace-period" value="1" <?php checked( (int) MoWpnsUtility::get_mo2f_db_option( 'mo2f_grace_period', 'site_option' ), 1 ); ?> data-unhide-when-checked=".mo2f-grace-period-inputs">
				</div> 
				<div class="mo2f_setupwizard_grace_period">
					<p><?php esc_html_e( 'Allow a grace period.', 'miniorange-2-factor-authentication' ); ?></p>
				</div>
			</div>
			<fieldset class="mo2f-grace-period-inputs" 
			<?php
			if ( ! get_site_option( 'mo2f_grace_period' ) ) {
				echo 'hidden';
			}
			?>
			>
				<br/>
				<input type="number" id="mo2f-grace-period"  name="mo2f_policy[mo2f_grace_period_value]" class="mo2f-settings-number-field" value="<?php echo esc_attr( get_site_option( 'mo2f_grace_period_value', 1 ) ); ?>" min="1">
				<label class="radio-inline">
					<input class="js-nested" type="radio" name="mo2f_policy[mo2f_grace_period_type]" value="hours"
					<?php checked( MoWpnsUtility::get_mo2f_db_option( 'mo2f_grace_period_type', 'site_option' ), 'hours' ); ?>
					>
					<?php esc_html_e( 'hours', 'miniorange-2-factor-authentication' ); ?>
				</label>
				<label class="radio-inline">
					<input class="js-nested" type="radio" name="mo2f_policy[mo2f_grace_period_type]" value="days"
					<?php checked( MoWpnsUtility::get_mo2f_db_option( 'mo2f_grace_period_type', 'site_option' ), 'days' ); ?>
					>
					<?php esc_html_e( 'days', 'miniorange-2-factor-authentication' ); ?>
				</label>
				<?php
				/**
				 * Via that, you can change the grace period TTL.
				 *
				 * @param bool - Default at this point is true - no method is selected.
				 */
				$testing = apply_filters( 'mo2f_allow_grace_period_in_seconds', false );
				if ( $testing ) {
					?>
					<label class="radio-inline">
						<input class="js-nested" type="radio" name="mo2f_policy[mo2f_grace_period_type]" value="seconds"
						<?php checked( get_site_option( 'mo2f_grace_period_type' ), 'seconds' ); ?>
						>
						<?php esc_html_e( 'Seconds', 'miniorange-2-factor-authentication' ); ?>
					</label>
					<?php
				}
				$mo2f_graceperiod_action = get_site_option( 'mo2f_graceperiod_action', 'enforce_2fa' );
				if ( ! in_array( $mo2f_graceperiod_action, array( 'enforce_2fa', 'block_user_login' ), true ) ) {
					$mo2f_graceperiod_action = 'enforce_2fa';
				}
				?>
				<br/><br/>
				<p class="mo2f_description"><?php esc_html_e( 'After the grace period ends:', 'miniorange-2-factor-authentication' ); ?></p>
				<label class="radio-inline" style="display:block;margin:.35em 0;">
					<input class="js-nested" type="radio" name="mo2f_policy[mo2f_graceperiod_action]" value="enforce_2fa"
					<?php checked( 'enforce_2fa', $mo2f_graceperiod_action ); ?>
					>
					<?php esc_html_e( 'Enforce 2FA setup for users who have not configured it yet', 'miniorange-2-factor-authentication' ); ?>
				</label>
				<label class="radio-inline" style="display:block;margin:.35em 0;">
					<input class="js-nested" type="radio" name="mo2f_policy[mo2f_graceperiod_action]" value="block_user_login"
					<?php checked( 'block_user_login', $mo2f_graceperiod_action ); ?>
					>
					<?php esc_html_e( 'Block users from logging in until they complete 2FA setup', 'miniorange-2-factor-authentication' ); ?>
				</label>
				<?php
				$user                         = wp_get_current_user();
				$last_user_to_update_settings = $user->ID;
				?>
				<input type="hidden" id="mo2f_main_user" name="mo2f_policy[2fa_settings_last_updated_by]" value="<?php echo esc_attr( $last_user_to_update_settings ); ?>">
			</fieldset>
			<br/>
		</fieldset>
		<script>
			jQuery(document).ready(function($){
				jQuery("#mo2f-use-grace-period").click(function()
				{
						jQuery("#mo2f-grace-period").focus();
				});
				jQuery(".radio-inline").click(function()
				{
						jQuery("#mo2f-grace-period").focus();
				});
			});
			</script>
			<?php
		}
	}
}
