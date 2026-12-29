<?php
/*
	feeds list - uses the native ClassicPress .wp-list-table styling (PRD s6).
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

$feeds    = get_feeds();
$add_url  = add_query_arg(
	array(
		'page'   => PLUGIN_HYPHEN,
		'tab'    => 'feeds',
		'action' => 'add',
	),
	admin_url( 'admin.php' )
);
?>

<p>
	<a href="<?php echo esc_url( $add_url ); ?>" class="button button-primary"><?php esc_html_e( 'Add New Feed', 'azrcrv-ftp' ); ?></a>
</p>

<table class="wp-list-table widefat fixed striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Title', 'azrcrv-ftp' ); ?></th>
			<th><?php esc_html_e( 'Feed URL', 'azrcrv-ftp' ); ?></th>
			<th><?php esc_html_e( 'Post Type', 'azrcrv-ftp' ); ?></th>
			<th><?php esc_html_e( 'Frequency', 'azrcrv-ftp' ); ?></th>
			<th><?php esc_html_e( 'Last Synced', 'azrcrv-ftp' ); ?></th>
			<th><?php esc_html_e( 'Status', 'azrcrv-ftp' ); ?></th>
			<th><?php esc_html_e( 'Actions', 'azrcrv-ftp' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php if ( empty( $feeds ) ) : ?>
			<tr>
				<td colspan="7"><?php esc_html_e( 'No feeds configured yet. Click "Add New Feed" to get started.', 'azrcrv-ftp' ); ?></td>
			</tr>
			<?php
		else :
			$frequency_choices = get_update_frequency_choices();
			foreach ( $feeds as $feed ) :

				$edit_url = add_query_arg(
					array(
						'page'    => PLUGIN_HYPHEN,
						'tab'     => 'feeds',
						'action'  => 'edit',
						'feed_id' => $feed['id'],
					),
					admin_url( 'admin.php' )
				);

				$delete_url = wp_nonce_url(
					add_query_arg(
						array(
							'action'  => PLUGIN_UNDERSCORE . '_delete_feed',
							'feed_id' => $feed['id'],
						),
						admin_url( 'admin-post.php' )
					),
					PLUGIN_HYPHEN . '-delete-feed-' . $feed['id']
				);

				$validate_url = wp_nonce_url(
					add_query_arg(
						array(
							'action'  => PLUGIN_UNDERSCORE . '_validate_feed',
							'feed_id' => $feed['id'],
						),
						admin_url( 'admin-post.php' )
					),
					PLUGIN_HYPHEN . '-validate-feed-' . $feed['id']
				);
				?>
				<tr>
					<td><strong><?php echo esc_html( $feed['title'] ? $feed['title'] : __( '(untitled feed)', 'azrcrv-ftp' ) ); ?></strong></td>
					<td><?php echo esc_html( $feed['url'] ); ?></td>
					<td><?php echo esc_html( $feed['post_type'] ); ?></td>
					<td><?php echo esc_html( isset( $frequency_choices[ $feed['update_frequency'] ]['label'] ) ? $frequency_choices[ $feed['update_frequency'] ]['label'] : $feed['update_frequency'] ); ?></td>
					<td>
						<?php
						echo $feed['last_synced']
							? esc_html( human_time_diff( $feed['last_synced'], time() ) . ' ' . __( 'ago', 'azrcrv-ftp' ) )
							: esc_html__( 'Never', 'azrcrv-ftp' );
						?>
					</td>
					<td>
						<?php if ( 'error' === $feed['last_status'] ) : ?>
							<span class="dashicons dashicons-warning" style="color:#b32d2e;"></span>
							<?php esc_html_e( 'Error', 'azrcrv-ftp' ); ?>
							<?php if ( $feed['last_error_message'] ) : ?>
								<br /><small><?php echo esc_html( $feed['last_error_message'] ); ?></small>
							<?php endif; ?>
						<?php elseif ( 'success' === $feed['last_status'] ) : ?>
							<span class="dashicons dashicons-yes" style="color:#008a20;"></span>
							<?php esc_html_e( 'OK', 'azrcrv-ftp' ); ?>
						<?php else : ?>
							&mdash;
						<?php endif; ?>
					</td>
					<td>
						<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'azrcrv-ftp' ); ?></a>
						|
						<a href="<?php echo esc_url( $validate_url ); ?>"><?php esc_html_e( 'Validate & Import Now', 'azrcrv-ftp' ); ?></a>
						|
						<a href="<?php echo esc_url( $delete_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this feed? This cannot be undone.', 'azrcrv-ftp' ) ); ?>');"><?php esc_html_e( 'Delete', 'azrcrv-ftp' ); ?></a>
					</td>
				</tr>
				<?php
			endforeach;
		endif;
		?>
	</tbody>
</table>
