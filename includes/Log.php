<?php
namespace RSNGeoBlock;

defined( 'ABSPATH' ) || exit;

/**
 * Blocked-request log: 30-day retention, row cap.
 */
final class Log {

	const DAYS     = 180;
	const MAX_ROWS = 200000; // Flood guard only: about 60 MB at worst, normally never reached.

	public static function table() {
		return $GLOBALS['wpdb']->prefix . 'rsngeoblock_log';
	}

	public static function activate() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL,
			ip varchar(45) NOT NULL,
			country char(2) NOT NULL DEFAULT '',
			reason varchar(10) NOT NULL,
			url varchar(255) NOT NULL DEFAULT '',
			ua varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created (created)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'rsngeoblock_db_version', RSNGEOBLOCK_VERSION, false );
		if ( ! get_option( Settings::OPTION ) ) {
			$s               = Settings::defaults();
			$s['bypass_key'] = wp_generate_password( 24, false );
			add_option( Settings::OPTION, $s, '', true );
		}
		if ( ! wp_next_scheduled( 'rsngeoblock_update_db' ) ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', 'rsngeoblock_update_db' );
		}
		if ( ! wp_next_scheduled( 'rsngeoblock_prune_log' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'rsngeoblock_prune_log' );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'rsngeoblock_update_db' );
		wp_clear_scheduled_hook( 'rsngeoblock_prune_log' );
	}

	public static function add( $ip, $country, $reason, $url ) {
		if ( ! Settings::get()['log_enabled'] ) {
			return;
		}
		global $wpdb;
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'created' => current_time( 'mysql', true ),
				'ip'      => $ip,
				'country' => (string) $country,
				'reason'  => $reason,
				'url'     => substr( (string) $url, 0, 255 ),
				'ua'      => substr( $ua, 0, 255 ),
			)
		);
		if ( 0 === wp_rand( 0, 199 ) ) {
			self::cap(); // Keeps the table bounded during floods, between daily prunes.
		}
	}

	public static function prune() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}rsngeoblock_log WHERE created < %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * self::DAYS ) ) ); // phpcs:ignore WordPress.DB
		self::cap();
	}

	private static function cap() {
		global $wpdb;
		$max = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$wpdb->prefix}rsngeoblock_log" ); // phpcs:ignore WordPress.DB
		if ( $max > self::MAX_ROWS ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}rsngeoblock_log WHERE id <= %d", $max - self::MAX_ROWS ) ); // phpcs:ignore WordPress.DB
		}
	}

	public static function recent( $limit = 10, $offset = 0 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT created, ip, country, reason, url FROM {$wpdb->prefix}rsngeoblock_log ORDER BY id DESC LIMIT %d OFFSET %d", $limit, $offset ) ); // phpcs:ignore WordPress.DB
	}

	public static function total() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}rsngeoblock_log" ); // phpcs:ignore WordPress.DB
	}

	/** Count of blocks in the last $hours. */
	public static function count( $hours ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}rsngeoblock_log WHERE created >= %s", gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS * $hours ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function clear() {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->prefix}rsngeoblock_log" ); // phpcs:ignore WordPress.DB
	}

	/** Stream all rows to $out as CSV, newest first, in batches to keep memory flat. */
	public static function export( $out ) {
		global $wpdb;
		fputcsv( $out, array( 'time', 'ip', 'country', 'reason', 'url', 'user_agent' ), ',', '"', '' );
		$last = PHP_INT_MAX;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, created, ip, country, reason, url, ua FROM {$wpdb->prefix}rsngeoblock_log WHERE id < %d ORDER BY id DESC LIMIT 2000", $last ) ); // phpcs:ignore WordPress.DB
			foreach ( $rows as $r ) {
				$last = (int) $r->id;
				fputcsv( $out, array_map( array( __CLASS__, 'csv_safe' ), array( get_date_from_gmt( $r->created, 'Y-m-d H:i:s' ), $r->ip, $r->country, $r->reason, $r->url, $r->ua ) ), ',', '"', '' );
			}
		} while ( count( $rows ) === 2000 );
	}

	/** Stop spreadsheet formula injection from attacker-controlled URL/user-agent values. */
	public static function csv_safe( $v ) {
		return preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : (string) $v;
	}

	public static function top_countries( $limit = 10 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT country, COUNT(*) AS hits FROM {$wpdb->prefix}rsngeoblock_log GROUP BY country ORDER BY hits DESC LIMIT %d", $limit ) ); // phpcs:ignore WordPress.DB
	}
}
