<?php
/*
	add/edit feed form - uses the native ClassicPress .form-table styling
	(PRD s6).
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

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view selector.
$feed_id = isset( $_GET['feed_id'] ) ? sanitize_key( wp_unslash( $_GET['feed_id'] ) ) : '';
$feed    = $feed_id ? get_feed( $feed_id ) : null;
$feed    = $feed ? $feed : get_feed_defaults();

// The taxonomy dropdown can be changed and the page reloaded (via JS) before
// saving, so the term list below reflects whichever taxonomy is currently
// selected rather than only the one already saved on the feed.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view selector.
$selected_taxonomy = isset( $_GET['selected_taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['selected_taxonomy'] ) ) : $feed['taxonomy'];
if ( ! taxonomy_exists( $selected_taxonomy ) ) {
	$selected_taxonomy = 'category';
}

$post_types = get_post_types( array( 'public' => true ), 'objects' );
$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
$frequency_choices = get_update_frequency_choices();

$back_url = add_query_arg(
	array(
		'page' => PLUGIN_HYPHEN,
		'tab'  => 'feeds',
	),
	admin_url( 'admin.php' )
);
?>

<h2><?php echo $feed_id ? esc_html__( 'Edit Feed', 'azrcrv-ftp' ) : esc_html__( 'Add New Feed', 'azrcrv-ftp' ); ?></h2>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

	<input type="hidden" name="action" value="<?php echo esc_attr( PLUGIN_UNDERSCORE ); ?>_save_feed" />
	<input type="hidden" name="feed_id" value="<?php echo esc_attr( $feed['id'] ); ?>" />
	<?php wp_nonce_field( PLUGIN_HYPHEN . '-save-feed', PLUGIN_HYPHEN . '-nonce' ); ?>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><label for="feed_title"><?php esc_html_e( 'Feed Title', 'azrcrv-ftp' ); ?></label></th>
				<td><input type="text" id="feed_title" name="title" class="regular-text" value="<?php echo esc_attr( $feed['title'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Tech News Sync', 'azrcrv-ftp' ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_url"><?php esc_html_e( 'Feed URL', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<input type="url" id="feed_url" name="url" class="regular-text" value="<?php echo esc_attr( $feed['url'] ); ?>" placeholder="https://example.com/feed/" required />
					<p class="description"><?php esc_html_e( 'RSS or Atom - both are supported automatically.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_post_type"><?php esc_html_e( 'Target Post Type', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="feed_post_type" name="post_type">
						<?php foreach ( $post_types as $post_type ) : ?>
							<option value="<?php echo esc_attr( $post_type->name ); ?>" <?php selected( $feed['post_type'], $post_type->name ); ?>><?php echo esc_html( $post_type->labels->singular_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_taxonomy"><?php esc_html_e( 'Target Taxonomy', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="feed_taxonomy" name="taxonomy" class="azrcrv-ftp-taxonomy-select">
						<?php foreach ( $taxonomies as $taxonomy ) : ?>
							<option value="<?php echo esc_attr( $taxonomy->name ); ?>" <?php selected( $selected_taxonomy, $taxonomy->name ); ?>><?php echo esc_html( $taxonomy->labels->singular_name ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Changing this reloads the page (unsaved) to refresh the term list below.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_term_id"><?php esc_html_e( 'Fixed Term', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_categories(
						array(
							'taxonomy'         => $selected_taxonomy,
							'name'             => 'term_id',
							'id'               => 'feed_term_id',
							'selected'         => $feed['term_id'],
							'show_option_none' => __( '(none)', 'azrcrv-ftp' ),
							'hide_empty'       => false,
							'hierarchical'     => true,
						)
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Category Source', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="radio" name="category_source" value="fixed" <?php checked( $feed['category_source'], 'fixed' ); ?> />
						<?php esc_html_e( 'Fixed term only', 'azrcrv-ftp' ); ?>
					</label>
					<br />
					<label>
						<input type="radio" name="category_source" value="auto" <?php checked( $feed['category_source'], 'auto' ); ?> />
						<?php esc_html_e( 'Also auto-map/create terms from the feed\'s own categories', 'azrcrv-ftp' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_post_status"><?php esc_html_e( 'Default Post Status', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="feed_post_status" name="post_status">
						<option value="draft" <?php selected( $feed['post_status'], 'draft' ); ?>><?php esc_html_e( 'Draft', 'azrcrv-ftp' ); ?></option>
						<option value="pending" <?php selected( $feed['post_status'], 'pending' ); ?>><?php esc_html_e( 'Pending Review', 'azrcrv-ftp' ); ?></option>
						<option value="publish" <?php selected( $feed['post_status'], 'publish' ); ?>><?php esc_html_e( 'Published', 'azrcrv-ftp' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_assigned_author"><?php esc_html_e( 'Assigned Author', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_users(
						array(
							'name'       => 'assigned_author',
							'id'         => 'feed_assigned_author',
							'selected'   => $feed['assigned_author'],
							// 'who' => 'authors' is deprecated since 5.9.0; 'capability' is
							// the replacement and produces the equivalent "can author posts"
							// list.
							'capability' => array( 'edit_posts' ),
						)
					);
					?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Content', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="radio" name="content_mode" value="full" <?php checked( $feed['content_mode'], 'full' ); ?> />
						<?php esc_html_e( 'Full text (falls back to the summary if a feed does not provide full content)', 'azrcrv-ftp' ); ?>
					</label>
					<br />
					<label>
						<input type="radio" name="content_mode" value="excerpt" <?php checked( $feed['content_mode'], 'excerpt' ); ?> />
						<?php esc_html_e( 'Excerpt/summary only', 'azrcrv-ftp' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Images', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="radio" name="image_mode" value="link" <?php checked( $feed['image_mode'], 'link' ); ?> />
						<?php esc_html_e( 'Link externally (keep pointing at the original source)', 'azrcrv-ftp' ); ?>
					</label>
					<br />
					<label>
						<input type="radio" name="image_mode" value="download" <?php checked( $feed['image_mode'], 'download' ); ?> />
						<?php esc_html_e( 'Download to Media Library and set as Featured Image', 'azrcrv-ftp' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_update_frequency"><?php esc_html_e( 'Check Frequency', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<select id="feed_update_frequency" name="update_frequency">
						<?php foreach ( $frequency_choices as $value => $choice ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $feed['update_frequency'], $value ); ?>><?php echo esc_html( $choice['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_feed_cache_duration"><?php esc_html_e( 'Feed Cache Duration (seconds)', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<input type="number" min="0" id="feed_feed_cache_duration" name="feed_cache_duration" value="<?php echo esc_attr( $feed['feed_cache_duration'] ); ?>" class="small-text" />
					<p class="description"><?php esc_html_e( 'How long fetched feed XML is cached before being re-fetched, independent of the check frequency above. If this is longer than the check frequency, new items may not appear on every check.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_include_keywords"><?php esc_html_e( 'Include Keywords', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<input type="text" id="feed_include_keywords" name="include_keywords" class="regular-text" value="<?php echo esc_attr( $feed['include_keywords'] ); ?>" placeholder="<?php esc_attr_e( 'comma, separated, keywords', 'azrcrv-ftp' ); ?>" />
					<p class="description"><?php esc_html_e( 'Optional. If set, only items whose title or summary contain at least one of these are imported.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_exclude_keywords"><?php esc_html_e( 'Exclude Keywords', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<input type="text" id="feed_exclude_keywords" name="exclude_keywords" class="regular-text" value="<?php echo esc_attr( $feed['exclude_keywords'] ); ?>" placeholder="<?php esc_attr_e( 'comma, separated, keywords', 'azrcrv-ftp' ); ?>" />
					<p class="description"><?php esc_html_e( 'Optional. Items whose title or summary contain any of these are skipped.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Read More Link', 'azrcrv-ftp' ); ?></th>
				<td>
					<label>
						<input type="checkbox" id="feed_read_more_enabled" name="read_more_enabled" value="1" <?php checked( $feed['read_more_enabled'], 1 ); ?> />
						<?php esc_html_e( 'Append a link back to the original item at the end of the post content', 'azrcrv-ftp' ); ?>
					</label>
					<p>
						<label for="feed_read_more_text"><?php esc_html_e( 'Link text:', 'azrcrv-ftp' ); ?></label>
						<input type="text" id="feed_read_more_text" name="read_more_text" class="regular-text" value="<?php echo esc_attr( $feed['read_more_text'] ); ?>" placeholder="<?php esc_attr_e( 'Read more', 'azrcrv-ftp' ); ?>" />
					</p>
					<p class="description"><?php esc_html_e( 'Uses the feed item\'s own <link> element as the URL. Only added when the feed provides one.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="feed_attribution_template"><?php esc_html_e( 'Attribution Text', 'azrcrv-ftp' ); ?></label></th>
				<td>
					<input type="text" id="feed_attribution_template" name="attribution_template" class="regular-text" value="<?php echo esc_attr( $feed['attribution_template'] ); ?>" placeholder="<?php esc_attr_e( 'Originally published on {source_title}', 'azrcrv-ftp' ); ?>" />
					<p class="description"><?php esc_html_e( 'Optional. Appended to imported post content. Use {source_title} and {source_url} as placeholders.', 'azrcrv-ftp' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>

	<?php submit_button( $feed_id ? __( 'Save Feed', 'azrcrv-ftp' ) : __( 'Add Feed', 'azrcrv-ftp' ) ); ?>
	<a href="<?php echo esc_url( $back_url ); ?>" class="button"><?php esc_html_e( 'Cancel', 'azrcrv-ftp' ); ?></a>

</form>
