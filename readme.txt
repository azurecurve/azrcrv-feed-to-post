=== Feed to Post ===
Contributors: azurecurve
Tags: rss, atom, feed, import, aggregator
Requires at least: 1.0
Tested up to: 2.0
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Aggregate external RSS/Atom feeds and convert feed items into native ClassicPress posts.

== Description ==

# Description

Feed to Post lets you add any number of RSS or Atom feeds and automatically turns their items into native ClassicPress posts (or any other public post type), on a schedule you control.

Features:

* Unlimited feeds, each with its own post type, taxonomy/term, author, and default status.
* RSS and Atom supported automatically - no configuration needed to pick a format.
* Duplicate detection uses exact HTTP(S) item permalinks across feeds and feed-scoped identifiers when no permalink is available. Image downloads are limited to 10 MB and 30 seconds. Imports require MySQL/MariaDB named-lock support.
* Duplicate-safe: every imported item is tracked in a dedicated, indexed database table, so re-checking a feed never creates duplicate posts.
* Images can be linked externally or downloaded into the Media Library, with the first image set as the Featured Image.
* Optional include/exclude keyword filtering per feed.
* Optional attribution text appended to imported content, with source-title/source-URL placeholders.
* Category handling per feed: a single fixed term, or auto-mapped/created terms from the feed's own categories.
* Works with WP-Cron triggered by site visits, a real system cron job hitting wp-cron.php, or WP-CLI (`wp azrcrv-feedtopost run`).
* "Validate & Import Now" button per feed to test it immediately rather than waiting for the next scheduled check.

== Installation ==

# Installation Instructions

* Download the latest release of the plugin from [GitHub](https://github.com/azurecurve/azrcrv-feed-to-post/releases/latest/).
* Upload the entire zip file using the Plugins upload function in your ClassicPress admin panel.
* Activate the plugin.
* Go to Feed to Post in the admin menu and add your first feed.

== Frequently Asked Questions ==

# Frequently Asked Questions

### Does this support Atom feeds, or only RSS?
Both. Feed format is detected automatically from the URL you provide.

### Will re-checking a feed create duplicate posts?
No. Every imported item is recorded by a resolved unique identifier (the feed's own guid/id where available, falling back to the item's permalink or a hash of its title and date) in a dedicated, indexed table, so already-imported items are always skipped.

### Do I need to configure server cron?
No, ClassicPress's own WP-Cron works out of the box. If you already run cron via a system-level scheduler hitting wp-cron.php, or via WP-CLI, both work equally well alongside it.

### What happens to imported posts if I deactivate or uninstall the plugin?
They're left exactly as they are. Deactivation removes the cron schedule but preserves configuration and tracking history. Uninstallation removes the plugin's configuration and tracking table, never your imported content.

== Changelog ==

# Changelog

### 1.0.0
* Initial release.

== About azurecurve ==

**azurecurve** was one of the first plugin developers to start developing for ClassicPress; all plugins are available from [azurecurve Development](https://development.azurecurve.co.uk/) and are integrated with the [Update Manager plugin](https://directory.classicpress.net/plugins/update-manager) for fully integrated, no hassle, updates.
