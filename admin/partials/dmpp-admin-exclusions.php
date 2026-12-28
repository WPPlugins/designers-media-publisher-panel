<?php
/**
 * Widget Excludes settings view.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="dmpp-section-block" aria-labelledby="dmpp-excludes-heading">
	<h2 id="dmpp-excludes-heading" class="dmpp-section-title">
		<?php esc_html_e( 'Widget Excludes', 'autokit-publisher-panel' ); ?>
	</h2>

	<form method="post" action="options.php">
		<?php settings_fields( 'dmpp_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[_section]" value="exclusions" />
		<input type="hidden" name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[enabled]" value="<?php echo $is_enabled ? '1' : '0'; ?>" />

		<div class="dmpp-card">
			<div class="dmpp-card-row">
				<div class="dmpp-card-control">
					<strong><?php esc_html_e( 'Default Exclusions (Always Active)', 'autokit-publisher-panel' ); ?></strong>
					<ul class="dmpp-default-list">
						<li><?php esc_html_e( 'Category & tag archives', 'autokit-publisher-panel' ); ?></li>
						<li><?php esc_html_e( 'WordPress Pages', 'autokit-publisher-panel' ); ?></li>
						<li><?php esc_html_e( 'Homepage & blog index', 'autokit-publisher-panel' ); ?></li>
						<li><?php esc_html_e( 'Media attachments & custom post types', 'autokit-publisher-panel' ); ?></li>
					</ul>
				</div>
				<div class="dmpp-card-desc">
					<p>
						<?php esc_html_e( 'The script only loads on single posts. Category pages, Pages, archives, attachments, and custom post types are excluded by default to keep your site fast.', 'autokit-publisher-panel' ); ?>
					</p>
				</div>
			</div>

			<div class="dmpp-card-row">
				<div class="dmpp-card-control">
					<label for="dmpp-excluded-urls" class="dmpp-control-label">
						<?php esc_html_e( 'Exclude Specific Posts / URLs', 'autokit-publisher-panel' ); ?>
					</label>
					<textarea
						id="dmpp-excluded-urls"
						name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[excluded_urls]"
						rows="5"
						class="large-text code"
						placeholder="/my-post-slug/&#10;https://example.com/another-post/&#10;123"
					><?php echo esc_textarea( $settings['excluded_urls'] ); ?></textarea>
				</div>
				<div class="dmpp-card-desc">
					<p>
						<?php esc_html_e( 'Enter specific post URLs, path slugs, or post IDs (one per line) where you want to exclude the AutoKit widget. You can also use a trailing wildcard such as /roundups/*. Default exclusions above do not need to be added here.', 'autokit-publisher-panel' ); ?>
					</p>
				</div>
			</div>

			<div class="dmpp-card-row">
				<div class="dmpp-card-control">
					<span class="dmpp-control-label">
						<?php esc_html_e( 'Exclude Posts by Category', 'autokit-publisher-panel' ); ?>
					</span>
					<?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
						<div class="dmpp-category-list">
							<?php foreach ( $categories as $dmpp_category ) : ?>
								<label class="dmpp-checkbox-label">
									<input
										type="checkbox"
										name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[excluded_categories][]"
										value="<?php echo esc_attr( (string) $dmpp_category->term_id ); ?>"
										<?php checked( in_array( (int) $dmpp_category->term_id, array_map( 'intval', $settings['excluded_categories'] ), true ) ); ?>
									/>
									<span><?php echo esc_html( $dmpp_category->name ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="dmpp-muted-inline"><?php esc_html_e( 'No post categories found.', 'autokit-publisher-panel' ); ?></p>
					<?php endif; ?>
				</div>
				<div class="dmpp-card-desc">
					<p>
						<?php esc_html_e( 'Prevent AutoKit from showing on single posts assigned to any checked category (for example, non-crochet or personal blog posts).', 'autokit-publisher-panel' ); ?>
					</p>
				</div>
			</div>

			<div class="dmpp-card-row">
				<div class="dmpp-card-control">
					<label for="dmpp-disable-admin-widget" class="dmpp-checkbox-label">
						<input type="hidden" name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[disable_admin_widget]" value="0" />
						<input
							type="checkbox"
							id="dmpp-disable-admin-widget"
							name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[disable_admin_widget]"
							value="1"
							<?php checked( ! empty( $settings['disable_admin_widget'] ) ); ?>
						/>
						<span><?php esc_html_e( 'Disable Admin Widget', 'autokit-publisher-panel' ); ?></span>
					</label>
				</div>
				<div class="dmpp-card-desc">
					<p>
						<?php esc_html_e( 'Hides the AutoKit widget while you are logged in and editing or previewing your content. Recommended when using page or post builders.', 'autokit-publisher-panel' ); ?>
					</p>
				</div>
			</div>
		</div>

		<p class="submit">
			<?php submit_button( __( 'Save Exclusions', 'autokit-publisher-panel' ), 'primary', 'submit', false ); ?>
		</p>
	</form>
</section>
