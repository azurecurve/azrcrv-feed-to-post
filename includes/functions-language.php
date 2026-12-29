<?php
/*
	language functions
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
 * Load plugin translations.
 */
function load_languages() {
	load_plugin_textdomain( 'azrcrv-ftp', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/assets/languages/' );
}
