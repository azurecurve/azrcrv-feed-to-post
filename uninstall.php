<?php

// Check that code was called from ClassicPress with uninstallation constant declared.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Hard-coded rather than referencing the plugin's constants: ClassicPress
// calls uninstall.php standalone, without loading the main plugin file
// first, so those constants are never defined here.
$options    = array( 'azrcrv_ftp_feeds', 'azrcrv_ftp_default_options' );
$table_name = 'azrcrv_feedtopost_log';
$cron_hook  = 'azrcrv_ftp_cron_tick';

/**
 * Delete the plugin's own options, tracking table, and scheduled cron event
 * for the current site.
 *
 * Deliberately does NOT delete posts that were previously imported, or their
 * '_rss_import_guid' / '_rss_source_feed_id' postmeta - uninstalling (or
 * deactivating, which doesn't run this file at all) shouldn't destroy
 * content an editor has since reviewed, edited, and possibly published.
 */
function azrcrv_ftp_uninstall_cleanup( $options, $table_name, $cron_hook ) {
	global $wpdb;

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	$timestamp = wp_next_scheduled( $cron_hook );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, $cron_hook );
	}

	$prefixed_table = $wpdb->prefix . $table_name;
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name cannot be a bound parameter.
	$wpdb->query( "DROP TABLE IF EXISTS {$prefixed_table}" );
}

// Remove from single site.
if ( ! is_multisite() ) {

	azrcrv_ftp_uninstall_cleanup( $options, $table_name, $cron_hook );

	// Remove from every site on a multisite network.
} else {
	global $wpdb;

	$site_ids         = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
	$original_site_id = get_current_blog_id();

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );

		azrcrv_ftp_uninstall_cleanup( $options, $table_name, $cron_hook );
	}

	switch_to_blog( $original_site_id );

	foreach ( $options as $option ) {
		delete_site_option( $option );
	}
}
