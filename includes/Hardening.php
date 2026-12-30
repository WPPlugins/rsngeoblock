<?php
namespace RSNGeoBlock;

defined( 'ABSPATH' ) || exit;

/**
 * Optional WordPress hardening toggles. Each is off by default.
 */
final class Hardening {

	public static function init() {
		if ( defined( 'RSNGEOBLOCK_DISABLE' ) && RSNGEOBLOCK_DISABLE ) {
			return;
		}
		$s = Settings::get();

		if ( $s['h_limit_login'] ) {
			add_filter( 'authenticate', array( __CLASS__, 'deny_if_locked' ), 99, 1 );
			add_action( 'wp_login_failed', array( __CLASS__, 'login_failed' ) );
			add_action( 'wp_login', array( __CLASS__, 'login_ok' ) );
		}
		if ( $s['h_generic_errors'] ) {
			add_filter( 'authenticate', array( __CLASS__, 'generic_error' ), 40, 1 );
		}
		if ( $s['h_xmlrpc'] ) {
			if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
				status_header( 403 );
				header( 'Content-Type: text/plain; charset=utf-8' );
				exit( 'XML-RPC is disabled.' );
			}
			add_filter( 'xmlrpc_enabled', '__return_false' );
			remove_action( 'wp_head', 'rsd_link' );
		}
		if ( $s['h_xmlrpc'] || $s['h_pingbacks'] ) {
			add_filter( 'wp_headers', array( __CLASS__, 'drop_pingback_header' ) );
		}
		if ( $s['h_app_passwords'] ) {
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}
		if ( $s['h_user_enum'] ) {
			add_action( 'init', array( __CLASS__, 'block_author_scan' ) );
			add_filter( 'rest_endpoints', array( __CLASS__, 'hide_user_endpoints' ) );
			add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'drop_user_sitemap' ), 10, 2 );
		}
		if ( $s['h_hide_version'] ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}
		if ( $s['h_file_editor'] && ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant.
		}
		if ( $s['h_pingbacks'] ) {
			add_filter( 'xmlrpc_methods', array( __CLASS__, 'drop_pingback_methods' ) );
			add_filter( 'pings_open', '__return_false' );
			add_action( 'pre_ping', array( __CLASS__, 'no_outgoing_pings' ) );
		}
		if ( $s['h_headers'] || $s['h_hsts'] ) {
			add_action( 'send_headers', array( __CLASS__, 'send_security_headers' ) );
			add_action( 'admin_init', array( __CLASS__, 'send_security_headers' ) );
			add_action( 'login_init', array( __CLASS__, 'send_security_headers' ) );
		}
	}

	/* ---------- Limit login attempts ---------- */

	private static function key( $ip ) {
		return 'rsngeoblock_ll_' . md5( $ip );
	}

	private static function login_ip() {
		$s  = Settings::get();
		$ip = Ip::visitor( $s );
		return ( '' === $ip || Ip::in_list( $ip, $s['ip_allow'] ) ) ? '' : $ip; // Allowlisted IPs are never locked.
	}

	/** Seconds left on the lock for $ip, 0 when not locked. */
	public static function locked_for( $ip ) {
		$until = (int) get_transient( self::key( $ip ) . '_lock' );
		return max( 0, $until - time() );
	}

	public static function deny_if_locked( $user ) {
		$ip   = self::login_ip();
		$left = '' === $ip ? 0 : self::locked_for( $ip );
		if ( $left ) {
			/* translators: %d: minutes */
			return new \WP_Error( 'rsngeoblock_locked', sprintf( __( 'Too many failed login attempts. Try again in %d minutes.', 'rsngeoblock' ), (int) ceil( $left / 60 ) ) );
		}
		return $user;
	}

	public static function login_failed() {
		$ip = self::login_ip();
		if ( '' === $ip || self::locked_for( $ip ) ) {
			return;
		}
		$s     = Settings::get();
		$ttl   = MINUTE_IN_SECONDS * $s['h_login_minutes'];
		$fails = (int) get_transient( self::key( $ip ) ) + 1;
		if ( $fails >= $s['h_login_max'] ) {
			delete_transient( self::key( $ip ) );
			set_transient( self::key( $ip ) . '_lock', time() + $ttl, $ttl );
			Log::add( $ip, (string) Geo::country( $ip, $s ), 'login', 'wp-login.php' );
			return;
		}
		set_transient( self::key( $ip ), $fails, $ttl );
	}

	public static function login_ok() {
		$ip = self::login_ip();
		if ( '' !== $ip ) {
			delete_transient( self::key( $ip ) );
		}
	}

	/* ---------- Other toggles ---------- */

	public static function generic_error( $user ) {
		if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			return new \WP_Error( 'rsngeoblock_invalid', __( '<strong>Error:</strong> Invalid username or password.', 'rsngeoblock' ) );
		}
		return $user;
	}

	public static function drop_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	public static function drop_pingback_methods( $methods ) {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}

	public static function no_outgoing_pings( &$links ) {
		$links = array();
	}

	/** Stops ?author=N username discovery for logged-out visitors. */
	public static function block_author_scan() {
		// phpcs:ignore WordPress.Security.NonceVerification -- read-only check.
		if ( ! is_admin() && isset( $_GET['author'] ) && ! is_user_logged_in() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	public static function hide_user_endpoints( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}

	public static function drop_user_sitemap( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	public static function send_security_headers() {
		if ( headers_sent() ) {
			return;
		}
		$s = Settings::get();
		if ( $s['h_headers'] ) {
			header( 'X-Frame-Options: SAMEORIGIN' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Referrer-Policy: strict-origin-when-cross-origin' );
			header( 'Permissions-Policy: camera=(), microphone=(), payment=(), usb=()' );
		}
		if ( $s['h_hsts'] && is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000' );
		}
	}
}
