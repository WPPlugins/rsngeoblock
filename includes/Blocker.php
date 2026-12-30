<?php
namespace RSNGeoBlock;

defined( 'ABSPATH' ) || exit;

/**
 * Request decision, bypass cookie, block response and cache-safe mode.
 */
final class Blocker {

	const COOKIE = 'rsngeoblock_bypass';

	/**
	 * Pure decision.
	 *
	 * @param string|null $country ISO code, '' unknown, null when no lookup is possible.
	 * @return string|null Block reason ('ip', 'country', 'unknown') or null to allow.
	 */
	public static function verdict( array $s, $ip, $country, $logged_in, $bypass ) {
		if ( $bypass || ( $logged_in && $s['allow_logged_in'] ) ) {
			return null;
		}
		if ( Ip::in_list( $ip, $s['ip_allow'] ) ) {
			return null;
		}
		if ( Ip::in_list( $ip, $s['ip_block'] ) ) {
			return 'ip';
		}
		if ( null === $country ) {
			return null; // No database yet or private IP: fail open, never lock the site.
		}
		if ( '' === $country ) {
			return 'block' === $s['unknown'] ? 'unknown' : null;
		}
		$listed = in_array( $country, $s['countries'], true );
		return ( 'allow' === $s['mode'] ? ! $listed : $listed ) ? 'country' : null;
	}

	/** Verdict for the current request. Returns [reason|null, ip, country]. */
	public static function check( array $s ) {
		$ip      = Ip::visitor( $s );
		$country = Geo::country( $ip, $s );
		return array( self::verdict( $s, $ip, $country, is_user_logged_in(), self::has_bypass( $s ) ), $ip, $country );
	}

	public static function active() {
		return ! ( defined( 'RSNGEOBLOCK_DISABLE' ) && RSNGEOBLOCK_DISABLE ) && Settings::get()['enabled'];
	}

	public static function run() {
		if ( ! self::active() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification -- public read-only endpoint.
		if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 'rsngeoblock_check' === sanitize_key( wp_unslash( $_REQUEST['action'] ) ) ) {
			return; // Cache-safe check answers itself.
		}
		$s = Settings::get();
		self::maybe_grant_bypass( $s );

		$scope = self::is_login_area() ? 'scope_login' : 'scope_site';
		if ( ! $s[ $scope ] ) {
			return;
		}
		list( $reason, $ip, $country ) = self::check( $s );
		if ( $reason ) {
			Log::add( $ip, $country, $reason, self::current_url() );
			self::block( $s, $ip );
		}
	}

	private static function is_login_area() {
		return 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) || ( is_admin() && ! wp_doing_ajax() );
	}

	private static function current_url() {
		return isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	private static function request_path() {
		return untrailingslashit( (string) wp_parse_url( self::current_url(), PHP_URL_PATH ) );
	}

	/* ---------- Bypass ---------- */

	private static function sign( array $s, $exp ) {
		return hash_hmac( 'sha256', 'rsngeoblock|' . $exp, wp_salt( 'auth' ) . $s['bypass_key'] );
	}

	public static function has_bypass( array $s ) {
		if ( empty( $_COOKIE[ self::COOKIE ] ) || '' === $s['bypass_key'] ) {
			return false;
		}
		$parts = explode( '.', sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ), 2 );
		return 2 === count( $parts ) && ctype_digit( $parts[0] ) && (int) $parts[0] > time()
			&& hash_equals( self::sign( $s, $parts[0] ), $parts[1] );
	}

	private static function set_bypass( array $s ) {
		$exp = time() + DAY_IN_SECONDS * $s['bypass_days'];
		setcookie(
			self::COOKIE,
			$exp . '.' . self::sign( $s, (string) $exp ),
			array(
				'expires'  => $exp,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	private static function maybe_grant_bypass( array $s ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- secret key is the credential.
		$key = isset( $_GET['rsngeoblock_bypass'] ) ? sanitize_text_field( wp_unslash( $_GET['rsngeoblock_bypass'] ) ) : '';
		if ( '' !== $key && '' !== $s['bypass_key'] && hash_equals( $s['bypass_key'], $key ) ) {
			self::set_bypass( $s );
			nocache_headers();
			wp_safe_redirect( remove_query_arg( 'rsngeoblock_bypass' ) );
			exit;
		}
		if ( '' !== $s['bypass_from'] && '' !== $s['bypass_to'] && self::home_relative_path() === $s['bypass_from'] ) {
			self::set_bypass( $s );
			nocache_headers();
			wp_redirect( $s['bypass_to'] ); // phpcs:ignore WordPress.Security.SafeRedirect -- admin-configured target.
			exit;
		}
	}

	/** Request path relative to the home URL (works for subfolder installs). */
	private static function home_relative_path() {
		$base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		$path = self::request_path();
		if ( '' !== $base && 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		return '/' . trim( $path, '/' );
	}

	/* ---------- Block response ---------- */

	private static function wants_html() {
		$rest = isset( $_GET['rest_route'] ) || false !== strpos( self::current_url(), '/' . rest_get_url_prefix() . '/' ); // phpcs:ignore WordPress.Security.NonceVerification
		return ! wp_doing_ajax() && ! ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) && ! $rest;
	}

	/** Redirect target, or '' when it would loop back to this same page. */
	private static function redirect_target( array $s ) {
		if ( 'redirect' !== $s['action'] || '' === $s['redirect_url'] ) {
			return '';
		}
		$host = wp_parse_url( $s['redirect_url'], PHP_URL_HOST );
		$same = $host === wp_parse_url( home_url(), PHP_URL_HOST )
			&& untrailingslashit( (string) wp_parse_url( $s['redirect_url'], PHP_URL_PATH ) ) === self::request_path();
		return $same ? '' : $s['redirect_url'];
	}

	private static function block( array $s, $ip ) {
		nocache_headers();
		$to = self::redirect_target( $s );
		if ( '' !== $to && self::wants_html() ) {
			wp_redirect( $to, 302, 'RSNGeoBlock' ); // phpcs:ignore WordPress.Security.SafeRedirect -- admin-configured target.
			exit;
		}
		status_header( 403 );
		if ( ! self::wants_html() ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'Forbidden';
			exit;
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		include RSNGEOBLOCK_DIR . 'templates/blocked.php'; // Every value is escaped where the template echoes it.
		exit;
	}

	public static function page_html( array $s, $ip ) {
		ob_start();
		include RSNGEOBLOCK_DIR . 'templates/blocked.php';
		return ob_get_clean();
	}

	/* ---------- Cache-safe mode ---------- */

	private static function cache_safe_on() {
		$s = Settings::get();
		return self::active() && $s['cache_safe'] && $s['scope_site'];
	}

	/**
	 * Hides the page until an uncached AJAX check passes. Fails open after 4 s, on error,
	 * and (via the CSS animation) even when an optimizer delays or drops the script.
	 */
	public static function guard_assets() {
		if ( ! self::cache_safe_on() || is_user_logged_in() ) {
			return;
		}
		wp_register_style( 'rsngeoblock-guard', false, array(), RSNGEOBLOCK_VERSION );
		wp_enqueue_style( 'rsngeoblock-guard' );
		wp_add_inline_style( 'rsngeoblock-guard', 'html{visibility:hidden;animation:rsngeoblockShow 0s 4s forwards}@keyframes rsngeoblockShow{to{visibility:visible}}' );
		wp_register_script( 'rsngeoblock-guard', false, array(), RSNGEOBLOCK_VERSION, false );
		wp_enqueue_script( 'rsngeoblock-guard' );
		wp_add_inline_script(
			'rsngeoblock-guard',
			'(function(){var d=document,k="rsngeoblock_ok",done=0;function show(){if(done)return;done=1;var e=d.getElementById("rsngeoblock-guard-inline-css");e&&e.parentNode.removeChild(e)}try{if(sessionStorage.getItem(k)==="1")return show()}catch(e){}setTimeout(show,4000);var x=new XMLHttpRequest();x.open("POST",' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',true);x.setRequestHeader("Content-Type","application/x-www-form-urlencoded");x.onload=function(){var r={};try{r=JSON.parse(x.responseText)}catch(e){}if(r.blocked){done=1;if(r.redirect)return location.replace(r.redirect);d.open();d.write(r.html);d.close();return}try{sessionStorage.setItem(k,"1")}catch(e){}show()};x.onerror=show;x.send("action=rsngeoblock_check&url="+encodeURIComponent(location.pathname+location.search))})();'
		);
	}

	public static function ajax_check() {
		$out = array( 'blocked' => false );
		if ( self::cache_safe_on() ) {
			$s = Settings::get();
			list( $reason, $ip, $country ) = self::check( $s );
			if ( $reason ) {
				$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- nonces break on cached pages.
				Log::add( $ip, $country, $reason, $url );
				$to  = self::redirect_target( $s );
				$out = array( 'blocked' => true ) + ( '' !== $to ? array( 'redirect' => $to ) : array( 'html' => self::page_html( $s, $ip ) ) );
			}
		}
		nocache_headers();
		wp_send_json( $out );
	}
}
