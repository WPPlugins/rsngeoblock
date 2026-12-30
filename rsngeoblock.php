<?php
/**
 * Plugin Name:       RSNGeoBlock – Country & IP Blocker
 * Description:       Block or allow visitors by country (MaxMind GeoLite2/GeoIP2) and by IP, with cache-safe mode and a Cloudflare WAF rule generator.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Moydul Haque
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rsngeoblock
 *
 * Emergency off switch: add define( 'RSNGEOBLOCK_DISABLE', true ); to wp-config.php.
 */

defined( 'ABSPATH' ) || exit;

define( 'RSNGEOBLOCK_VERSION', '1.0.0' );
define( 'RSNGEOBLOCK_FILE', __FILE__ );
define( 'RSNGEOBLOCK_DIR', plugin_dir_path( __FILE__ ) );

spl_autoload_register(
	static function ( $class ) {
		$prefix = 'RSNGeoBlock\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$rel = substr( $class, strlen( $prefix ) );
		$rel = 0 === strpos( $rel, 'Vendor\\' ) ? 'vendor-prefixed/' . substr( $rel, 7 ) : 'includes/' . $rel;
		$file = RSNGEOBLOCK_DIR . str_replace( '\\', '/', $rel ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

use RSNGeoBlock\Admin;
use RSNGeoBlock\Blocker;
use RSNGeoBlock\Geo;
use RSNGeoBlock\Hardening;
use RSNGeoBlock\Log;

register_activation_hook( __FILE__, array( Log::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Log::class, 'deactivate' ) );

Hardening::init(); // Runs at load so XML-RPC and DISALLOW_FILE_EDIT take effect early.
add_action( 'init', array( Blocker::class, 'run' ), 1 );
add_action( 'wp_enqueue_scripts', array( Blocker::class, 'guard_assets' ), 1 );
add_action( 'wp_ajax_rsngeoblock_check', array( Blocker::class, 'ajax_check' ) );
add_action( 'wp_ajax_nopriv_rsngeoblock_check', array( Blocker::class, 'ajax_check' ) );
add_action( 'rsngeoblock_update_db', array( Geo::class, 'cron_update' ) );
add_action( 'rsngeoblock_prune_log', array( Log::class, 'prune' ) );

if ( is_admin() ) {
	Admin::init();
}
