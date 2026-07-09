=== WP Admin Declutter ===
Contributors: smysolutions
Tags: declutter, admin, notices, dashboard, hide-notices
Requires at least: 5.0
Tested up to: 6.5
Stable tag: 1.2.0
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hides promotional/upsell admin notices, marketing banners, and dashboard widgets injected by common WordPress plugins and themes.

== Description ==

Hides promotional/upsell admin notices, marketing banners, and dashboard widgets injected by common WordPress plugins and themes — without touching real WordPress warnings (broken plugins, PHP version issues, security alerts).

Many plugins inject "upgrade to Pro," review-request, or deal banners into the WP admin. This plugin removes those specifically, using a denylist, rather than blanket-suppressing all admin notices (which would hide legitimate errors too).

Includes a modern settings dashboard where you can toggle preset filters for popular plugins or dynamically manage your own keywords, CSS selectors, and dashboard widgets to block.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/wp-admin-declutter` directory, or install the plugin through the WordPress plugins screen directly (Upload ZIP).
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Use the 'Declutter' menu in your WordPress sidebar to manage your settings.

== Changelog ==

= 1.2.0 =
* Added Settings Dashboard: A modern, interactive settings dashboard in the WordPress sidebar.
* Added Preset Toggles: Switch blocks on/off for 12 popular plugins and theme upsell notice blocks.
* Added Custom Rules: Add/remove custom notice callback keywords, dashboard widgets, and CSS selectors.
* Added PowerShell build script automation.

= 1.0.0 =
* Initial release with static notice filters.
