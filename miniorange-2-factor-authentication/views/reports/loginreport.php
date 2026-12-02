<?php
/**
 * This contains view of the login transaction report.
 *
 * @package miniorange-2-factor-authentication/reports/views
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
echo '<div>
		<div class="mo2f-settings-div">';

echo '	<div>

		<form name="mo2f_manualblockipform" method="post" action="" id="manualblockipform">
		<table>
            <tr>
                <td style="width: 100%">
                    <div class="mo2f-settings-head -ml-mo-9">
					<label class="mo2f_checkbox_container"><input type="checkbox" onChange="mo2f_enable_login_transactions_toggle()"id="mo2f_enable_login_report" name="mo2f_enable_login_report" value="1"';
					checked( get_site_option( 'mo2f_enable_login_report' ), 'true' );
					echo '><span class="mo2f-settings-checkmark"></span></label>
                        ' . esc_html__( 'Enable Login Transactions Report', 'miniorange-2-factor-authentication' ) . '
                    </div>
                </td>
		        <td>
                    <input type="button"" id="mo2f_clear_login_report" class="mo2f-reset-settings-button" value="' . esc_attr__( 'Clear Login Report', 'miniorange-2-factor-authentication' ) . '" />
                </td>
            </tr>
        </table>
		<br>
	</form>
		</div>
			
			<table id="mo2f_login_transactions_table" class="display" cellspacing="0" width="100%">
		        <thead>
		            <tr>
		                <th>' . esc_html__( 'IP Address', 'miniorange-2-factor-authentication' ) . '</th>
						<th>' . esc_html__( 'Username', 'miniorange-2-factor-authentication' ) . '</th>
						<th>' . esc_html__( 'Status', 'miniorange-2-factor-authentication' ) . '</th>
		                <th>' . esc_html__( 'TimeStamp', 'miniorange-2-factor-authentication' ) . '</th>
		            </tr>
		        </thead>
		        <tbody></tbody>
		    </table>
		</div>
	</div>
<script>
	jQuery("#loginreport").addClass("mo2f-subtab-active");
	jQuery("#mo_2fa_reports").addClass("side-nav-active");
</script>';
