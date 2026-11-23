<?php
/**
 * Description: This file is used to show the network/server-hardening settings.
 *
 * @package miniorange-2-factor-authentication/controllers/networksecurity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
$mo2f_configurations = array(
	'mo2f_remember_ip_feature'   => 0,
	'mo2f_give_rem_ip_choice'    => 1,
	'mo2f_enable_ip_list'        => 1,
	'mo2f_enable_ip_range'       => 0,
	'mo2f_2fa_whitelist_ip_list' => '',
	'mo2f_rem_ip_range'          => array( array() ),

);
$mo2f_configurations     = (array) get_site_option( 'mo2f_remember_ip_configurations', $mo2f_configurations );
$mo2f_rem_ip_ranges      = isset( $mo2f_configurations['mo2f_rem_ip_range'] ) ? $mo2f_configurations['mo2f_rem_ip_range'] : array( array() );
$mo2f_enable_captcha     = get_site_option( 'mo2f_enable_captcha' );
$mo2f_captcha_provider   = get_site_option( 'mo2f_captcha_provider', 'recaptcha' );
$mo2f_captcha_site_key   = get_site_option( 'mo2f_captcha_site_key' );
$mo2f_captcha_secret_key = get_site_option( 'mo2f_captcha_secret_key' );
$mo2f_enable_xmlrpc      = get_site_option( 'mo2f_enable_xmlrpc' );
$mo2f_lockout_settings   = get_site_option(
	'mo2f_brute_force_lockout_settings',
	array(
		'enabled'      => false,
		'max_attempts' => 5,
		'time_window'  => 300,
		'lockout_time' => 1800,
	)
);
$mo2f_security_headers         = get_site_option( 'mo2f_security_headers' );
$mo2f_force_ssl                = get_site_option( 'mo2f_force_ssl' );
$mo2f_hide_wp_version           = get_site_option( 'mo2f_hide_wp_version' );
$mo2f_disable_directory_listing = get_site_option( 'mo2f_disable_directory_listing' );
$mo2f_block_uploads_exec        = get_site_option( 'mo2f_block_uploads_exec' );
?>
<div class="mo2f-settings-div mo2f-section">
	<div class="mo2f-section-head">
		<h2><?php esc_html_e( 'Network Security', 'miniorange-2-factor-authentication' ); ?></h2>
		<p><?php esc_html_e( 'Disable XML-RPC, add CAPTCHA, auto-lock brute-force IPs, add security headers, enforce HTTPS, hide your WordPress version, block logins by country, whitelist trusted IPs, and scan for mixed content.', 'miniorange-2-factor-authentication' ); ?></p>
	</div>
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . 'networksecurity' . DIRECTORY_SEPARATOR . 'hardening.php'; ?>
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . 'networksecurity' . DIRECTORY_SEPARATOR . 'websitehardening.php'; ?>
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . 'networksecurity' . DIRECTORY_SEPARATOR . 'trustedproxy.php'; ?>
	<div class="mo2f-advfeature-group">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . 'networksecurity' . DIRECTORY_SEPARATOR . 'geoblocking.php'; ?>
	</div>
	<div class="mo2f-advfeature-group mo2f-advfeature-group--label-lg">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . 'networksecurity' . DIRECTORY_SEPARATOR . 'rememberip.php'; ?>
	</div>
	<div class="mo2f-advfeature-group">
	<?php require_once $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . 'networksecurity' . DIRECTORY_SEPARATOR . 'mixedcontent.php'; ?>
	</div>
</div>
<script>
jQuery("#mo_2fa_network_security").addClass("side-nav-active");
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
