<?php
/**
 * ------------------------------------------------------------------------------
 * Plugin Name:		Feed to Post
 * Description:		Aggregate external RSS/Atom feeds and convert feed items into native ClassicPress posts.
 * Version:			1.0.0
 * Requires CP:		1.0
 * Requires PHP:	8.2
 * Author:			azurecurve
 * Author URI:		https://development.azurecurve.co.uk/classicpress-plugins/
 * Plugin URI:		https://development.azurecurve.co.uk/classicpress-plugins/feed-to-post/
 * Donate link:		https://development.azurecurve.co.uk/support-development/
 * Text Domain:		azrcrv-ftp
 * Domain Path:		/assets/languages
 * License:			GPLv2 or later
 * License URI:		http://www.gnu.org/licenses/gpl-2.0.html
 * ------------------------------------------------------------------------------
 * This is free software released under the terms of the General Public License,
 * version 2, or later. It is distributed WITHOUT ANY WARRANTY; without even the
 * implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. Full
 * text of the license is available at https://www.gnu.org/licenses/gpl-2.0.html.
 * ------------------------------------------------------------------------------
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
 * Define constants.
 */
const DEVELOPER_SHORTNAME = 'azurecurve';
const DEVELOPER_NAME      = DEVELOPER_SHORTNAME . ' | Development';
const DEVELOPER_RAW_LINK  = 'https://development.azurecurve.co.uk/classicpress-plugins/';
const DEVELOPER_LINK      = '<a href="' . DEVELOPER_RAW_LINK . '">' . DEVELOPER_NAME . '</a>';

const PLUGIN_NAME       = 'Feed to Post';
const PLUGIN_SHORT_SLUG = 'feed-to-post';
const PLUGIN_SLUG       = 'azrcrv-' . PLUGIN_SHORT_SLUG;
const PLUGIN_HYPHEN     = 'azrcrv-ftp';
const PLUGIN_UNDERSCORE = 'azrcrv_ftp';
const PLUGIN_FILE       = __FILE__;

// Name of the custom, indexed tracking table used for duplicate-detection
// (see includes/functions-db.php). Deliberately namespaced with the
// 'azrcrv_' prefix so it is unambiguous alongside core/other-plugin tables.
const LOG_TABLE_NAME = 'azrcrv_feedtopost_log';

// Option name under which the array of configured feeds is stored.
const FEEDS_OPTION_NAME = PLUGIN_UNDERSCORE . '_feeds';

/**
 * Load the remote update client, which integrates with azurecurve's own
 * Update Manager server so this plugin updates the same way as the rest of
 * the azurecurve plugin family.
 */
require_once dirname( PLUGIN_FILE ) . '/libraries/updateclient/UpdateClient.class.php';

/**
 * Load database helper functions (table create/drop, log lookups).
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-db.php';

/**
 * Load activation/deactivation functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-activation.php';

/**
 * Load feed configuration (settings) functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-settings.php';

/**
 * Load site-wide default-options functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-defaults.php';

/**
 * Load the import engine.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-import.php';

/**
 * Load cron scheduling functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-cron.php';

/**
 * Load WP-CLI command, if WP-CLI is present.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-cli.php';

/**
 * Load admin menu functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-menu.php';

/**
 * Load custom plugin icon/banner path functions, used by Update Manager.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-plugin-images.php';

/**
 * Load the shared azurecurve cross-plugin menu: populates this plugin's
 * entry into the shared directory of azurecurve plugins, and (if not
 * already added by another azurecurve plugin on this site) registers the
 * shared top-level "azurecurve" admin menu page that lists them all.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/azurecurve-menu-populate.php';
require_once dirname( PLUGIN_FILE ) . '/includes/azurecurve-menu-display.php';

/**
 * Load admin script/style enqueue functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-scripts.php';

/**
 * Load language functions.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/functions-language.php';

/**
 * Load setup of activation/deactivation hooks, actions and filters. This is
 * required last, since it references functions declared in the files above.
 */
require_once dirname( PLUGIN_FILE ) . '/includes/setup.php';
