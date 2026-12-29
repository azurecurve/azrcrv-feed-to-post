<?php
/*
	import engine - implements the execution flow from PRD s4.2:
	1. acquire lock
	2. fetch feed content (RSS or Atom, via core fetch_feed())
	3. on fetch error, record and stop
	4. resolve + hash identifiers
	5. duplicate check against the tracking table
	6. keyword filter
	7. sanitize content, select full text vs excerpt
	8. process media (if download mode)
	9. create local post
	10. write tracking records
	11. update feed health
	12. release lock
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
 * Maximum items imported per feed per run (PRD s3.7/s5).
 */
const MAX_ITEMS_PER_RUN = 10;

/**
 * Run an import for a single feed. Returns a result array for callers
 * (Validate & Import Now, WP-CLI, cron) to report back to the user.
 *
 * @param array $feed Feed configuration array (see functions-settings.php).
 * @return array {
 *     @type bool   $success
 *     @type int    $imported  Number of posts created.
 *     @type int    $skipped   Number of items skipped (duplicate/filtered).
 *     @type string $message   Human-readable summary or error.
 * }
 */
function run_feed_import( $feed ) {

	global $wpdb;
	// Serialize imports across all feeds on this site, including cross-feed deduplication.
	$lock_key = 'ftp_' . md5( DB_NAME . ':' . $wpdb->prefix );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock_key ) ) ) {
		return array( 'success' => false, 'imported' => 0, 'skipped' => 0, 'failed' => 0, 'message' => __( 'Import lock unavailable; try again later.', 'azrcrv-ftp' ) );
	}
	$imported = $duplicates = $filtered = $failed = 0;
	try {
		if ( ! function_exists( 'fetch_feed' ) ) {
			require_once ABSPATH . WPINC . '/feed.php';
		}
		$cache = static function () use ( $feed ) { return (int) $feed['feed_cache_duration']; };
		add_filter( 'wp_feed_cache_transient_lifetime', $cache );
		try {
			$rss = fetch_feed( $feed['url'] );
		} finally {
			remove_filter( 'wp_feed_cache_transient_lifetime', $cache );
		}
		if ( is_wp_error( $rss ) ) {
			throw new \RuntimeException( $rss->get_error_message() );
		}
		foreach ( $rss->get_items() as $item ) {
			if ( $imported + $failed >= MAX_ITEMS_PER_RUN ) { break; }
			$identifier = $item->get_id( false );
			$url = $item->get_permalink();
			// Global identity for HTTP permalinks; scope opaque IDs to their feed.
			$identity = $url && preg_match( '#^https?://#i', $url ) ? $url : $feed['id'] . '|' . ( $identifier ?: $item->get_title() . '|' . $item->get_date( 'U' ) );
			$item_hash = md5( $identity );
			if ( log_find_post_id( $item_hash ) || log_find_legacy_post_id( $feed['id'], md5( $identifier ?: ( $url ?: $item->get_title() . '|' . $item->get_date( 'U' ) ) ) ) ) {
				++$duplicates; continue;
			}
			if ( ! item_passes_keyword_filters( $item, $feed ) ) { ++$filtered; continue; }
			$post_id = import_single_item( $item, $feed );
			if ( ! $post_id ) { ++$failed; continue; }
			if ( ! log_insert( $feed['id'], $item_hash, $post_id ) ) {
				$attachment = get_post_meta( $post_id, '_ftp_downloaded_attachment', true );
				if ( wp_delete_post( $post_id, true ) && $attachment ) { wp_delete_attachment( (int) $attachment, true ); }
				++$failed;
				throw new \RuntimeException( __( 'Tracking record could not be saved; import stopped.', 'azrcrv-ftp' ) );
			}
			update_post_meta( $post_id, '_rss_import_guid', $identifier ?: $identity );
			update_post_meta( $post_id, '_rss_source_feed_id', $feed['id'] );
			++$imported;
		}
		$message = sprintf( __( 'Imported %1$d, duplicates %2$d, filtered %3$d, failed %4$d.', 'azrcrv-ftp' ), $imported, $duplicates, $filtered, $failed );
	} catch ( \Throwable $error ) {
		$failed = max( 1, $failed );
		$message = $error->getMessage();
	} finally {
		try {
			record_feed_health( $feed, $failed ? 'error' : 'success', $failed ? $message : '' );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_key ) );
		}
	}
	return array( 'success' => ! $failed, 'imported' => $imported, 'skipped' => $duplicates + $filtered, 'duplicates' => $duplicates, 'filtered' => $filtered, 'failed' => $failed, 'message' => $message );
}

/** Temporarily preserve script/style blocks during individual lazy content reads. */
function allow_style_and_script_during_fetch( $allowed_tags, $context ) {
	if ( 'post' === $context ) {
		$allowed_tags['style']  = array();
		$allowed_tags['script'] = array();
	}
	return $allowed_tags;
}

/** Read lazy SimplePie content without leaving relaxed KSES active. */
function read_item_html( $item, $method ) {
	add_filter( 'wp_kses_allowed_html', __NAMESPACE__ . '\\allow_style_and_script_during_fetch', 10, 2 );
	try {
		return strip_style_and_script_blocks( (string) $item->$method() );
	} finally {
		remove_filter( 'wp_kses_allowed_html', __NAMESPACE__ . '\\allow_style_and_script_during_fetch', 10 );
	}
}

/**
 * Record the outcome of a run on the feed's health fields and persist it.
 */
function record_feed_health( $feed, $status, $error_message ) {
	$feed = get_feed( $feed['id'] );
	if ( ! $feed ) { return null; }
	$feed['last_synced']        = time();
	$feed['last_status']        = $status;
	$feed['last_error_message'] = $error_message;

	if ( 'success' === $status ) {
		$feed['consecutive_failure_count'] = 0;
	} else {
		$feed['consecutive_failure_count'] = ( isset( $feed['consecutive_failure_count'] ) ? (int) $feed['consecutive_failure_count'] : 0 ) + 1;
	}

	save_feed( $feed );

	return $feed;
}

/**
 * Step 6: check an item's title/content against the feed's configured
 * include/exclude keyword lists (comma separated, case-insensitive).
 */
function item_passes_keyword_filters( $item, $feed ) {

	$haystack = $item->get_title() . ' ' . read_item_html( $item, 'get_description' );

	$include = array_filter( array_map( 'trim', explode( ',', $feed['include_keywords'] ) ) );
	$exclude = array_filter( array_map( 'trim', explode( ',', $feed['exclude_keywords'] ) ) );

	foreach ( $exclude as $keyword ) {
		if ( '' !== $keyword && false !== stripos( $haystack, $keyword ) ) {
			return false;
		}
	}

	if ( ! empty( $include ) ) {
		$found = false;
		foreach ( $include as $keyword ) {
			if ( '' !== $keyword && false !== stripos( $haystack, $keyword ) ) {
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			return false;
		}
	}

	return true;
}

/**
 * Steps 7-9: sanitize content, handle media, and create the post for a
 * single feed item. Returns the new post ID, or 0 on failure.
 */
function import_single_item( $item, $feed ) {

	// Step 7: select full text vs excerpt, then sanitize.
	$raw_content = 'full' === $feed['content_mode'] ? read_item_html( $item, 'get_content' ) : read_item_html( $item, 'get_description' );
	if ( empty( $raw_content ) ) {
		$raw_content = read_item_html( $item, 'get_description' );
	}

	// wp_kses() strips disallowed tags but leaves their *inner text* behind -
	// fine for most tags, but wrong for <style>/<script>, whose content is
	// never meant to be read as text. Feeds that embed CSS this way (e.g.
	// Wiktionary's word-of-the-day feed) would otherwise dump raw CSS/JS
	// text into the visible post content. Removed here, before wp_kses,
	// tag and all.
	$raw_content = strip_style_and_script_blocks( $raw_content );

	$content = wp_kses( $raw_content, get_content_allowed_tags() );

	// Some feeds use relative URLs in their content - either root-relative
	// (href="/wiki/some_page") or, as also observed from Wiktionary,
	// document-relative with no leading slash at all (href="Some_Page",
	// resolved against the current page's own path rather than the domain
	// root). Both resolve correctly on the feed's own site, but once
	// imported here would resolve against this site's domain/path instead -
	// resolved here against the item's own permalink before anything else
	// touches $content.
	$content = make_relative_urls_absolute( $content, $item->get_permalink() );

	// Step 8: process media, if configured to download rather than link
	// externally. Requires the admin media-handling includes, which are not
	// autoloaded during a Cron or WP-CLI request context.
	$featured_image_id = 0;
	if ( 'download' === $feed['image_mode'] ) {
		list( $content, $featured_image_id ) = process_item_media( $content, $item );
	}

	// Optional "Read more" link back to the item's original URL (the feed's
	// <link> element), separate from - and appended before - the
	// attribution text below, since the two serve different purposes (a
	// click-through vs a text credit) and either can be used without the
	// other.
	if ( ! empty( $feed['read_more_enabled'] ) ) {
		$permalink = $item->get_permalink();
		if ( ! empty( $permalink ) ) {
			$link_text = ! empty( $feed['read_more_text'] ) ? $feed['read_more_text'] : __( 'Read more', 'azrcrv-ftp' );
			$content  .= "\n\n" . '<p><a href="' . esc_url( $permalink ) . '">' . esc_html( $link_text ) . '</a></p>';
		}
	}

	// Attribution link appended to the post content, if configured.
	if ( ! empty( $feed['attribution_template'] ) ) {
		$attribution = str_replace(
			array( '{source_title}', '{source_url}' ),
			array( $item->get_title(), $item->get_permalink() ),
			$feed['attribution_template']
		);
		$content    .= "\n\n" . wp_kses_post( $attribution );
	}

	// Step 9: create the post.
	$post_data = array(
		'post_title'   => sanitize_text_field( $item->get_title() ),
		'post_content' => $content,
		'post_status'  => $feed['post_status'],
		'post_type'    => $feed['post_type'],
		'post_author'  => (int) $feed['assigned_author'],
		'post_date' => $item->get_date( 'U' ) ? get_date_from_gmt( gmdate( 'Y-m-d H:i:s', (int) $item->get_date( 'U' ) ) ) : current_time( 'mysql' ),
		'post_date_gmt' => $item->get_date( 'U' ) ? gmdate( 'Y-m-d H:i:s', (int) $item->get_date( 'U' ) ) : current_time( 'mysql', true ),
	);

	$post_id = wp_insert_post( wp_slash( $post_data ), true );

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		if ( $featured_image_id ) { wp_delete_attachment( $featured_image_id, true ); }
		return 0;
	}

	assign_item_terms( $post_id, $item, $feed );

	if ( $featured_image_id ) {
		wp_update_post( array( 'ID' => $featured_image_id, 'post_parent' => $post_id ) );
		update_post_meta( $post_id, '_ftp_downloaded_attachment', $featured_image_id );
		set_post_thumbnail( $post_id, $featured_image_id );
	}

	return $post_id;
}

/**
 * Remove <style> and <script> blocks entirely, tag and inner content both -
 * unlike wp_kses(), which only strips the tags themselves and would
 * otherwise leave their contents behind as visible plain text.
 */
function strip_style_and_script_blocks( $html ) {
	return preg_replace( '#<(style|script)\b[^>]*>.*?(?:</\1\s*>|$)#is', '', $html );
}

/**
 * Resolve every href/src attribute value in a block of HTML against a base
 * URL, leaving already-absolute URLs (and other schemes like mailto:/tel:)
 * untouched. Handles all three relative forms that show up in real feed
 * content: protocol-relative ("//host/x"), root-relative ("/x"), and
 * document-relative ("x", resolved against the base URL's own path rather
 * than its domain root).
 */
function make_relative_urls_absolute( $content, $base_url ) {

	if ( empty( $base_url ) ) {
		return $content;
	}

	return preg_replace_callback(
		'/(href|src)=(["\'])(.*?)\2/i',
		function ( $matches ) use ( $base_url ) {
			return $matches[1] . '=' . $matches[2] . esc_url( resolve_relative_url( html_entity_decode( $matches[3], ENT_QUOTES ), $base_url ) ) . $matches[2];
		},
		$content
	);
}

/**
 * Resolve a single URL against a base URL. A small, deliberately
 * conservative implementation of RFC 3986 §5 relative-reference resolution
 * - enough for the URL shapes that show up in real-world feed HTML, not a
 * general-purpose replacement for a full URL library.
 */
function resolve_relative_url( $url, $base_url ) {

	$url = trim( $url );

	if ( '' === $url ) {
		return $url;
	}

	// Already has a scheme (http:, https:, mailto:, tel:, data:, etc.) - use
	// as-is.
	if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) ) {
		return $url;
	}

	$base = wp_parse_url( $base_url );

	if ( empty( $base['scheme'] ) || empty( $base['host'] ) ) {
		return $url;
	}

	$origin = $base['scheme'] . '://' . $base['host'] . ( ! empty( $base['port'] ) ? ':' . $base['port'] : '' );

	// Protocol-relative ("//host/x").
	if ( 0 === strpos( $url, '//' ) ) {
		return $base['scheme'] . ':' . $url;
	}

	// Root-relative ("/x").
	if ( 0 === strpos( $url, '/' ) ) {
		return $origin . $url;
	}

	// Fragment- or query-only ("#x" / "?x") - attach to the base's own path.
	if ( '#' === $url[0] || '?' === $url[0] ) {
		$base_path = ! empty( $base['path'] ) ? $base['path'] : '/';
		return $origin . $base_path . ( '#' === $url[0] && isset( $base['query'] ) ? '?' . $base['query'] : '' ) . $url;
	}

	// Document-relative ("x/y") - resolve against the base path's own
	// directory (everything up to, but not including, its last segment).
	//
	// Special case: MediaWiki-family feeds (Wikipedia, Wiktionary, etc.)
	// give each item a synthetic syndication permalink under
	// /wiki/Special:FeedItem/... - that path is a syndication ID, not the
	// actual page the item's relative links were authored against (which is
	// conventionally /wiki/ itself). Using the permalink's own directory
	// as-is would resolve links like href="Some_Page" to a nonsense URL
	// nested under the syndication path instead of the real article.
	if ( preg_match( '#^/wiki/Special:FeedItem/#i', ! empty( $base['path'] ) ? $base['path'] : '' ) ) {
		$directory = '/wiki/';
	} else {
		$base_path = ! empty( $base['path'] ) ? $base['path'] : '/';
		$slash_pos = strrpos( $base_path, '/' );
		$directory = false !== $slash_pos ? substr( $base_path, 0, $slash_pos + 1 ) : '/';
	}

	$parts = preg_split( '/(?=[?#])/', $url, 2 );
	$path = $parts[0];
	$merged_segments = explode( '/', $directory . $path );
	$resolved_segments = array();

	foreach ( $merged_segments as $segment ) {
		if ( '.' === $segment || '' === $segment ) {
			continue;
		}
		if ( '..' === $segment ) {
			array_pop( $resolved_segments );
			continue;
		}
		$resolved_segments[] = $segment;
	}

	return $origin . '/' . implode( '/', $resolved_segments ) . ( $resolved_segments && preg_match( '#(?:/|/\.|/\.\.)$#', $path ) ? '/' : '' ) . ( $parts[1] ?? '' );
}

/**
 * Allow-list used to sanitize imported feed content. This is intentionally
 * an allow-list (via wp_kses()) rather than a blocklist of "unwanted tags" -
 * that removes tracking pixels/scripts as a side effect of only ever
 * permitting known-safe markup, rather than trying to enumerate everything
 * harmful up front.
 */
function get_content_allowed_tags() {
	$allowed = wp_kses_allowed_html( 'post' );
	unset( $allowed['script'], $allowed['style'] );
	return $allowed;
}

/**
 * Assign taxonomy terms to an imported post: the feed's fixed term, and/or
 * terms auto-mapped from the item's own <category> entries, per the feed's
 * 'category_source' setting (PRD s3.2).
 */
function assign_item_terms( $post_id, $item, $feed ) {

	if ( ! taxonomy_exists( $feed['taxonomy'] ) ) {
		return;
	}

	$term_ids = array();

	if ( ! empty( $feed['term_id'] ) ) {
		$term_ids[] = (int) $feed['term_id'];
	}

	if ( 'auto' === $feed['category_source'] ) {
		$categories = $item->get_categories();
		if ( $categories ) {
			foreach ( $categories as $category ) {
				$label = $category->get_label();
				if ( empty( $label ) ) {
					continue;
				}
				$term = term_exists( $label, $feed['taxonomy'] );
				if ( ! $term ) {
					$term = wp_insert_term( $label, $feed['taxonomy'] );
				}
				if ( ! is_wp_error( $term ) && isset( $term['term_id'] ) ) {
					$term_ids[] = (int) $term['term_id'];
				}
			}
		}
	}

	if ( ! empty( $term_ids ) ) {
		wp_set_object_terms( $post_id, array_unique( $term_ids ), $feed['taxonomy'] );
	}
}

/**
 * Download the first content image (or enclosure) to the Media Library,
 * rewrite the content to point at the local copy, and return the attachment
 * ID to use as the featured image.
 *
 * @return array [ $content, $attachment_id ]
 */
function process_item_media( $content, $item ) {

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	// The URL as it literally appears in the content (still HTML-entity
	// encoded, e.g. "&amp;" in a query string) - used to search-and-replace
	// back into $content further down, since that's the exact substring
	// present there.
	$image_url_in_content = find_first_image_url( $content );
	$image_url             = $image_url_in_content;

	if ( empty( $image_url ) ) {
		$image_url = find_first_image_enclosure_url( $item );
	}

	if ( empty( $image_url ) ) {
		return array( $content, 0 );
	}

	// Feed item content is HTML, so an ampersand in a URL's query string is
	// legitimately represented there as "&amp;" - that's correct for
	// display, but not a valid URL to fetch directly. Decode it before
	// downloading; $image_url_in_content (used for the later str_replace)
	// deliberately keeps the original, still-encoded form so the swap
	// matches what's actually in $content.
	$image_url = html_entity_decode( $image_url, ENT_QUOTES );

	// Protocol-relative URLs (e.g. "//img.example.com/photo.jpg") are valid
	// in HTML - the browser inherits the current page's scheme - but
	// download_url() needs a complete URL with a scheme, so one is added
	// here rather than left for the request to silently fail on.
	if ( '//' === substr( $image_url, 0, 2 ) ) {
		$image_url = 'https:' . $image_url;
	}

	if ( ! preg_match( '#^https?://#i', $image_url ) || ! wp_http_validate_url( $image_url ) ) { return array( $content, 0 ); }
	$tmp_file = wp_tempnam( $image_url );
	if ( ! $tmp_file ) { return array( $content, 0 ); }
	$limit = 10 * 1024 * 1024;
	$response = wp_safe_remote_get( $image_url, array( 'timeout' => 30, 'stream' => true, 'filename' => $tmp_file, 'limit_response_size' => $limit + 1 ) );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) || filesize( $tmp_file ) > $limit || ! in_array( wp_get_image_mime( $tmp_file ), array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/bmp' ), true ) ) {
		wp_delete_file( $tmp_file );
		return array( $content, 0 );
	}

	if ( is_wp_error( $tmp_file ) ) {
		return array( $content, 0 );
	}

	$file_name = sanitize_file_name( wp_basename( wp_parse_url( $image_url, PHP_URL_PATH ) ) );
	$file_name = ensure_image_file_extension( $file_name, $tmp_file );

	$file_array = array(
		'name'     => $file_name,
		'tmp_name' => $tmp_file,
	);

	// media_handle_sideload() requires a post ID to attach to; 0 is valid
	// (creates an unattached attachment) and is corrected via
	// set_post_thumbnail() by the caller once the post exists.
	$attachment_id = media_handle_sideload( $file_array, 0 );

	if ( is_wp_error( $attachment_id ) ) {
		if ( file_exists( $tmp_file ) ) {
			wp_delete_file( $tmp_file );
		}
		return array( $content, 0 );
	}

	$local_url = wp_get_attachment_url( $attachment_id );
	if ( $local_url && ! empty( $image_url_in_content ) ) {
		$content = str_replace( $image_url_in_content, esc_url( $local_url ), $content );
	}

	return array( $content, $attachment_id );
}

/**
 * Find the first usable image URL among a feed item's enclosures. Checks
 * every enclosure (not just the first) since a feed commonly lists a
 * non-image enclosure - e.g. an audio file - alongside an image one. Falls
 * back to matching a common image file extension when an enclosure has no
 * (or an empty) 'type' attribute, since many feeds omit it even for images.
 */
function find_first_image_enclosure_url( $item ) {

	$enclosures = $item->get_enclosures();

	if ( empty( $enclosures ) ) {
		return '';
	}

	$image_extensions = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif' );

	foreach ( $enclosures as $enclosure ) {

		$link = $enclosure->get_link();
		if ( empty( $link ) ) {
			continue;
		}

		$type = (string) $enclosure->get_type();
		if ( 0 === strpos( $type, 'image/' ) ) {
			return $link;
		}

		if ( empty( $type ) ) {
			$path      = wp_parse_url( $link, PHP_URL_PATH );
			$extension = $path ? strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) : '';
			if ( in_array( $extension, $image_extensions, true ) ) {
				return $link;
			}
		}
	}

	return '';
}

/**
 * Make sure the file name used for sideloading has a recognized image
 * extension, so media_handle_sideload()'s file-type check doesn't reject a
 * genuinely valid image just because the source URL's path had no (or an
 * unrecognized) extension - common with CDN/resizing-proxy image URLs where
 * the real format only shows up in a query string, or not at all.
 */
function ensure_image_file_extension( $file_name, $tmp_file ) {

	$recognized = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp' );

	$current_extension = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

	if ( in_array( $current_extension, $recognized, true ) ) {
		return $file_name;
	}

	// Sniff the actual downloaded bytes rather than trusting the URL.
	$image_info = @getimagesize( $tmp_file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- deliberately tolerant of non-image files, handled below.

	if ( ! $image_info || empty( $image_info[2] ) ) {
		return empty( $file_name ) ? 'imported-image.jpg' : $file_name . '.jpg';
	}

	$extension = image_type_to_extension( $image_info[2], false ); // e.g. 'jpg', without leading dot.

	if ( ! $extension ) {
		return empty( $file_name ) ? 'imported-image.jpg' : $file_name . '.jpg';
	}

	$base_name = $file_name ? pathinfo( $file_name, PATHINFO_FILENAME ) : 'imported-image';

	return $base_name . '.' . $extension;
}

/**
 * Extract the first <img src="..."> URL from a block of HTML.
 */
function find_first_image_url( $html ) {
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $matches ) ) {
		return $matches[1];
	}
	return '';
}
