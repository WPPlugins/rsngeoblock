<?php
namespace RSNGeoBlock;

defined( 'ABSPATH' ) || exit;

/**
 * Visitor IP detection and IP/CIDR matching.
 */
final class Ip {

	// shortcut: static copy of https://www.cloudflare.com/ips (2026-12), update when Cloudflare adds ranges.
	const CLOUDFLARE = array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	);

	/**
	 * Real visitor IP. Proxy headers are trusted only when REMOTE_ADDR is a trusted proxy,
	 * otherwise anyone could spoof them to bypass blocking.
	 */
	public static function visitor( array $s, ?array $server = null ) {
		$server = null === $server ? $_SERVER : $server;
		$remote = isset( $server['REMOTE_ADDR'] ) ? trim( sanitize_text_field( wp_unslash( $server['REMOTE_ADDR'] ) ) ) : '';
		if ( ! self::valid( $remote ) ) {
			return '';
		}
		$src     = $s['ip_source'];
		$trusted = $s['trusted_proxies'];
		if ( 'cf' === $src ) {
			$trusted = array_merge( $trusted, self::CLOUDFLARE );
		}
		if ( 'remote_addr' === $src || ! self::in_list( $remote, $trusted ) ) {
			return $remote;
		}
		if ( 'cf' === $src || 'xri' === $src ) {
			$key = 'cf' === $src ? 'HTTP_CF_CONNECTING_IP' : 'HTTP_X_REAL_IP';
			$ip  = isset( $server[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $server[ $key ] ) ) ) : '';
			return self::valid( $ip ) ? $ip : $remote;
		}
		// X-Forwarded-For: rightmost entry that is not a trusted proxy.
		$chain = isset( $server['HTTP_X_FORWARDED_FOR'] ) ? array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $server['HTTP_X_FORWARDED_FOR'] ) ) ) ) : array();
		for ( $i = count( $chain ) - 1; $i >= 0; $i-- ) {
			if ( ! self::valid( $chain[ $i ] ) ) {
				break;
			}
			if ( ! self::in_list( $chain[ $i ], $trusted ) ) {
				return $chain[ $i ];
			}
		}
		return $remote;
	}

	public static function valid( $ip ) {
		return is_string( $ip ) && false !== filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/** Public, routable address (country lookup makes sense). */
	public static function is_public( $ip ) {
		return false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	/** True when $ip matches any single IP or CIDR in $list. */
	public static function in_list( $ip, array $list ) {
		$bin = self::valid( $ip ) ? inet_pton( $ip ) : false;
		if ( false === $bin ) {
			return false;
		}
		foreach ( $list as $entry ) {
			$bits = null;
			if ( false !== strpos( $entry, '/' ) ) {
				list( $entry, $bits ) = explode( '/', $entry, 2 );
			}
			$net = self::valid( $entry ) ? inet_pton( $entry ) : false;
			if ( false === $net || strlen( $net ) !== strlen( $bin ) ) {
				continue;
			}
			if ( null === $bits ) {
				if ( $net === $bin ) {
					return true;
				}
				continue;
			}
			$bits  = (int) $bits;
			$bytes = intdiv( $bits, 8 );
			if ( substr( $net, 0, $bytes ) !== substr( $bin, 0, $bytes ) ) {
				continue;
			}
			$rem = $bits % 8;
			if ( 0 === $rem ) {
				return true;
			}
			$mask = ( 0xFF << ( 8 - $rem ) ) & 0xFF;
			if ( ( ord( $net[ $bytes ] ) & $mask ) === ( ord( $bin[ $bytes ] ) & $mask ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Parse textarea input (one per line, commas allowed, # comments).
	 *
	 * @return array{0: string[], 1: string[]} [valid, invalid]
	 */
	public static function parse_list( $text ) {
		$valid   = array();
		$invalid = array();
		foreach ( preg_split( '/[\r\n,]+/', (string) $text ) as $line ) {
			$line = trim( preg_replace( '/#.*$/', '', $line ) );
			if ( '' === $line ) {
				continue;
			}
			$parts = explode( '/', $line, 2 );
			$ok    = self::valid( $parts[0] );
			if ( $ok && isset( $parts[1] ) ) {
				$max = false !== strpos( $parts[0], ':' ) ? 128 : 32;
				$ok  = ctype_digit( $parts[1] ) && (int) $parts[1] <= $max;
			}
			if ( $ok ) {
				$valid[] = $line;
			} else {
				$invalid[] = $line;
			}
		}
		return array( array_values( array_unique( $valid ) ), $invalid );
	}
}
