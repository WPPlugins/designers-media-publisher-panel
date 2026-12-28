<?php
/**
 * Diagnostics & Tools view.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="dmpp-section-block" aria-labelledby="dmpp-diagnostics-heading">
	<h2 id="dmpp-diagnostics-heading" class="dmpp-section-title">
		<?php esc_html_e( 'Connection & Setup Diagnostics', 'autokit-publisher-panel' ); ?>
	</h2>

	<div class="dmpp-card">
		<div class="dmpp-card-row">
			<div class="dmpp-card-control">
				<button type="button" id="dmpp-test-connection" class="button button-secondary">
					<?php esc_html_e( 'Test Connection', 'autokit-publisher-panel' ); ?>
				</button>
				<p id="dmpp-connection-result" class="dmpp-connection-result" aria-live="polite"></p>
			</div>
			<div class="dmpp-card-desc">
				<p>
					<?php esc_html_e( 'Verifies that your site can connect to AutoKit.', 'autokit-publisher-panel' ); ?>
				</p>
			</div>
		</div>

		<div class="dmpp-card-row">
			<div class="dmpp-card-control">
				<button type="button" id="dmpp-check-duplicates" class="button button-secondary">
					<?php esc_html_e( 'Check for Duplicates', 'autokit-publisher-panel' ); ?>
				</button>
				<p id="dmpp-duplicates-result" class="dmpp-connection-result" aria-live="polite"></p>
			</div>
			<div class="dmpp-card-desc">
				<p>
					<?php esc_html_e( 'Inspects your most recently published post to confirm AutoKit is not added multiple times by a theme or another plugin.', 'autokit-publisher-panel' ); ?>
				</p>
			</div>
		</div>
	</div>
</section>

<section class="dmpp-section-block" aria-labelledby="dmpp-debug-heading">
	<h2 id="dmpp-debug-heading" class="dmpp-section-title">
		<?php esc_html_e( 'Troubleshooting Options', 'autokit-publisher-panel' ); ?>
	</h2>

	<form method="post" action="options.php">
		<?php settings_fields( 'dmpp_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[_section]" value="diagnostics" />
		<input type="hidden" name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[enabled]" value="<?php echo $is_enabled ? '1' : '0'; ?>" />

		<div class="dmpp-card">
			<div class="dmpp-card-row">
				<div class="dmpp-card-control">
					<label for="dmpp-enable-debug-comment" class="dmpp-checkbox-label">
						<input
							type="checkbox"
							id="dmpp-enable-debug-comment"
							name="<?php echo esc_attr( DMPP_OPTION_KEY ); ?>[enable_debug_comment]"
							value="1"
							<?php checked( ! empty( $settings['enable_debug_comment'] ) ); ?>
						/>
						<span><?php esc_html_e( 'Admin Troubleshooting Note', 'autokit-publisher-panel' ); ?></span>
					</label>
				</div>
				<div class="dmpp-card-desc">
					<p>
						<?php esc_html_e( 'Adds a hidden status note on your posts only for logged-in administrators so you can confirm whether AutoKit is active or skipped.', 'autokit-publisher-panel' ); ?>
					</p>
				</div>
			</div>
		</div>

		<p class="submit">
			<?php submit_button( __( 'Save Diagnostics Settings', 'autokit-publisher-panel' ), 'primary', 'submit', false ); ?>
		</p>
	</form>
</section>

<section class="dmpp-section-block" aria-labelledby="dmpp-env-heading">
	<div class="dmpp-section-header-row">
		<h2 id="dmpp-env-heading" class="dmpp-section-title">
			<?php esc_html_e( 'System Information', 'autokit-publisher-panel' ); ?>
		</h2>
		<button type="button" id="dmpp-copy-diagnostics" class="button button-secondary button-small">
			<?php esc_html_e( 'Copy System Info', 'autokit-publisher-panel' ); ?>
		</button>
	</div>

	<table class="widefat striped dmpp-env-table" id="dmpp-env-table">
		<tbody>
			<tr>
				<th><?php esc_html_e( 'Plugin Version', 'autokit-publisher-panel' ); ?></th>
				<td><?php echo esc_html( $report['plugin_version'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'WordPress Version', 'autokit-publisher-panel' ); ?></th>
				<td><?php echo esc_html( $report['wp_version'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'PHP Version', 'autokit-publisher-panel' ); ?></th>
				<td><?php echo esc_html( $report['php_version'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Active Theme', 'autokit-publisher-panel' ); ?></th>
				<td><?php echo esc_html( $report['active_theme'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Site URL', 'autokit-publisher-panel' ); ?></th>
				<td><?php echo esc_html( $report['site_url'] ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Integration Status', 'autokit-publisher-panel' ); ?></th>
				<td><?php echo $report['integration_enabled'] ? esc_html__( 'Enabled', 'autokit-publisher-panel' ) : esc_html__( 'Disabled', 'autokit-publisher-panel' ); ?></td>
			</tr>
		</tbody>
	</table>
</section>

<section class="dmpp-section-block" aria-labelledby="dmpp-reset-heading">
	<h2 id="dmpp-reset-heading" class="dmpp-section-title">
		<?php esc_html_e( 'Reset Plugin Settings', 'autokit-publisher-panel' ); ?>
	</h2>
	<div class="dmpp-card">
		<div class="dmpp-card-row">
			<div class="dmpp-card-control">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'dmpp_reset_settings' ); ?>
					<input type="hidden" name="action" value="dmpp_reset_settings" />
					<button type="submit" class="button button-secondary dmpp-danger-btn" onclick="return confirm('<?php echo esc_js( __( 'Reset all AutoKit settings to defaults and disable integration?', 'autokit-publisher-panel' ) ); ?>');">
						<?php esc_html_e( 'Reset to Defaults', 'autokit-publisher-panel' ); ?>
					</button>
				</form>
			</div>
			<div class="dmpp-card-desc">
				<p>
					<?php esc_html_e( 'Restores all AutoKit options (exclusions, categories, and integration toggle) back to their initial defaults.', 'autokit-publisher-panel' ); ?>
				</p>
			</div>
		</div>
	</div>
</section>
