=== WP-Prompt-Able ===
Contributors: couchcoder
Requires at least: 6.9
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A free block theme you can design and edit by talking to your AI assistant.

== Description ==

WP-Prompt-Able (by CouchCoder) is a block theme with a built-in MCP connection. Connect Claude, or another AI assistant that supports MCP, and ask it to change your site's design or content.

One-click design backup and restore is part of Promptable, the paid version: https://wordpress.couchcoder.shop/promptable/

== Installation ==

1. In WordPress go to Appearance > Themes > Add New > Upload Theme.
2. Choose wp-prompt-able.zip, install, then activate.

== Connecting your AI ==

1. Back up your site with your host or a backup plugin.
2. Go to WP-Prompt-Able in the admin sidebar and tick the backup checkbox.
3. Enable AI and choose Design and/or Content.
4. Go to Users > Profile > Application Passwords and create one. Copy it.
5. Copy the config snippet from the WP-Prompt-Able page into your AI app's config file.
6. Restart the AI app.

The AI can only do what your WordPress user can do.

== Upgrading to Promptable ==

Upload the Promptable zip under Appearance > Themes and choose to replace the current version. Your design, content and AI settings stay.

== External services ==

To offer theme updates, WordPress asks the GitHub API (api.github.com) for the latest release of this theme. No site data is included in the request; GitHub sees your server's IP address. Terms: https://docs.github.com/site-policy/github-terms/github-terms-of-service Privacy: https://docs.github.com/site-policy/privacy-policies/github-general-privacy-statement

== Effects ==

Add these classes to a block (Advanced > Additional CSS class), or ask your AI to:

* cc-sticky-header: header group sticks to the top; on scroll it gets a background and shows the logo without the site title.
* cc-hero: on the first section of a page, the sticky header floats transparently over it until the visitor scrolls.
* cc-intro (plus cc-intro-2/3/4 for a delay): fades up on page load.
* cc-reveal / cc-reveal-stagger: fades up when scrolled into view (stagger animates children one after another).
* cc-scroll-zoom: tilts and scales into place as the page scrolls.

Smooth anchor scrolling and an animated accordion for Details blocks are always on. All motion is turned off for visitors who prefer reduced motion.

== Credits ==

Inter typeface, Copyright 2016 The Inter Project Authors (https://github.com/rsms/inter), SIL Open Font License 1.1 (assets/fonts/inter/OFL.txt).
Screenshot: the Couch Coder store built with Promptable.

== Changelog ==

= 0.2.0 =
* First release as WP-Prompt-Able: AI design and content editing is free.
