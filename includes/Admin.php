<?php
namespace RSNGeoBlock;

defined( 'ABSPATH' ) || exit;

/**
 * Top-level admin page (RSNGeoBlock) and its AJAX endpoints.
 */
final class Admin {

	const SLUG = 'rsngeoblock';
	const CAP  = 'manage_options';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_text' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_rsngeoblock_save', array( __CLASS__, 'post_save' ) );
		add_action( 'admin_post_rsngeoblock_export', array( __CLASS__, 'export_csv' ) );
		add_action( 'admin_post_rsngeoblock_clear_logs', array( __CLASS__, 'clear_logs' ) );
		foreach ( array( 'save', 'update_db', 'test_ip', 'cf_ack' ) as $a ) {
			add_action( 'wp_ajax_rsngeoblock_' . $a, array( __CLASS__, 'ajax_' . $a ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( RSNGEOBLOCK_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function maybe_upgrade() {
		if ( RSNGEOBLOCK_VERSION !== get_option( 'rsngeoblock_db_version' ) ) {
			Log::activate();
		}
	}

	/** Suggested text for Settings > Privacy, since the log stores visitor IPs. */
	public static function privacy_text() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'RSNGeoBlock',
				wp_kses_post( wpautop( __( 'To protect this site, the IP address of each visitor is looked up in a GeoIP database stored on this server to find the country. Nothing is sent to a third party. When a request is blocked, or a login is locked after too many failed attempts, the IP address, country, requested URL, browser user agent and time are stored in a log for up to 180 days. Visitors who open the secret bypass link get a cookie (rsngeoblock_bypass) that lets them past the country rules.', 'rsngeoblock' ) ) )
			);
		}
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'rsngeoblock' ) . '</a>' );
		return $links;
	}

	private static function url() {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function menu() {
		$hook = add_menu_page( __( 'RSNGeoBlock', 'rsngeoblock' ), __( 'RSNGeoBlock', 'rsngeoblock' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ), 'dashicons-admin-site-alt3', 81 );
		add_action( 'admin_enqueue_scripts', static function ( $h ) use ( $hook ) {
			if ( $h !== $hook ) {
				return;
			}
			$base = plugin_dir_url( RSNGEOBLOCK_FILE ) . 'assets/';
			wp_enqueue_style( 'rsngeoblock-admin', $base . 'admin.css', array(), RSNGEOBLOCK_VERSION );
			wp_enqueue_script( 'rsngeoblock-admin', $base . 'admin.js', array(), RSNGEOBLOCK_VERSION, true );
			wp_localize_script(
				'rsngeoblock-admin',
				'RSNGEOBLOCK',
				array(
					'ajax'  => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'rsngeoblock' ),
					'home'  => home_url( '/' ),
					'i18n'  => array(
						'saved'   => __( 'Settings saved.', 'rsngeoblock' ),
						'error'   => __( 'Request failed. Please try again.', 'rsngeoblock' ),
						'copied'  => __( 'Copied to clipboard.', 'rsngeoblock' ),
						'working' => __( 'Working…', 'rsngeoblock' ),
						'none'    => __( 'No countries selected.', 'rsngeoblock' ),
						'nomatch' => __( 'No country matches your search.', 'rsngeoblock' ),
						'remove'  => __( 'Remove', 'rsngeoblock' ),
						'clearq'  => __( 'Delete all log entries? This cannot be undone.', 'rsngeoblock' ),
						'unknown' => __( 'Unknown country', 'rsngeoblock' ),
						'nodb'    => __( 'No database yet', 'rsngeoblock' ),
						'private' => __( 'Private or reserved IP', 'rsngeoblock' ),
						'blocked' => __( 'Blocked', 'rsngeoblock' ),
						'allowed' => __( 'Allowed', 'rsngeoblock' ),
						'synced'  => __( 'Applied', 'rsngeoblock' ),
						'stale'   => __( 'Changed: copy again', 'rsngeoblock' ),
						'notyet'  => __( 'Not applied yet', 'rsngeoblock' ),
					),
				)
			);
		} );
	}

	/* ---------- Saving ---------- */

	/** @return array{ok: bool, messages: string[]} */
	private static function save( array $in ) {
		list( $s, $msgs ) = Settings::sanitize( $in );

		if ( $s['enabled'] && $s['scope_login'] ) {
			$ip = Ip::visitor( $s );
			if ( Blocker::verdict( $s, $ip, Geo::country( $ip, $s ), false, Blocker::has_bypass( $s ) ) ) {
				return array(
					'ok'       => false,
					/* translators: %s: admin IP address */
					'messages' => array( sprintf( __( 'Not saved: these rules would block your own IP (%s) from the login page. Add it to the IP allowlist first.', 'rsngeoblock' ), $ip ) ),
				);
			}
		}

		$old = Settings::get();
		Settings::put( $s );

		$need_db = '' !== $s['license_key'] && ( ! is_readable( Geo::path( $s['edition'] ) ) || $old['license_key'] !== $s['license_key'] );
		if ( $need_db ) {
			$r      = Geo::update( $s );
			$msgs[] = is_wp_error( $r ) ? $r->get_error_message() : __( 'MaxMind database downloaded.', 'rsngeoblock' );
		}
		array_unshift( $msgs, __( 'Settings saved.', 'rsngeoblock' ) );
		return array( 'ok' => true, 'messages' => $msgs );
	}

	private static function guard_ajax() {
		check_ajax_referer( 'rsngeoblock', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'messages' => array( __( 'Permission denied.', 'rsngeoblock' ) ) ), 403 );
		}
	}

	/**
	 * Known settings fields from the form, each sanitized as it is read.
	 * Settings::sanitize() then validates them. Callers verify the nonce and capability first.
	 */
	private static function input() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce verified by the callers (guard_ajax, post_save).
		$in = array();
		foreach ( array_merge( array( 'enabled', 'scope_site', 'scope_login', 'allow_logged_in', 'log_enabled', 'cache_safe' ), Settings::HARDENING ) as $k ) {
			$in[ $k ] = ! empty( $_POST[ $k ] );
		}
		foreach ( array( 'account_id', 'license_key', 'edition', 'mode', 'unknown', 'action_type', 'ip_source', 'message_title', 'bypass_key', 'bypass_days', 'bypass_from', 'h_login_max', 'h_login_minutes' ) as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				$in[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) );
			}
		}
		foreach ( array( 'ip_allow', 'ip_block', 'trusted_proxies' ) as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				$in[ $k ] = sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ); // Keeps one entry per line.
			}
		}
		foreach ( array( 'redirect_url', 'bypass_to' ) as $k ) {
			if ( isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ) {
				$in[ $k ] = esc_url_raw( wp_unslash( $_POST[ $k ] ), array( 'http', 'https' ) );
			}
		}
		if ( isset( $_POST['message'] ) && is_string( $_POST['message'] ) ) {
			$in['message'] = wp_kses_post( wp_unslash( $_POST['message'] ) );
		}
		$in['countries'] = isset( $_POST['countries'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['countries'] ) ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		return $in;
	}

	public static function ajax_save() {
		self::guard_ajax();
		$r = self::save( self::input() );
		$r += array( 'cf' => self::cf_state(), 'db' => self::db_text() );
		$r['ok'] ? wp_send_json_success( $r ) : wp_send_json_error( $r );
	}

	/** No-JS fallback. */
	public static function post_save() {
		check_admin_referer( 'rsngeoblock_save' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'rsngeoblock' ), 403 );
		}
		$r = self::save( self::input() );
		set_transient( 'rsngeoblock_notice_' . get_current_user_id(), $r, 60 );
		wp_safe_redirect( self::url() );
		exit;
	}

	public static function clear_logs() {
		check_admin_referer( 'rsngeoblock_clear_logs' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'rsngeoblock' ), 403 );
		}
		Log::clear();
		set_transient( 'rsngeoblock_notice_' . get_current_user_id(), array( 'ok' => true, 'messages' => array( __( 'Logs cleared.', 'rsngeoblock' ) ) ), 60 );
		wp_safe_redirect( self::url() . '#rsngeoblock-logs' );
		exit;
	}

	public static function export_csv() {
		check_admin_referer( 'rsngeoblock_export' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'rsngeoblock' ), 403 );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=rsngeoblock-log-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		Log::export( $out );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output stream.
		exit;
	}

	public static function ajax_update_db() {
		self::guard_ajax();
		$r = Geo::update( Settings::get() );
		$p = array( 'db' => self::db_text(), 'messages' => array( is_wp_error( $r ) ? $r->get_error_message() : __( 'MaxMind database updated.', 'rsngeoblock' ) ) );
		is_wp_error( $r ) ? wp_send_json_error( $p ) : wp_send_json_success( $p );
	}

	public static function ajax_test_ip() {
		self::guard_ajax();
		$ip = isset( $_POST['ip'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ip'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- nonce checked in guard_ajax().
		if ( ! Ip::valid( $ip ) ) {
			wp_send_json_error( array( 'messages' => array( __( 'Enter a valid IPv4 or IPv6 address.', 'rsngeoblock' ) ) ) );
		}
		$s       = Settings::get();
		$country = Geo::country( $ip, $s );
		$reason  = Blocker::verdict( $s, $ip, $country, false, false );
		wp_send_json_success(
			array(
				'country' => null === $country ? '' : $country,
				'lookup'  => null === $country ? ( Ip::is_public( $ip ) ? 'nodb' : 'private' ) : ( '' === $country ? 'unknown' : 'ok' ),
				'blocked' => (bool) $reason,
				'reason'  => (string) $reason,
			)
		);
	}

	public static function ajax_cf_ack() {
		self::guard_ajax();
		update_option( 'rsngeoblock_cf_hash', md5( self::cf_expr() ), false );
		wp_send_json_success( array( 'cf' => self::cf_state() ) );
	}

	/* ---------- View helpers ---------- */

	private static function cf_expr() {
		return Cloudflare::expression( Settings::get(), untrailingslashit( (string) wp_parse_url( site_url(), PHP_URL_PATH ) ) );
	}

	private static function cf_state() {
		$e    = self::cf_expr();
		$hash = get_option( 'rsngeoblock_cf_hash', '' );
		return array(
			'expr'  => $e,
			'len'   => strlen( $e ),
			'state' => '' === $e ? 'empty' : ( '' === $hash ? 'new' : ( md5( $e ) === $hash ? 'synced' : 'stale' ) ),
		);
	}

	private static function db_text() {
		$st = Geo::status();
		$ok = is_readable( Geo::path( Settings::get()['edition'] ) );
		if ( ! $ok ) {
			$t = __( 'Not downloaded yet. Country rules are inactive until the database is installed.', 'rsngeoblock' );
		} else {
			/* translators: 1: database type, 2: build date, 3: last update time */
			$t = sprintf( __( '%1$s, build %2$s, updated %3$s ago.', 'rsngeoblock' ), $st['type'], gmdate( 'Y-m-d', $st['build'] ), human_time_diff( $st['updated'] ) );
		}
		return array( 'ok' => $ok, 'text' => $t, 'error' => $st['error'] );
	}

	private static function cache_plugin() {
		$known = array(
			'WP_ROCKET_VERSION' => 'WP Rocket',
			'LSCWP_V'           => 'LiteSpeed Cache',
			'W3TC'              => 'W3 Total Cache',
			'WPCACHEHOME'       => 'WP Super Cache',
			'WPFC_WP_CONTENT_DIR' => 'WP Fastest Cache',
			'BREEZE_VERSION'    => 'Breeze',
			'SiteGround_Optimizer\VERSION' => 'SiteGround Optimizer',
		);
		foreach ( $known as $const => $name ) {
			if ( defined( $const ) ) {
				return $name;
			}
		}
		return defined( 'WP_CACHE' ) && WP_CACHE ? __( 'A page cache', 'rsngeoblock' ) : '';
	}

	/* ---------- Page ---------- */

	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$s      = Settings::get();
		$db     = self::db_text();
		$cf     = self::cf_state();
		$my_ip  = Ip::visitor( $s );
		$cache  = self::cache_plugin();
		$on_cf  = ! empty( $_SERVER['HTTP_CF_RAY'] );
		$notice = get_transient( 'rsngeoblock_notice_' . get_current_user_id() );
		if ( $notice ) {
			delete_transient( 'rsngeoblock_notice_' . get_current_user_id() );
		}
		$bypass_url = add_query_arg( 'rsngeoblock_bypass', $s['bypass_key'], home_url( '/' ) );
		include RSNGEOBLOCK_DIR . 'templates/admin.php';
	}
}
