<?php
/**
 * Description: This file is used to show the user details.
 *
 * @package miniorange-2-factor-authentication/controllers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
$mo2f_enable_trusted_device = get_site_option( 'mo2f_enable_trusted_device' );
?>
<div class="mo2f-settings-div mo2f-section">
	<div class="mo2f-section-head">
		<h2><?php esc_html_e( 'Advanced', 'miniorange-2-factor-authentication' ); ?></h2>
		<p><?php esc_html_e( 'Trust known devices, cap concurrent sessions, use a custom login URL, drop the password entirely, or send Slack alerts.', 'miniorange-2-factor-authentication' ); ?></p>
	</div>
	<div class="mo2f-advfeature-group">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . '2faconfigurations' . DIRECTORY_SEPARATOR . 'advancedfeatures' . DIRECTORY_SEPARATOR . 'rememberdevice.php'; ?>
	</div>
	<div class="mo2f-advfeature-group mo2f-advfeature-group--label-sm">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . '2faconfigurations' . DIRECTORY_SEPARATOR . 'advancedfeatures' . DIRECTORY_SEPARATOR . 'sessionmanagement.php'; ?>
	</div>
	<div class="mo2f-advfeature-group">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . '2faconfigurations' . DIRECTORY_SEPARATOR . 'advancedfeatures' . DIRECTORY_SEPARATOR . 'customloginurl.php'; ?>
	</div>
	<div class="mo2f-advfeature-group mo2f-advfeature-group--label-md">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . '2faconfigurations' . DIRECTORY_SEPARATOR . 'advancedfeatures' . DIRECTORY_SEPARATOR . 'passwordlesslogin.php'; ?>
	</div>
	<div class="mo2f-advfeature-group">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . '2faconfigurations' . DIRECTORY_SEPARATOR . 'advancedfeatures' . DIRECTORY_SEPARATOR . 'slackalerts.php'; ?>
	</div>
</div>
<script>
jQuery("#mo_2fa_two_fa").addClass("side-nav-active");
</script>
<?php
	global $mo2f_main_dir;
	wp_enqueue_script( 'login-settings-script', $mo2f_main_dir . '/includes/js/login-settings.min.js', array(), MO2F_VERSION, false );
	wp_localize_script(
		'login-settings-script',
		'loginSettings',
		array(
			'nonce' => esc_js( wp_create_nonce( 'mo2f-login-settings-ajax-nonce' ) ),
		)
	);
?>
