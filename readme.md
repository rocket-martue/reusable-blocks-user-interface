# Reusable Blocks User Interface

Requires at least: 6.1

Tested up to: 7.2

Requires PHP: 8.2

License: GPLv2 or later

License URI: https://www.gnu.org/licenses/gpl-2.0.html

This plugin adds "Patterns" to the admin menu for easy editing. It also allows you to easily insert blocks into your posts using a shortcode.

## Description

This plugin adds a "Patterns" item to the admin menu, so you can open and edit your patterns (formerly known as reusable blocks) with one click.

It also gives you three ways to show a pattern outside the block editor:

- A shortcode
- A widget
- PHP functions for theme developers

### Shortcode

Use the `rbui` shortcode with the slug of the pattern:

```
[rbui slug="my-pattern"]
```

You do not have to look up the slug. The pattern list in the admin screen (Patterns) has a "Shortcode" column that shows the shortcode for each pattern. Copy it and paste it into a post, a page, or a Shortcode block.

Visitors see only published patterns. If the pattern is password protected, the password form is shown instead of the content until the visitor enters the password.

### Widget

If your theme has widget areas, go to Appearance > Widgets (or Appearance > Customize > Widgets), add the "Patterns" widget provided by this plugin, and choose the pattern to show. The title is optional.

Only published patterns that are not password protected are shown.

### PHP functions

The `rbui_render( $slug )` function returns the pattern as rendered HTML. The blocks are rendered, including dynamic blocks such as the Search block, and the shortcodes in the pattern are expanded.

```php
<?php echo rbui_render( 'my-pattern' ); ?>
```

The `the_rbui_content( $slug )` function outputs the same HTML.

```php
<?php the_rbui_content( 'my-pattern' ); ?>
```

Both functions show only published patterns that are not password protected. The other `the_content` filters, such as the one that adds `srcset` to images, are not applied.

The following two functions are kept for existing themes. Their output has not changed.

The `rbui_get( $slug )` function returns the content of the pattern as a string. The blocks are not rendered and the `the_content` filters are not applied.

The `the_rubi_content( $slug )` function outputs the same content after passing it through `wp_kses_post()`. Elements that are not allowed in post content, such as forms and scripts, are removed.

Neither function renders blocks, so dynamic blocks that have no saved HTML (for example, the Search block) show nothing. To render the blocks, use `rbui_render()` instead.

If the pattern is password protected, `rbui_get()` returns the password form instead of the content until the visitor enters the password.

### Differences in the output

| | `[rbui]` shortcode | Widget | `rbui_render()` / `the_rbui_content()` | `rbui_get()` | `the_rubi_content()` |
| --- | --- | --- | --- | --- | --- |
| Blocks | Rendered | Rendered | Rendered | Not rendered | Not rendered |
| Shortcodes in the pattern | Expanded | Expanded | Expanded | Not expanded | Not expanded |
| Other `the_content` filters | Applied | Applied | Not applied | Not applied | Not applied |
| `wp_kses_post()` | Not applied | Not applied | Not applied | Not applied | Applied |
| Password protected pattern | Password form | Nothing | Nothing | Password form | Password form, passed through `wp_kses_post()` |

## Installation

1. In your admin screen, go to Plugins > Add New and search for "Reusable Blocks User Interface".
2. Install and activate the plugin.
3. Open "Patterns" in the admin menu.

## Frequently Asked Questions

### Where can I find the slug of a pattern?

Open "Patterns" in the admin menu. The "Shortcode" column shows the shortcode, including the slug, for each pattern.

### The widget shows nothing. Why?

The widget shows only published patterns that are not password protected. Check that a pattern is selected in the widget settings and that the pattern is published.

## Changelog

### Version 1.2.0
- **PHP functions:** Added rbui_render( $slug ), which returns the pattern as rendered HTML. The blocks are rendered and the shortcodes in the pattern are expanded. Only published patterns that are not password protected are shown.
- **PHP functions:** Added the_rbui_content( $slug ), which outputs the same HTML.
- **PHP functions:** rbui_get() now returns an empty string and the_rubi_content() outputs nothing when the slug is empty. They used to return a pattern that was not specified. Their output has not changed otherwise.
- **Shortcode:** Improved stability. A pattern is no longer displayed again inside itself.
- **Readme:** Updated the "PHP functions" section and added "Differences in the output".

### Version 1.1.1
- **Readme:** Fixed the "PHP functions" section being displayed as a single code block.
- **Plugin header:** Removed the non-standard "Tested up to" line. The value in readme.txt is used instead.

### Version 1.1.0
- **Widget:** Rewrote the Patterns widget. Fixed the wrapper tags (before_widget / after_widget) being printed as text.
- **Widget:** The title now uses the title markup of the theme (before_title / after_title) instead of a fixed h3 tag, and the widget_title filter is applied.
- **Widget:** The content is no longer passed through wp_kses_post(). Forms, iframes, scripts, SVG, and output added by other plugins through the the_content filter, which used to be removed, are now shown.
- **Widget:** Only published patterns that are not password protected are shown. Drafts, private or trashed patterns, and posts of other types are no longer shown.
- **Widget:** A newly added widget shows nothing until you choose a pattern.
- **Widget:** The global variable $rbui_widget has been removed.
- **Shortcode:** The shortcode now shows nothing when the slug is empty. It used to list patterns without filtering by slug.
- **Security:** Added direct access protection to all PHP files.
- **Readme:** Added usage instructions for the shortcode, the widget, and the PHP functions. Updated the plugin description to say "Patterns".

### Version 1.0.9
- **Translation:** Updated the bundled Japanese translation to match the current strings ("Patterns", "Select Pattern", etc.)
- **Compatibility:** Tested up to WordPress 7.2
- **Requirements:** Now requires WordPress 6.1 or later, the first version that supports PHP 8.2
- **Readme:** Corrected "Requires PHP" to 8.2 to match the plugin header
- **Package:** Development files and readme.md are no longer included in the plugin package

### Version 1.0.8
- **Security & Performance Improvements:**
  - Replaced automatic file loading with manual require_once statements
  - Fixed open_basedir restriction errors on shared hosting environments
  - Improved code predictability and debugging capabilities
  - Enhanced security by explicitly controlling which files are loaded

### Version 1.0.7
- **File Structure Changes:**
  - Renamed `functions/rbui-widget.php` → `functions/class-rbui-widget.php` for better organization
  - Updated file loading system to exclude files starting with hyphen (`-`) instead of underscore (`_`)
- **Code Improvements:**
  - Added comprehensive code comments for better maintainability
  - Updated translation files (POT/PO) to match current code structure
- **Documentation:**
  - Enhanced README with development notes and file loading system explanation

### Version 1.0.6
- Previous stable release

## Development Notes

### File Loading System

As of version 1.0.8, the plugin uses manual file loading for better security and performance:

```php
require_once RBUI_PATH . '/functions/rbui-admin-menu.php';
require_once RBUI_PATH . '/functions/rbui-functions.php'; 
require_once RBUI_PATH . '/functions/rbui-shortcode.php';
require_once RBUI_PATH . '/functions/class-rbui-widget.php';
```

**Benefits of manual loading:**
- Better security (only intended files are loaded)
- No open_basedir restriction issues
- Improved performance (no directory scanning)
- Easier debugging and maintenance
- More predictable behavior

**Adding new functionality files:**
When adding new PHP files to the `functions/` directory, you must manually add a `require_once` statement to the main plugin file.
