<?php
/**
 * Help & Frequently Asked Questions view.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="dmpp-section-block" aria-labelledby="dmpp-faq-heading">
	<h2 id="dmpp-faq-heading" class="dmpp-section-title">
		<?php esc_html_e( 'Frequently Asked Questions', 'autokit-publisher-panel' ); ?>
	</h2>

	<div class="dmpp-card dmpp-faq-card">
		<details class="dmpp-faq-item" open>
			<summary><?php esc_html_e( "Why don't I see the widget on my post?", 'autokit-publisher-panel' ); ?></summary>
			<p>
				<?php esc_html_e( 'Check these common reasons: (1) JavaScript Integration is still disabled on the Dashboard tab, (2) your site or that specific pattern post has not been onboarded or configured in your Designer’s Media Publisher Portal yet, (3) the post is missing a Materials heading (such as Materials, Supplies, or What You Need — check Cart Health under Cart Status), (4) the page is a WordPress Page, category, or archive (which are excluded by default), (5) the post is listed in Widget Excludes, belongs to an excluded category, or has "Disable AutoKit widget on this post" checked in the post editor, or (6) "Disable Admin Widget" is enabled while you are logged in.', 'autokit-publisher-panel' ); ?>
			</p>
		</details>

		<details class="dmpp-faq-item">
			<summary><?php esc_html_e( 'What does Cart Health check?', 'autokit-publisher-panel' ); ?></summary>
			<p>
				<?php esc_html_e( 'Cart Health checks whether your pattern post includes a Materials heading (such as Materials, Supplies, or What You Need). If it is missing, a warning appears in the post editor and on the Cart Status page so you can add one.', 'autokit-publisher-panel' ); ?>
			</p>
		</details>

		<details class="dmpp-faq-item">
			<summary><?php esc_html_e( 'Why are category pages, Pages, and archives excluded by default?', 'autokit-publisher-panel' ); ?></summary>
			<p>
				<?php esc_html_e( 'AutoKit is built for individual pattern posts. Excluding category pages, WordPress Pages, and non-post content keeps your site fast on pages that will never display a materials cart.', 'autokit-publisher-panel' ); ?>
			</p>
		</details>

		<details class="dmpp-faq-item">
			<summary><?php esc_html_e( 'How do I exclude a specific post from showing the widget?', 'autokit-publisher-panel' ); ?></summary>
			<p>
				<?php esc_html_e( 'Add the post URL, slug, wildcard path, or post ID under Widget Excludes, exclude an entire post category, or check "Disable AutoKit widget on this post" in the AutoKit Materials Cart box inside the WordPress post editor.', 'autokit-publisher-panel' ); ?>
			</p>
		</details>

		<details class="dmpp-faq-item">
			<summary><?php esc_html_e( 'What if I use a caching or optimization plugin (WP Rocket, LiteSpeed, Autoptimize)?', 'autokit-publisher-panel' ); ?></summary>
			<p>
				<?php esc_html_e( 'AutoKit is built to work smoothly alongside caching and optimization plugins. If you just enabled integration or updated exclusions, clear your site and CDN cache so visitors see the latest version.', 'autokit-publisher-panel' ); ?>
			</p>
		</details>

		<details class="dmpp-faq-item">
			<summary><?php esc_html_e( 'Do I need to enter a Site ID or API key?', 'autokit-publisher-panel' ); ?></summary>
			<p>
				<?php esc_html_e( 'No. Once your site is onboarded in the Publisher Portal, it is recognized automatically.', 'autokit-publisher-panel' ); ?>
			</p>
		</details>
	</div>

	<p class="dmpp-legal-footer">
		<a href="<?php echo esc_url( DMPP_PORTAL_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Publisher Portal', 'autokit-publisher-panel' ); ?></a>
		&middot;
		<a href="<?php echo esc_url( DMPP_TERMS_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Terms of Service', 'autokit-publisher-panel' ); ?></a>
		&middot;
		<a href="<?php echo esc_url( DMPP_PRIVACY_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy Policy', 'autokit-publisher-panel' ); ?></a>
	</p>
</section>
