<?php
/*
	settings tab - site-wide defaults applied to every new feed (PRD-driven
	addition: every feed field that can sensibly be defaulted is configurable
	here, so new feeds start pre-filled with the admin's preferred values).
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

$defaults          = get_feed_defaults();
$selected_taxonomy = isset( $_GET['selected_taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['selected_taxonomy'] ) ) : $defaults['taxonomy']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! taxonomy_exists( $selected_taxonomy ) ) {
	$selected_taxonomy = 'category';
}

$post_types         = get_post_types( array( 'public' => true ), 'objects' );
$taxonomies         = get_taxonomies( array( 'public' => true ), 'objects' );
$frequency_choices  = get_update_frequency_choices();
?>

<p><?php esc_html_e( 'These defaults are pre-filled whenever you add a new feed. They do not change any feed you have already configured.', 'azrcrv-ftp' ); ?></p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

	<input type="hidden" name="action" value="<?php echo esc_attr( PLUGIN_UNDERSCORE ); ?>_save_defaults" />
	<?php wp_nonce_field( PLUGIN_HYPHEN . '-save-defaults', PLUGIN_HYPHEN . '-nonce' ); ?>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="defaults_post_type"><?php esc_html_e( 'Default Post Type', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="defaults_post_type" name="post_type">
						<?php foreach ( $post_types as $post_type ) : ?>
							<option value="<?php echo esc_attr( $post_type->name ); ?>" <?php selected( $defaults['post_type'], $post_type->name ); ?>><?php echo esc_html( $post_type->labels->singular_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="defaults_taxonomy"><?php esc_html_e( 'Default Taxonomy', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="defaults_taxonomy" name="taxonomy" class="azrcrv-ftp-taxonomy-select">
						<?php foreach ( $taxonomies as $taxonomy ) : ?>
							<option value="<?php echo esc_attr( $taxonomy->name ); ?>" <?php selected( $selected_taxonomy, $taxonomy->name ); ?>><?php echo esc_html( $taxonomy->labels->singular_name ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Changing this reloads the page (unsaved) to refresh the term list below.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="defaults_term_id"><?php esc_html_e( 'Default Fixed Term', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_categories(
						array(
							'taxonomy'         => $selected_taxonomy,
							'name'             => 'term_id',
							'id'               => 'defaults_term_id',
							'selected'         => $defaults['term_id'],
							'show_option_none' => __( '(none)', 'azrcrv-ftp' ),
							'hide_empty'       => false,
							'hierarchical'     => true,
						)
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Default Category Source', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="radio" name="category_source" value="fixed" <?php checked( $defaults['category_source'], 'fixed' ); ?> />
						<?php esc_html_e( 'Fixed term only', 'azrcrv-ftp' ); ?>
					</label>
					<br />
					<label>
						<input type="radio" name="category_source" value="auto" <?php checked( $defaults['category_source'], 'auto' ); ?> />
						<?php esc_html_e( 'Also auto-map/create terms from the feed\'s own categories', 'azrcrv-ftp' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="defaults_post_status"><?php esc_html_e( 'Default Post Status', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="defaults_post_status" name="post_status">
						<option value="draft" <?php selected( $defaults['post_status'], 'draft' ); ?>><?php esc_html_e( 'Draft', 'azrcrv-ftp' ); ?></option>
						<option value="pending" <?php selected( $defaults['post_status'], 'pending' ); ?>><?php esc_html_e( 'Pending Review', 'azrcrv-ftp' ); ?></option>
						<option value="publish" <?php selected( $defaults['post_status'], 'publish' ); ?>><?php esc_html_e( 'Published', 'azrcrv-ftp' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="defaults_assigned_author"><?php esc_html_e( 'Default Author', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_users(
						array(
							'name'       => 'assigned_author',
							'id'         => 'defaults_assigned_author',
							'selected'   => $defaults['assigned_author'],
							'capability' => array( 'edit_posts' ),
						)
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Default Content', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="radio" name="content_mode" value="full" <?php checked( $defaults['content_mode'], 'full' ); ?> />
						<?php esc_html_e( 'Full text (falls back to the summary if a feed does not provide full content)', 'azrcrv-ftp' ); ?>
					</label>
					<br />
					<label>
						<input type="radio" name="content_mode" value="excerpt" <?php checked( $defaults['content_mode'], 'excerpt' ); ?> />
						<?php esc_html_e( 'Excerpt/summary only', 'azrcrv-ftp' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Default Images', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="radio" name="image_mode" value="link" <?php checked( $defaults['image_mode'], 'link' ); ?> />
						<?php esc_html_e( 'Link externally (keep pointing at the original source)', 'azrcrv-ftp' ); ?>
					</label>
					<br />
					<label>
						<input type="radio" name="image_mode" value="download" <?php checked( $defaults['image_mode'], 'download' ); ?> />
						<?php esc_html_e( 'Download to Media Library and set as Featured Image', 'azrcrv-ftp' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="defaults_update_frequency"><?php esc_html_e( 'Default Check Frequency', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="defaults_update_frequency" name="update_frequency">
						<?php foreach ( $frequency_choices as $value => $choice ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $defaults['update_frequency'], $value ); ?>><?php echo esc_html( $choice['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="defaults_feed_cache_duration"><?php esc_html_e( 'Default Feed Cache Duration (seconds)', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<input type="number" min="0" id="defaults_feed_cache_duration" name="feed_cache_duration" value="<?php echo esc_attr( $defaults['feed_cache_duration'] ); ?>" class="small-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Default Read More Link', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="checkbox" id="defaults_read_more_enabled" name="read_more_enabled" value="1" <?php checked( $defaults['read_more_enabled'], 1 ); ?> />
						<?php esc_html_e( 'Append a link back to the original item at the end of the post content', 'azrcrv-ftp' ); ?>
					</label>
					<p>
						<label for="defaults_read_more_text"><?php esc_html_e( 'Link text:', 'azrcrv-ftp' ); ?></label>
						<input type="text" id="defaults_read_more_text" name="read_more_text" class="regular-text" value="<?php echo esc_attr( $defaults['read_more_text'] ); ?>" placeholder="<?php esc_attr_e( 'Read more', 'azrcrv-ftp' ); ?>" />
					</p>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( __( 'Save Defaults', 'azrcrv-ftp' ) ); ?>
</form>
