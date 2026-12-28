<?php
/**
 * Dashboard & JavaScript Integration view.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="dmpp-section-block" aria-labelledby="dmpp-integration-heading">
	<h2 id="dmpp-integration-heading" class="dmpp-section-title">
		<?php esc_html_e( 'JavaScript Integration', 'autokit-publisher-panel' ); ?>
	</h2>
	<hr class="dmpp-divider" />

	<?php if ( $is_unapproved ) : ?>
		<p class="dmpp-lead-text">
			<?php
			echo $is_paused
				? esc_html__( 'Once the AutoKit team has resolved the pause, click below to re-check status and enable integration.', 'autokit-publisher-panel' )
				: esc_html__( 'Once your site is onboarded, click below to verify your status and enable integration.', 'autokit-publisher-panel' );
			?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dmpp-inline-action-form">
			<?php wp_nonce_field( 'dmpp_recheck_approval' ); ?>
			<input type="hidden" name="action" value="dmpp_recheck_approval" />
			<button type="submit" class="button button-primary dmpp-primary-btn">
				<?php esc_html_e( 'Check Again & Enable', 'autokit-publisher-panel' ); ?>
			</button>
		</form>

		<?php if ( ! $is_paused ) : ?>
			<p class="dmpp-apply-line">
				<?php esc_html_e( 'Haven’t onboarded yet?', 'autokit-publisher-panel' ); ?>
				<a href="<?php echo esc_url( DMPP_APPLICATION_URL ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Start Onboarding', 'autokit-publisher-panel' ); ?> &#8599;
				</a>
			</p>
		<?php endif; ?>
	<?php elseif ( ! $is_enabled ) : ?>
		<p class="dmpp-lead-text">
			<?php esc_html_e( 'JavaScript Integration is currently disabled. Click Enable JavaScript Integration to activate AutoKit on your pattern posts.', 'autokit-publisher-panel' ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dmpp-inline-action-form">
			<?php wp_nonce_field( 'dmpp_toggle_integration' ); ?>
			<input type="hidden" name="action" value="dmpp_toggle_integration" />
			<input type="hidden" name="dmpp_enable_state" value="enable" />
			<button type="submit" class="button button-primary dmpp-primary-btn">
				<?php esc_html_e( 'Enable JavaScript Integration', 'autokit-publisher-panel' ); ?>
			</button>
		</form>

		<p class="dmpp-apply-line">
			<?php esc_html_e( 'New to AutoKit?', 'autokit-publisher-panel' ); ?>
			<a href="<?php echo esc_url( DMPP_APPLICATION_URL ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Start Onboarding', 'autokit-publisher-panel' ); ?> &#8599;
			</a>
		</p>
	<?php else : ?>
		<div class="dmpp-status-row">
			<span class="dmpp-status-label"><?php esc_html_e( 'AutoKit Integration', 'autokit-publisher-panel' ); ?></span>
			<div class="dmpp-status-value">
				<span class="dmpp-active-badge">
					<span class="dashicons dashicons-yes" aria-hidden="true"></span>
					<?php esc_html_e( 'Active (Managed by Plugin)', 'autokit-publisher-panel' ); ?>
				</span>
				<p class="description">
					<?php esc_html_e( 'AutoKit is active on your eligible pattern posts.', 'autokit-publisher-panel' ); ?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dmpp-inline-action-form">
					<?php wp_nonce_field( 'dmpp_toggle_integration' ); ?>
					<input type="hidden" name="action" value="dmpp_toggle_integration" />
					<input type="hidden" name="dmpp_enable_state" value="disable" />
					<button type="submit" class="button button-secondary">
						<?php esc_html_e( 'Disable Integration', 'autokit-publisher-panel' ); ?>
					</button>
				</form>
			</div>
		</div>

		<p class="dmpp-apply-line">
			<?php esc_html_e( 'Manage your site and pattern carts in the', 'autokit-publisher-panel' ); ?>
			<a href="<?php echo esc_url( DMPP_PORTAL_URL ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Publisher Portal', 'autokit-publisher-panel' ); ?> &#8599;
			</a>
		</p>
	<?php endif; ?>
</section>

<section class="dmpp-section-block" aria-labelledby="dmpp-summary-heading">
	<h2 id="dmpp-summary-heading" class="dmpp-section-title">
		<?php esc_html_e( 'Activity & Configuration Summary', 'autokit-publisher-panel' ); ?>
	</h2>
	<div class="dmpp-card">
		<div class="dmpp-summary-grid">
			<div class="dmpp-summary-item">
				<span class="dmpp-summary-label"><?php esc_html_e( 'Active Pattern Posts', 'autokit-publisher-panel' ); ?></span>
				<strong class="dmpp-summary-value"><?php echo esc_html( (string) $tracking_summary['tracked_posts'] ); ?></strong>
			</div>
			<div class="dmpp-summary-item">
				<span class="dmpp-summary-label"><?php esc_html_e( 'Carts Assigned', 'autokit-publisher-panel' ); ?></span>
				<strong class="dmpp-summary-value"><?php echo esc_html( (string) $tracking_summary['assigned_carts'] ); ?></strong>
			</div>
			<div class="dmpp-summary-item">
				<span class="dmpp-summary-label"><?php esc_html_e( 'Cart Health Warnings', 'autokit-publisher-panel' ); ?></span>
				<strong class="dmpp-summary-value"><?php echo esc_html( (string) $tracking_summary['health_warnings'] ); ?></strong>
			</div>
			<div class="dmpp-summary-item">
				<span class="dmpp-summary-label"><?php esc_html_e( 'Excluded Rules / Posts', 'autokit-publisher-panel' ); ?></span>
				<strong class="dmpp-summary-value">
					<?php echo esc_html( (string) ( $report['url_exclusion_count'] + $report['cat_exclusion_count'] + $report['post_exclusion_count'] ) ); ?>
				</strong>
			</div>
		</div>
	</div>
	<p class="dmpp-apply-line">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=dmpp-posts' ) ); ?>"><?php esc_html_e( 'View Cart Status', 'autokit-publisher-panel' ); ?> &rarr;</a>
		&nbsp;&middot;&nbsp;
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=dmpp-exclusions' ) ); ?>"><?php esc_html_e( 'Configure Widget Excludes', 'autokit-publisher-panel' ); ?> &rarr;</a>
		&nbsp;&middot;&nbsp;
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=dmpp-diagnostics' ) ); ?>"><?php esc_html_e( 'Run Connection Diagnostics', 'autokit-publisher-panel' ); ?> &rarr;</a>
	</p>
</section>
