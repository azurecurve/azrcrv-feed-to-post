<?php
/*
	cron functions

	A single master event ('azrcrv_ftp_cron_tick') runs every 15 minutes and
	checks each configured feed's own update_frequency against its
	last_synced time to decide whether it's due. This is simpler and less
	error-prone than scheduling a separate wp_schedule_event() per feed
	(which would need re-scheduling every time a feed's frequency changes),
	and it works identically whether the tick is fired by ClassicPress's own
	page-load-triggered WP-Cron, or by a real system cron job hitting
	wp-cron.php directly (e.g. `wget -q -O - https://example.com/wp-cron.php
	?doing_wp_cron`) - both are still WP-Cron underneath, just triggered
	differently, so no special-casing is required for the latter.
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

const CRON_HOOK = PLUGIN_UNDERSCORE . '_cron_tick';

/**
 * Register a custom 15-minute cron schedule.
 */
function register_cron_schedule( $schedules ) {
	$schedules[ PLUGIN_UNDERSCORE . '_quarter_hour' ] = array(
		'interval' => 15 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every 15 Minutes (Feed to Post)', 'azrcrv-ftp' ),
	);
	return $schedules;
}

/**
 * Schedule the master tick, if not already scheduled.
 */
function schedule_cron_tick() {
	if ( ! wp_next_scheduled( CRON_HOOK ) ) {
		wp_schedule_event( time(), PLUGIN_UNDERSCORE . '_quarter_hour', CRON_HOOK );
	}
}

/**
 * Unschedule the master tick.
 */
function unschedule_cron_tick() {
	wp_clear_scheduled_hook( CRON_HOOK );
}

/**
 * Master tick handler: run every configured feed that is due.
 */
function run_due_feeds() {
	$feeds = get_feeds();

	foreach ( $feeds as $feed ) {
		if ( feed_is_due( $feed ) ) {
			run_feed_import( $feed );
		}
	}
}

/**
 * Whether a feed's configured update_frequency means it's due to run again.
 */
function feed_is_due( $feed ) {

	if ( empty( $feed['last_synced'] ) ) {
		return true;
	}

	$choices = get_update_frequency_choices();
	$seconds = isset( $choices[ $feed['update_frequency'] ]['seconds'] ) ? $choices[ $feed['update_frequency'] ]['seconds'] : HOUR_IN_SECONDS;

	return ( time() - (int) $feed['last_synced'] ) >= $seconds;
}
