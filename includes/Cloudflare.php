<?php
namespace RSNGeoBlock;

defined( 'ABSPATH' ) || exit;

/**
 * Builds a Cloudflare WAF custom-rule expression from the settings.
 * Bypass URL and logged-in exceptions cannot be expressed safely (cookies are forgeable at the edge).
 */
final class Cloudflare {

	const MAX_LEN = 4096; // Cloudflare expression length limit.

	/**
	 * @param string $base Site path prefix, '' for root installs (e.g. '/blog').
	 * @return string Expression, '' when nothing would be blocked.
	 */
	public static function expression( array $s, $base = '' ) {
		if ( ! $s['scope_site'] && ! $s['scope_login'] ) {
			return '';
		}
		$match = array();

		$codes = $s['countries'];
		if ( 'block' === $s['mode'] ) {
			if ( 'block' === $s['unknown'] ) {
				$codes[] = 'XX'; // Cloudflare code for unknown country.
			}
			if ( $codes ) {
				$match[] = '(ip.src.country in {' . self::quote( $codes ) . '})';
			}
		} elseif ( $codes ) { // Settings never save allow mode with an empty list.
			if ( 'allow' === $s['unknown'] ) {
				$codes[] = 'XX';
			}
			$match[] = '(not ip.src.country in {' . self::quote( $codes ) . '})';
		}
		if ( $s['ip_block'] ) {
			$match[] = '(ip.src in {' . implode( ' ', $s['ip_block'] ) . '})';
		}
		if ( ! $match ) {
			return '';
		}

		$expr = count( $match ) > 1 ? '(' . implode( ' or ', $match ) . ')' : $match[0];
		if ( $s['ip_allow'] ) {
			$expr .= ' and not ip.src in {' . implode( ' ', $s['ip_allow'] ) . '}';
		}
		if ( $s['scope_site'] !== $s['scope_login'] ) {
			$login = sprintf(
				'(http.request.uri.path eq "%1$s/wp-login.php" or (starts_with(http.request.uri.path, "%1$s/wp-admin/") and http.request.uri.path ne "%1$s/wp-admin/admin-ajax.php"))',
				$base
			);
			$expr .= $s['scope_login'] ? ' and ' . $login : ' and not ' . $login;
		}
		return $expr;
	}

	private static function quote( array $codes ) {
		return '"' . implode( '" "', array_unique( $codes ) ) . '"';
	}
}
