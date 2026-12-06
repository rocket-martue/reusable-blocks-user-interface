=== Reusable Blocks User Interface ===
Contributors: rocketmartue
Tags: reusable blocks, patterns, shortcode, widget
Requires at least: 6.1
Tested up to: 7.2
Stable tag: 1.2.0
Requires PHP: 8.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

This plugin adds "Patterns" to the admin menu for easy editing. It also allows you to easily insert blocks into your posts using a shortcode.

== Description ==

This plugin adds a "Patterns" item to the admin menu, so you can open and edit your patterns (formerly known as reusable blocks) with one click.

It also gives you three ways to show a pattern outside the block editor:

* A shortcode
* A widget
* PHP functions for theme developers

= Shortcode =

Use the `rbui` shortcode with the slug of the pattern:

`[rbui slug="my-pattern"]`

You do not have to look up the slug. The pattern list in the admin screen (Patterns) has a "Shortcode" column that shows the shortcode for each pattern. Copy it and paste it into a post, a page, or a Shortcode block.

Visitors see only published patterns. If the pattern is password protected, the password form is shown instead of the content until the visitor enters the password.

= Widget =

If your theme has widget areas, go to Appearance > Widgets (or Appearance > Customize > Widgets), add the "Patterns" widget provided by this plugin, and choose the pattern to show. The title is optional.

Only published patterns that are not password protected are shown.

= PHP functions =

The `rbui_render( $slug )` function returns the pattern as rendered HTML. The blocks are rendered, including dynamic blocks such as the Search block, and the shortcodes in the pattern are expanded.

`<?php echo rbui_render( 'my-pattern' ); ?>`

The `the_rbui_content( $slug )` function outputs the same HTML.

`<?php the_rbui_content( 'my-pattern' ); ?>`

Both functions show only published patterns that are not password protected. The other `the_content` filters, such as the one that adds `srcset` to images, are not applied.

The following two functions are kept for existing themes. Their output has not changed.

The `rbui_get( $slug )` function returns the content of the pattern as a string. The blocks are not rendered and the `the_content` filters are not applied.

The `the_rubi_content( $slug )` function outputs the same content after passing it through `wp_kses_post()`. Elements that are not allowed in post content, such as forms and scripts, are removed.

Neither function renders blocks, so dynamic blocks that have no saved HTML (for example, the Search block) show nothing. To render the blocks, use `rbui_render()` instead.

If the pattern is password protected, `rbui_get()` returns the password form instead of the content until the visitor enters the password.

= Differences in the output =

* **Shortcode and widget:** The blocks are rendered, the shortcodes in the pattern are expanded, and all the `the_content` filters are applied.
* **rbui_render() and the_rbui_content():** The blocks are rendered and the shortcodes in the pattern are expanded. The other `the_content` filters are not applied.
* **rbui_get():** Nothing is rendered. The saved content is returned as it is.
* **the_rubi_content():** Nothing is rendered. The saved content is passed through `wp_kses_post()`.
* **Password protected patterns:** The shortcode shows the password form and `rbui_get()` returns it. The widget, `rbui_render()` and `the_rbui_content()` show nothing.

The same comparison is available as a table in the [readme on GitHub](https://github.com/rocket-martue/reusable-blocks-user-interface#differences-in-the-output).

== Installation ==

1. In your admin screen, go to Plugins > Add New and search for "Reusable Blocks User Interface".
2. Install and activate the plugin.
3. Open "Patterns" in the admin menu.

== Frequently Asked Questions ==

= Where can I find the slug of a pattern? =

Open "Patterns" in the admin menu. The "Shortcode" column shows the shortcode, including the slug, for each pattern.

= The widget shows nothing. Why? =

The widget shows only published patterns that are not password protected. Check that a pattern is selected in the widget settings and that the pattern is published.

== Changelog ==

= 1.2.0 =
* PHP functions: Added rbui_render( $slug ), which returns the pattern as rendered HTML. The blocks are rendered and the shortcodes in the pattern are expanded. Only published patterns that are not password protected are shown.
* PHP functions: Added the_rbui_content( $slug ), which outputs the same HTML.
* PHP functions: rbui_get() now returns an empty string and the_rubi_content() outputs nothing when the slug is empty. They used to return a pattern that was not specified. Their output has not changed otherwise.
* Shortcode: Improved stability. A pattern is no longer displayed again inside itself.
* Readme: Updated the "PHP functions" section and added "Differences in the output".

= 1.1.1 =
* Readme: Fixed the "PHP functions" section being displayed as a single code block.
* Plugin header: Removed the non-standard "Tested up to" line. The value in readme.txt is used instead.

= 1.1.0 =
* Widget: Rewrote the Patterns widget. Fixed the wrapper tags (before_widget / after_widget) being printed as text.
* Widget: The title now uses the title markup of the theme (before_title / after_title) instead of a fixed h3 tag, and the widget_title filter is applied.
* Widget: The content is no longer passed through wp_kses_post(). Forms, iframes, scripts, SVG, and output added by other plugins through the the_content filter, which used to be removed, are now shown.
* Widget: Only published patterns that are not password protected are shown. Drafts, private or trashed patterns, and posts of other types are no longer shown.
* Widget: A newly added widget shows nothing until you choose a pattern.
* Widget: The global variable $rbui_widget has been removed.
* Shortcode: The shortcode now shows nothing when the slug is empty. It used to list patterns without filtering by slug.
* Security: Added direct access protection to all PHP files.
* Readme: Added usage instructions for the shortcode, the widget, and the PHP functions. Updated the plugin description to say "Patterns".

= 1.0.9 =
* Translation: Updated the bundled Japanese translation to match the current strings ("Patterns", "Select Pattern", etc.)
* Compatibility: Tested up to WordPress 7.2
* Requirements: Now requires WordPress 6.1 or later, the first version that supports PHP 8.2
* Readme: Corrected "Requires PHP" to 8.2 to match the plugin header
* Package: Development files and readme.md are no longer included in the plugin package

= 1.0.8 =
* Security: Replaced automatic file loading with manual require_once statements
* Bug Fix: Fixed open_basedir restriction errors on shared hosting environments  
* Performance: Improved loading speed by eliminating directory scanning
* Code Quality: Enhanced predictability and debugging capabilities

= 1.0.7 =
* File Structure: Renamed rbui-widget.php to class-rbui-widget.php for better organization
* File Loading: Changed exclusion prefix from underscore (_) to hyphen (-)
* Code Quality: Added comprehensive comments and improved documentation
* Translation: Updated POT/PO files to match current code structure

= 1.0.6 =
* Previous stable release

== Upgrade Notice ==

= 1.2.0 =
Adds rbui_render() and the_rbui_content(). rbui_get() and the_rubi_content() now return nothing when the slug is empty. If you are updating from 1.0.9 or earlier: version 1.1.0 rewrote the Patterns widget, so please check your widget areas after updating.

= 1.1.1 =
Version 1.1.0 rewrote the Patterns widget. If you are updating from 1.0.9 or earlier, the widget title markup and the displayed content may change on your site. Please check your widget areas after updating.

= 1.1.0 =
The Patterns widget has been rewritten. The widget title markup and the displayed content may change on your site. Please check your widget areas after updating.
