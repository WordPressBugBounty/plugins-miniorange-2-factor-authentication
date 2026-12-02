<?php
/**
 * This file is controller for twofactor/quicksetup/views/2faconfigurations/dashboard.php.
 *
 * @package miniorange-2-factor-authentication/controllers/2faconfigurations
 */

use TwoFA\Helper\Mo2f_Common_Helper;
use TwoFA\Helper\MoWpnsConstants;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp_roles, $mo2fdb_queries, $mo2f_wpns_db_queries, $mo2f_dir_name, $mo2f_onprem_cloud_obj;

$mo2f_lv_needed = apply_filters( 'mo2f_is_lv_needed', false );

// Which roles are required to have 2FA, and how many users are in each.
$mo2f_required_roles = array();
foreach ( $wp_roles->role_names as $mo2f_role_id => $mo2f_role_name ) {
	if ( get_site_option( 'mo2fa_' . $mo2f_role_id ) ) {
		$mo2f_required_roles[] = $mo2f_role_id;
	}
}
$mo2f_required_users_total = 0;
if ( ! empty( $mo2f_required_roles ) ) {
	$mo2f_required_users_total = (int) ( new WP_User_Query(
		array(
			'role__in'    => $mo2f_required_roles,
			'fields'      => 'ID',
			'number'      => 1,
			'count_total' => true,
		)
	) )->get_total();
}

$mo2f_excluded_user_ids = array_values( array_filter( array_map( 'absint', (array) get_site_option( 'mo2f_excluded_users', array() ) ) ) );
$mo2f_excluded_roles    = array_values( array_map( 'strval', (array) get_site_option( 'mo2f_excluded_roles', array() ) ) );
if ( ! empty( $mo2f_excluded_roles ) ) {
	$mo2f_role_excluded_users = get_users(
		array(
			'role__in' => $mo2f_excluded_roles,
			'fields'   => 'all',
		)
	);
	foreach ( $mo2f_role_excluded_users as $mo2f_role_excluded_user ) {
		if ( empty( array_diff( (array) $mo2f_role_excluded_user->roles, $mo2f_excluded_roles ) ) ) {
			$mo2f_excluded_user_ids[] = (int) $mo2f_role_excluded_user->ID;
		}
	}
	$mo2f_excluded_user_ids = array_values( array_unique( $mo2f_excluded_user_ids ) );
}
$mo2f_excluded_total = 0;
if ( ! empty( $mo2f_excluded_user_ids ) ) {
	$mo2f_excluded_total = (int) ( new WP_User_Query(
		array(
			'include'     => $mo2f_excluded_user_ids,
			'fields'      => 'ID',
			'number'      => 1,
			'count_total' => true,
		)
	) )->get_total();
	if ( ! empty( $mo2f_required_roles ) ) {
		foreach ( $mo2f_excluded_user_ids as $mo2f_excluded_user_id ) {
			$mo2f_excluded_user = get_userdata( $mo2f_excluded_user_id );
			if ( $mo2f_excluded_user && array_intersect( (array) $mo2f_excluded_user->roles, $mo2f_required_roles ) ) {
				--$mo2f_required_users_total;
			}
		}
		$mo2f_required_users_total = max( 0, $mo2f_required_users_total );
	}
}

$mo2f_configured_users_total = $mo2fdb_queries->mo2f_get_configured_2fa_users_count();
$mo2f_configured_in_required = min( $mo2f_configured_users_total, $mo2f_required_users_total );
$mo2f_pending_users_total    = max( 0, $mo2f_required_users_total - $mo2f_configured_in_required );
$mo2f_adoption_percent       = $mo2f_required_users_total > 0
	? (int) round( ( $mo2f_configured_in_required / $mo2f_required_users_total ) * 100 )
	: 0;

$mo2f_enable_2fa         = get_site_option( 'mo2f_activate_plugin' );
$mo2f_methods_selected   = array();
foreach ( $mo2f_onprem_cloud_obj->mo2f_plan_methods() as $mo2f_plan_method => $mo2f_plan_method_details ) {
	if ( empty( $mo2f_plan_method_details['crown'] ) && ( $mo2f_lv_needed || ! in_array( $mo2f_plan_method, array_diff( Mo2f_Common_Helper::mo2f_get_free_methods(), Mo2f_Common_Helper::mo2f_get_enabled_free_methods() ), true ) ) ) {
		$mo2f_methods_selected[] = MoWpnsConstants::mo2f_convert_method_name( $mo2f_plan_method, 'cap_to_small' );
	}
}
$mo2f_login_report_enabled = 'true' === get_site_option( 'mo2f_enable_login_report' );
$mo2f_change_alerts_on   = get_site_option( 'mo2f_enable_2fa_change_alerts', 1 );
$mo2f_reminder_emails_on = get_site_option( 'mo2f_enable_2fa_reminder_emails' );
$mo2f_account_connected  = ! empty( get_site_option( 'mo2f_customerKey' ) );

$mo2f_recent_activity = array();
if ( isset( $mo2f_wpns_db_queries ) ) {
	$mo2f_recent_activity = array_slice( (array) $mo2f_wpns_db_queries->mo2f_get_login_transaction_report(), 0, 6 );
}

require $mo2f_dir_name . 'views' . DIRECTORY_SEPARATOR . '2faconfigurations' . DIRECTORY_SEPARATOR . 'dashboard.php';
