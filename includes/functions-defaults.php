<?php
/*
	default options functions - every feed-level setting that makes sense to
	pre-fill is stored here as a site-wide default, so a new feed starts from
	the admin's preferred post type/author/status/etc rather than a fixed
	hard-coded value. Feed title and URL are the only feed fields with no
	sensible default, so they're excluded here.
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

const DEFAULTS_OPTION_NAME = PLUGIN_UNDERSCORE . '_default_options';

/**
 * The subset of get_feed_defaults() fields that are configurable as
 * site-wide defaults (i.e. everything except id/title/url and the
 * per-feed health fields, which are never meaningful as a "default").
 */
function get_defaultable_fields() {
	return array(
		'post_type',
		'taxonomy',
		'term_id',
		'category_source',
		'post_status',
		'content_mode',
		'image_mode',
		'update_frequency',
		'feed_cache_duration',
		'assigned_author',
		'read_more_enabled',
		'read_more_text',
	);
}

/**
 * Get the site-wide default options, merged over the plugin's own built-in
 * fallback values.
 */
function get_default_options() {
	$built_in = array_intersect_key( get_builtin_feed_defaults(), array_flip( get_defaultable_fields() ) );
	$stored   = get_option( DEFAULTS_OPTION_NAME, array() );

	if ( ! is_array( $stored ) ) {
		$stored = array();
	}

	return wp_parse_args( $stored, $built_in );
}

/**
 * Save the site-wide default options.
 */
function save_default_options( $options ) {
	update_option( DEFAULTS_OPTION_NAME, $options, false );
}

/**
 * Handle the "Save Defaults" form on the Settings tab.
 */
function handle_save_defaults() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permissions to perform this action.', 'azrcrv-ftp' ) );
	}

	if ( ! isset( $_POST[ PLUGIN_HYPHEN . '-nonce' ] ) || ! check_admin_referer( PLUGIN_HYPHEN . '-save-defaults', PLUGIN_HYPHEN . '-nonce' ) ) {
		redirect_with_message( 'invalid-nonce' );
	}

	// Re-use the same field-by-field sanitizing rules as a real feed, since
	// the defaults share the same fields/value ranges. A blank pseudo-feed
	// (no id/title/url) is passed in as the "existing" values so any field
	// not present in $_POST keeps its current default rather than being
	// wiped.
	// sanitize_feed_from_post() expects a full feed-shaped array (it reads
	// 'id' off it, among other things) - get_default_options() only returns
	// the defaultable subset, so it's layered over the full defaults here.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified above.
	$sanitized = sanitize_feed_from_post( wp_unslash( $_POST ), wp_parse_args( get_default_options(), get_builtin_feed_defaults() ) );

	$defaults = array_intersect_key( $sanitized, array_flip( get_defaultable_fields() ) );

	save_default_options( $defaults );

	redirect_with_message( 'defaults-saved' );
}
add_action( 'admin_post_' . PLUGIN_UNDERSCORE . '_save_defaults', __NAMESPACE__ . '\\handle_save_defaults' );
