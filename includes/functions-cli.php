<?php
/*
	WP-CLI command - registered only if WP-CLI is present. Gives site owners
	running real system cron (rather than wp-cron.php over HTTP) a clean way
	to trigger imports directly, and is useful for debugging either way.

	Usage:
		wp azrcrv-feedtopost run
		wp azrcrv-feedtopost run --feed=feed_6ba7b810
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

if ( defined( 'WP_CLI' ) && WP_CLI ) {

	/**
	 * Trigger Feed to Post imports from the command line.
	 */
	class CLI_Command {

		/**
		 * Run import(s).
		 *
		 * ## OPTIONS
		 *
		 * [--feed=<feed_id>]
		 * : Only run the specified feed ID. Runs every configured feed if omitted.
		 *
		 * ## EXAMPLES
		 *
		 *     wp azrcrv-feedtopost run
		 *     wp azrcrv-feedtopost run --feed=feed_6ba7b810
		 */
		public function run( $args, $assoc_args ) {

			$feed_id = isset( $assoc_args['feed'] ) ? $assoc_args['feed'] : '';

			if ( $feed_id ) {
				$feed = get_feed( $feed_id );
				if ( ! $feed ) {
					\WP_CLI::error( sprintf( 'No feed found with ID "%s".', $feed_id ) );
					return;
				}
				$feeds = array( $feed );
			} else {
				$feeds = get_feeds();
			}

			if ( empty( $feeds ) ) {
				\WP_CLI::warning( 'No feeds are configured.' );
				return;
			}

			foreach ( $feeds as $feed ) {
				$result = run_feed_import( $feed );
				$line   = sprintf( '%s: %s', $feed['title'] ? $feed['title'] : $feed['id'], $result['message'] );

				if ( $result['success'] ) {
					\WP_CLI::success( $line );
				} else {
					\WP_CLI::warning( $line );
				}
			}
		}
	}

	\WP_CLI::add_command( 'azrcrv-feedtopost', __NAMESPACE__ . '\\CLI_Command' );
}
