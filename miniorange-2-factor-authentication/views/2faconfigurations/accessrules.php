<?php
/**
 * This file shows the Access Rules settings on frontend.
 *
 * @package miniorange-2-factor-authentication/views/2faconfigurations
 */

use TwoFA\Helper\MoWpnsUtility;
use TwoFA\Helper\MoWpnsConstants;
use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Helper\MoWpnsMessages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( current_user_can( 'manage_options' ) ) {
	?>
	<div id="wpns_nav_message"></div>
	<?php if ( ! empty( $mo2f_free_plan_seats_full ) ) : ?>
		<div class="notice notice-warning inline mo2f-free-plan-limit-notice MOWrn" style="margin:0 0 16px;padding:12px 14px;">
			<p style="margin:0;"><?php echo wp_kses_post( MoWpnsMessages::mo2f_user_limit_exceeded_message_html() ); ?></p>
		</div>
	<?php endif; ?>

	<div class="mo2f-settings-div mo2f-section mo2f-section--narrow-labels">
		<div class="mo2f-section-head">
			<h2><?php esc_html_e( 'Access Rules', 'miniorange-2-factor-authentication' ); ?></h2>
			<p><?php esc_html_e( "Who's required to use 2FA, and what happens if they haven't set it up yet.", 'miniorange-2-factor-authentication' ); ?></p>
		</div>

		<div class="mo2f-setting-row">
			<div class="mo2f-setting-main">
				<span class="mo2f-setting-title"><?php esc_html_e( 'Enable 2FA', 'miniorange-2-factor-authentication' ); ?></span>
			</div>
			<div class="mo2f-setting-control">
				<?php $mo2f_enable_2fa = MoWpnsUtility::get_mo2f_db_option( 'mo2f_activate_plugin', 'site_option' ); ?>
				<label class="mo2f_checkbox_container">
				<input type="checkbox" id="mo2f_enable2FA" onclick="mo2f_showSettings(this)" <?php checked( $mo2f_enable_2fa ); ?>/>
				<span class="mo2f-settings-checkmark"></span>
				</label>
			</div>
		</div>

		<div class="mo2f-sub-settings-div mo2f-sub-panel flex" id="mo2f_enable2FA_settings">
			<div class="mb-mo-3">
				<div class="my-mo-3"><?php esc_html_e( 'Please select the user roles for which you would like to enable Two-Factor Authentication (2FA)', 'miniorange-2-factor-authentication' ); ?></div>
				<div class="mb-mo-3">
					<label for="mo2f_role_search" class="mo2f-role-search-label"><?php esc_html_e( 'Role Filter', 'miniorange-2-factor-authentication' ); ?></label>
					<input type="text" id="mo2f_role_search" class="mo2f-role-search-input" placeholder="<?php esc_attr_e( 'Search roles...', 'miniorange-2-factor-authentication' ); ?>" />
					</div>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<div class="mb-mo-3 mo2f-wc-staff-preset">
						<button type="button" id="mo2f_wc_staff_preset_button" class="mo2f-secondary-button" onclick="mo2f_apply_woocommerce_staff_preset()"><?php esc_html_e( 'Protect Staff, Not Shoppers (WooCommerce)', 'miniorange-2-factor-authentication' ); ?></button>
						<p class="description"><?php esc_html_e( 'Requires 2FA for Administrator, Editor, Author, and Shop Manager, and leaves Customer unchecked so checkout stays frictionless. Review the selection below, then click Save Settings.', 'miniorange-2-factor-authentication' ); ?></p>
					</div>
					<?php endif; ?>
				<div class="mo2f-role-list">
					<?php
						$mo2f_counter            = 0;
						$mo2f_select_all_checked = true;
					foreach ( $wp_roles->role_names as $mo2f_role_id => $mo2f_role_name ) {
						if ( ! get_site_option( 'mo2fa_' . $mo2f_role_id ) ) {
							$mo2f_select_all_checked = false;
							break;
						}
					}
					?>
					<div class="mo2f-enable-2fa-roles mo2f-role-list-item <?php echo $mo2f_select_all_checked ? 'mo2f-active-2' : ''; ?>">
						<input type="checkbox" id="mo2f_select_all_roles" onclick="selectAllRoles(this)"
							<?php echo $mo2f_select_all_checked ? 'checked' : ''; ?>
							/>
						<label for="mo2f_select_all_roles"><b><?php esc_html_e( 'Select All Roles', 'miniorange-2-factor-authentication' ); ?></b></label>
					</div>
					<?php
						++$mo2f_counter;
					foreach ( $wp_roles->role_names as $mo2f_role_id => $mo2f_role_name ) {
						?>
					<div class="mo2f-enable-2fa-roles mo2f-role-list-item <?php echo get_site_option( 'mo2fa_' . $mo2f_role_id ) ? 'mo2f-active-2' : ''; ?>" data-role-name="<?php echo esc_attr( strtolower( $mo2f_role_name ) ); ?>">
						<input type="checkbox" name="role" class="role-checkbox" id="mo2f_role_checkbox" value="<?php echo 'mo2fa_' . esc_attr( $mo2f_role_id ); ?>"
							<?php echo get_site_option( 'mo2fa_' . $mo2f_role_id ) ? 'checked' : ''; ?>
							onclick="updateSelectAll(this)" />
						<label><?php echo esc_attr( $mo2f_role_name ); ?></label>
					</div>
						<?php
						++$mo2f_counter;
					}
					?>
				</div>
				<?php
				$mo2f_admin_bypass_2fa = (int) get_site_option( 'mo2f_admin_login_bypass_2fa' );
				?>
				<div class="mo2f-quicksetup-bypass">
					<div class="mo2f-enable-2fa-roles mo2f-quicksetup-bypass__pill<?php echo $mo2f_admin_bypass_2fa ? ' mo2f-active-2' : ''; ?>">
						<input type="checkbox" class="role-checkbox" id="mo2f_admin_bypass_2fa_login" onchange="this.closest('.mo2f-quicksetup-bypass__pill').classList.toggle('mo2f-active-2', this.checked);" <?php checked( $mo2f_admin_bypass_2fa ); ?> />
						<label for="mo2f_admin_bypass_2fa_login"><?php esc_html_e( 'Allow administrators to skip 2FA from the login screen if needed', 'miniorange-2-factor-authentication' ); ?></label>
					</div>
					<p class="mo2f-quicksetup-bypass__hint"><?php esc_html_e( 'When enabled, administrators still complete the usual 2FA step, but the login screen adds a recovery link to finish without 2FA if they have trouble.', 'miniorange-2-factor-authentication' ); ?></p>
				</div>
				<?php
				$mo2f_allow_user_optin = (int) get_site_option( 'mo2f_allow_user_optin' );
				?>
				<div class="mo2f-quicksetup-bypass">
					<div class="mo2f-enable-2fa-roles mo2f-quicksetup-bypass__pill<?php echo $mo2f_allow_user_optin ? ' mo2f-active-2' : ''; ?>">
						<input type="checkbox" class="role-checkbox" id="mo2f_allow_user_optin" onchange="this.closest('.mo2f-quicksetup-bypass__pill').classList.toggle('mo2f-active-2', this.checked);" <?php checked( $mo2f_allow_user_optin ); ?> />
						<label for="mo2f_allow_user_optin"><?php esc_html_e( 'Let users turn on 2FA for themselves', 'miniorange-2-factor-authentication' ); ?></label>
					</div>
					<p class="mo2f-quicksetup-bypass__hint"><?php esc_html_e( 'Users in roles that are not required to use 2FA can set it up from the Setup 2FA page, the WooCommerce My Account page or the [mo2f_2fa_setup] shortcode. Once a user has set up 2FA, it is required at their every login until they turn it off.', 'miniorange-2-factor-authentication' ); ?></p>
				</div>
			</div>
			<?php
			$mo2f_excluded_user_ids = array_filter( array_map( 'absint', (array) get_site_option( 'mo2f_excluded_users', array() ) ) );
			$mo2f_excluded_roles    = array_map( 'strval', (array) get_site_option( 'mo2f_excluded_roles', array() ) );
			?>
			<div class="mb-mo-3 mo2f-exclusions" id="mo2f_exclusions" data-remove-label="<?php esc_attr_e( 'Remove', 'miniorange-2-factor-authentication' ); ?>" data-no-match="<?php esc_attr_e( 'No matching users found.', 'miniorange-2-factor-authentication' ); ?>">
				<div class="my-mo-3"><b><?php esc_html_e( 'Exclude from 2FA', 'miniorange-2-factor-authentication' ); ?></b></div>
				<p class="mo2f-quicksetup-bypass__hint"><?php esc_html_e( 'Excluded users, and users whose roles are all excluded, are never required to use 2FA. Users who turned on 2FA for themselves are still asked for it at login.', 'miniorange-2-factor-authentication' ); ?></p>
				<div class="mb-mo-3" style="position:relative;max-width:420px;">
					<label for="mo2f_exclude_user_search" class="mo2f-role-search-label"><?php esc_html_e( 'Excluded users', 'miniorange-2-factor-authentication' ); ?></label>
					<input type="text" id="mo2f_exclude_user_search" class="mo2f-role-search-input" autocomplete="off" placeholder="<?php esc_attr_e( 'Search by username or email...', 'miniorange-2-factor-authentication' ); ?>" />
					<ul id="mo2f_exclude_user_results" style="display:none;position:absolute;z-index:10;left:0;right:0;margin:2px 0 0;padding:0;list-style:none;background:#fff;border:1px solid #c3c4c7;border-radius:4px;max-height:220px;overflow:auto;"></ul>
				</div>
				<div id="mo2f_excluded_user_list" class="mb-mo-3" style="display:flex;flex-wrap:wrap;gap:6px;">
					<?php
					foreach ( $mo2f_excluded_user_ids as $mo2f_excluded_user_id ) {
						$mo2f_excluded_user = get_userdata( $mo2f_excluded_user_id );
						if ( ! $mo2f_excluded_user ) {
							continue;
						}
						?>
					<span class="mo2f-excluded-user" data-user-id="<?php echo esc_attr( $mo2f_excluded_user->ID ); ?>" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border:1px solid #c3c4c7;border-radius:12px;background:#f6f7f7;"><?php echo esc_html( $mo2f_excluded_user->user_login . ' (' . $mo2f_excluded_user->user_email . ')' ); ?> <button type="button" class="mo2f-excluded-user-remove" aria-label="<?php esc_attr_e( 'Remove', 'miniorange-2-factor-authentication' ); ?>" style="border:0;background:none;cursor:pointer;padding:0 2px;">&times;</button></span>
						<?php
					}
					?>
				</div>
				<div class="my-mo-3"><?php esc_html_e( 'Excluded roles', 'miniorange-2-factor-authentication' ); ?></div>
				<div class="mo2f-role-list">
					<?php foreach ( $wp_roles->role_names as $mo2f_role_id => $mo2f_role_name ) : ?>
					<div class="mo2f-enable-2fa-roles mo2f-role-list-item <?php echo in_array( (string) $mo2f_role_id, $mo2f_excluded_roles, true ) ? 'mo2f-active-2' : ''; ?>">
						<input type="checkbox" class="mo2f-excluded-role" id="<?php echo esc_attr( 'mo2f_excluded_role_' . $mo2f_role_id ); ?>" value="<?php echo esc_attr( $mo2f_role_id ); ?>" <?php checked( in_array( (string) $mo2f_role_id, $mo2f_excluded_roles, true ) ); ?> />
						<label for="<?php echo esc_attr( 'mo2f_excluded_role_' . $mo2f_role_id ); ?>"><?php echo esc_html( translate_user_role( $mo2f_role_name ) ); ?></label>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="relative mb-mo-3 mo2f-basic-plan mo2f_reduce_margin">
				<div class="my-mo-3">
					<?php esc_html_e( 'Enable 2FA for specific users', 'miniorange-2-factor-authentication' ); ?>
								<?php echo Mo2f_Common_Helper::mo2f_check_plan( 'basic', MoWpnsConstants::MO2F_PREMIUM_3PLAN_NAME ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Only a SVG, doesn't require escaping. ?>
				</div>
				<div class="mo2f-settings-items">
					<?php esc_html_e( 'Click', 'miniorange-2-factor-authentication' ); ?>
					&emsp13;<a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" target="_blank">
					<?php esc_html_e( 'here', 'miniorange-2-factor-authentication' ); ?>
					</a>&emsp13;<?php esc_html_e( 'to enable/disable 2FA for your users.', 'miniorange-2-factor-authentication' ); ?>
				</div>
			</div>
			<div class="justify-start flex" id="mo2f_enable2FA_save">
				<div class="mo2f_enable2FA_save_button">
					<button type="button" id="mo2f_enable2FA_save_button" class="mo2f-save-settings-button">
					<?php esc_html_e( 'Save Settings', 'miniorange-2-factor-authentication' ); ?>
					</button>
				</div>
			</div>
		</div>

		<div class="mo2f-setting-row">
			<div class="mo2f-setting-main">
				<span class="mo2f-setting-title"><?php esc_html_e( 'Enable Grace Period', 'miniorange-2-factor-authentication' ); ?></span>
			</div>
			<div class="mo2f-setting-control">
				<?php $mo2f_enable_grace_period = MoWpnsUtility::get_mo2f_db_option( 'mo2f_grace_period', 'site_option' ); ?>
				<label class="mo2f_checkbox_container"><input type="checkbox" id="mo2f_enable_graceperiod" onclick="mo2f_showSettings(this)" <?php checked( $mo2f_enable_grace_period ); ?>/><span class="mo2f-settings-checkmark"></span></label>
			</div>
		</div>
		<div class="mo2f-sub-settings-div mo2f-sub-panel <?php echo $mo2f_enable_grace_period ? 'flex' : 'hidden'; ?>" id="mo2f_enable_graceperiod_settings">
				<div class="my-mo-3"><?php esc_html_e( 'Provide users a Grace Period to configure 2FA', 'miniorange-2-factor-authentication' ); ?></div>
				<div id="mo2f_grace_period_show" class="mo2f-settings-items items-center">
					<div class="mr-mo-4"><input type="number" name="" id="mo2f_grace_period" class="mo2f-settings-number-field" name= "mo2f_grace_period_value" value="<?php echo esc_attr( get_site_option( 'mo2f_grace_period_value', 1 ) ); ?>" min=0></div>
					<div class="mr-mo-4"><input type="radio" name="mo2f_graceperiod_type" class="mt-mo-2" id="mo2f_grace_hour" <?php checked( MoWpnsUtility::get_mo2f_db_option( 'mo2f_grace_period_type', 'site_option' ) === 'hours' ); ?>  value="hours"/><?php esc_html_e( 'Hours', 'miniorange-2-factor-authentication' ); ?></div>
					<div class="mr-mo-4"><input type="radio" name="mo2f_graceperiod_type" class="mt-mo-2" id="mo2f_grace_day" <?php checked( MoWpnsUtility::get_mo2f_db_option( 'mo2f_grace_period_type', 'site_option' ) === 'days' ); ?> value="days"/><?php esc_html_e( 'Days', 'miniorange-2-factor-authentication' ); ?></div>
					</br>
				</div>
				<div class="mb-mo-3">
				<div class="my-mo-3"><?php esc_html_e( 'Action after grace period is expired', 'miniorange-2-factor-authentication' ); ?></div>
				<div class="mo2f-settings-items">
				<div class="mr-mo-4"><input type="radio" name="mo2f_graceperiod_action" id="mo2f_enforce_2fa" value="enforce_2fa" <?php checked( get_site_option( 'mo2f_graceperiod_action' ) === 'enforce_2fa' ); ?>><?php esc_html_e( 'Enforce 2FA', 'miniorange-2-factor-authentication' ); ?></div>
				<div class="mr-mo-4"><input type="radio" name="mo2f_graceperiod_action" id="mo2f_block_users" value="block_user_login" <?php checked( get_site_option( 'mo2f_graceperiod_action' ) === 'block_user_login' ); ?>><?php esc_html_e( 'Block users from login', 'miniorange-2-factor-authentication' ); ?></div>
				</div>
			</div>
			<div class="mb-mo-3">
				<div class="my-mo-3"><?php esc_html_e( 'How should users be reminded during the grace period?', 'miniorange-2-factor-authentication' ); ?></div>
				<?php $mo2f_grace_reminder_style = get_site_option( 'mo2f_grace_reminder_style', 'login_page' ); ?>
				<div class="mo2f-settings-items">
				<div class="mr-mo-4"><input type="radio" name="mo2f_grace_reminder_style" id="mo2f_grace_reminder_login_page" value="login_page" <?php checked( 'dashboard_notice' !== $mo2f_grace_reminder_style ); ?>><?php esc_html_e( 'Prompt at login (with a Skip option)', 'miniorange-2-factor-authentication' ); ?></div>
				<div class="mr-mo-4"><input type="radio" name="mo2f_grace_reminder_style" id="mo2f_grace_reminder_dashboard_notice" value="dashboard_notice" <?php checked( 'dashboard_notice', $mo2f_grace_reminder_style ); ?>><?php esc_html_e( 'Log in directly and show a dashboard notice', 'miniorange-2-factor-authentication' ); ?></div>
				</div>
			</div>
			<div class="mb-mo-3">
				<div class="my-mo-3"><?php esc_html_e( 'Need a different grace period for a specific role? Set it below instead of using the default above.', 'miniorange-2-factor-authentication' ); ?></div>
				<div class="mo2f_table_styling">
				<table id="mo2f_role_graceperiod_table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Role', 'miniorange-2-factor-authentication' ); ?></th>
						<th><?php esc_html_e( 'Grace period', 'miniorange-2-factor-authentication' ); ?></th>
						<th><?php esc_html_e( 'Action when expired', 'miniorange-2-factor-authentication' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php
				$mo2f_role_grace_overrides = (array) get_site_option( 'mo2f_role_grace_period_overrides', array() );
				foreach ( $wp_roles->role_names as $mo2f_gp_role_id => $mo2f_gp_role_name ) :
					$mo2f_gp_override = isset( $mo2f_role_grace_overrides[ $mo2f_gp_role_id ] ) ? $mo2f_role_grace_overrides[ $mo2f_gp_role_id ] : array();
					?>
					<tr>
						<td>
							<input type="checkbox" class="mo2f-role-grace-enabled" data-role="<?php echo esc_attr( $mo2f_gp_role_id ); ?>" <?php echo ! empty( $mo2f_gp_override ) ? 'checked' : ''; ?> />
							<?php echo esc_html( $mo2f_gp_role_name ); ?>
						</td>
						<td>
							<div style="display:flex;align-items:center;gap:6px;">
								<input type="number" min="0" class="mo2f-settings-number-field mo2f-role-grace-value" data-role="<?php echo esc_attr( $mo2f_gp_role_id ); ?>" value="<?php echo esc_attr( isset( $mo2f_gp_override['value'] ) ? $mo2f_gp_override['value'] : '' ); ?>" />
								<select class="mo2f-role-grace-type" data-role="<?php echo esc_attr( $mo2f_gp_role_id ); ?>">
									<option value="days" <?php echo ( ! isset( $mo2f_gp_override['type'] ) || 'days' === $mo2f_gp_override['type'] ) ? 'selected' : ''; ?>><?php esc_html_e( 'Days', 'miniorange-2-factor-authentication' ); ?></option>
									<option value="hours" <?php echo ( isset( $mo2f_gp_override['type'] ) && 'hours' === $mo2f_gp_override['type'] ) ? 'selected' : ''; ?>><?php esc_html_e( 'Hours', 'miniorange-2-factor-authentication' ); ?></option>
								</select>
							</div>
						</td>
						<td>
							<select class="mo2f-role-grace-action" data-role="<?php echo esc_attr( $mo2f_gp_role_id ); ?>">
								<option value="" <?php echo ! isset( $mo2f_gp_override['action'] ) ? 'selected' : ''; ?>><?php esc_html_e( 'Use default action above', 'miniorange-2-factor-authentication' ); ?></option>
								<option value="enforce_2fa" <?php echo ( isset( $mo2f_gp_override['action'] ) && 'enforce_2fa' === $mo2f_gp_override['action'] ) ? 'selected' : ''; ?>><?php esc_html_e( 'Enforce 2FA', 'miniorange-2-factor-authentication' ); ?></option>
								<option value="block_user_login" <?php echo ( isset( $mo2f_gp_override['action'] ) && 'block_user_login' === $mo2f_gp_override['action'] ) ? 'selected' : ''; ?>><?php esc_html_e( 'Block users from login', 'miniorange-2-factor-authentication' ); ?></option>
							</select>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				</table>
				</div>
			</div>
		</div>
		<div class="justify-start mo2f-sub-panel <?php echo $mo2f_enable_grace_period ? 'flex' : 'hidden'; ?>" id="mo2f_enable_graceperiod_save"><div><button id="mo2f_enable_graceperiod_save_button" class="mo2f-save-settings-button"><?php esc_html_e( 'Save Settings', 'miniorange-2-factor-authentication' ); ?></button></div></div>

		<div class="mo2f-setting-row mo2f-basic-plan">
			<div class="mo2f-setting-main">
				<span class="mo2f-setting-title">
					<?php esc_html_e( 'Enforce 2FA by Email Domain', 'miniorange-2-factor-authentication' ); ?>
					<?php echo Mo2f_Common_Helper::mo2f_check_plan( 'basic', MoWpnsConstants::MO2F_PREMIUM_3PLAN_NAME ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Only a SVG, doesn't require escaping. ?>
				</span>
			</div>
			<div class="mo2f-setting-control">
				<label class="mo2f_checkbox_container">
					<input type="checkbox" id="mo2f_enable_domain_enforcement" />
					<span class="mo2f-settings-checkmark"></span>
				</label>
				<p class="mo2f-setting-desc"><?php esc_html_e( 'Require 2FA for every user whose email address matches a domain you choose (e.g. all @yourcompany.com accounts), regardless of their WordPress role.', 'miniorange-2-factor-authentication' ); ?></p>
			</div>
		</div>
	</div>
	<script>
		jQuery("#mo_2fa_two_fa").addClass("side-nav-active");
	</script>
	<?php
	global $mo2f_main_dir;
	wp_enqueue_script( 'login-settings-script', $mo2f_main_dir . '/includes/js/login-settings.min.js', array( 'jquery' ), MO2F_VERSION, false );
	wp_localize_script(
		'login-settings-script',
		'loginSettings',
		array(
			'nonce' => esc_js( wp_create_nonce( 'mo2f-login-settings-ajax-nonce' ) ),
		)
	);
	// Ensures mo2f_admin_login_bypass_2fa is always sent (cached login-settings.min.js may omit it).
	wp_add_inline_script(
		'login-settings-script',
		'jQuery.ajaxPrefilter(function(o){if(typeof o.data!=="string"||o.data.indexOf("option=mo2f_enable2FA_save_option")===-1||o.data.indexOf("mo2f_admin_login_bypass_2fa=")!==-1)return;var e=document.getElementById("mo2f_admin_bypass_2fa_login");if(e){o.data+="&mo2f_admin_login_bypass_2fa="+(e.checked?"true":"false");}});',
		'after'
	);
	wp_add_inline_script(
		'login-settings-script',
		'jQuery.ajaxPrefilter(function(o){if(typeof o.data!=="string"||o.data.indexOf("option=mo2f_enable2FA_save_option")===-1||o.data.indexOf("mo2f_allow_user_optin=")!==-1)return;var e=document.getElementById("mo2f_allow_user_optin");if(e){o.data+="&mo2f_allow_user_optin="+(e.checked?"true":"false");}});',
		'after'
	);
	$mo2f_exclusions_js = <<<'MO2FJS'
jQuery(function($){var box=$("#mo2f_exclusions");if(!box.length){return;}var search=$("#mo2f_exclude_user_search"),results=$("#mo2f_exclude_user_results"),list=$("#mo2f_excluded_user_list"),timer=null,xhr=null;function addUser(id,label){if(!id||list.find('[data-user-id="'+id+'"]').length){return;}var chip=$('<span class="mo2f-excluded-user" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border:1px solid #c3c4c7;border-radius:12px;background:#f6f7f7;"></span>').attr("data-user-id",id).text(label+" ");chip.append($('<button type="button" class="mo2f-excluded-user-remove" style="border:0;background:none;cursor:pointer;padding:0 2px;">&times;</button>').attr("aria-label",box.data("remove-label")));list.append(chip);}list.on("click",".mo2f-excluded-user-remove",function(){$(this).closest(".mo2f-excluded-user").remove();});results.on("click","li[data-user-id]",function(){addUser($(this).data("user-id"),$(this).text());results.hide().empty();search.val("");});search.on("input",function(){clearTimeout(timer);var term=$.trim(search.val());if(term.length<2){results.hide().empty();return;}timer=setTimeout(function(){if(xhr){xhr.abort();}xhr=$.post(ajaxurl,{action:"mo2f_login_settings_ajax",option:"mo2f_search_users_for_exclusion",nonce:loginSettings.nonce,term:term},function(r){results.empty();if(!r||!r.success||!r.data.length){results.append($('<li style="padding:6px 10px;"></li>').text(box.data("no-match"))).show();return;}$.each(r.data,function(i,u){results.append($('<li style="padding:6px 10px;cursor:pointer;"></li>').attr("data-user-id",u.id).text(u.label));});results.show();});},300);});$(".mo2f-excluded-role").on("change",function(){$(this).closest(".mo2f-enable-2fa-roles").toggleClass("mo2f-active-2",this.checked);});$.ajaxPrefilter(function(o){if(typeof o.data!=="string"||o.data.indexOf("option=mo2f_enable2FA_save_option")===-1||o.data.indexOf("mo2f_exclusions_submitted=")!==-1){return;}var ids=list.find(".mo2f-excluded-user").map(function(){return $(this).data("user-id");}).get();var roles=$(".mo2f-excluded-role:checked").map(function(){return this.value;}).get();o.data+="&mo2f_exclusions_submitted=1&mo2f_excluded_users="+encodeURIComponent(ids.join(","))+"&mo2f_excluded_roles="+encodeURIComponent(roles.join(","));});});
MO2FJS;
	wp_add_inline_script( 'login-settings-script', $mo2f_exclusions_js, 'after' );
}
?>
