<?php
/**
 * Description: Shows general website-hardening settings (security headers, HTTPS
 * enforcement, hide WP version, directory listing, uploads PHP execution) on frontend.
 *
 * @package miniorange-2-factor-authentication/views/networksecurity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<div class="mo2f-advfeature-group">
<div class="mo2f-setting-row">
	<div class="mo2f-setting-main">
		<span class="mo2f-setting-title"><?php esc_html_e( 'Add Security Headers', 'miniorange-2-factor-authentication' ); ?></span>
	</div>
	<div class="mo2f-setting-control">
		<label class="mo2f_checkbox_container"><input type="checkbox" id="mo2f_security_headers" onclick="mo2f_showSettings(this)" <?php checked( $mo2f_security_headers ); ?>/><span class="mo2f-settings-checkmark"></span></label>
		<p class="mo2f-setting-desc"><?php esc_html_e( 'Sends X-Frame-Options, X-Content-Type-Options, Referrer-Policy, and (on HTTPS sites) Strict-Transport-Security response headers to help protect against clickjacking and MIME-sniffing attacks.', 'miniorange-2-factor-authentication' ); ?></p>
	</div>
</div>
</div>

<div class="mo2f-advfeature-group">
<div class="mo2f-setting-row">
	<div class="mo2f-setting-main">
		<span class="mo2f-setting-title"><?php esc_html_e( 'Force HTTPS', 'miniorange-2-factor-authentication' ); ?></span>
	</div>
	<div class="mo2f-setting-control">
		<label class="mo2f_checkbox_container"><input type="checkbox" id="mo2f_force_ssl" onclick="mo2f_showSettings(this)" <?php checked( $mo2f_force_ssl ); ?>/><span class="mo2f-settings-checkmark"></span></label>
		<p class="mo2f-setting-desc"><?php esc_html_e( 'Redirects any HTTP request to its HTTPS equivalent. Only enable this if your site already has a valid SSL certificate installed -- turning it on without one will make the site unreachable.', 'miniorange-2-factor-authentication' ); ?></p>
	</div>
</div>
</div>

<div class="mo2f-advfeature-group">
<div class="mo2f-setting-row">
	<div class="mo2f-setting-main">
		<span class="mo2f-setting-title"><?php esc_html_e( 'Hide WordPress Version', 'miniorange-2-factor-authentication' ); ?></span>
	</div>
	<div class="mo2f-setting-control">
		<label class="mo2f_checkbox_container"><input type="checkbox" id="mo2f_hide_wp_version" onclick="mo2f_showSettings(this)" <?php checked( $mo2f_hide_wp_version ); ?>/><span class="mo2f-settings-checkmark"></span></label>
		<p class="mo2f-setting-desc"><?php esc_html_e( 'Removes the WordPress version number from your site\'s HTML source, so it\'s harder for attackers to target known vulnerabilities in a specific version.', 'miniorange-2-factor-authentication' ); ?></p>
	</div>
</div>
</div>

<div class="mo2f-advfeature-group">
<div class="mo2f-setting-row">
	<div class="mo2f-setting-main">
		<span class="mo2f-setting-title"><?php esc_html_e( 'Disable Directory Listing', 'miniorange-2-factor-authentication' ); ?></span>
	</div>
	<div class="mo2f-setting-control">
		<label class="mo2f_checkbox_container"><input type="checkbox" id="mo2f_disable_directory_listing" onclick="mo2f_showSettings(this)" <?php checked( $mo2f_disable_directory_listing ); ?>/><span class="mo2f-settings-checkmark"></span></label>
		<p class="mo2f-setting-desc"><?php esc_html_e( "Prevents visitors from browsing a folder's raw file listing when it has no index file. Requires an Apache server with .htaccess support; has no effect on Nginx.", 'miniorange-2-factor-authentication' ); ?></p>
	</div>
</div>
</div>

<div class="mo2f-advfeature-group">
<div class="mo2f-setting-row">
	<div class="mo2f-setting-main">
		<span class="mo2f-setting-title"><?php esc_html_e( 'Block PHP Execution in Uploads Folder', 'miniorange-2-factor-authentication' ); ?></span>
	</div>
	<div class="mo2f-setting-control">
		<label class="mo2f_checkbox_container"><input type="checkbox" id="mo2f_block_uploads_exec" onclick="mo2f_showSettings(this)" <?php checked( $mo2f_block_uploads_exec ); ?>/><span class="mo2f-settings-checkmark"></span></label>
		<p class="mo2f-setting-desc"><?php esc_html_e( 'Stops PHP files from being executed inside wp-content/uploads, closing off a common path attackers use after uploading a malicious file through a vulnerable form or plugin. Requires an Apache server with .htaccess support; has no effect on Nginx.', 'miniorange-2-factor-authentication' ); ?></p>
	</div>
</div>
</div>
