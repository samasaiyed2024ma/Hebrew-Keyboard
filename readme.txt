=== Hebrew Virtual Keyboard ===
Contributors: mervanagency
Tags: gravity forms, hebrew, keyboard, virtual keyboard, rtl
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integrates a Hebrew virtual keyboard into Gravity Forms text fields using the Mottie Virtual Keyboard library.

== Description ==

Adds a Hebrew virtual keyboard to Gravity Forms text fields and textareas that have the `hebrew-keyboard` CSS class. Scripts and styles are conditionally loaded only on pages where the form and class are present.

== Installation ==

1. Upload the `hebrew-keyboard` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Add the `hebrew-keyboard` CSS class to the target Gravity Forms field(s).

== Changelog ==

= 1.1.0 =
* Fix the JS loading issue on every page by conditionally enqueuing assets for Gravity Forms fields with the `hebrew-keyboard` class.
* Fix duplicate script handle registration and move initialization to `wp_add_inline_script()`.

= 1.0 =
* Initial release.