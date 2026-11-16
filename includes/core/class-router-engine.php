<?php
/**
 * Voltora Academy for Divi
 * Custom Virtual Router Engine (High Performance, No CPTs)
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles virtual LMS route registration and request context validation.
 */
class DP_LMS_Router_Engine {

	/**
	 * Wire up core routing mechanics safely on WordPress initialization hooks.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_virtual_lms_routes' ) );
		add_filter( 'query_vars', array( $this, 'whitelist_lms_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'enforce_clean_virtual_context' ) );
	}
	/**
	 * Register clean custom rewrite rules that map directly to the parent catalog page wrapper.
	 */
	public function register_virtual_lms_routes() {
		add_rewrite_rule(
			'^courses/([^/]+)/lessons/([^/]+)/?',
			'index.php?pagename=courses&dp_lms_course_target=$matches[1]&dp_lms_lesson_target=$matches[2]',
			'top'
		);
		add_rewrite_rule(
			'^courses/([^/]+)/?',
			'index.php?pagename=courses&dp_lms_course_target=$matches[1]',
			'top'
		);
	}

	/**
	 * Whitelist dynamic query parameters to prevent core parsing drops.
	 *
	 * @param array $vars Registered query variables.
	 * @return array Updated query variables.
	 */
	public function whitelist_lms_query_vars( $vars ) {
		$vars[] = 'dp_lms_course_target';
		$vars[] = 'dp_lms_lesson_target';
		return $vars;
	}

	/**
	 * Validate requested routes early in the execution flow to prevent 404 status errors.
	 */
	public function enforce_clean_virtual_context() {
		if ( is_admin() ) {
			return;
		}
		$course_slug = get_query_var( 'dp_lms_course_target' );
		if ( empty( $course_slug ) ) {
			return;
		}
		$course_slug = sanitize_title( $course_slug );
		if ( class_exists( 'DP_LMS_CourseRepository' ) ) {
			$course_repo = new \DP_LMS_CourseRepository();
			if ( ! $course_repo->get_course_by_slug( $course_slug ) ) {
				return;
			}
		}
		global $wp_query;
		$wp_query->is_404  = false;
		$wp_query->is_page = true;
		status_header( 200 );
	}
}
new DP_LMS_Router_Engine();
