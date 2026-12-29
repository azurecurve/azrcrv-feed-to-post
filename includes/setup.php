<?php
/*
	setup - registration of activation/deactivation hooks, actions and
	filters. The admin_post_* handlers for saving/deleting/validating a feed
	are registered directly in functions-menu.php alongside the functions
	they call, rather than repeated here.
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

// Activation / deactivation.
register_activation_hook( PLUGIN_FILE, __NAMESPACE__ . '\\activate_plugin' );
register_deactivation_hook( PLUGIN_FILE, __NAMESPACE__ . '\\deactivate_plugin' );

// Cron.
add_filter( 'cron_schedules', __NAMESPACE__ . '\\register_cron_schedule' ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
add_action( CRON_HOOK, __NAMESPACE__ . '\\run_due_feeds' );

// Admin menu.
add_action( 'admin_menu', __NAMESPACE__ . '\\create_admin_menu' );
add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), __NAMESPACE__ . '\\add_plugin_action_link', 10, 2 );

// Update Manager: tell it where to find this plugin's own icon/banner
// images (assets/images) rather than falling back to a generic default.
$plugin_slug_for_um = plugin_basename( trim( PLUGIN_FILE ) );
add_filter( 'codepotent_update_manager_' . $plugin_slug_for_um . '_image_path', __NAMESPACE__ . '\\custom_image_path' );
add_filter( 'codepotent_update_manager_' . $plugin_slug_for_um . '_image_url', __NAMESPACE__ . '\\custom_image_url' );

// Keep the tracking table in sync with actual post deletions, so deleting an
// imported post lets its source item be re-imported later rather than being
// permanently (and now inaccurately) treated as already-imported.
add_action( 'deleted_post', __NAMESPACE__ . '\\log_delete_for_post' );

// Admin assets.
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_admin_assets' );

// Language.
add_action( 'plugins_loaded', __NAMESPACE__ . '\\load_languages' );

add_action( 'wp_initialize_site', __NAMESPACE__ . '\\initialize_network_site', 20 );
