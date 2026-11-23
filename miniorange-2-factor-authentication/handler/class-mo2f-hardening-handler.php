<?php
/**
 * This file contains the website-hardening feature handlers (security headers,
 * HTTPS enforcement, hide WP version, directory listing, uploads PHP execution).
 *
 * @package miniorange-2-factor-authentication/handler
 */

namespace TwoFA\Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use TwoFA\Traits\Instance;

if ( ! class_exists( 'Mo2f_Hardening_Handler' ) ) {

	/**
	 * Class Mo2f_Hardening_Handler
	 */
	class Mo2f_Hardening_Handler {

		use Instance;

		/**
		 * Mo2f_Hardening_Handler class constructor.
		 */
		public function __construct() {
			if ( get_site_option( 'mo2f_hide_wp_version' ) ) {
				add_filter( 'the_generator', '__return_empty_string' );
			}

			if ( get_site_option( 'mo2f_security_headers' ) ) {
				add_action( 'send_headers', array( $this, 'mo2f_add_security_headers' ) );
				add_action( 'admin_init', array( $this, 'mo2f_add_security_headers' ) );
				add_action( 'login_init', array( $this, 'mo2f_add_security_headers' ) );
			}

			if ( get_site_option( 'mo2f_force_ssl' ) ) {
				add_action( 'init', array( $this, 'mo2f_force_ssl_redirect' ), 1 );
			}
		}

		/**
		 * Adds a small set of security-related response headers.
		 *
		 * @return void
		 */
		public function mo2f_add_security_headers() {
			if ( headers_sent() ) {
				return;
			}
			header( 'X-Frame-Options: SAMEORIGIN' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Referrer-Policy: strict-origin-when-cross-origin' );
			if ( is_ssl() ) {
				header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
			}
		}

		/**
		 * Redirects any non-HTTPS request to its HTTPS equivalent.
		 *
		 * @return void
		 */
		public function mo2f_force_ssl_redirect() {
			if ( is_ssl() || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || wp_doing_ajax() || empty( $_SERVER['HTTP_HOST'] ) ) {
				return;
			}
			$mo2f_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			$mo2f_redirect_to = 'https://' . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) . $mo2f_request_uri;
			wp_safe_redirect( $mo2f_redirect_to, 301 );
			exit;
		}

		/**
		 * Writes or clears the "Options -Indexes" rule in the site's root .htaccess file.
		 *
		 * @param bool $enabled Whether directory listing should be disabled.
		 * @return bool True on success (including on servers without .htaccess support).
		 */
		public function mo2f_apply_directory_listing_rule( $enabled ) {
			return $this->mo2f_write_htaccess_rule( $this->mo2f_get_home_htaccess_path(), 'MiniOrange Disable Directory Listing', $enabled ? array( 'Options -Indexes' ) : array() );
		}

		/**
		 * Writes or clears the PHP-execution-denial rule in the uploads directory's .htaccess file.
		 *
		 * @param bool $enabled Whether PHP execution in uploads should be blocked.
		 * @return bool True on success (including on servers without .htaccess support).
		 */
		public function mo2f_apply_uploads_exec_rule( $enabled ) {
			$upload_dir = wp_get_upload_dir();
			$rules      = array(
				'<FilesMatch "\.(?i:php|phtml|phar|php\d)$">',
				'<IfModule mod_authz_core.c>',
				'Require all denied',
				'</IfModule>',
				'<IfModule !mod_authz_core.c>',
				'Deny from all',
				'</IfModule>',
				'</FilesMatch>',
			);
			return $this->mo2f_write_htaccess_rule( trailingslashit( $upload_dir['basedir'] ) . '.htaccess', 'MiniOrange Block PHP Execution', $enabled ? $rules : array() );
		}

		/**
		 * Returns the filesystem path of the site's root .htaccess file.
		 *
		 * @return string
		 */
		private function mo2f_get_home_htaccess_path() {
			if ( ! function_exists( 'get_home_path' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			return get_home_path() . '.htaccess';
		}

		/**
		 * Writes (or clears) a marked block of Apache directives in a .htaccess file.
		 * Silently succeeds as a no-op on servers that don't use .htaccess (e.g. Nginx) --
		 * the file still gets written for when/if the site moves to Apache.
		 *
		 * @param string $htaccess_file Absolute path to the .htaccess file.
		 * @param string $marker        Unique marker name for this block of rules.
		 * @param array  $rules         Lines to write between the markers, or an empty array to remove the block.
		 * @return bool
		 */
		private function mo2f_write_htaccess_rule( $htaccess_file, $marker, $rules ) {
			if ( empty( $rules ) ) {
				return $this->mo2f_remove_htaccess_marker( $htaccess_file, $marker );
			}
			if ( ! function_exists( 'insert_with_markers' ) ) {
				require_once ABSPATH . 'wp-admin/includes/misc.php';
			}
			$wp_filesystem = $this->mo2f_get_wp_filesystem();
			if ( file_exists( $htaccess_file ) ) {
				if ( ! $wp_filesystem->is_writable( $htaccess_file ) ) {
					return false;
				}
			} elseif ( ! $wp_filesystem->is_writable( dirname( $htaccess_file ) ) ) {
				return false;
			}
			return insert_with_markers( $htaccess_file, $marker, $rules );
		}

		/**
		 * Lazily initializes and returns the global $wp_filesystem.
		 *
		 * @return \WP_Filesystem_Base
		 */
		private function mo2f_get_wp_filesystem() {
			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
			}
			return $wp_filesystem;
		}

		/**
		 * Fully removes a marked block (including its BEGIN/END lines and the
		 * instructional comment insert_with_markers() adds) from a .htaccess file.
		 * insert_with_markers() itself has no "remove" mode -- passing it an empty
		 * insertion still leaves the markers and instructions behind.
		 *
		 * @param string $htaccess_file Absolute path to the .htaccess file.
		 * @param string $marker        Unique marker name for the block to remove.
		 * @return bool
		 */
		private function mo2f_remove_htaccess_marker( $htaccess_file, $marker ) {
			if ( ! file_exists( $htaccess_file ) ) {
				return true; // Nothing to remove.
			}
			if ( ! $this->mo2f_get_wp_filesystem()->is_writable( $htaccess_file ) ) {
				return false;
			}
			$lines = file( $htaccess_file, FILE_IGNORE_NEW_LINES );
			if ( false === $lines ) {
				return false;
			}
			$start_marker = "# BEGIN {$marker}";
			$end_marker   = "# END {$marker}";
			$output       = array();
			$skipping     = false;
			foreach ( $lines as $line ) {
				if ( false !== strpos( $line, $start_marker ) ) {
					$skipping = true;
					continue;
				}
				if ( false !== strpos( $line, $end_marker ) ) {
					$skipping = false;
					continue;
				}
				if ( ! $skipping ) {
					$output[] = $line;
				}
			}
			$new_contents = implode( "\n", $output );
			if ( '' !== $new_contents ) {
				$new_contents .= "\n";
			}
			return false !== file_put_contents( $htaccess_file, $new_contents, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}
	Mo2f_Hardening_Handler::instance();
}
