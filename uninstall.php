<?php
/**
 * Removes all plugin data.
 *
 * @package RSNGeoBlock
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'rsngeoblock_settings', 'rsngeoblock_db_status', 'rsngeoblock_db_version', 'rsngeoblock_cf_hash' ) as $rsngeoblock_opt ) {
	delete_option( $rsngeoblock_opt );
}
wp_clear_scheduled_hook( 'rsngeoblock_update_db' );
wp_clear_scheduled_hook( 'rsngeoblock_prune_log' );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}rsngeoblock_log" ); // phpcs:ignore WordPress.DB

$rsngeoblock_dir = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'rsngeoblock';
if ( is_dir( $rsngeoblock_dir ) ) {
	foreach ( (array) scandir( $rsngeoblock_dir ) as $rsngeoblock_f ) {
		if ( is_file( "$rsngeoblock_dir/$rsngeoblock_f" ) ) {
			wp_delete_file( "$rsngeoblock_dir/$rsngeoblock_f" );
		}
	}
	rmdir( $rsngeoblock_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- folder is empty here.
}
