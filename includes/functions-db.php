<?php
/*
	database functions - creation/removal of, and queries against, the
	custom azrcrv_feedtopost_log tracking table (see PRD s3.4/s4.1).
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
 * Get the fully-prefixed name of the tracking table for the current site.
 */
function get_log_table_name() {
	global $wpdb;
	return $wpdb->prefix . LOG_TABLE_NAME;
}

/**
 * Create the tracking table (idempotent - dbDelta() will alter an existing
 * table to match rather than erroring if it already exists).
 */
function create_log_table() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table_name      = get_log_table_name();
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		feed_id VARCHAR(32) NOT NULL,
		item_hash CHAR(32) NOT NULL,
		post_id BIGINT UNSIGNED NOT NULL,
		imported_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY item_hash_unique (item_hash),
		KEY feed_id_idx (feed_id)
	) {$charset_collate};";

	dbDelta( $sql );
}

/**
 * Drop the tracking table entirely (used on uninstall only - not on
 * deactivation, so a temporary deactivation doesn't lose duplicate history).
 */
function drop_log_table() {
	global $wpdb;
	$table_name = get_log_table_name();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name cannot be a bound parameter.
	$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );
}

/**
 * Check whether an item hash has already been imported.
 *
 * @param string $item_hash MD5 hash of the item's resolved identifier.
 * @return int|null Post ID if already imported, or null if not found.
 */
function log_find_post_id( $item_hash ) {
	global $wpdb;
	$table_name = get_log_table_name();

	$post_id = $wpdb->get_var(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name cannot be a bound parameter.
			"SELECT post_id FROM {$table_name} WHERE item_hash = %s LIMIT 1",
			$item_hash
		)
	);

	if ( $wpdb->last_error ) { throw new \RuntimeException( 'Unable to query import tracking table.' ); }
	return $post_id ? (int) $post_id : null;
}

/**
 * Record a successful import in the tracking table.
 */
function log_insert( $feed_id, $item_hash, $post_id ) {
	global $wpdb;
	$table_name = get_log_table_name();

	return $wpdb->insert(
		$table_name,
		array(
			'feed_id'     => $feed_id,
			'item_hash'   => $item_hash,
			'post_id'     => $post_id,
			'imported_at' => current_time( 'mysql' ),
		),
		array( '%s', '%s', '%d', '%s' )
	);
}

/**
 * Remove all tracking rows for a given feed (used when a feed is deleted, so
 * old hashes don't linger referencing a feed_id that no longer exists).
 */
function log_delete_for_feed( $feed_id ) {
	global $wpdb;
	$table_name = get_log_table_name();

	$wpdb->delete(
		$table_name,
		array( 'feed_id' => $feed_id ),
		array( '%s' )
	);
}

/**
 * Remove the tracking row for a given post (used when an imported post is
 * deleted, so the item it came from can be re-imported if the feed is ever
 * checked again rather than being permanently treated as a duplicate).
 */
function log_delete_for_post( $post_id ) {
	global $wpdb;
	$table_name = get_log_table_name();

	$wpdb->delete(
		$table_name,
		array( 'post_id' => $post_id ),
		array( '%d' )
	);
}

/** Preserve existing same-feed tracking records from earlier builds. */
function log_find_legacy_post_id( $feed_id, $hash ) {
	global $wpdb;
	$table = get_log_table_name();
	$id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$table} WHERE feed_id = %s AND item_hash = %s", $feed_id, $hash ) );
	if ( $wpdb->last_error ) { throw new \RuntimeException( 'Unable to query import tracking table.' ); }
	return (int) $id;
}
