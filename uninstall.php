<?php
/**
 * Removes all plugin data when the plugin is deleted in WordPress, on every site of a network.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The plugin's own tables and settings are removed directly; WordPress has no API for this.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

/** Tables, options, transients and scheduled jobs of the current site. */
function pscb_uninstall_site() {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'pscb_consents' ) );
	// Every option and transient of the plugin starts with "pscb_".
	foreach ( array( 'pscb_', '_transient_pscb_', '_transient_timeout_pscb_' ) as $pscb_start ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( $pscb_start ) . '%' ) );
	}
	// The options were removed directly, so the cached copy of this site's options goes too.
	wp_cache_delete( 'alloptions', 'options' );
	wp_clear_scheduled_hook( 'pscb_daily' );
}

global $wpdb;
if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $pscb_site ) {
		switch_to_blog( $pscb_site );
		pscb_uninstall_site();
		restore_current_blog();
	}
} else {
	pscb_uninstall_site();
}
// User settings of the plugin (one table for the whole network).
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key LIKE %s', $wpdb->usermeta, $wpdb->esc_like( 'pscb_' ) . '%' ) );
