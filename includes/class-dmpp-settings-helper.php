<?php
/**
 * Settings, sanitization, and front-end eligibility helper.
 *
 * @package DesignersMediaPublisherPanel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides centralized access to plugin settings, sanitization, and exclusion matching.
 *
 * @since 2.1.0
 */
class DMPP_Settings_Helper {

	/**
	 * Return default plugin settings.
	 *
	 * Integration starts disabled so no external requests are made until
	 * an approved publisher explicitly enables it.
	 *
	 * @return array
	 */
	public static function get_default_settings() {
		return array(
			'enabled'              => false,
			'excluded_urls'        => '',
			'excluded_categories'  => array(),
			'disable_admin_widget' => false,
			'enable_debug_comment' => false,
		);
	}

	/**
	 * Retrieve merged plugin settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( DMPP_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$merged = wp_parse_args( $saved, self::get_default_settings() );
		if ( ! is_array( $merged['excluded_categories'] ) ) {
			$merged['excluded_categories'] = array();
		}

		return $merged;
	}

	/**
	 * Return eligible post types (standard single posts only by default).
	 *
	 * @return array
	 */
	public static function get_eligible_post_types() {
		/**
		 * Filter the post types eligible for AutoKit integration and approval checks.
		 *
		 * @param array $post_types List of eligible post type slugs.
		 */
		$post_types = (array) apply_filters( 'dmpp_eligible_post_types', array( 'post' ) );
		$post_types = array_values( array_unique( array_filter( array_map( 'sanitize_key', $post_types ) ) ) );

		if ( empty( $post_types ) ) {
			$post_types = array( 'post' );
		}

		return $post_types;
	}

	/**
	 * Sanitize newline-separated URL/slug/ID rule lists.
	 *
	 * @param string $raw_rules Raw textarea input.
	 * @return string
	 */
	private static function sanitize_rule_lines( $raw_rules ) {
		$lines       = preg_split( '/\r\n|\r|\n/', (string) $raw_rules );
		$clean_lines = array();
		if ( is_array( $lines ) ) {
			foreach ( $lines as $line ) {
				$trimmed = sanitize_text_field( trim( $line ) );
				if ( '' !== $trimmed ) {
					$clean_lines[] = $trimmed;
				}
			}
		}

		return implode( "\n", array_values( array_unique( $clean_lines ) ) );
	}

	/**
	 * Sanitize plugin settings before saving.
	 *
	 * Supports section-scoped forms so saving one admin page does not overwrite
	 * settings managed on another admin page.
	 *
	 * @param mixed $input Raw submitted settings array.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$current = self::get_settings();

		$section = isset( $input['_section'] ) ? sanitize_key( $input['_section'] ) : 'all';

		$enabled = isset( $input['enabled'] )
			? ( '1' === (string) $input['enabled'] || true === $input['enabled'] )
			: ! empty( $current['enabled'] );

		if ( class_exists( 'DMPP_Cart_Tracker' ) && DMPP_Cart_Tracker::is_site_unapproved() ) {
			$enabled = false;
		}

		$excluded_urls        = $current['excluded_urls'];
		$excluded_categories  = $current['excluded_categories'];
		$disable_admin_widget = ! empty( $current['disable_admin_widget'] );
		$enable_debug_comment = ! empty( $current['enable_debug_comment'] );

		if ( 'all' === $section || 'exclusions' === $section ) {
			$excluded_urls = self::sanitize_rule_lines( isset( $input['excluded_urls'] ) ? (string) $input['excluded_urls'] : '' );

			$clean_categories = array();
			if ( isset( $input['excluded_categories'] ) && is_array( $input['excluded_categories'] ) ) {
				$clean_categories = array_values(
					array_unique(
						array_filter(
							array_map( 'absint', $input['excluded_categories'] )
						)
					)
				);
			}
			$excluded_categories  = $clean_categories;
			$disable_admin_widget = isset( $input['disable_admin_widget'] ) && ( '1' === (string) $input['disable_admin_widget'] || true === $input['disable_admin_widget'] );
		}

		if ( 'all' === $section || 'diagnostics' === $section ) {
			$enable_debug_comment = ! empty( $input['enable_debug_comment'] );
		}

		return array(
			'enabled'              => $enabled,
			'excluded_urls'        => $excluded_urls,
			'excluded_categories'  => $excluded_categories,
			'disable_admin_widget' => $disable_admin_widget,
			'enable_debug_comment' => $enable_debug_comment,
		);
	}

	/**
	 * Match a post or current request URI against newline-separated URL/slug/ID rules.
	 *
	 * @param int    $post_id    Post ID (or 0 for non-singular requests).
	 * @param string $rules_text Raw newline-separated rules.
	 * @return bool
	 */
	private static function matches_url_rules( $post_id, $rules_text ) {
		$rules_text = trim( (string) $rules_text );
		if ( '' === $rules_text ) {
			return false;
		}

		$rules = preg_split( '/\r\n|\r|\n/', $rules_text );
		if ( ! is_array( $rules ) || empty( $rules ) ) {
			return false;
		}

		$post_id        = absint( $post_id );
		$permalink      = $post_id > 0 ? (string) get_permalink( $post_id ) : '';
		$permalink_path = '' !== $permalink ? untrailingslashit( strtolower( rawurldecode( (string) wp_parse_url( $permalink, PHP_URL_PATH ) ) ) ) : '';
		$post_slug      = $post_id > 0 ? strtolower( rawurldecode( (string) get_post_field( 'post_name', $post_id ) ) ) : '';
		$request_uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$request_path   = untrailingslashit( strtolower( rawurldecode( (string) wp_parse_url( $request_uri, PHP_URL_PATH ) ) ) );
		$site_host      = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		foreach ( $rules as $rule ) {
			$rule = trim( (string) $rule );
			if ( '' === $rule ) {
				continue;
			}

			// Numeric post ID match.
			if ( ctype_digit( $rule ) ) {
				if ( $post_id > 0 && (int) $rule === (int) $post_id ) {
					return true;
				}
				continue;
			}

			$rule_lower = strtolower( $rule );

			// Normalize full URLs, scheme-less domain URLs (e.g. example.com/post/), and relative paths.
			if ( 0 === strpos( $rule_lower, 'http://' ) || 0 === strpos( $rule_lower, 'https://' ) ) {
				$rule_path = (string) wp_parse_url( $rule_lower, PHP_URL_PATH );
			} elseif ( '' !== $site_host && ( 0 === strpos( $rule_lower, $site_host . '/' ) || $rule_lower === $site_host ) ) {
				$rule_path = (string) wp_parse_url( 'https://' . $rule_lower, PHP_URL_PATH );
			} else {
				$rule_path = (string) wp_parse_url( $rule_lower, PHP_URL_PATH );
			}

			$rule_path = untrailingslashit( rawurldecode( $rule_path ) );
			if ( '' === $rule_path ) {
				continue;
			}

			// Wildcard match (e.g. /tutorials/*).
			if ( false !== strpos( $rule_path, '*' ) ) {
				$pattern_path = '/' . ltrim( $rule_path, '/' );
				if (
					( '' !== $permalink_path && fnmatch( $pattern_path, $permalink_path ) ) ||
					( '' !== $request_path && fnmatch( $pattern_path, $request_path ) )
				) {
					return true;
				}
				continue;
			}

			// Slug-only match (no slashes).
			if ( false === strpos( $rule_path, '/' ) && '' !== $post_slug && $rule_path === $post_slug ) {
				return true;
			}

			$normalized_rule = '/' . ltrim( $rule_path, '/' );
			if (
				( '' !== $permalink_path && $normalized_rule === $permalink_path ) ||
				( '' !== $request_path && $normalized_rule === $request_path )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether the given post matches any rule in Widget Excludes.
	 *
	 * @param int    $post_id       Current post ID.
	 * @param string $excluded_urls Raw newline-separated exclusion rules.
	 * @return bool
	 */
	public static function is_post_excluded_by_rules( $post_id, $excluded_urls ) {
		if ( $post_id <= 0 ) {
			return false;
		}

		return self::matches_url_rules( $post_id, $excluded_urls );
	}

	/**
	 * Check whether the given post belongs to an excluded category.
	 *
	 * @param int   $post_id             Current post ID.
	 * @param array $excluded_categories List of excluded category term IDs.
	 * @return bool
	 */
	public static function is_post_excluded_by_category( $post_id, $excluded_categories ) {
		if ( $post_id <= 0 || empty( $excluded_categories ) || ! is_array( $excluded_categories ) ) {
			return false;
		}

		$clean_ids = array_values( array_unique( array_filter( array_map( 'absint', $excluded_categories ) ) ) );
		if ( empty( $clean_ids ) ) {
			return false;
		}

		return has_category( $clean_ids, $post_id );
	}

	/**
	 * Determine whether the AutoKit script may load on the current front-end request.
	 *
	 * Loads only on eligible single posts while enforcing site approval and default/user exclusions.
	 *
	 * @return bool
	 */
	public static function should_load_frontend_script() {
		if ( is_admin() || is_feed() || is_customize_preview() || is_embed() || is_robots() || is_trackback() ) {
			return false;
		}

		if ( class_exists( 'DMPP_Cart_Tracker' ) && DMPP_Cart_Tracker::is_site_unapproved() ) {
			return false;
		}

		$settings = self::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}

		$post_id = get_queried_object_id();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Explicit admin cart preview flag.
		$is_cart_preview = isset( $_GET['dmpp_cart_preview'] ) && '1' === sanitize_key( wp_unslash( $_GET['dmpp_cart_preview'] ) ) && current_user_can( 'edit_posts' );

		// Optional: disable for logged-in editors/admins while editing or previewing.
		if ( ! $is_cart_preview && ! empty( $settings['disable_admin_widget'] ) && ( is_preview() || ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) ) ) {
			return false;
		}

		// Default exclusions: homepage, blog index, archives, taxonomy pages, search, 404, pages, and attachments.
		if ( is_front_page() || is_home() || is_category() || is_tag() || is_tax() || is_archive() || is_author() || is_date() || is_search() || is_404() || is_page() || is_attachment() ) {
			return false;
		}

		$eligible_post_types = self::get_eligible_post_types();
		if ( ! is_singular( $eligible_post_types ) ) {
			return false;
		}

		if ( $post_id <= 0 || ! in_array( get_post_type( $post_id ), $eligible_post_types, true ) ) {
			return false;
		}

		if ( $post_id > 0 && '1' === get_post_meta( $post_id, DMPP_META_DISABLE, true ) ) {
			return false;
		}

		if ( self::is_post_excluded_by_category( $post_id, $settings['excluded_categories'] ) ) {
			return false;
		}

		if ( self::is_post_excluded_by_rules( $post_id, $settings['excluded_urls'] ) ) {
			return false;
		}

		/**
		 * Filter whether the AutoKit script should be loaded on the current post.
		 *
		 * @param bool $should_load Whether to load the script.
		 * @param int  $post_id     Current queried post ID, or 0.
		 */
		return (bool) apply_filters( 'dmpp_should_load_script', true, $post_id );
	}
}
