<?php
/*
	instructions tab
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
?>

<h2><?php esc_html_e( 'Instructions', 'azrcrv-ftp' ); ?></h2>

<ol>
	<li><?php esc_html_e( 'Click "Add New Feed" on the Feeds tab and enter an RSS or Atom feed URL - both formats are detected automatically.', 'azrcrv-ftp' ); ?></li>
	<li><?php esc_html_e( 'Choose the post type, taxonomy/term, author, and default status new posts should use.', 'azrcrv-ftp' ); ?></li>
	<li><?php esc_html_e( 'Choose how often the feed should be checked, and whether images should be linked externally or downloaded into the Media Library.', 'azrcrv-ftp' ); ?></li>
	<li><?php esc_html_e( 'Save the feed, then use "Validate & Import Now" to confirm it works without waiting for the next scheduled check.', 'azrcrv-ftp' ); ?></li>
</ol>

<h3><?php esc_html_e( 'Scheduling', 'azrcrv-ftp' ); ?></h3>
<p>
	<?php esc_html_e( 'Feeds are checked via a background task that runs every 15 minutes and imports any feed that is due, based on the check frequency set on that feed. This works whether ClassicPress\'s own WP-Cron is triggered by site visits, or by a real system cron job hitting wp-cron.php directly - both are the same mechanism underneath.', 'azrcrv-ftp' ); ?>
</p>
<p>
	<?php esc_html_e( 'If you run cron via a system-level scheduler instead, either of the following work equally well:', 'azrcrv-ftp' ); ?>
</p>
<pre>wget -q -O - <?php echo esc_html( site_url( 'wp-cron.php' ) ); ?>?doing_wp_cron >/dev/null 2>&1
wp azrcrv-feedtopost run</pre>

<h3><?php esc_html_e( 'Duplicate Detection', 'azrcrv-ftp' ); ?></h3>
<p>
	<?php esc_html_e( 'Each imported item is tracked in a dedicated, indexed database table so re-checking a feed never creates duplicate posts, even across a large number of feeds and imported items.', 'azrcrv-ftp' ); ?>
</p>
