=== WP2XML Image Feed ===
Contributors: rspranjitsingh
Tags: rss, feed, featured image, media rss
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a dedicated RSS 2.0 feed containing the latest published posts and their images.

== Description ==

WP2XML Image Feed creates a separate RSS feed with the latest 10 published posts. Each item includes its featured image, when available, using RSS enclosure and Media RSS elements.

If a post has no featured image, the plugin attempts to use the first image in the post content.

The feed is available at:

* https://example.com/feed/wp2xml-image-feed/
* https://example.com/?feed=wp2xml-image-feed

The plugin also adds an RSS autodiscovery link to the site header.

== Installation ==

1. Upload the `wp2xml-image-feed` folder to the `/wp-content/plugins/` directory, or upload the ZIP file through the WordPress Plugins screen.
2. Activate the plugin through the Plugins screen.
3. Open `/feed/wp2xml-image-feed/` on your website to view the feed.

If the pretty feed URL returns a 404, visit Settings > Permalinks and click Save Changes to refresh rewrite rules.

== Frequently Asked Questions ==

= How many posts are included? =

The feed includes the latest 10 published posts by default.

= Can the number of posts be changed? =

Yes. Developers can use the `wp2xmlrss_item_count` filter.

= What happens if a post has no featured image? =

The plugin looks for the first image in the post content.

== Changelog ==

= 1.0.1 =
* lirss_item_count is replaced with wp2xmlrss_item_count

= 1.0.0 =
* Initial release.
