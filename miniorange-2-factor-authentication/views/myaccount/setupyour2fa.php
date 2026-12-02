<?php
/**
 * This file contains plugin's main dashboard UI.
 *
 * @package miniorange-2-factor-authentication/views/twofa
 */

use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Database\Mo2fDB;
use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Helper\MoWpnsMessages;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
$mo2f_optin_handler  = new \TwoFA\Handler\Mo2f_Main_Handler();
$mo2f_optin_user     = wp_get_current_user();
$mo2f_optin_allowed  = (int) get_site_option( 'mo2f_allow_user_optin' ) === 1;
$mo2f_optin_required = $mo2f_optin_handler->mo2f_is_twofa_required_for_user( $mo2f_optin_user );
$mo2f_optout_result  = isset( $_GET['mo2f_optout'] ) ? sanitize_key( wp_unslash( $_GET['mo2f_optout'] ) ) : ''; //phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag.
?>
<div>
	<?php if ( 'done' === $mo2f_optout_result ) : ?>
		<div class="mo2f-optin-msg" style="margin:0 0 16px;padding:12px 16px;border:1px solid #d9dde1;border-left:4px solid #00a32a;border-radius:4px;background:#fff;"><p><?php esc_html_e( 'Two-factor authentication has been turned off for your account.', 'miniorange-2-factor-authentication' ); ?></p></div>
	<?php elseif ( 'denied' === $mo2f_optout_result ) : ?>
		<div class="mo2f-optin-msg" style="margin:0 0 16px;padding:12px 16px;border:1px solid #d9dde1;border-left:4px solid #d63638;border-radius:4px;background:#fff;"><p><?php esc_html_e( 'Two-factor authentication is required for your account and cannot be turned off.', 'miniorange-2-factor-authentication' ); ?></p></div>
	<?php endif; ?>
	<?php if ( $mo2f_optin_allowed && ! $mo2f_optin_required ) : ?>
		<div class="mo2f-optin-hint" style="margin:0 0 16px;padding:12px 16px;border:1px solid #d9dde1;border-left:4px solid #2271b1;border-radius:4px;background:#fff;">
			<p>
			<?php
			if ( $mo2f_optin_handler->mo2f_user_can_opt_out( $mo2f_optin_user ) ) {
				esc_html_e( 'You turned on two-factor authentication for your account. It is required every time you log in.', 'miniorange-2-factor-authentication' );
			} else {
				esc_html_e( 'Two-factor authentication is optional for your account. Set up a method below to turn it on.', 'miniorange-2-factor-authentication' );
			}
			?>
			</p>
			<?php echo $mo2f_optin_handler->mo2f_get_optout_form_html( admin_url( 'admin.php?page=mo_2fa_my_account&subpage=setupyour2fa' ) ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the builder. ?>
		</div>
	<?php endif; ?>
	<div class="mo2f-tw-top-content">
		<div class="mo2f-setup-two-factor-title">
			<span><?php esc_html_e( 'Setup 2-factor Method for You', 'miniorange-2-factor-authentication' ); ?></span>
		</div>
		<div class="test_auth_button">
		<?php
		if ( isset( $mo2f_selected_method ) && ! empty( $mo2f_selected_method ) && $mo2f_backup_codes_enabled && ! get_user_meta( $mo2f_user_id, 'mo_backup_code_limit_reached', true ) ) {
			?>
			<button class="mo2f-tw-test-button" id="mo_2f_generate_codes" data-has-codes="<?php echo esc_attr( $mo2f_has_unused_backup_codes ? '1' : '' ); ?>">Download Backup Codes</button>
			<?php
		}
		$mo2f_sms_user_count       = $mo2fdb_queries->mo2f_get_specific_method_users_count( MoWpnsConstants::OTP_OVER_SMS );
		$mo2f_selected_method_abbr = MoWpnsConstants::mo2f_get_method_slug( $mo2f_selected_method );
		if ( $mo2f_is_customer_admin_registered && 0 !== $mo2f_sms_user_count && $mo2f_can_display_admin_features ) {// to do: can show recharge link universal. check.
			?>
			<button onclick="window.open('<?php echo esc_url( MoWpnsConstants::RECHARGELINK ); ?>')" class="mo2f-tw-test-button">Add SMS</button>
			<?php
		}
		$mo2f_common_helper = new Mo2f_Common_Helper();
		if ( $mo2f_common_helper->mo2f_is_2fa_set( wp_get_current_user()->ID ) ) {
			?>

<button class="mo2f-reset-settings-button" id="mo2f_test_method" onclick="testAuthenticationMethod('<?php echo esc_attr( $mo2f_selected_method_abbr ); ?>');"
			<?php echo ( 'NONE' !== $mo2f_selected_method ) ? '' : ' disabled '; ?>>Test - <strong> <?php echo esc_html( MoWpnsConstants::mo2f_convert_method_name( $mo2f_selected_method, 'cap_to_small' ) ); ?> </strong>
			</button>
			<?php
		}
		?>
		</div>
	</div>
		<?php
		// ----------------------------------------.
		global $mo2fdb_queries;

		$mo2f_is_customer_registered        = 'SUCCESS' === $mo2fdb_queries->mo2f_get_user_detail( 'user_registration_with_miniorange', $mo2f_user->ID );
		$mo2f_limit_exceeded                = apply_filters( 'mo2f_basic_plan_settings_filter', $mo2fdb_queries->check_alluser_limit_exceeded( $mo2f_user->ID ), 'is_user_limit_exceeded', array() );
		$mo2f_can_user_configure_2fa_method = ! $mo2f_limit_exceeded || ! empty( $mo2f_selected_method );

		echo '<div class="overlay1" id="overlay" hidden ></div>';
		echo '<form name="f" method="post" action="" id="mo2f_save_free_plan_auth_methods_form">
                <div id="mo2f_free_plan_auth_methods" >
                    <br>';
		if ( $mo2f_limit_exceeded ) {
			echo '<div class="notice notice-warning inline MOWrn" style="margin:0 0 12px;padding:10px 12px;"><p style="margin:0;">';
			echo wp_kses_post( MoWpnsMessages::mo2f_user_limit_exceeded_message_html() );
			echo '</p></div>';
		}
		$mo2f_is_all_inclusive_file = file_exists( $mo2f_dir_name . 'handler' . DIRECTORY_SEPARATOR . 'class-mo2f-all-inclusive-premium-settings.php' );
		// Free methods first, premium last, so the divider below drops in exactly once.
		usort(
			$mo2f_methods_on_dashboard,
			static function ( $mo2f_a, $mo2f_b ) use ( $mo2f_two_factor_methods_details, $mo2f_is_all_inclusive_file, $mo2f_disabled_free_methods ) {
				$mo2f_a_locked = ! empty( $mo2f_two_factor_methods_details[ $mo2f_a ]['crown'] ) || ( ! $mo2f_is_all_inclusive_file && MoWpnsConstants::OTP_OVER_WHATSAPP === $mo2f_a );
				$mo2f_b_locked = ! empty( $mo2f_two_factor_methods_details[ $mo2f_b ]['crown'] ) || ( ! $mo2f_is_all_inclusive_file && MoWpnsConstants::OTP_OVER_WHATSAPP === $mo2f_b );
				$mo2f_a_rank   = $mo2f_a_locked ? 2 : (int) in_array( $mo2f_a, $mo2f_disabled_free_methods, true );
				$mo2f_b_rank   = $mo2f_b_locked ? 2 : (int) in_array( $mo2f_b, $mo2f_disabled_free_methods, true );
				return $mo2f_a_rank <=> $mo2f_b_rank;
			}
		);
		echo '<div class="mo2f_auth_methods_table mo2f_auth_methods_grid" role="list">';
		$mo2f_shown_premium_divider = false;

		foreach ( $mo2f_methods_on_dashboard as $mo2f_auth_method ) {
			$mo2f_is_premium_feature        = isset( $mo2f_two_factor_methods_details[ $mo2f_auth_method ]['crown'] ) && $mo2f_two_factor_methods_details[ $mo2f_auth_method ]['crown'];
			$mo2f_is_whatsapp_premium_locked = ! $mo2f_is_all_inclusive_file && MoWpnsConstants::OTP_OVER_WHATSAPP === $mo2f_auth_method;
			$mo2f_is_method_premium_locked   = $mo2f_is_premium_feature || $mo2f_is_whatsapp_premium_locked;
			$mo2f_is_method_turned_off       = ! $mo2f_is_method_premium_locked && in_array( $mo2f_auth_method, $mo2f_disabled_free_methods, true );
			if ( $mo2f_is_method_premium_locked && ! $mo2f_shown_premium_divider ) {
				echo '</div>';
				echo '<div class="mo2f-method-group-divider"><span>' . esc_html__( 'Premium Methods', 'miniorange-2-factor-authentication' ) . '</span></div>';
				echo '<div class="mo2f_auth_methods_table mo2f_auth_methods_grid" role="list">';
				$mo2f_shown_premium_divider = true;
			}
			$mo2f_auth_method_abbr          = MoWpnsConstants::mo2f_get_method_slug( $mo2f_auth_method );
			$mo2f_auth_method_abbr          = empty( $mo2f_auth_method_abbr ) ? 'NoMethod' : $mo2f_auth_method_abbr;
			$mo2f_is_auth_method_selected   = ( $mo2f_auth_method === $mo2f_selected_method ? true : false );
			$mo2f_doc_link                  = isset( $mo2f_two_factor_methods_details[ $mo2f_auth_method ]['doc'] ) ? $mo2f_two_factor_methods_details[ $mo2f_auth_method ]['doc'] : null;
			$mo2f_video_link                = isset( $mo2f_two_factor_methods_details[ $mo2f_auth_method ]['video'] ) ? $mo2f_two_factor_methods_details[ $mo2f_auth_method ]['video'] : null;
			$mo2f_is_auth_method_configured = 0;
			if ( ( MoWpnsConstants::OTP_OVER_EMAIL === $mo2f_auth_method || MoWpnsConstants::OUT_OF_BAND_EMAIL === $mo2f_auth_method ) && ! MO2F_IS_ONPREM ) {
				$mo2f_is_auth_method_configured = 1;
			} else {
				$mo2f_is_auth_method_configured = $mo2fdb_queries->mo2f_get_user_detail( 'mo2f_' . $mo2f_auth_method_abbr . '_config_status', $mo2f_user->ID );
			}
			$mo2f_is_mfa_enabled = get_site_option( 'mo2f_multi_factor_authentication' );
			echo '<div class="mo2f-tw-thumbnail' . ( $mo2f_is_method_premium_locked ? ' mo2f-all-inclusive-plan' : '' ) . ( $mo2f_is_method_turned_off ? ' mo2f-method-turned-off' : '' ) . ' ';
			echo ( ( $mo2f_is_mfa_enabled && $mo2f_is_auth_method_configured ) || $mo2f_is_auth_method_selected ) ? 'bg-indigo-50' : 'bg-indigo-white';
			echo '" id="' . esc_attr( $mo2f_auth_method_abbr ) . '_thumbnail_2_factor" style="border-top:4px solid ';
			echo esc_attr( $mo2f_is_auth_method_selected ? '#07b52a' : 'var(--mo2f-theme-blue)' );
			echo '">';
			echo '<div class="mo2f-thumbnail-top-section">
                        <div class="mo2f-method-header"><div class="">';
			echo '<img src="' . esc_url( plugins_url( 'includes/images/authmethods/' . $mo2f_auth_method_abbr . '.png', dirname( __DIR__ ) ) ) . '" class="mo2f-method-icon" />';

			echo '</div><div class="mo2f-method-title">';
			echo '<b>';
			if ( MoWpnsConstants::OUT_OF_BAND_EMAIL === $mo2f_auth_method ) {
				echo esc_html( MoWpnsConstants::mo2f_convert_method_name( $mo2f_auth_method, 'cap_to_small' ) . ' Via Link' );
			} else {
				echo esc_html( MoWpnsConstants::mo2f_convert_method_name( $mo2f_auth_method, 'cap_to_small' ) );
			}

			echo '</b></div></div>';
			echo '   <div class="mo2f-guide-icons" >';
			$mo2f_is_starter_tier_method = in_array( $mo2f_auth_method, array( MoWpnsConstants::OTP_OVER_SMS, MoWpnsConstants::OUT_OF_BAND_EMAIL ), true );
			if ( $mo2f_is_method_premium_locked ) {
				echo $mo2f_is_starter_tier_method
					? Mo2f_Common_Helper::mo2f_check_plan( 'basic', MoWpnsConstants::MO2F_PREMIUM_3PLAN_NAME ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
					: Mo2f_Common_Helper::mo2f_check_plan( 'all-inclusive', MoWpnsConstants::MO2F_PREMIUM_1PLAN_NAME ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
			}
			if ( isset( $mo2f_doc_link ) && ! $mo2f_is_method_premium_locked ) {
				echo '<a href=' . esc_url( $mo2f_doc_link ) . ' class="mx-auto" target="_blank">
                <span title="View Setup Guide" class="dashicons dashicons-text-page  mo2f-dash-icons-doc"></span>
                </a>';
			}
			if ( isset( $mo2f_video_link ) && ! $mo2f_is_method_premium_locked ) {
				echo '<a href=' . esc_url( $mo2f_video_link ) . ' class="mx-auto" target="_blank">
                <span title="Watch Setup Video" class="dashicons dashicons-video-alt3 mo2f-dash-icons-video"></span>
                </a>';
			}
			echo '</div>';
			echo '</div>';
			echo '<div class="mo2f-thumbnail-method-desc">';
			echo wp_kses_post( __( $mo2f_two_factor_methods_details[ $mo2f_auth_method ]['desc'], 'miniorange-2-factor-authentication' ) ); //phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- The $text is a single string literal
			echo '</div>';
			if ( $mo2f_is_method_premium_locked ) {
				echo '<div class="mo2f_settings_overlay"></div>';
			}
			echo '<div class="mo2f-thumbnail-bottom-section">';
			if ( MO2F_IS_ONPREM ) {
				$mo2f_display_configure_button = 1;
				$mo2f_disabled_attr            = $mo2f_can_user_configure_2fa_method ? '' : ' disabled ';
			} else {
				$mo2f_display_configure_button = ! $mo2f_is_customer_registered ? true : ( MoWpnsConstants::OUT_OF_BAND_EMAIL !== $mo2f_auth_method && MoWpnsConstants::OTP_OVER_EMAIL !== $mo2f_auth_method );

				if ( ! MO2F_IS_ONPREM && ( MoWpnsConstants::OUT_OF_BAND_EMAIL === $mo2f_auth_method || MoWpnsConstants::OTP_OVER_EMAIL === $mo2f_auth_method ) ) {
					$mo2f_display_configure_button = 0;
				}
				$mo2f_disabled_attr = $mo2f_can_user_configure_2fa_method ? '' : ' disabled ';
			}
			echo '<div>';
			if ( $mo2f_is_method_premium_locked ) {
				$mo2f_premium_button_title = $mo2f_is_starter_tier_method
					? __( 'Available with the Starter plan. Hover the crown icon to upgrade.', 'miniorange-2-factor-authentication' )
					: __( 'Available with the All Inclusive plan. Hover the crown icon to upgrade.', 'miniorange-2-factor-authentication' );
				echo '<button type="button" class="mo2f-tw-configure-2fa mo2f-tw-configure-2fa--premium-locked" id="' . esc_attr( $mo2f_auth_method_abbr ) . '_configuration" disabled aria-disabled="true" title="' . esc_attr( $mo2f_premium_button_title ) . '">';
				echo esc_html__( 'Premium', 'miniorange-2-factor-authentication' );
				echo '</button>';
			} elseif ( $mo2f_is_method_turned_off ) {
				echo '<span class="mo2f-method-turned-off-note">' . esc_html__( 'Turned off for users in Login methods', 'miniorange-2-factor-authentication' ) . ' - <a href="' . esc_url( admin_url( 'admin.php?page=mo2f-setup-wizard&current-step=login_methods' ) ) . '">' . esc_html__( 'change', 'miniorange-2-factor-authentication' ) . '</a></span>';
			} elseif ( $mo2f_display_configure_button ) {
				echo '<button type="button" id="' . esc_attr( $mo2f_auth_method_abbr ) . '_configuration" class="mo2f-tw-configure-2fa" onclick="configureOrSet2ndFactor_free_plan(\'' . esc_js( $mo2f_auth_method_abbr ) . '\', \'configure2factor\');"';
				echo esc_attr( $mo2f_disabled_attr );
				echo '>';
				echo $mo2f_is_auth_method_configured ? 'Reconfigure' : 'Configure';
				echo '</button>';
			}
			echo '</div>';
			echo '<div>';
			if ( $mo2f_is_auth_method_configured && ! $mo2f_is_auth_method_selected && ! $mo2f_is_mfa_enabled && ! $mo2f_is_method_turned_off ) {
				echo '<button type="button" id="' . esc_attr( $mo2f_auth_method_abbr ) . '_set_2_factor" class="mo2f-tw-configure-2fa" onclick="configureOrSet2ndFactor_free_plan(\'' . esc_js( $mo2f_auth_method_abbr ) . '\', \'select2factor\');"';
				echo esc_attr( $mo2f_disabled_attr );
				echo '>Set as 2-factor</button>';

			}
			echo '</div>';
			echo '</div>';
			echo '</div>';

		}
		echo '</div>';

		$mo2f_configured_auth_method_abbr = str_replace( ' ', '', $mo2f_selected_method );
		echo '</div> <input type="hidden" name="miniorange_save_form_auth_methods_nonce"
                        value="' . esc_attr( wp_create_nonce( 'miniorange-save-form-auth-methods-nonce' ) ) . '"/>
                    <input type="hidden" name="option" value="mo2f_save_free_plan_auth_methods" />
                    <input type="hidden" name="mo2f_configured_2FA_method_free_plan" id="mo2f_configured_2FA_method_free_plan" />
                    <input type="hidden" name="mo2f_selected_action_free_plan" id="mo2f_selected_action_free_plan" />
                    </form>';
		?>
</div><br>
<hr><br>
<?php if ( $mo2f_can_display_admin_features ) { ?>
<div class="mo2f-setup-two-factor-title footer-setup-2fa">

	<span><?php esc_html_e( 'Set 2-factor method for other users?', 'miniorange-2-factor-authentication' ); ?></span>&emsp13;<span class="text-mo-caption"><?php esc_html_e( '  Click ', 'miniorange-2-factor-authentication' ); ?><a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php esc_html_e( 'here', 'miniorange-2-factor-authentication' ); ?></a> <?php esc_html_e( ' to setup 2FA method for your users.', 'miniorange-2-factor-authentication' ); ?></span>

</div>
<?php } ?>
<form name="f" method="post" action="" id="mo2f_2factor_generate_backup_codes">
	<input type="hidden" name="option" value="mo2f_download_backup_codes_dashboard"/>
	<input type="hidden" name="mo2f_login_settings_nonce"
			value="<?php echo esc_attr( wp_create_nonce( 'mo2f-login-settings-nonce' ) ); ?>"/>
</form>
<?php
global $mo2f_main_dir;
wp_enqueue_script( 'setup-2fa-for-me-script', $mo2f_main_dir . '/includes/js/setup-2fa-for-me.min.js', array(), MO2F_VERSION, false );
wp_localize_script(
	'setup-2fa-for-me-script',
	'setup2faForMe',
	array(
		'nonce' => esc_js( wp_create_nonce( 'mo-two-factor-ajax-nonce' ) ),
	)
);
$mo2f_autosetup_slug = isset( $_GET['mo2f_autosetup'] ) ? sanitize_text_field( wp_unslash( $_GET['mo2f_autosetup'] ) ) : ''; //phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only opens the setup popup of the current user.
if ( '' !== $mo2f_autosetup_slug && in_array( $mo2f_autosetup_slug, array_map( array( MoWpnsConstants::class, 'mo2f_get_method_slug' ), array_diff( Mo2f_Common_Helper::mo2f_get_free_methods(), $mo2f_disabled_free_methods ) ), true ) ) {
	wp_add_inline_script(
		'setup-2fa-for-me-script',
		'jQuery(function(){var b=jQuery("#' . esc_js( $mo2f_autosetup_slug ) . '_configuration");if(window.history&&history.replaceState){history.replaceState(null,"",window.location.href.replace(/([?&])mo2f_autosetup=[^&]*&?/,"$1").replace(/[?&]$/,""));}if(b.length&&!b.prop("disabled")){b.trigger("click");}});'
	);
}
?>
<?php
