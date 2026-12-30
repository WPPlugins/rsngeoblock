<?php
namespace RSNGeoBlock;

defined( 'ABSPATH' ) || exit;

/**
 * One autoloaded options array.
 */
final class Settings {

	const OPTION = 'rsngeoblock_settings';

	// ISO 3166-1 alpha-2 codes MaxMind can return (XK = Kosovo). Names come from Intl.DisplayNames in the browser.
	const COUNTRIES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS XK YE YT ZA ZM ZW';

	private static $cache = null;

	public static function defaults() {
		return array(
			'enabled'         => false,
			'account_id'      => '',
			'license_key'     => '',
			'edition'         => 'GeoLite2-Country',
			'mode'            => 'block',
			'countries'       => array(),
			'unknown'         => 'allow',
			'ip_allow'        => array(),
			'ip_block'        => array(),
			'scope_site'      => true,
			'scope_login'     => true,
			'action'          => 'message',
			'message_title'   => 'Access denied',
			'message'         => 'Access to this website from your location is not allowed.',
			'redirect_url'    => '',
			'allow_logged_in' => true,
			'bypass_key'      => '',
			'bypass_days'     => 30,
			'bypass_from'     => '',
			'bypass_to'       => '',
			'ip_source'       => 'remote_addr',
			'trusted_proxies' => array(),
			'log_enabled'     => true,
			'cache_safe'      => false,
		) + array_fill_keys( self::HARDENING, false ) + array(
			'h_login_max'     => 5,
			'h_login_minutes' => 20,
		);
	}

	const HARDENING = array( 'h_limit_login', 'h_generic_errors', 'h_xmlrpc', 'h_app_passwords', 'h_user_enum', 'h_hide_version', 'h_file_editor', 'h_pingbacks', 'h_headers', 'h_hsts' );

	public static function codes() {
		return explode( ' ', self::COUNTRIES );
	}

	public static function get() {
		if ( null === self::$cache ) {
			self::$cache = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		}
		return self::$cache;
	}

	public static function put( array $s ) {
		update_option( self::OPTION, $s, true );
		self::$cache = $s;
	}

	/**
	 * Sanitize raw form input (already unslashed).
	 *
	 * @return array{0: array, 1: string[]} [settings, errors]
	 */
	public static function sanitize( array $in ) {
		$d      = self::defaults();
		$s      = array();
		$errors = array();
		$pick   = static function ( $key, array $allowed ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && in_array( $in[ $key ], $allowed, true ) ? $in[ $key ] : $d[ $key ];
		};
		$text   = static function ( $key ) use ( $in ) {
			return isset( $in[ $key ] ) ? sanitize_text_field( (string) $in[ $key ] ) : '';
		};

		foreach ( array_merge( array( 'enabled', 'scope_site', 'scope_login', 'allow_logged_in', 'log_enabled', 'cache_safe' ), self::HARDENING ) as $k ) {
			$s[ $k ] = ! empty( $in[ $k ] );
		}
		$s['h_login_max']     = max( 2, min( 50, (int) ( $in['h_login_max'] ?? 5 ) ) );
		$s['h_login_minutes'] = max( 1, min( 1440, (int) ( $in['h_login_minutes'] ?? 20 ) ) );
		$s['account_id']  = preg_replace( '/\D/', '', $text( 'account_id' ) );
		$s['license_key'] = $text( 'license_key' );
		$s['edition']     = $pick( 'edition', array( 'GeoLite2-Country', 'GeoIP2-Country' ) );
		$s['mode']        = $pick( 'mode', array( 'block', 'allow' ) );
		$s['unknown']     = $pick( 'unknown', array( 'allow', 'block' ) );
		$s['action']      = isset( $in['action_type'] ) && 'redirect' === $in['action_type'] ? 'redirect' : 'message'; // 'action' is taken by admin-post/admin-ajax.
		$s['ip_source']   = $pick( 'ip_source', array( 'remote_addr', 'cf', 'xff', 'xri' ) );

		$codes          = self::codes();
		$s['countries'] = array_values( array_intersect( $codes, array_map( 'strtoupper', (array) ( $in['countries'] ?? array() ) ) ) );
		if ( 'allow' === $s['mode'] && ! $s['countries'] ) {
			$s['mode'] = 'block';
			$errors[]  = __( 'Allow-only mode needs at least one country, so the mode was set to Block selected.', 'rsngeoblock' );
		}

		foreach ( array( 'ip_allow', 'ip_block', 'trusted_proxies' ) as $k ) {
			list( $s[ $k ], $bad ) = Ip::parse_list( $in[ $k ] ?? '' );
			if ( $bad ) {
				/* translators: %s: invalid entries */
				$errors[] = sprintf( __( 'Ignored invalid IP entries: %s', 'rsngeoblock' ), implode( ', ', array_map( 'sanitize_text_field', $bad ) ) );
			}
		}

		$s['message_title'] = $text( 'message_title' );
		$s['message']       = wp_kses_post( (string) ( $in['message'] ?? '' ) );
		$s['redirect_url']  = esc_url_raw( (string) ( $in['redirect_url'] ?? '' ), array( 'http', 'https' ) );
		if ( 'redirect' === $s['action'] && '' === $s['redirect_url'] ) {
			$s['action'] = 'message';
			$errors[]    = __( 'Redirect URL is empty, so the block message is used.', 'rsngeoblock' );
		}

		$s['bypass_key']  = preg_replace( '/[^A-Za-z0-9]/', '', $text( 'bypass_key' ) );
		if ( strlen( $s['bypass_key'] ) < 12 ) {
			$s['bypass_key'] = wp_generate_password( 24, false );
		}
		$s['bypass_days'] = max( 1, min( 365, (int) ( $in['bypass_days'] ?? 30 ) ) );
		$s['bypass_from'] = self::path( $text( 'bypass_from' ) );
		$s['bypass_to']   = esc_url_raw( (string) ( $in['bypass_to'] ?? '' ), array( 'http', 'https' ) );

		return array( $s, $errors );
	}

	/** Normalize a relative URL path like "/secret-door". */
	private static function path( $p ) {
		$p = (string) wp_parse_url( trim( $p ), PHP_URL_PATH );
		return '' === trim( $p, '/' ) ? '' : '/' . trim( $p, '/' );
	}
}
