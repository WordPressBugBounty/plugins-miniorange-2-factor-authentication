<?php
/** The miniOrange enables user to log in through mobile authentication as an additional layer of security over password.
 * Copyright (C) 2015  miniOrange
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>
 *
 * @package        miniorange-2-factor-authentication/helper
 */

namespace TwoFA\Helper;

use TwoFA\Traits\Instance;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MoWpnsHandler' ) ) {

	/**
	 * This library is miniOrange Authentication Service.
	 * Contains Request Calls to Customer service.
	 **/
	class MoWpnsHandler {

		use Instance;

		/**
		 * It is for check the ip is block
		 *
		 * @param string $ip_address .
		 * @return boolean .
		 */
		public function mo_wpns_is_ip_blocked( $ip_address ) {
			global $mo2f_wpns_db_queries;
			if ( empty( $ip_address ) ) {
				return false;
			}

			$user_count = $mo2f_wpns_db_queries->mo2f_get_ip_blocked_count( $ip_address );

			if ( $user_count ) {
				$user_count = intval( $user_count );
			}
			if ( $user_count > 0 ) {
				return true;
			}

			return false;
		}
		/**
		 * Blocking the Ip addresses
		 *
		 * @param string $ip_address .
		 * @param string $reason .
		 * @param string $permenently .
		 * @param int    $duration_seconds Optional explicit block duration in seconds, takes precedence over mo2f_time_of_blocking_type/_val when given.
		 * @return void
		 */
		public function mo_wpns_block_ip( $ip_address, $reason, $permenently, $duration_seconds = null ) {
			global $mo2f_wpns_db_queries;
			if ( empty( $ip_address ) ) {
				return;
			}
			if ( $this->mo_wpns_is_ip_blocked( $ip_address ) ) {
				return;
			}
			$blocked_for_time = null;
			if ( ! $permenently && null !== $duration_seconds ) {
				$blocked_for_time = time() + (int) $duration_seconds;
			} elseif ( ! $permenently && get_site_option( 'mo2f_time_of_blocking_type' ) ) {
				$blocking_type        = get_site_option( 'mo2f_time_of_blocking_type' );
				$time_of_blocking_val = 3;
				if ( get_site_option( 'mo2f_time_of_blocking_val' ) ) {
					$time_of_blocking_val = get_site_option( 'mo2f_time_of_blocking_val' );
				}
				if ( 'months' === $blocking_type ) {
					$blocked_for_time = wp_date( 'U' ) + $time_of_blocking_val * 30 * 24 * 60 * 60;
				} elseif ( 'days' === $blocking_type ) {
					$blocked_for_time = wp_date( 'U' ) + $time_of_blocking_val * 24 * 60 * 60;
				} elseif ( 'hours' === $blocking_type ) {
					$blocked_for_time = wp_date( 'U' ) + $time_of_blocking_val * 60 * 60;
				}
			}

			$mo2f_wpns_db_queries->mo2f_insert_blocked_ip( $ip_address, $reason, $blocked_for_time );
		}

		/**
		 * The function is to check the whitelisted ip
		 *
		 * @param string $ip_address .
		 * @return boolean
		 */
		public function mo2f_is_whitelisted( $ip_address ) {
			global $mo2f_wpns_db_queries;
			$count = $mo2f_wpns_db_queries->mo2f_get_whitelisted_ip_count( $ip_address );

			if ( empty( $ip_address ) ) {
				return false;
			}
			if ( $count ) {
				$count = intval( $count );
			}

			if ( $count > 0 ) {
				return true;
			}
			return false;
		}
		/**
		 * White listing the ips
		 *
		 * @param string $ip_address .
		 * @return void
		 */
		public function mo2f_whitelist_ip( $ip_address ) {
			global $mo2f_wpns_db_queries;

			if ( empty( $ip_address ) ) {
				return;
			}
			if ( $this->mo2f_is_whitelisted( $ip_address ) ) {
				return;
			}

			$mo2f_wpns_db_queries->mo2f_insert_whitelisted_ip( $ip_address );
		}

		/**
		 * Move failed transaction on table
		 *
		 * @param string $ip_address .
		 * @return void
		 */
		public function move_failed_transactions_to_past_failed( $ip_address ) {
			global $mo2f_wpns_db_queries;
			$mo2f_wpns_db_queries->mo2f_update_transaction_table(
				array(
					'status'     => MoWpnsConstants::FAILED,
					'ip_address' => $ip_address,
				),
				array( 'status' => MoWpnsConstants::PAST_FAILED )
			);
		}
		/**
		 * It will check the ip is block or not
		 *
		 * @param string $user_ip .
		 * @return boolean
		 */
		public function mo2f_is_ip_blocked_site_wide( $user_ip ) {
			global $mo2f_wpns_db_queries;
			if ( empty( $user_ip ) ) {
				return false;
			}
			return $mo2f_wpns_db_queries->mo2f_is_ip_blocked_by_admin( $user_ip ) || $this->is_ip_range_blocked( $user_ip );
		}

		/**
		 * Whether the IP is blocked for login, by an administrator or by brute-force protection.
		 *
		 * @param string $user_ip IP address.
		 * @return boolean
		 */
		public function is_ip_blocked_in_anyway( $user_ip ) {
			$is_blocked = false;
			if ( $this->mo_wpns_is_ip_blocked( $user_ip ) ) {
				$is_blocked = true;
			} elseif ( $this->is_ip_range_blocked( $user_ip ) ) {
				$is_blocked = true;
			}

			return $is_blocked;
		}
		/**
		 * It will help to block the range of ip
		 *
		 * @param string $user_ip .
		 * @return boolean
		 */
		public function is_ip_range_blocked( $user_ip ) {
			if ( empty( $user_ip ) ) {
				return false;
			}
			$range_count = 0;
			if ( is_numeric( get_site_option( 'mo_wpns_iprange_count' ) ) ) {
				$range_count = intval( get_site_option( 'mo_wpns_iprange_count' ) );
			}
			for ( $i = 1; $i <= $range_count; $i++ ) {
				$blockedrange = get_site_option( 'mo_wpns_iprange_range_' . $i );
				if ( $this->mo2f_range_string_contains_ip( $blockedrange, $user_ip ) ) {
					$mo_wpns_config = new MoWpnsHandler();
					$mo_wpns_config->mo_wpns_block_ip( $user_ip, MoWpnsConstants::IP_RANGE_BLOCKING, true );
					return true;
				}
			}
			return false;
		}

		/**
		 * Checks whether an IP falls within a stored range string, which is either
		 * CIDR notation ("192.168.1.0/24") or a "start-end" pair. Shared between
		 * is_ip_range_blocked() and the save-time self-lockout guard in
		 * Mo2f_IP_Blocking_Handler::wpns_handle_range_blocking(), so both use the
		 * exact same matching rules.
		 *
		 * @param string $range_string Stored or candidate range value.
		 * @param string $user_ip      IP address to test.
		 * @return boolean
		 */
		public function mo2f_range_string_contains_ip( $range_string, $user_ip ) {
			if ( false !== strpos( $range_string, '/' ) ) {
				return $this->mo2f_ip_matches_cidr( $user_ip, $range_string );
			}
			$rangearray = explode( '-', $range_string );
			if ( 2 === count( $rangearray ) ) {
				$lowip  = ip2long( trim( $rangearray[0] ) );
				$highip = ip2long( trim( $rangearray[1] ) );
				return ip2long( $user_ip ) >= $lowip && ip2long( $user_ip ) <= $highip;
			}
			return false;
		}

		/**
		 * Checks whether an IP falls within a CIDR block, e.g. "192.168.1.0/24".
		 *
		 * @param string $user_ip IP address to test.
		 * @param string $cidr    CIDR notation string.
		 * @return boolean
		 */
		private function mo2f_ip_matches_cidr( $user_ip, $cidr ) {
			$parts = explode( '/', $cidr );
			if ( 2 !== count( $parts ) ) {
				return false;
			}
			$network = trim( $parts[0] );
			$prefix  = (int) trim( $parts[1] );
			if ( ! filter_var( $network, FILTER_VALIDATE_IP ) || ! filter_var( $user_ip, FILTER_VALIDATE_IP ) ) {
				return false;
			}
			$network_bin = inet_pton( $network );
			$ip_bin      = inet_pton( $user_ip );
			if ( false === $network_bin || false === $ip_bin || strlen( $network_bin ) !== strlen( $ip_bin ) || $prefix < 0 || $prefix > strlen( $ip_bin ) * 8 ) {
				return false;
			}
			$full_bytes = intdiv( $prefix, 8 );
			if ( substr( $ip_bin, 0, $full_bytes ) !== substr( $network_bin, 0, $full_bytes ) ) {
				return false;
			}
			$remaining_bits = $prefix % 8;
			if ( 0 === $remaining_bits ) {
				return true;
			}
			$mask = ( 0xFF << ( 8 - $remaining_bits ) ) & 0xFF;
			return ( ord( $ip_bin[ $full_bytes ] ) & $mask ) === ( ord( $network_bin[ $full_bytes ] ) & $mask );
		}

		/**
		 * Lockedoutlink
		 *
		 * @return string
		 */
		public function locked_out_link() {
			if ( MO2F_IS_ONPREM ) {
				return MoWpnsConstants::ONPREMISELOCKEDOUT;
			} else {
				return MoWpnsConstants::CLOUDLOCKOUT;
			}
		}
	}
}
