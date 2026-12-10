=== Categories Page ===
Contributors: mervinpraison
Donate link: https://mer.vin
Tags: categories, category, taxonomy, shortcode, seo
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Displays a table listing of all Categories registered on your website. Shortcode.

== Description ==

Add the list of registered categories onto a page on your website.

= Shortcode =
`[get_categories]`

More info: [Mervin Praison](https://mer.vin)

== Installation ==

1. Upload the full directory to `/wp-content/plugins/`
2. Activate the Categories Page plugin in WordPress Plugins administration
3. Add the shortcode `[get_categories]` onto the page where you want categories displayed
4. You are done!

== Frequently Asked Questions ==

= How to install? =
Follow the installation steps above.

== Screenshots ==

1. Shortcode being added onto the content area.

== Changelog ==

= 1.3.1 =
* Compatibility: Tested up to WordPress 7.2 and PHP 7.4–8.5
* Security: Added direct-access `ABSPATH` guard, removed `extract()` from shortcode handler, sanitized widget updates, and escaped all HTML/attribute/JS outputs
* Improved: Replaced uncached direct `$wpdb` query with `get_posts()` API and replaced inline `<script>` echoes with `wp_add_inline_script()`
* Fixed: Prevented PHP 8 `is_nan()` TypeError and out-of-bounds pagination loop access, removed broken `in_widget_form` callback reference, and fixed frontend stylesheet path
* Packaging: Added `CATEGORIES_PAGE_VERSION` constant, `.distignore`, and consolidated duplicate changelog sections in `readme.txt`

= 1.3 =
* Security: Fixed deprecated `create_function()` usage (PHP 8.0+ compatibility)
* Security: Added proper escaping to all output
* Security: Fixed SQL injection vulnerability with `wpdb->prepare()`
* Security: Sanitized `$_SERVER['REQUEST_URI']` input
* Improved: Added version numbers to enqueued scripts and styles
* Improved: Added translators comments for i18n strings
* Improved: Updated license to GPLv2 or later
* Improved: WordPress 6.8 compatibility
* Fixed: Proper text domain usage throughout

= 1.2 =
* Previous version

= 1.0 =
* Initial release

== Upgrade Notice ==

= 1.3.1 =
WordPress 7.2 and PHP 8.5 compatibility, security hardening, and packaging fixes.

= 1.3 =
CRITICAL UPDATE: Fixes PHP 8.0+ compatibility and security vulnerabilities. Please update immediately.

= 1.0 =
Initial Release
