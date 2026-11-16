<?php
/**
 * Voltora Academy for Divi
 * Pure Native Divi 5 Plugin Activation & Page Scaffolding Bootstrapper
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation and initial LMS page provisioning.
 */
class DP_LMS_Plugin_Activator {

	/**
	 * Run the installation routines to provision core application canvas layouts.
	 */
	public static function activate() {
		// Pure native Divi 5 block assignment syntax (zero legacy shortcodes).
		self::provision_native_lms_page(
			'courses',
			__( 'Courses', 'voltora-academy-for-divi' ),
			'<!-- wp:divi/section --><!-- wp:divi/row --><!-- wp:divi/column --><!-- wp:divi/dp_lms_course_catalog /--><!-- /wp:divi/column --><!-- /wp:divi/row --><!-- /wp:divi/section -->'
		);

		self::provision_native_lms_page(
			'course-hub',
			__( 'Course Hub', 'voltora-academy-for-divi' ),
			'<!-- wp:divi/section --><!-- wp:divi/row --><!-- wp:divi/column --><!-- wp:divi/dp_lms_course_hub /--><!-- /wp:divi/column --><!-- /wp:divi/row --><!-- /wp:divi/section -->'
		);

		self::provision_native_lms_page(
			'welcome',
			__( 'Welcome', 'voltora-academy-for-divi' ),
			'<!-- wp:divi/section --><!-- wp:divi/row --><!-- wp:divi/column --><!-- wp:divi/dp_lms_welcome /--><!-- /wp:divi/column --><!-- /wp:divi/row --><!-- /wp:divi/section -->'
		);
	}

	/**
	 * Safely provisions an individual page configuration block if not already existing.
	 *
	 * @param string $slug    The page slug.
	 * @param string $title   The page title.
	 * @param string $content The page content.
	 */
	private static function provision_native_lms_page( $slug, $title, $content ) {
		$page_check = get_page_by_path( $slug, OBJECT, 'page' );

		if ( ! $page_check ) {
			wp_insert_post(
				array(
					'post_title'   => $title,
					'post_name'    => $slug,
					'post_content' => $content,
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
		}
	}
}
