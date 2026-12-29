<?php
/*
	feed configuration functions - the array of configured feeds is stored
	as a single serialized option (see PRD s4.1), each entry shaped as:

	array(
		'id'                        => string,
		'title'                     => string,
		'url'                       => string,
		'post_type'                 => string,
		'taxonomy'                  => string,
		'term_id'                   => int,
		'category_source'           => 'fixed' | 'auto',
		'post_status'               => 'draft' | 'pending' | 'publish',
		'content_mode'              => 'full' | 'excerpt',
		'image_mode'                => 'link' | 'download',
		'update_frequency'          => 'hourly' | 'twicedaily' | 'daily',
		'feed_cache_duration'       => int (seconds),
		'assigned_author'           => int (user ID),
		'attribution_template'      => string,
		'include_keywords'          => string (comma separated),
		'exclude_keywords'          => string (comma separated),
		'last_synced'               => int (unix timestamp) | 0,
		'last_status'               => 'success' | 'error' | '',
		'last_error_message'        => string,
		'consecutive_failure_count' => int,
	)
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
 * Render the admin page (feed list/edit form + instructions, in tabs).
 */
function display_admin_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'azrcrv-ftp' ) );
	}

	echo '<div class="wrap ' . esc_attr( PLUGIN_HYPHEN ) . '-wrap">';
	echo '<h1>';
		echo '<a href="' . esc_url_raw( DEVELOPER_RAW_LINK ) . esc_attr( PLUGIN_SHORT_SLUG ) . '/"><img src="' . esc_url_raw( plugins_url( '../assets/images/logo.svg', __FILE__ ) ) . '" style="padding-right: 6px; height: 20px; width: 20px;" alt="' . esc_attr( DEVELOPER_NAME ) . '" /></a>';
		echo esc_html( get_admin_page_title() );
	echo '</h1>';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag, not a state-changing action.
	if ( isset( $_GET['azrcrv-ftp-message'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$message_key = sanitize_key( wp_unslash( $_GET['azrcrv-ftp-message'] ) );
		render_admin_notice( $message_key );
	}

	require_once __DIR__ . '/tabs-output.php';

	echo '</div>';
}

/**
 * Show a dismissible admin notice for a given message key, set via a
 * redirect query arg after a save/delete/validate action.
 */
function render_admin_notice( $message_key ) {

	$messages = array(
		'feed-saved'     => array( 'success', __( 'Feed saved.', 'azrcrv-ftp' ) ),
		'feed-deleted'   => array( 'success', __( 'Feed deleted.', 'azrcrv-ftp' ) ),
		'defaults-saved' => array( 'success', __( 'Default options saved.', 'azrcrv-ftp' ) ),
		'run-success'   => array( 'success', __( 'Feed imported successfully.', 'azrcrv-ftp' ) ),
		'run-error'     => array( 'error', __( 'Feed import failed - see the error message in the feed list.', 'azrcrv-ftp' ) ),
		'invalid-nonce' => array( 'error', __( 'Security check failed - please try again.', 'azrcrv-ftp' ) ),
	);

	if ( ! isset( $messages[ $message_key ] ) ) {
		return;
	}

	list( $type, $text ) = $messages[ $message_key ];
	$css_class            = 'success' === $type ? 'notice-success' : 'notice-error';

	echo '<div class="notice ' . esc_attr( $css_class ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
}

/**
 * Build a redirect URL back to the admin page with a status message.
 */
function redirect_with_message( $message_key, $extra_args = array() ) {
	$args = array_merge(
		array(
			'page'               => PLUGIN_HYPHEN,
			'azrcrv-ftp-message' => $message_key,
		),
		$extra_args
	);
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * Handle the "Save Feed" form (add or edit).
 */
function handle_save_feed() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-ftp' ) );
	}

	if ( ! isset( $_POST[ PLUGIN_HYPHEN . '-nonce' ] ) || ! check_admin_referer( PLUGIN_HYPHEN . '-save-feed', PLUGIN_HYPHEN . '-nonce' ) ) {
		redirect_with_message( 'invalid-nonce' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified above.
	$existing_id    = isset( $_POST['feed_id'] ) ? sanitize_key( wp_unslash( $_POST['feed_id'] ) ) : '';
	$existing_feed  = $existing_id ? get_feed( $existing_id ) : null;

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified above.
	$feed = sanitize_feed_from_post( wp_unslash( $_POST ), $existing_feed );

	save_feed( $feed );

	redirect_with_message( 'feed-saved' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_save_feed', __NAMESPACE__ . '\\handle_save_feed' );

/**
 * Handle feed deletion.
 */
function handle_delete_feed() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-ftp' ) );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$feed_id = isset( $_GET['feed_id'] ) ? sanitize_key( wp_unslash( $_GET['feed_id'] ) ) : '';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $feed_id || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), PLUGIN_HYPHEN . '-delete-feed-' . $feed_id ) ) {
		redirect_with_message( 'invalid-nonce' );
	}

	delete_feed( $feed_id );

	redirect_with_message( 'feed-deleted' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_delete_feed', __NAMESPACE__ . '\\handle_delete_feed' );

/**
 * Handle "Validate & Import Now" - runs a real, immediate import (not a dry
 * run) so the admin can confirm a feed works without waiting on cron.
 */
function handle_validate_feed() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-ftp' ) );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$feed_id = isset( $_GET['feed_id'] ) ? sanitize_key( wp_unslash( $_GET['feed_id'] ) ) : '';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $feed_id || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), PLUGIN_HYPHEN . '-validate-feed-' . $feed_id ) ) {
		redirect_with_message( 'invalid-nonce' );
	}

	$feed = get_feed( $feed_id );

	if ( ! $feed ) {
		redirect_with_message( 'run-error' );
	}

	$result = run_feed_import( $feed );

	redirect_with_message( $result['success'] ? 'run-success' : 'run-error' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_validate_feed', __NAMESPACE__ . '\\handle_validate_feed' );


/**
 * The plugin's own hard-coded fallback values, used both as the ultimate
 * fallback in get_feed_defaults() below and (for the defaultable fields
 * only) as the fallback in get_default_options() in functions-defaults.php.
 * Kept separate from get_feed_defaults() itself to avoid the two functions
 * calling each other.
 */
function get_builtin_feed_defaults() {
	return array(
		'id'                        => '',
		'title'                     => '',
		'url'                       => '',
		'post_type'                 => 'post',
		'taxonomy'                  => 'category',
		'term_id'                   => 0,
		'category_source'           => 'fixed',
		'post_status'               => 'draft',
		'content_mode'              => 'full',
		'image_mode'                => 'link',
		'update_frequency'          => 'hourly',
		'feed_cache_duration'       => 3600,
		'assigned_author'           => get_current_user_id(),
		'attribution_template'      => '',
		'read_more_enabled'         => 0,
		'read_more_text'            => __( 'Read more', 'azrcrv-ftp' ),
		'include_keywords'          => '',
		'exclude_keywords'          => '',
		'last_synced'               => 0,
		'last_status'               => '',
		'last_error_message'        => '',
		'consecutive_failure_count' => 0,
	);
}

/**
 * Default values applied to every feed entry, so partially-set/older
 * entries always have every key present when read. Unlike
 * get_builtin_feed_defaults() above, the fields an admin can set site-wide
 * defaults for (see the Settings tab / functions-defaults.php) are pulled
 * from those saved defaults here, so a brand new feed starts pre-filled
 * with the admin's preferred values rather than this plugin's hard-coded
 * fallback.
 */
function get_feed_defaults() {
	return wp_parse_args( get_default_options(), get_builtin_feed_defaults() );
}

/**
 * Get every configured feed, each merged with the defaults above.
 */
function get_feeds() {
	$feeds = get_option( FEEDS_OPTION_NAME, array() );

	if ( ! is_array( $feeds ) ) {
		$feeds = array();
	}

	foreach ( $feeds as $id => $feed ) {
		$feeds[ $id ] = wp_parse_args( $feed, get_feed_defaults() );
	}

	return $feeds;
}

/**
 * Get a single feed by ID.
 */
function get_feed( $feed_id ) {
	$feeds = get_feeds();
	return isset( $feeds[ $feed_id ] ) ? $feeds[ $feed_id ] : null;
}

/**
 * Persist the full feed array.
 */
function save_feeds( $feeds ) {
	update_option( FEEDS_OPTION_NAME, $feeds, false );
}

/**
 * Persist a single feed (used both by the settings form and by the import
 * engine when it updates last_synced/last_status after a run).
 */
function save_feed( $feed ) {
	$feeds                    = get_feeds();
	$feeds[ $feed['id'] ]     = wp_parse_args( $feed, get_feed_defaults() );
	save_feeds( $feeds );
}

/**
 * Delete a feed and its tracking-table history.
 */
function delete_feed( $feed_id ) {
	$feeds = get_feeds();

	if ( isset( $feeds[ $feed_id ] ) ) {
		unset( $feeds[ $feed_id ] );
		save_feeds( $feeds );
	}

	log_delete_for_feed( $feed_id );
}

/**
 * Build a sanitized feed array from a submitted settings form ($_POST).
 * Preserves the read-only health fields (last_synced etc.) from the
 * existing feed entry rather than trusting them from the form.
 */
function sanitize_feed_from_post( $post_data, $existing_feed = null ) {

	$feed = $existing_feed ? $existing_feed : get_feed_defaults();

	$feed['id'] = ! empty( $feed['id'] ) ? $feed['id'] : uniqid( 'feed_', false );

	if ( isset( $post_data['title'] ) ) {
		$feed['title'] = sanitize_text_field( $post_data['title'] );
	}

	if ( isset( $post_data['url'] ) ) {
		$feed['url'] = esc_url_raw( trim( $post_data['url'] ) );
	}

	if ( isset( $post_data['post_type'] ) ) {
		$post_type = sanitize_key( $post_data['post_type'] );
		if ( post_type_exists( $post_type ) ) {
			$feed['post_type'] = $post_type;
		}
	}

	if ( isset( $post_data['taxonomy'] ) ) {
		$taxonomy = sanitize_key( $post_data['taxonomy'] );
		if ( taxonomy_exists( $taxonomy ) ) {
			$feed['taxonomy'] = $taxonomy;
		}
	}

	if ( isset( $post_data['term_id'] ) ) {
		$feed['term_id'] = absint( $post_data['term_id'] );
	}

	if ( isset( $post_data['category_source'] ) && in_array( $post_data['category_source'], array( 'fixed', 'auto' ), true ) ) {
		$feed['category_source'] = $post_data['category_source'];
	}

	if ( isset( $post_data['post_status'] ) && in_array( $post_data['post_status'], array( 'draft', 'pending', 'publish' ), true ) ) {
		$feed['post_status'] = $post_data['post_status'];
	}

	if ( isset( $post_data['content_mode'] ) && in_array( $post_data['content_mode'], array( 'full', 'excerpt' ), true ) ) {
		$feed['content_mode'] = $post_data['content_mode'];
	}

	if ( isset( $post_data['image_mode'] ) && in_array( $post_data['image_mode'], array( 'link', 'download' ), true ) ) {
		$feed['image_mode'] = $post_data['image_mode'];
	}

	if ( isset( $post_data['update_frequency'] ) && array_key_exists( $post_data['update_frequency'], get_update_frequency_choices() ) ) {
		$feed['update_frequency'] = $post_data['update_frequency'];
	}

	if ( isset( $post_data['feed_cache_duration'] ) ) {
		$feed['feed_cache_duration'] = max( 0, absint( $post_data['feed_cache_duration'] ) );
	}

	if ( isset( $post_data['assigned_author'] ) ) {
		$author_id = absint( $post_data['assigned_author'] );
		if ( get_userdata( $author_id ) ) {
			$feed['assigned_author'] = $author_id;
		}
	}

	if ( isset( $post_data['attribution_template'] ) ) {
		$feed['attribution_template'] = sanitize_text_field( $post_data['attribution_template'] );
	}

	// Checkbox: absence in $post_data means unchecked, not "leave as-is" -
	// unlike text fields above, so this isn't wrapped in isset().
	$feed['read_more_enabled'] = isset( $post_data['read_more_enabled'] ) ? 1 : 0;

	if ( isset( $post_data['read_more_text'] ) ) {
		$feed['read_more_text'] = sanitize_text_field( $post_data['read_more_text'] );
	}

	if ( isset( $post_data['include_keywords'] ) ) {
		$feed['include_keywords'] = sanitize_text_field( $post_data['include_keywords'] );
	}

	if ( isset( $post_data['exclude_keywords'] ) ) {
		$feed['exclude_keywords'] = sanitize_text_field( $post_data['exclude_keywords'] );
	}

	return $feed;
}

/**
 * Choices for the update-frequency dropdown, mapped to approximate seconds
 * (used by the cron tick to decide whether a feed is due - see
 * functions-cron.php).
 */
function get_update_frequency_choices() {
	return array(
		'hourly'     => array(
			'label'   => __( 'Every Hour', 'azrcrv-ftp' ),
			'seconds' => HOUR_IN_SECONDS,
		),
		'twicedaily' => array(
			'label'   => __( 'Twice Daily', 'azrcrv-ftp' ),
			'seconds' => 12 * HOUR_IN_SECONDS,
		),
		'daily'      => array(
			'label'   => __( 'Daily', 'azrcrv-ftp' ),
			'seconds' => DAY_IN_SECONDS,
		),
	);
}
