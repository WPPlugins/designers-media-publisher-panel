<?php
/**
 * Cart Status, Cart Health, and Preview view.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dmpp_job_status  = isset( $cart_job['status'] ) ? $cart_job['status'] : 'idle';
$dmpp_job_message = isset( $cart_job['message'] ) ? $cart_job['message'] : '';
?>
<section class="dmpp-section-block" aria-labelledby="dmpp-posts-heading">
	<div class="dmpp-section-header-row">
		<div>
			<h2 id="dmpp-posts-heading" class="dmpp-section-title">
				<?php esc_html_e( 'Cart Status', 'autokit-publisher-panel' ); ?>
			</h2>
			<p class="dmpp-muted-inline">
				<?php esc_html_e( 'Review cart assignment and cart health across your pattern posts.', 'autokit-publisher-panel' ); ?>
			</p>
		</div>
		<?php if ( ! empty( $tracked_posts ) ) : ?>
			<div class="dmpp-refresh-wrap">
				<button
					type="button"
					id="dmpp-refresh-all-carts"
					class="button button-secondary"
					<?php disabled( 'running' === $dmpp_job_status ); ?>
				>
					<?php esc_html_e( 'Check All', 'autokit-publisher-panel' ); ?>
				</button>
			</div>
		<?php endif; ?>
	</div>

	<div class="dmpp-card dmpp-summary-bar-card">
		<div class="dmpp-summary-grid dmpp-summary-grid-3">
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
		</div>
	</div>

	<?php if ( ! empty( $tracked_posts ) ) : ?>
		<div class="dmpp-job-slot" aria-live="polite">
			<div
				id="dmpp-cart-job-banner"
				class="dmpp-job-banner <?php echo 'completed' === $dmpp_job_status ? 'is-completed' : ( 'stopped_unapproved' === $dmpp_job_status ? 'is-warning' : ( 'running' === $dmpp_job_status ? 'is-running' : 'is-idle' ) ); ?>"
				data-job-status="<?php echo esc_attr( $dmpp_job_status ); ?>"
			>
				<span id="dmpp-cart-job-message">
					<?php
					if ( 'idle' !== $dmpp_job_status && '' !== $dmpp_job_message ) {
						echo esc_html( $dmpp_job_message );
					} else {
						esc_html_e( 'Click Check All to refresh cart statuses in the background.', 'autokit-publisher-panel' );
					}
					?>
				</span>
				<button
					type="button"
					id="dmpp-dismiss-cart-job"
					class="button button-small"
					style="<?php echo ( 'completed' === $dmpp_job_status || 'stopped_unapproved' === $dmpp_job_status ) ? '' : 'display:none;'; ?>"
				>
					<?php esc_html_e( 'Dismiss', 'autokit-publisher-panel' ); ?>
				</button>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( empty( $tracked_posts ) ) : ?>
		<div class="dmpp-card dmpp-empty-state">
			<p>
				<?php esc_html_e( 'No pattern posts have been recorded yet. Once JavaScript Integration is enabled and a visitor (or you) opens an eligible post, it will appear here with its cart status and cart health.', 'autokit-publisher-panel' ); ?>
			</p>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped dmpp-posts-table">
			<thead>
				<tr>
					<th scope="col" class="column-title"><?php esc_html_e( 'Post', 'autokit-publisher-panel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Last Active', 'autokit-publisher-panel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Cart Status', 'autokit-publisher-panel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Cart Health', 'autokit-publisher-panel' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Actions', 'autokit-publisher-panel' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $tracked_posts as $dmpp_item ) : ?>
					<?php $dmpp_is_healthy = ! empty( $dmpp_item['health']['healthy'] ); ?>
					<tr data-post-id="<?php echo esc_attr( (string) $dmpp_item['post_id'] ); ?>">
						<td class="column-title">
							<strong>
								<a href="<?php echo esc_url( $dmpp_item['edit_link'] ? $dmpp_item['edit_link'] : $dmpp_item['permalink'] ); ?>">
									<?php echo esc_html( $dmpp_item['title'] ? $dmpp_item['title'] : __( '(no title)', 'autokit-publisher-panel' ) ); ?>
								</a>
							</strong>
							<div class="dmpp-row-meta">
								<?php
								/* translators: %d: WordPress post ID. */
								echo esc_html( sprintf( __( 'ID: %d', 'autokit-publisher-panel' ), $dmpp_item['post_id'] ) );
								if ( $dmpp_item['is_excluded'] ) {
									echo ' &middot; <span class="dmpp-excluded-note">' . esc_html__( 'Currently Excluded', 'autokit-publisher-panel' ) . '</span>';
								}
								?>
							</div>
						</td>
						<td>
							<?php if ( $dmpp_item['loaded_at'] > 0 ) : ?>
								<span><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $dmpp_item['loaded_at'] ) ); ?></span>
							<?php else : ?>
								<span class="dmpp-muted-inline">&mdash;</span>
							<?php endif; ?>
						</td>
						<td class="dmpp-cart-status-cell">
							<?php if ( 'assigned' === $dmpp_item['cart_status'] ) : ?>
								<span class="dmpp-status-badge dmpp-status-assigned">
									<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
									<?php esc_html_e( 'Assigned', 'autokit-publisher-panel' ); ?>
								</span>
							<?php elseif ( 'unapproved' === $dmpp_item['cart_status'] ) : ?>
								<span class="dmpp-status-badge dmpp-status-unapproved">
									<?php esc_html_e( 'Not Onboarded', 'autokit-publisher-panel' ); ?>
								</span>
							<?php elseif ( 'unassigned' === $dmpp_item['cart_status'] ) : ?>
								<span class="dmpp-status-badge dmpp-status-unassigned">
									<?php esc_html_e( 'Not Assigned', 'autokit-publisher-panel' ); ?>
								</span>
							<?php else : ?>
								<span class="dmpp-status-badge dmpp-status-unchecked">
									<?php esc_html_e( 'Not Checked', 'autokit-publisher-panel' ); ?>
								</span>
							<?php endif; ?>
						</td>
						<td class="dmpp-cart-health-cell">
							<?php if ( $dmpp_is_healthy ) : ?>
								<span class="dmpp-status-badge dmpp-status-assigned">
									<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
									<?php esc_html_e( 'Healthy', 'autokit-publisher-panel' ); ?>
								</span>
								<?php if ( ! empty( $dmpp_item['health']['duplicate_placement'] ) ) : ?>
									<div class="dmpp-row-meta">
										<?php esc_html_e( 'Multiple [my_autokit_widget] placements detected — keep only one.', 'autokit-publisher-panel' ); ?>
									</div>
								<?php endif; ?>
							<?php else : ?>
								<span class="dmpp-status-badge dmpp-status-unapproved">
									<span class="dashicons dashicons-warning" aria-hidden="true"></span>
									<?php esc_html_e( 'Missing Materials Section', 'autokit-publisher-panel' ); ?>
								</span>
								<div class="dmpp-row-meta">
									<?php esc_html_e( 'Create a Materials, Supplies, or What You Need section (or place [my_autokit_widget]).', 'autokit-publisher-panel' ); ?>
								</div>
							<?php endif; ?>
						</td>
						<td class="dmpp-actions-cell">
							<?php if ( 'assigned' === $dmpp_item['cart_status'] ) : ?>
								<a
									href="<?php echo esc_url( $dmpp_item['preview_url'] ); ?>"
									target="_blank"
									rel="noopener noreferrer"
									class="button button-primary button-small dmpp-preview-cart-link"
								>
									<?php esc_html_e( 'Preview Cart', 'autokit-publisher-panel' ); ?>
								</a>
							<?php endif; ?>
							<button
								type="button"
								class="button button-small dmpp-check-cart-btn"
								data-post-id="<?php echo esc_attr( (string) $dmpp_item['post_id'] ); ?>"
							>
								<?php esc_html_e( 'Check Cart', 'autokit-publisher-panel' ); ?>
							</button>
							<div class="dmpp-row-feedback" aria-live="polite"></div>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description dmpp-table-footnote">
			<?php esc_html_e( 'Click Check Cart on any post or Check All to refresh cart assignment statuses.', 'autokit-publisher-panel' ); ?>
		</p>
	<?php endif; ?>
</section>
