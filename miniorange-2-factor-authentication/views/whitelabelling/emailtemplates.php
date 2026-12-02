<?php
/**
 * This file shows the plugin settings on frontend.
 *
 * @package miniorange-2-factor-authentication/views/whitelabelling/
 */

use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Helper\MoWpnsConstants;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="toggle" class="mo2f_custom_email_templates">
	<div id="mo2f_email_template_otp_btn" class="mo2f_toggle_button mo2f-active"><?php echo esc_html( MoWpnsConstants::mo2f_convert_method_name( MoWpnsConstants::OTP_OVER_EMAIL, 'cap_to_small' ) ); ?></div>
	<div id="mo2f_email_template_link_btn" class="mo2f_toggle_button mo2f-active"><?php echo esc_html( MoWpnsConstants::mo2f_convert_method_name( MoWpnsConstants::OUT_OF_BAND_EMAIL, 'cap_to_small' ) . ' Via Link' ); ?></div>
	<div id="mo2f_email_template_reconfig_link_btn" class="mo2f_toggle_button mo2f-active"><?php esc_html_e( 'Account Recovery Link', 'miniorange-2-factor-authentication' ); ?></div>
	<div id="mo2f_email_template_backupcode_btn" class="mo2f_toggle_button mo2f-active"><?php esc_html_e( 'Backup Codes', 'miniorange-2-factor-authentication' ); ?></div>
	<div id="mo2f_email_template_new_ip_btn" class="mo2f_toggle_button mo2f-active"><?php esc_html_e( 'New IP Login', 'miniorange-2-factor-authentication' ); ?></div>
</div>
<div class="mo2f-settings-div mo2f-section">
	<div class="mo2f-section-head">
		<h2><?php esc_html_e( 'Setup Custom Email Templates', 'miniorange-2-factor-authentication' ); ?></h2>
		<p>
			<button type="button" id="mo2f_send_test_email_button" class="mo2f-reset-settings-button" data-nonce="<?php echo esc_attr( wp_create_nonce( 'mo2f-send-test-email' ) ); ?>"><?php esc_html_e( 'Send test email', 'miniorange-2-factor-authentication' ); ?></button>
			<span id="mo2f_send_test_email_result" class="ml-mo-4" role="status"></span>
		</p>
		<p class="mo2f-setting-desc">
			<?php
			/* translators: %s: current admin's email address. */
			printf( esc_html__( 'Sends a short test email to %s using the same sender as OTP over Email.', 'miniorange-2-factor-authentication' ), esc_html( wp_get_current_user()->user_email ) );
			?>
		</p>
	</div>
	<div style="padding:0 18px 18px;">
<?php
$mo2f_email_templates = array(
	MoWpnsConstants::mo2f_convert_method_name( MoWpnsConstants::OTP_OVER_EMAIL, 'cap_to_small' ) => array(
		'name'          => 'otp_over_email',
		'subject'       => 'mo2f_email_subject',
		'textarea_rows' => 18,
	),
	MoWpnsConstants::mo2f_convert_method_name( MoWpnsConstants::OUT_OF_BAND_EMAIL, 'cap_to_small' ) . ' Via Link' => array(
		'name'          => 'out_of_band_email',
		'subject'       => 'mo2f_email_ver_subject',
		'textarea_rows' => 20,
	),
	'Reset 2FA Via Reconfiguration Link on Email' => array(
		'name'          => 'reconfig_link_email',
		'subject'       => 'mo2f_2fa_reconfig_email_subject',
		'textarea_rows' => 20,
	),
	'Backup Codes'                                => array(
		'name'          => 'backup_code_email',
		'subject'       => 'mo2f_2fa_backup_code_email_subject',
		'textarea_rows' => 24,
	),
	'New IP Detected'                             => array(
		'name'          => 'new_ip_detected_email',
		'subject'       => 'mo2f_2fa_new_ip_detected_email_subject',
		'textarea_rows' => 18,
	),

);
$mo2f_email_template_editor_ids = array();
foreach ( $mo2f_email_templates as $mo2f_content ) {
	$mo2f_email_template_editor_ids[] = 'mo2f_' . $mo2f_content['name'] . '_template_config_message';
	?>

	<div class="hidden" id="<?php echo esc_attr( $mo2f_content['subject'] ); ?>">
<form name="mo2f_<?php echo esc_attr( $mo2f_content['name'] ); ?>_template_form" method="post" action="" id="mo2f_<?php echo esc_attr( $mo2f_content['name'] ); ?>_template">
			<div class="my-mo-3 ml-mo-16">
				<b><?php esc_html_e( 'Email Subject:', 'miniorange-2-factor-authentication' ); ?></b>
				<input type="text" placeholder="Enter email subject" name="mo2f_email_subject" class="mo2f-email-subject" id="mo2f_subject" value="<?php echo esc_attr( MoWpnsUtility::get_mo2f_db_option( $mo2f_content['subject'], 'site_option' ) ); ?>">
			</div>



<br>
	<?php
	$mo2f_template_data = MoWpnsUtility::get_mo2f_db_option( 'mo2f_' . $mo2f_content['name'] . '_template', 'site_option' );
	?>

	<input type="hidden" name="option" value="mo2f_<?php echo esc_attr( $mo2f_content['name'] ); ?>_template">
	<input type="hidden" name="subject_name" value="<?php echo esc_attr( $mo2f_content['subject'] ); ?>">
	<input type="hidden" name="mo2f_whitelabelling_nonce" value="<?php echo esc_attr( wp_create_nonce( 'mo2f-whitelabelling-nonce' ) ); ?>">
	<div class="ml-mo-16">

	<?php
	wp_editor(
		$mo2f_template_data,
		'mo2f_' . $mo2f_content['name'] . '_template_config_message',
		array(
			'theme_advanced_buttons1' => 'bold, italic, ul, pH, pH_min',
			'media_buttons'           => true,
			'textarea_rows'           => $mo2f_content['textarea_rows'],
			'tabindex'                => 4,
		)
	);
	?>
	<br>
<div class="justify-start flex" id="mo2f_enable2FA_save">
		<div><input type="submit" id="mo2f_<?php echo esc_attr( $mo2f_content['name'] ); ?>_template_save_button" class="mo2f-save-settings-button" value="Save Configuration"></div>
		<div><input type="button" id="mo2f_<?php echo esc_attr( $mo2f_content['name'] ); ?>_template_reset_button" class="mo2f-reset-settings-button ml-mo-4" value="Reset Configuration"></div>
</div>
</form>
</div>

	<form name="f" id="mo2f_<?php echo esc_attr( $mo2f_content['name'] ); ?>_reset_form" method="post" action="" hidden>
			<input type="hidden" name="option" value="mo2f_<?php echo esc_attr( $mo2f_content['name'] ); ?>_reset">>
			<input type="hidden" name="subject_name" value="<?php echo esc_attr( $mo2f_content['subject'] ); ?>">
			<input type="hidden" name="mo2f_whitelabelling_nonce" value="<?php echo esc_attr( wp_create_nonce( 'mo2f-whitelabelling-nonce' ) ); ?>"/>
	</form>

<br>
</div>
	<?php
}
?>
	</div>
</div>
<script>
	jQuery("#mo_2fa_white_labelling").addClass("side-nav-active");
	jQuery("#mo2f_send_test_email_button").on("click", function () {
		var $button = jQuery(this), $result = jQuery("#mo2f_send_test_email_result");
		$button.prop("disabled", true);
		$result.css("color", "").text(<?php echo wp_json_encode( __( 'Sending...', 'miniorange-2-factor-authentication' ) ); ?>);
		jQuery.post(ajaxurl, { action: "mo2f_send_test_email", nonce: $button.data("nonce") }, function (response) {
			$result.css("color", response && response.success ? "#1e7e34" : "#b32d2e").text(response && response.data ? response.data : <?php echo wp_json_encode( __( 'Something went wrong. Please try again.', 'miniorange-2-factor-authentication' ) ); ?>);
		}).fail(function () {
			$result.css("color", "#b32d2e").text(<?php echo wp_json_encode( __( 'Something went wrong. Please try again.', 'miniorange-2-factor-authentication' ) ); ?>);
		}).always(function () {
			$button.prop("disabled", false);
		});
	});
	// Visual/Code is one global per-user WP setting, not per-editor, so force these
	// back to Visual via a real click on the tab button (switchEditors.go() didn't
	// reliably stick) without touching that setting for editors elsewhere.
	(function () {
		var mo2fEmailTemplateEditorIds = <?php echo wp_json_encode( $mo2f_email_template_editor_ids ); ?>;
		function mo2fForceVisual() {
			mo2fEmailTemplateEditorIds.forEach(function (id) {
				var $visualTab = jQuery("#" + id + "-tmce");
				if ($visualTab.length && "true" !== $visualTab.attr("aria-pressed")) {
					$visualTab.trigger("click");
				}
			});
		}
		jQuery(window).on("load", mo2fForceVisual);
		setTimeout(mo2fForceVisual, 800);
		setTimeout(mo2fForceVisual, 2000);
	})();
</script>

