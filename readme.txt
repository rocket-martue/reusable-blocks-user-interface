=== Reusable Blocks User Interface ===
Contributors: rocketmartue
Tags: reusable blocks, patterns, shortcode, widget
Requires at least: 6.1
Tested up to: 7.2
Stable tag: 1.0.9
Requires PHP: 8.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

This plugin adds "Patterns" to the admin menu for easy editing. It also allows you to easily insert blocks into your posts using a shortcode.

== Changelog ==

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
