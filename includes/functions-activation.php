<?php
/*
	activation / deactivation functions
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\FeedToPost;

/**
 * Prevent direct access.
 */
if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Plugin activation: create the tracking table and schedule the cron tick.
 */
function activate_plugin( $network_wide = false ) {
	if ( is_multisite() && $network_wide ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
			switch_to_blog( $site_id );
			try { activate_plugin(); } finally { restore_current_blog(); }
		}
		return;
	}
	create_log_table();
	schedule_cron_tick();
}

/**
 * Plugin deactivation: unschedule the cron tick. Deliberately does NOT drop
 * the tracking table or delete the feed configuration option - deactivating
 * a plugin should not lose the user's configuration or duplicate-detection
 * history; that only happens on uninstall (see uninstall.php).
 */
function deactivate_plugin( $network_wide = false ) {
	if ( is_multisite() && $network_wide ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
			switch_to_blog( $site_id );
			try { deactivate_plugin(); } finally { restore_current_blog(); }
		}
		return;
	}
	unschedule_cron_tick();
}

function initialize_network_site( $site ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	if ( ! is_plugin_active_for_network( plugin_basename( PLUGIN_FILE ) ) ) { return; }
	switch_to_blog( $site->blog_id );
	try { activate_plugin(); } finally { restore_current_blog(); }
}
