=== AutoKit Shoppable Crochet Patterns ===
Contributors: talhamudsr
Tags: crochet, shopping cart, affiliate marketing, publisher tools, yarn
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integrate the AutoKit shoppable materials cart into your WordPress crochet patterns with exclusions, cart health checks, and diagnostics.

== Description ==

AutoKit inserts an interative or optionally one-click-to-cart material shopping widget including recommended yarn and its variants, hooks, and notions into in your crochet patterns.

Built for crochet bloggers and knit designers, the **AutoKit Publisher Panel** makes it easy to integrate with our services while dislcuding our core script from loading unesserilily, adjust the position of the widgets, keep track of cart preparations and much more.

== External Services ==

This plugin connects to external services operated by Designer's Media (and connected retailers when a reader chooses to check out):

= 1. AutoKit Service (https://dmautocart.criazalblog.com/) =
* **Purpose:** Delivers the AutoKit materials cart script, verifies site onboarding and post cart assignment, and supports admin connection diagnostics.
* **When data is sent:** When an administrator enables integration, re-checks onboarding status, tests connectivity, or checks cart status in **AutoKit**, and on eligible single posts when integration is active and the site is onboarded (never on excluded URLs or while paused).
* **What data is sent:** The canonical HTTPS page URL, site hostname, and standard HTTP request metadata.
* **Terms of Service:** https://dm.mycraftybasket.com/terms
* **Privacy Policy:** https://dm.mycraftybasket.com/privacy-policy

= 2. Designer's Media Publisher Portal & Onboarding (https://dm.mycraftybasket.com/pub-portal and https://dm.mycraftybasket.com/auto-kit-onborading/) =
* **Purpose:** Publisher onboarding, account management, and site configuration portal.
* **When data is sent:** Only when an administrator clicks **Start Onboarding** or **Publisher Portal** in the WordPress admin panel.
* **Terms of Service:** https://dm.mycraftybasket.com/terms
* **Privacy Policy:** https://dm.mycraftybasket.com/privacy-policy

== Installation ==

1. Upload the `designers-media-publisher-panel` folder to `/wp-content/plugins/`, or install the ZIP file via **Plugins > Add New Plugin > Upload Plugin**.
2. Activate the plugin. JavaScript Integration remains **disabled** by default until you enable it.
3. Open **AutoKit** in your WordPress admin menu.
4. If you are not onboarded yet, click **Start Onboarding** to visit https://dm.mycraftybasket.com/auto-kit-onborading/ and complete publisher setup.
5. Make sure you have at least one eligible published post, then click **Enable JavaScript Integration** on **AutoKit > Dashboard**.
6. Visit **AutoKit > Cart Status** to monitor assigned carts, review Cart Health, and preview live carts.

== Frequently Asked Questions ==

= Why don't I see the widget on my post? =

Check the following:
1. **JavaScript Integration** is enabled on **AutoKit > Dashboard**.
2. Your site and pattern post are onboarded in the Publisher Portal (https://dm.mycraftybasket.com/pub-portal).
3. Your post includes a recognized Materials heading (checked by **Cart Health** under **AutoKit > Cart Status**) or a `[my_autokit_widget]` placement.
4. The page is a single WordPress post or public custom post type—not a WordPress Page, homepage, category, or archive.
5. The post is not excluded in **AutoKit > Widget Excludes**, assigned to an excluded category, or disabled via the **AutoKit Materials Cart** meta box in the post editor.
6. **Disable Admin Widget** is not hiding the widget while you are logged in as an editor or administrator.

= How do I place the AutoKit widget in a specific spot inside my post? =

In the Block Editor (Gutenberg), add the **AutoKit Widget** block where you want the cart to appear. In the Classic Editor, click the **Insert AutoKit Widget** button above the editor toolbar to insert `[my_autokit_widget]`. Only one custom placement is allowed per post.

= What does Cart Health check? =

Cart Health inspects each eligible post for a Materials heading (such as *Materials*, *Supplies*, *What You Need*, *Tools & Materials*, or *Yarn & Supplies*) or a custom `[my_autokit_widget]` placement. If none is found, a warning is shown in the post editor and on **AutoKit > Cart Status**.

= Why are category pages, Pages, and archives excluded automatically? =

AutoKit is designed specifically for individual pattern posts. Automatically excluding non-pattern pages ensures zero extra overhead on archives, category indexes, and static pages.

= How do I exclude specific posts or categories? =

Go to **AutoKit > Widget Excludes** to exclude URLs, slugs, wildcard paths (such as `/roundups/*`), post IDs, or entire categories. You can also check **Disable AutoKit widget on this post** in the sidebar of any individual post.

= Does this plugin work with caching and optimization plugins? =

Yes. The AutoKit script is loaded asynchronously with `fetchpriority="low"` and `data-noptimize="1"`. After enabling integration or changing exclusions, clear your page cache and CDN cache so visitors receive the updated output.

= Do I need to enter a Site ID or API key? =

No. Once your site is onboarded in the Publisher Portal (https://dm.mycraftybasket.com/pub-portal), it is recognized automatically by your domain.

== Changelog ==

= 2.2.2 =
* Updated plugin name, slug, text domain, and contributors metadata to comply with WordPress.org guidelines.
* Removed unapproved-state restrictions on locally stored Widget Excludes, Diagnostics, and Reset to Defaults actions.
* Removed the unverified public cart-status reporting endpoint and added nonce verification to public load-tracking requests.

= 2.2.1 =
* Improved site onboarding verification to test eligible published posts (including public custom post types) rather than the homepage.
* Added automatic site-wide pause protection when an unapproved status is detected, with a one-click **Check Again & Enable** recovery flow.
* Added `[my_autokit_widget]` shortcode, Gutenberg **AutoKit Widget** block, and Classic Editor placement button for custom widget positioning.
* Fixed Classic Editor Cart Health notice display, connection test status messaging, and clipboard copy fallback in Diagnostics.

= 2.2.0 =
* Renamed **Tracked Posts** to **Cart Status** and streamlined admin terminology for publishers.
* Added **Cart Health** checks to detect missing Materials headings in both the post editor and **Cart Status**.
* Converted **Check All** into a rate-limited background WP-Cron job with live progress updates and completion notices.
* Added **Preview Cart** links for assigned pattern posts.

= 2.1.0 =
* Rebuilt the plugin on a modular object-oriented architecture with separate admin, public, and core components.
* Added category-based post exclusions under **Widget Excludes**.
* Added **Diagnostics** tools including connection testing, duplicate integration scanning, admin troubleshooting note, system info export, and **Reset to Defaults**.

= 2.0.0 =
* Introduced the tabbed **AutoKit Publisher Panel** interface.
* Added **Widget Excludes**, **Disable Admin Widget**, and **Help & FAQ** screens.

== Upgrade Notice ==

= 2.2.2 =
Improves WordPress.org guideline compliance, ensures local settings and reset controls are always accessible, and hardens front-end tracking security.

= 2.2.1 =
Improves onboarding verification, adds custom widget placement via Gutenberg block and shortcode, and fixes Cart Health and Diagnostics UI issues.
