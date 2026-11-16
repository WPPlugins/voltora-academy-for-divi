<?php
/**
 * Voltora Academy for Divi 
 * Uninstallation Purge Engine
 *
 * @package Voltora Academy for Divi
 * @textdomain voltora-academy-for-divi
 */

// 1. Strict Security Gate: If uninstall is not called by WordPress, abort immediately.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

/**
 * =====================================================================================
 * USER ROLES PURGE MATRIX
 * =====================================================================================
 */
$dp_lms_roles_engine = wp_roles();
if ( is_object( $dp_lms_roles_engine ) ) {
	$dp_lms_roles_engine->remove_role( 'dp_teacher' );
	$dp_lms_roles_engine->remove_role( 'dp_student' );
}

/**
 * =====================================================================================
 * DATABASE SCHEMAS PURGE MATRIX
 * =====================================================================================
 */
$dp_lms_tables = array(
	'dp_lms_audit_log',
	'dp_lms_categories',
	'dp_lms_courses',
	'dp_lms_enrollments',
	'dp_lms_grades',
	'dp_lms_modules',
	'dp_lms_progress_history',
	'dp_lms_questions',
	'dp_lms_quiz_submissions',
);

// Prevent foreign key constraint checks from interrupting the sequence drop.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( 'SET FOREIGN_KEY_CHECKS = 0;' );

foreach ( $dp_lms_tables as $dp_lms_table_suffix ) {
	$dp_lms_absolute_table_name = $wpdb->prefix . $dp_lms_table_suffix;

	// Human-Review Requirement: Verify the table physically exists before calling DROP.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$dp_lms_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $dp_lms_absolute_table_name ) );

	if ( $dp_lms_table_exists === $dp_lms_absolute_table_name ) {
		// Validated drop sequence execution.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $dp_lms_absolute_table_name ) );
	}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( 'SET FOREIGN_KEY_CHECKS = 1;' );
/**
 * =====================================================================================
 * OPTIONS CLEANUP
 * =====================================================================================
 */
delete_option( 'dp_lms_settings' );
delete_option( 'dp_lms_version' );
delete_option( 'voltora_lms_pages_provisioned' );

$dp_lms_tracked_page_ids = get_option( 'voltora_lms_created_page_ids', array() );

if ( is_array( $dp_lms_tracked_page_ids ) && ! empty( $dp_lms_tracked_page_ids ) ) {
	foreach ( $dp_lms_tracked_page_ids as $dp_lms_page_id ) {
		$dp_lms_page_id = intval( $dp_lms_page_id );
		if ( $dp_lms_page_id > 0 ) {
			wp_delete_post( $dp_lms_page_id, true );
		}
	}
} else {
	// Fallback fallback to path validation if the options tracking array was cleared or missing
	$dp_lms_slugs_to_purge = array( 'register', 'welcome', 'courses' );
	foreach ( $dp_lms_slugs_to_purge as $dp_lms_slug ) {
		$dp_lms_page = get_page_by_path( $dp_lms_slug, OBJECT, 'page' );

		if ( $dp_lms_page instanceof WP_Post ) {
			wp_delete_post( $dp_lms_page->ID, true );
		}
	}
}

delete_option( 'voltora_lms_created_page_ids' );

flush_rewrite_rules();