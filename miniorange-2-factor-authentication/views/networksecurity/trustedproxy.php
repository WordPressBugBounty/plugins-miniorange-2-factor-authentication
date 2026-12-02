<?php
/**
 * Description: Shows the trusted reverse-proxy/CDN IP settings used for
 * real-visitor-IP detection when the site sits behind one.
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
		<span class="mo2f-setting-title"><?php esc_html_e( 'Trusted Reverse Proxy / CDN IPs', 'miniorange-2-factor-authentication' ); ?></span>
	</div>
</div>
<p class="mo2f-setting-desc"><?php esc_html_e( "If your site sits behind a reverse proxy, load balancer, or CDN (e.g. Cloudflare), every visitor can look like they share the same IP, which can trip IP blocking on normal traffic and lock out the whole site. Enter your proxy's own IP address(es) or CIDR range(s) below (one per line) and the real visitor IP will be read from the CF-Connecting-IP / X-Forwarded-For header instead -- but only for requests that actually come from one of these trusted proxies, so a visitor can't fake their own IP by sending that header directly.", 'miniorange-2-factor-authentication' ); ?></p>
<div class="mo2f-settings-items ml-mo-4 mt-mo-3">
	<label for="mo2f_trust_cloudflare">
		<input type="checkbox" id="mo2f_trust_cloudflare" <?php checked( (bool) get_site_option( 'mo2f_trust_cloudflare' ) ); ?> />
		<?php esc_html_e( 'My site is behind Cloudflare (trust Cloudflare\'s published IP ranges automatically)', 'miniorange-2-factor-authentication' ); ?>
	</label>
</div>
<div class="mo2f-settings-items mo-input-wrapper ml-mo-4 mt-mo-3">
	<label class="mo-input-label" for="mo2f_trusted_proxy_ips"><?php esc_html_e( 'Trusted Proxy IPs / CIDR ranges (one per line)', 'miniorange-2-factor-authentication' ); ?></label>
	<textarea id="mo2f_trusted_proxy_ips" class="mo2f-adv-set-input mo2f_width_80" rows="3" placeholder="<?php echo esc_attr( "e.g.\n173.245.48.0/20\n203.0.113.5" ); ?>"><?php echo esc_textarea( get_site_option( 'mo2f_trusted_proxy_ips', '' ) ); ?></textarea>
</div>
<div class="justify-start flex" style="margin-top:10px;">
	<button id="mo2f_trusted_proxy_ips_save_button" class="mo2f-save-settings-button"><?php esc_html_e( 'Save Settings', 'miniorange-2-factor-authentication' ); ?></button>
</div>
</div>
