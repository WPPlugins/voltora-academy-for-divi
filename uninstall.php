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

// 2. Shared-data guard: keep everything when another Voltora Academy plugin is installed.
// Courses, students and grades live in tables, options, roles and pages shared by every Voltora Academy
// plugin, so deleting this plugin must not remove them while another one is installed. The other plugin
// is found by the Text Domain in its plugin header (not by folder name, so a renamed folder still counts),
// installed or active. With no other Voltora Academy plugin installed, the full cleanup below runs unchanged.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
foreach ( get_plugins() as $dp_lms_installed_file => $dp_lms_installed_data ) {
	if ( WP_UNINSTALL_PLUGIN !== $dp_lms_installed_file && 0 === strpos( (string) $dp_lms_installed_data['TextDomain'], 'voltora-academy' ) ) {
		return;
	}
}

global $wpdb;

/**
 * =====================================================================================
 * USER ROLES PURGE MATRIX
 * =====================================================================================
 */
// Take the Teacher and Student roles off every user first. User accounts and their other roles are kept.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$dp_lms_role_user_ids = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND ( meta_value LIKE %s OR meta_value LIKE %s )",
		$wpdb->get_blog_prefix() . 'capabilities',
		'%' . $wpdb->esc_like( '"dp_teacher"' ) . '%',
		'%' . $wpdb->esc_like( '"dp_student"' ) . '%'
	)
);
foreach ( $dp_lms_role_user_ids as $dp_lms_role_user_id ) {
	$dp_lms_role_user = new WP_User( absint( $dp_lms_role_user_id ) );
	$dp_lms_role_user->remove_role( 'dp_teacher' );
	$dp_lms_role_user->remove_role( 'dp_student' );
}

$dp_lms_roles_engine = wp_roles();
if ( is_object( $dp_lms_roles_engine ) ) {
	$dp_lms_roles_engine->remove_role( 'dp_teacher' );
	$dp_lms_roles_engine->remove_role( 'dp_student' );
}

// Custom capability granted to the administrator role (voltora-academy-for-divi.php:1928-1931).
$dp_lms_admin_role = get_role( 'administrator' );
if ( $dp_lms_admin_role ) {
	$dp_lms_admin_role->remove_cap( 'manage_dp_lms_courses' );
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
delete_option( 'dp_lms_roles_version' );
delete_option( 'voltora_lms_pages_provisioned' );
delete_option( 'dp_lms_flush_rewrite_rules' );
delete_option( 'dp_lms_core_db_version' );

// Delete only the pages this plugin recorded when it created them.
$dp_lms_tracked_page_ids = get_option( 'voltora_lms_created_page_ids', array() );

// Never delete a page WooCommerce uses (My Account, Shop, Cart, Checkout, Terms), even if it is tracked.
$dp_lms_protected_page_ids = array();
foreach ( array( 'myaccount', 'shop', 'cart', 'checkout', 'terms' ) as $dp_lms_wc_page ) {
	$dp_lms_protected_page_ids[] = absint( get_option( 'woocommerce_' . $dp_lms_wc_page . '_page_id' ) );
}

if ( is_array( $dp_lms_tracked_page_ids ) && ! empty( $dp_lms_tracked_page_ids ) ) {
	foreach ( $dp_lms_tracked_page_ids as $dp_lms_page_id ) {
		$dp_lms_page_id = intval( $dp_lms_page_id );
		if ( $dp_lms_page_id > 0 && ! in_array( $dp_lms_page_id, $dp_lms_protected_page_ids, true ) ) {
			wp_delete_post( $dp_lms_page_id, true );
		}
	}
}

delete_option( 'voltora_lms_created_page_ids' );
delete_option( 'voltora_lms_reused_page_ids' );

// Plugin transients: dp_lms_admin_notice and any other dp_lms_* transient, with their timeout rows.
delete_transient( 'dp_lms_admin_notice' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_dp_lms_' ) . '%', $wpdb->esc_like( '_transient_timeout_dp_lms_' ) . '%' ) );

// Plugin user meta (dp_lms_*, _dp_lms_*). WordPress user accounts are kept.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s OR meta_key LIKE %s", $wpdb->esc_like( 'dp_lms_' ) . '%', $wpdb->esc_like( '_dp_lms_' ) . '%' ) );

// Plugin object-cache group (persistent object caches only).
if ( function_exists( 'wp_cache_flush_group' ) && wp_cache_supports( 'flush_group' ) ) {
	wp_cache_flush_group( 'voltora_academy' );
}

flush_rewrite_rules();