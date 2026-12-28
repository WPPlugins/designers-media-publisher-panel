<?php
/**
 * Shared admin header, notices, and tab navigation.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="dmpp-header-bar">
	<div>
		<h1><?php esc_html_e( 'AutoKit for Crochet Patterns', 'autokit-publisher-panel' ); ?></h1>
	</div>
	<div class="dmpp-header-status">
		<?php if ( $is_unapproved ) : ?>
			<span class="dmpp-pill dmpp-pill-inactive">
				<span class="dashicons dashicons-lock" aria-hidden="true"></span>
				<?php echo $is_paused ? esc_html__( 'Integration Paused', 'autokit-publisher-panel' ) : esc_html__( 'Not Onboarded', 'autokit-publisher-panel' ); ?>
			</span>
		<?php elseif ( $is_enabled ) : ?>
			<span class="dmpp-pill dmpp-pill-active">
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Integration Active', 'autokit-publisher-panel' ); ?>
			</span>
		<?php else : ?>
			<span class="dmpp-pill dmpp-pill-inactive">
				<span class="dashicons dashicons-minus" aria-hidden="true"></span>
				<?php esc_html_e( 'Integration Disabled', 'autokit-publisher-panel' ); ?>
			</span>
		<?php endif; ?>
	</div>
</div>

<?php if ( $is_unapproved && 'not_approved' !== $notice ) : ?>
	<div class="notice notice-warning">
		<p>
			<?php echo esc_html( DMPP_Cart_Tracker::get_unapproved_notice_text() ); ?>
			<?php if ( ! $is_paused ) : ?>
				<a href="<?php echo esc_url( DMPP_APPLICATION_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-small" style="margin-left: 8px;">
					<?php esc_html_e( 'Start Onboarding', 'autokit-publisher-panel' ); ?> &#8599;
				</a>
			<?php endif; ?>
		</p>
	</div>
<?php endif; ?>

<?php if ( 'enabled' === $notice ) : ?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'AutoKit integration has been enabled and is now active on your eligible pattern posts.', 'autokit-publisher-panel' ); ?></p>
	</div>
<?php elseif ( 'disabled' === $notice ) : ?>
	<div class="notice notice-info is-dismissible">
		<p><?php esc_html_e( 'AutoKit integration has been disabled.', 'autokit-publisher-panel' ); ?></p>
	</div>
<?php elseif ( 'recheck_approved' === $notice ) : ?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Your site is ready and AutoKit integration has been enabled on your eligible pattern posts.', 'autokit-publisher-panel' ); ?></p>
	</div>
<?php elseif ( 'not_approved' === $notice ) : ?>
	<div class="notice notice-warning is-dismissible">
		<p>
			<?php echo esc_html( DMPP_Cart_Tracker::get_unapproved_notice_text() ); ?>
			<?php if ( ! $is_paused ) : ?>
				<a href="<?php echo esc_url( DMPP_APPLICATION_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-small" style="margin-left: 8px;">
					<?php esc_html_e( 'Start Onboarding', 'autokit-publisher-panel' ); ?> &#8599;
				</a>
			<?php endif; ?>
		</p>
	</div>
<?php elseif ( 'no_posts' === $notice ) : ?>
	<div class="notice notice-warning is-dismissible">
		<p><?php esc_html_e( 'No eligible published posts found. Please publish a post first before enabling AutoKit integration.', 'autokit-publisher-panel' ); ?></p>
	</div>
<?php elseif ( 'approval_error' === $notice ) : ?>
	<div class="notice notice-error is-dismissible">
		<p><?php esc_html_e( 'Unable to check your site status right now. Please try again in a moment.', 'autokit-publisher-panel' ); ?></p>
	</div>
<?php elseif ( 'reset' === $notice ) : ?>
	<div class="notice notice-warning is-dismissible">
		<p><?php esc_html_e( 'All AutoKit settings have been reset to their default values (integration disabled).', 'autokit-publisher-panel' ); ?></p>
	</div>
<?php endif; ?>

<?php settings_errors(); ?>

<h2 class="nav-tab-wrapper dmpp-nav-tabs">
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . DMPP_PLUGIN_SLUG . '&tab=dashboard' ) ); ?>"
		class="nav-tab <?php echo 'dashboard' === $active_tab ? 'nav-tab-active' : ''; ?>">
		<?php esc_html_e( 'Dashboard', 'autokit-publisher-panel' ); ?>
	</a>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=dmpp-posts' ) ); ?>"
		class="nav-tab <?php echo 'posts' === $active_tab ? 'nav-tab-active' : ''; ?>">
		<?php esc_html_e( 'Cart Status', 'autokit-publisher-panel' ); ?>
	</a>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=dmpp-exclusions' ) ); ?>"
		class="nav-tab <?php echo 'exclusions' === $active_tab ? 'nav-tab-active' : ''; ?>">
		<?php esc_html_e( 'Widget Excludes', 'autokit-publisher-panel' ); ?>
	</a>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=dmpp-diagnostics' ) ); ?>"
		class="nav-tab <?php echo 'diagnostics' === $active_tab ? 'nav-tab-active' : ''; ?>">
		<?php esc_html_e( 'Diagnostics', 'autokit-publisher-panel' ); ?>
	</a>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=dmpp-faq' ) ); ?>"
		class="nav-tab <?php echo 'faq' === $active_tab ? 'nav-tab-active' : ''; ?>">
		<?php esc_html_e( 'Help & FAQ', 'autokit-publisher-panel' ); ?>
	</a>
	<a href="<?php echo esc_url( DMPP_PORTAL_URL ); ?>" target="_blank" rel="noopener noreferrer" class="nav-tab">
		<?php esc_html_e( 'Publisher Portal', 'autokit-publisher-panel' ); ?> &#8599;
	</a>
</h2>
