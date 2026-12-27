=== Easy XML Sitemap ===
Contributors: andremoura
Author URI: https://www.andremoura.com
Plugin URI:  https://wordpress.andremoura.com
Donate link: https://ko-fi.com/andremouradev
Tags: sitemap, xml sitemap, seo, image sitemap, video sitemap
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 2.3.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight XML sitemap generator with custom post type support, image and video extensions, WP-CLI and robots.txt integration.

== Description ==

Easy XML Sitemap is a lightweight and extensible XML sitemap plugin for WordPress.

It generates a sitemap index and multiple sitemap endpoints, supports all public custom post types, and can include images and videos inside each URL entry (Google extensions). A Status page shows technical statistics (generation time, URL counts and hits) so you can quickly confirm that everything is working.

* Sitemaps are cached and the cache is cleared automatically when content changes
* Large sites are supported: lists are split automatically into several sitemap files (5,000 URLs each by default)
* Posts can be split by month or by category
* WP-CLI commands for maintenance
* Detects Yoast SEO or Rank Math and warns you, without changing their settings
* Does not connect to any external service

Main sitemap index URL: `/sitemap.xml`

== Features ==

* Sitemap index at `/sitemap.xml` (also available at `/easy-sitemap/sitemap.xml`)
* Supports all public Custom Post Types (CPTs) with UI controls
* Posts can be organized as a single sitemap, by date (one sitemap per month) or by category
* Automatic splitting of any sitemap into several files when it exceeds the URLs-per-file limit (Settings → Advanced)
* Image sitemap extension: featured images and images found in post content
* Video sitemap extension (conservative): YouTube embeds, self-hosted video and Vimeo, only when a reliable thumbnail is available
* Google News sitemap (optional), using only the tags Google supports: publication, publication date and title
* Status page with technical sitemap statistics
* WP-CLI commands: status, regenerate, clear-cache
* robots.txt integration (adds the sitemap URL to the virtual robots.txt)
* Per-post exclusion control ("XML Sitemap Options" box in the editor)

== Sitemap Endpoints ==

Sitemap index:

* `/sitemap.xml`

Other endpoints:

* `/easy-sitemap/post/{n}.xml` (numbered files when there are more posts than fit in one file)
* `/easy-sitemap/posts-index.xml`
* `/easy-sitemap/posts-YYYY-MM.xml` (when organizing posts by date)
* `/easy-sitemap/posts-{category-slug}.xml` (when organizing posts by category)
* `/easy-sitemap/pages.xml`
* `/easy-sitemap/tags.xml`
* `/easy-sitemap/categories.xml`
* `/easy-sitemap/general.xml`
* `/easy-sitemap/news.xml`
* `/easy-sitemap/{posttype}.xml` for every enabled custom post type (example: `/easy-sitemap/product.xml`)

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/easy-xml-sitemap/`, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to Settings → Easy XML Sitemap.
4. Choose which post types and sitemap types to include.
5. Visit `/sitemap.xml` to confirm the output and submit it in Google Search Console.

Pretty permalinks (anything other than "Plain") are required.

== Frequently Asked Questions ==

= Where is the sitemap? =
The main sitemap index is `/sitemap.xml`. It lists all enabled sitemaps. The older address `/easy-sitemap/sitemap.xml` keeps working.

= Does it replace the WordPress core sitemap? =
Yes. The core sitemap (`/wp-sitemap.xml`) is turned off and redirected to `/sitemap.xml`.

= Does it support Custom Post Types? =
Yes. Enable them in Settings → Easy XML Sitemap → Post Types. Each enabled type is published at `/easy-sitemap/{posttype}.xml`.

= Can it include images and videos? =
Yes. Enable "Include Images" and "Include Videos" in the Media tab. Video entries are intentionally conservative to avoid invalid markup: YouTube embeds are supported with thumbnails, self-hosted videos and Vimeo are included only when the post has a featured image to use as thumbnail.

= How many URLs can a sitemap hold? Does it work on large sites? =
Yes. `/sitemap.xml` lists every sitemap file, and any list bigger than the limit is split into numbered files (for example `/easy-sitemap/post/1.xml`, `/easy-sitemap/post/2.xml`). The default is 5,000 URLs per file and can be changed in Settings → Advanced (100 to 50,000). Posts are read in small batches, so memory use stays low on sites with hundreds of thousands of posts. Submit only `/sitemap.xml` in Google Search Console.

= Google Search Console shows "Nested sitemap index". What is that? =
It happens when a sitemap index lists another index. From 2.3.0 the main index only lists final sitemaps, even when posts are split by month or category. Remove any old `/easy-sitemap/posts-index.xml` submission from Search Console and keep only `/sitemap.xml`.

= Will it conflict with Yoast SEO or Rank Math? =
Both can publish their own sitemaps, and running more than one confuses crawlers. This plugin shows a notice on its settings page when it detects either plugin, but does not change their settings. Use only one sitemap and submit it in Google Search Console.

= Does it ping Google or Bing? =
No. Google and Bing have retired their sitemap "ping" endpoints, so the automatic ping feature was removed in 2.2.0. Search engines find the sitemap through robots.txt and Search Console.

= What does the Status page show? =
Last generation time, number of URLs, generation duration and hit counters per endpoint. This is technical health information, not SEO analytics.

= What WP-CLI commands are available? =
* `wp easy-sitemap status`
* `wp easy-sitemap regenerate`
* `wp easy-sitemap clear-cache`

= Does it affect robots.txt? =
If enabled, the plugin adds the sitemap URL to WordPress' virtual robots.txt. A physical robots.txt file is never modified. Nothing is added when "Discourage search engines" is on.

= My sitemap returns 404. What should I do? =
Go to Settings → Permalinks and click "Save Changes", or use the "Regenerate All Sitemaps" button on the plugin settings page.

== Changelog ==

= 2.3.1 =
* Removed: `news:genres` and `news:keywords` from the Google News sitemap; Google no longer supports them

= 2.3.0 =
* Fixed: Google Search Console reported "Nested sitemap index" when posts were split by month or category; the main index now lists only final sitemaps
* Added: automatic splitting of every sitemap (posts, pages, custom post types, tags, categories) into numbered files, so sites with hundreds of thousands of posts are fully covered
* Added: "URLs per sitemap file" setting (default 5,000, up to 50,000) in the Advanced tab
* Changed: posts are read in batches to keep memory use low on large sites
* Changed: sitemap files are ordered by ID so a numbered file keeps the same URLs when older posts are edited
* Removed: the "URL limit reached" warning of 2.2.0, which is no longer needed

= 2.2.0 =
* Fixed: sitemap URLs returned 404 after the rewrite rules were flushed (rules were never registered on normal requests)
* Fixed: unchecking an option (images, videos, robots.txt, sitemap types, post types) in the settings had no effect
* Fixed: cache for months January–September was not cleared when a post changed; custom post type sitemaps were never cleared
* Fixed: disabled sitemap types were still served on their legacy URLs
* Fixed: custom post types with a hyphen in the slug returned 404
* Fixed: invalid XML for titles with HTML entities, empty `<loc>` entries and tag/category archives that cannot be linked
* Fixed: YouTube entries now use the embed URL as player location; `data-src` images are no longer picked up
* Fixed: one database query per post to read the exclusion flag
* Fixed: rewrite rules are now removed on deactivation
* Fixed: uninstall now removes statistics, cache and all plugin options
* Changed: removed the search engine ping feature (Google and Bing retired their endpoints)
* Changed: the exclusion option is a single meta box available for all public post types
* Changed: `lastmod` is only output when it is known (no more "now" on tags, categories and index entries)
* Changed: cache is invalidated through a version key instead of direct SQL queries
* Added: `easy_xml_sitemap_max_urls` filter
* Added: nothing is added to robots.txt when search engines are discouraged
* Removed: unused files and the Portuguese-only admin notice text (strings are now English and translatable)
* Requires WordPress 6.0 and PHP 7.4

= 2.0.0 =
* Added Custom Post Type support with UI controls
* Added image and video sitemap support
* Added Status page, WP-CLI commands and automatic ping
* Added compatibility notice for Yoast SEO and Rank Math
* Refactored rewrite rules and routing for CPT endpoints
* Settings UI reorganized into tabs

= 1.2.0 =
* Posts organization options: single/date/category
* Settings UI improvements and cache invalidation improvements

= 1.1.3 =
* Plugin icons for WordPress.org directory

= 1.1.0 =
* Sitemap index and robots.txt integration
* Base path changed to /easy-sitemap/

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 2.3.1 =
The Google News sitemap no longer outputs the unsupported genres and keywords tags. Includes the 2.3.0 changes: large sites are now split into several sitemap files and the "Nested sitemap index" error is fixed. After updating, submit only /sitemap.xml.

= 2.3.0 =
Large sites are now fully covered (sitemaps are split into several files) and the "Nested sitemap index" error in Google Search Console is fixed. After updating, submit only /sitemap.xml.

= 2.2.0 =
Fixes sitemap routing, settings that could not be turned off and stale cache. The automatic ping feature was removed because Google and Bing no longer support it. Requires WordPress 6.0 and PHP 7.4.
