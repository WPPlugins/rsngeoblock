<?php
namespace RSNGeoBlock;

use RSNGeoBlock\Vendor\MaxMind\Db\Reader;

defined( 'ABSPATH' ) || exit;

/**
 * MaxMind database download, update and country lookup.
 */
final class Geo {

	const STATUS = 'rsngeoblock_db_status';

	/** @var Reader|false|null */
	private static $reader = null;

	public static function dir() {
		return trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'rsngeoblock';
	}

	/** Unguessable filename: uploads may be public on Nginx where .htaccess is ignored. */
	public static function path( $edition ) {
		return self::dir() . '/' . sanitize_file_name( $edition ) . '-' . substr( wp_hash( 'rsngeoblock-db' ), 0, 12 ) . '.mmdb';
	}

	/**
	 * Country ISO code for $ip.
	 *
	 * @return string|null Code, '' when not found, null when no lookup possible (no DB or private IP).
	 */
	public static function country( $ip, array $s ) {
		if ( ! Ip::is_public( $ip ) ) {
			return null;
		}
		if ( null === self::$reader ) {
			self::$reader = false;
			$file         = self::path( $s['edition'] );
			if ( is_readable( $file ) ) {
				try {
					self::$reader = new Reader( $file );
				} catch ( \Exception $e ) {
					self::$reader = false;
				}
			}
		}
		if ( ! self::$reader ) {
			return null;
		}
		try {
			$rec = self::$reader->get( $ip );
		} catch ( \Exception $e ) {
			return null;
		}
		if ( ! empty( $rec['country']['iso_code'] ) ) {
			return $rec['country']['iso_code'];
		}
		return empty( $rec['registered_country']['iso_code'] ) ? '' : $rec['registered_country']['iso_code'];
	}

	public static function status() {
		$st = get_option( self::STATUS, array() );
		return wp_parse_args( $st, array( 'updated' => 0, 'build' => 0, 'type' => '', 'error' => '', 'edition' => '' ) );
	}

	public static function cron_update() {
		self::update( Settings::get() );
	}

	/**
	 * Download and install the database.
	 *
	 * @return true|\WP_Error
	 */
	public static function update( array $s ) {
		$res = self::download( $s );
		$st  = self::status();
		if ( is_wp_error( $res ) ) {
			$st['error'] = $res->get_error_message();
		} else {
			$st = array_merge( $st, $res, array( 'error' => '', 'updated' => time(), 'edition' => $s['edition'] ) );
		}
		update_option( self::STATUS, $st, false );
		return is_wp_error( $res ) ? $res : true;
	}

	private static function download( array $s ) {
		if ( '' === $s['account_id'] || '' === $s['license_key'] ) {
			return new \WP_Error( 'rsngeoblock_no_key', __( 'Enter your MaxMind Account ID and License Key.', 'rsngeoblock' ) );
		}
		$url = 'https://download.maxmind.com/geoip/databases/' . rawurlencode( $s['edition'] ) . '/download?suffix=tar.gz';
		$r   = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 30,
				'redirection' => 0, // MaxMind redirects to a presigned URL that rejects the Authorization header.
				// HTTP Basic auth is how MaxMind takes the Account ID and License Key (not obfuscation).
				'headers'     => array( 'Authorization' => 'Basic ' . base64_encode( $s['account_id'] . ':' . $s['license_key'] ) ),
			)
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( $code >= 300 && $code < 400 ) {
			$r = wp_safe_remote_get( wp_remote_retrieve_header( $r, 'location' ), array( 'timeout' => 120 ) );
			if ( is_wp_error( $r ) ) {
				return $r;
			}
			$code = (int) wp_remote_retrieve_response_code( $r );
		}
		if ( 401 === $code ) {
			return new \WP_Error( 'rsngeoblock_auth', __( 'MaxMind rejected the Account ID or License Key. Use the numeric Account ID and a license key from MaxMind > Manage License Keys, not your MaxMind password.', 'rsngeoblock' ) );
		}
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code */
			return new \WP_Error( 'rsngeoblock_http', sprintf( __( 'MaxMind download failed (HTTP %d).', 'rsngeoblock' ), $code ) );
		}
		$tar  = gzdecode( wp_remote_retrieve_body( $r ) );
		$mmdb = false === $tar ? false : self::untar_mmdb( $tar );
		if ( false === $mmdb ) {
			return new \WP_Error( 'rsngeoblock_archive', __( 'Downloaded archive is invalid.', 'rsngeoblock' ) );
		}
		return self::install( $mmdb, $s['edition'] );
	}

	/** Extract the first .mmdb file from a tar string (no Phar dependency). */
	public static function untar_mmdb( $tar ) {
		$len = strlen( $tar );
		for ( $o = 0; $o + 512 <= $len; ) {
			$h    = substr( $tar, $o, 512 );
			$name = rtrim( substr( $h, 0, 100 ), "\0" );
			if ( '' === $name ) {
				break;
			}
			$size = octdec( trim( substr( $h, 124, 12 ), "\0 " ) );
			$o   += 512;
			if ( '.mmdb' === substr( $name, -5 ) && in_array( $h[156], array( '0', "\0" ), true ) ) {
				return substr( $tar, $o, $size );
			}
			$o += (int) ceil( $size / 512 ) * 512;
		}
		return false;
	}

	private static function install( $bytes, $edition ) {
		$dir = self::dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return new \WP_Error( 'rsngeoblock_dir', __( 'Cannot create the uploads/rsngeoblock folder.', 'rsngeoblock' ) );
		}
		if ( ! file_exists( "$dir/.htaccess" ) ) {
			file_put_contents( "$dir/.htaccess", "Require all denied\nDeny from all\n" );
			file_put_contents( "$dir/index.php", "<?php // Silence.\n" );
		}
		$file = self::path( $edition );
		$tmp  = $file . '.tmp';
		if ( false === file_put_contents( $tmp, $bytes ) ) {
			return new \WP_Error( 'rsngeoblock_write', __( 'Cannot write the database file.', 'rsngeoblock' ) );
		}
		try {
			$reader = new Reader( $tmp );
			$meta   = $reader->metadata();
			$reader->close();
		} catch ( \Exception $e ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'rsngeoblock_db', __( 'Downloaded database is corrupt.', 'rsngeoblock' ) );
		}
		if ( false === stripos( $meta->databaseType, 'Country' ) ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'rsngeoblock_db', __( 'Downloaded database is not a Country database.', 'rsngeoblock' ) );
		}
		rename( $tmp, $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- atomic swap so lookups never read a half-written file.
		self::$reader = null;
		return array( 'build' => (int) $meta->buildEpoch, 'type' => $meta->databaseType );
	}
}
