<?php
/**
 * Per-post AutoKit exclusion meta box and Classic Editor cart health warning.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and saves the AutoKit Materials Cart post editor meta box
 * and displays Cart Health warnings in the Classic Editor.
 *
 * @since 2.1.0
 */
class DMPP_Metabox {

	/**
	 * Register the per-post AutoKit exclusion meta box on eligible post types.
	 */
	public function register_metabox() {
		add_meta_box(
			'dmpp-post-settings',
			__( 'AutoKit Materials Cart', 'autokit-publisher-panel' ),
			array( $this, 'render_metabox' ),
			DMPP_Settings_Helper::get_eligible_post_types(),
			'side',
			'default'
		);
	}

	/**
	 * Render the per-post AutoKit exclusion meta box and Cart Health status.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function render_metabox( $post ) {
		wp_nonce_field( 'dmpp_save_post_meta', 'dmpp_post_meta_nonce' );
		$disabled = '1' === get_post_meta( $post->ID, DMPP_META_DISABLE, true );
		$health   = DMPP_Cart_Tracker::check_post_cart_health( $post->ID );
		?>
		<p>
			<label for="dmpp-disable-autokit">
				<input type="checkbox" id="dmpp-disable-autokit" name="dmpp_disable_autokit" value="1" <?php checked( $disabled ); ?> />
				<?php esc_html_e( 'Disable AutoKit widget on this post', 'autokit-publisher-panel' ); ?>
			</label>
		</p>
		<p class="description">
			<?php esc_html_e( 'Prevents the AutoKit materials cart from appearing on this post.', 'autokit-publisher-panel' ); ?>
		</p>
		<?php if ( ! $disabled ) : ?>
			<hr style="margin: 12px 0;" />
			<p style="margin: 0 0 6px;">
				<strong><?php esc_html_e( 'Cart Health:', 'autokit-publisher-panel' ); ?></strong>
				<?php if ( ! empty( $health['healthy'] ) ) : ?>
					<span style="color: #007017; font-weight: 600;">
						<?php esc_html_e( 'Healthy', 'autokit-publisher-panel' ); ?>
					</span>
				<?php else : ?>
					<span style="color: #996800; font-weight: 600;">
						<?php esc_html_e( 'Warning', 'autokit-publisher-panel' ); ?>
					</span>
				<?php endif; ?>
			</p>
			<?php if ( empty( $health['healthy'] ) ) : ?>
				<div style="background: #fcf9e8; border-left: 3px solid #dba617; padding: 8px 10px; font-size: 12px; line-height: 1.45; color: #3c434a;">
					<?php echo esc_html( $health['message'] ); ?>
				</div>
			<?php else : ?>
				<p class="description" style="margin: 0;">
					<?php echo esc_html( $health['message'] ); ?>
				</p>
				<?php if ( ! empty( $health['duplicate_placement'] ) ) : ?>
					<div style="background: #fcf9e8; border-left: 3px solid #dba617; padding: 8px 10px; margin-top: 8px; font-size: 12px; line-height: 1.45; color: #3c434a;">
						<?php esc_html_e( 'Warning: Multiple [my_autokit_widget] placements were found in this post. Please keep only one.', 'autokit-publisher-panel' ); ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>
		<?php
	}

	/**
	 * Display a prominent Cart Health warning notice in the Classic Editor
	 * when a post is missing a Materials heading.
	 */
	public function render_classic_editor_warning() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, DMPP_Settings_Helper::get_eligible_post_types(), true ) ) {
			return;
		}

		// Skip in Block Editor (Gutenberg) if active; the metabox still displays the warning there.
		if ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}

		global $post;
		if ( ! $post instanceof WP_Post || 'auto-draft' === $post->post_status || '' === trim( (string) $post->post_content ) ) {
			return;
		}

		if ( '1' === get_post_meta( $post->ID, DMPP_META_DISABLE, true ) ) {
			return;
		}

		$health = DMPP_Cart_Tracker::check_post_cart_health( $post->ID );
		if ( ! empty( $health['healthy'] ) ) {
			return;
		}
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'AutoKit Cart Health Warning:', 'autokit-publisher-panel' ); ?></strong>
				<?php echo esc_html( $health['message'] ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Save per-post AutoKit exclusion meta.
	 *
	 * @param int $post_id Saved post ID.
	 */
	public function save_metabox( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['dmpp_post_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dmpp_post_meta_nonce'] ) ), 'dmpp_save_post_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['dmpp_disable_autokit'] ) ) {
			update_post_meta( $post_id, DMPP_META_DISABLE, '1' );
		} else {
			delete_post_meta( $post_id, DMPP_META_DISABLE );
		}
	}

	/**
	 * Render the Classic Editor toolbar button to insert [my_autokit_widget].
	 *
	 * @param string $editor_id Editor instance ID.
	 */
	public function render_classic_editor_button( $editor_id ) {
		if ( 'content' !== $editor_id || ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, DMPP_Settings_Helper::get_eligible_post_types(), true ) ) {
			return;
		}

		if ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}
		?>
		<button type="button" id="dmpp-insert-widget-btn" class="button dmpp-insert-widget-btn" data-editor="<?php echo esc_attr( $editor_id ); ?>" style="display: inline-flex; align-items: center; gap: 5px;">
			<span class="dashicons dashicons-cart" style="font-size: 16px; width: 16px; height: 16px; line-height: 1; margin: 0;" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Insert AutoKit Widget', 'autokit-publisher-panel' ); ?></span>
		</button>
		<?php
	}

	/**
	 * Enqueue Classic Editor helper script for [my_autokit_widget] placement.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_classic_editor_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) || ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, DMPP_Settings_Helper::get_eligible_post_types(), true ) ) {
			return;
		}

		if ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}

		$classic_js_path = DMPP_PLUGIN_DIR . 'assets/classic-editor.js';
		$classic_js_ver  = file_exists( $classic_js_path ) ? (string) filemtime( $classic_js_path ) : DMPP_VERSION;

		wp_enqueue_script(
			'dmpp-classic-editor',
			DMPP_PLUGIN_URL . 'assets/classic-editor.js',
			array(),
			$classic_js_ver,
			true
		);

		wp_localize_script(
			'dmpp-classic-editor',
			'dmppClassicEditorConfig',
			array(
				'shortcode'        => '[my_autokit_widget]',
				'duplicateWarning' => __( 'AutoKit Widget placement ([my_autokit_widget]) is already in this post. Only one placement shortcode is allowed per post.', 'autokit-publisher-panel' ),
			)
		);
	}

	/**
	 * Enqueue the AutoKit Widget Gutenberg block script in the Block Editor.
	 */
	public function enqueue_block_editor_assets() {
		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( $screen && ! in_array( $screen->post_type, DMPP_Settings_Helper::get_eligible_post_types(), true ) ) {
				return;
			}
		}

		$block_js_path = DMPP_PLUGIN_DIR . 'assets/block-editor.js';
		$block_js_ver  = file_exists( $block_js_path ) ? (string) filemtime( $block_js_path ) : DMPP_VERSION;

		wp_enqueue_script(
			'dmpp-block-editor',
			DMPP_PLUGIN_URL . 'assets/block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-data', 'wp-components', 'wp-i18n' ),
			$block_js_ver,
			true
		);
	}
}
