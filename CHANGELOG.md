# Changelog

All notable changes to **Designer's Media Publisher Panel** are documented in this file.

## [2.2.2]
- Updated plugin name, text domain, and contributors metadata for WordPress.org directory compliance.
- Removed unapproved-state locks on local Widget Excludes, Diagnostics, and Reset to Defaults settings.
- Removed the unverified public cart-status reporting endpoint and added nonce verification to public load-tracking requests.

## [2.2.1]
- Improved site onboarding verification to test eligible published posts (including public custom post types) rather than the homepage.
- Added automatic site-wide pause protection when an unapproved status is detected, with a one-click **Check Again & Enable** recovery flow.
- Added `[my_autokit_widget]` shortcode, Gutenberg **AutoKit Widget** block, and Classic Editor placement button for custom widget positioning.
- Fixed Classic Editor Cart Health notice display, connection test status messaging, and clipboard copy fallback in Diagnostics.

## [2.2.0]
- Renamed **Tracked Posts** to **Cart Status** and streamlined admin terminology for publishers.
- Added **Cart Health** checks to detect missing Materials headings in both the post editor and **Cart Status**.
- Converted **Check All** into a rate-limited background WP-Cron job with live progress updates and completion notices.
- Added **Preview Cart** links for assigned pattern posts.

## [2.1.0]
- Rebuilt the plugin on a modular object-oriented architecture with separate admin, public, and core components.
- Added category-based post exclusions under **Widget Excludes**.
- Added **Diagnostics** tools including connection testing, duplicate integration scanning, admin troubleshooting note, system info export, and **Reset to Defaults**.

## [2.0.0]
- Introduced the tabbed **AutoKit Publisher Panel** interface.
- Added **Widget Excludes**, **Disable Admin Widget**, and **Help & FAQ** screens.
