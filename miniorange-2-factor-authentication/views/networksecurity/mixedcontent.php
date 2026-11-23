<?php
/**
 * Description: Shows Mixed Content Detection settings UI.
 *
 * @package miniorange-2-factor-authentication/views/networksecurity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Helper\MoWpnsConstants;

?>
<div class="mo2f-setting-row mo2f-all-inclusive-plan">
	<div class="mo2f-setting-main">
		<span class="mo2f-setting-title">
			<?php esc_html_e( 'Mixed Content Detection', 'miniorange-2-factor-authentication' ); ?>
			<?php echo Mo2f_Common_Helper::mo2f_check_plan( 'all-inclusive', MoWpnsConstants::MO2F_PREMIUM_1PLAN_NAME ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Only a SVG, doesn't require escaping. ?>
		</span>
	</div>
	<div class="mo2f-setting-control">
		<label class="mo2f_checkbox_container">
			<input type="checkbox" id="mo2f_enable_mixed_content_scan" />
			<span class="mo2f-settings-checkmark"></span>
		</label>
		<p class="mo2f-setting-desc"><?php esc_html_e( 'Scans your homepage and recent posts/pages for images, scripts, and stylesheets still loaded over plain HTTP, which browsers block or flag as insecure on an HTTPS site.', 'miniorange-2-factor-authentication' ); ?></p>
	</div>
</div>
<div class="mo2f-sub-settings-div mo2f-sub-panel mo2f-all-inclusive-plan flex" id="mo2f_enable_mixed_content_scan_settings">
	<p class="mo2f-setting-desc"><?php esc_html_e( 'Once enabled, run a scan any time to see a report of HTTP resources found on your site.', 'miniorange-2-factor-authentication' ); ?></p>
	<div class="justify-start" style="margin-top:14px;display:flex;gap:8px;">
		<div class="mo2f-all-inclusive-plan">
		<button id="mo2f_mixed_content_save_button" class="mo2f-save-settings-button"><?php esc_html_e( 'Save Settings', 'miniorange-2-factor-authentication' ); ?></button>
		<button id="mo2f_mixed_content_scan_button" class="mo2f-save-settings-button"><?php esc_html_e( 'Scan Now', 'miniorange-2-factor-authentication' ); ?></button>
		</div>
	</div>
	<input type="hidden" id="mo2f_mixed_content_nonce" value="<?php echo esc_attr( wp_create_nonce( 'mo2f-login-settings-ajax-nonce' ) ); ?>" />
</div>
