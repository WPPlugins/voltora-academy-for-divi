<?php
/**
 * Enrollment service.
 *
 * Handles LMS student registration and course enrollment operations.
 *
 * @package VoltoraAcademy
 */

namespace Voltora\Academy\Services;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles LMS student registration and course enrollment operations.
 */
class EnrollmentService {

	/**
	 * Database table name for enrollments.
	 *
	 * @var string
	 */
	private string $table_name;

	/**
	 * Initialize the enrollment service.
	 */
	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'dp_lms_enrollments';
	}

	/**
	 * Register user + optional enrollment (used by legacy path).
	 *
	 * @param array $payload Registration and optional enrollment data.
	 */
	public function register_lms_student( $payload ) {
		if ( email_exists( $payload['user_email'] ) ) {
			return new \WP_Error( 'dp_lms_email_exists', __( 'This email is already registered. Please log in to continue.', 'voltora-academy-for-divi' ) );
		}
		$user_id = wp_insert_user(
			array(
				'user_login' => $payload['user_email'],
				'user_email' => $payload['user_email'],
				'user_pass'  => $payload['user_pass'],
				'role'       => 'dp_student',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		// Legacy (no-JS) register form. Same hooks as the AJAX handler in includes/renderers/register.php.
		$course_id = ! empty( $payload['course_id'] ) ? absint( $payload['course_id'] ) : 0;
		if ( $course_id && apply_filters( 'dp_lms_can_enroll_from_request', true, $course_id, $user_id, 'legacy_register' ) ) {
			$this->enroll_student( $user_id, $course_id );
			do_action( 'dp_lms_after_request_enrollment', $course_id, $user_id, 'legacy_register' );
		}

		return $user_id;
	}

	/**
	 * Core enrollment method — this is what actually inserts into dp_lms_enrollments.
	 *
	 * @param int $user_id   WordPress user ID.
	 * @param int $course_id LMS course ID.
	 * @return true|WP_Error True on success, or an error on failure.
	 */
	public function enroll_student( $user_id, $course_id ) {
		global $wpdb;

		$user_id   = intval( $user_id );
		$course_id = intval( $course_id );

		if ( ! $user_id || ! $course_id ) {
			return new WP_Error( 'invalid_ids', 'Invalid user or course ID' );
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		// Prevent duplicate enrollments.
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE student_id = %d AND course_id = %d',
				$this->table_name,
				$user_id,
				$course_id
			)
		);

		if ( $exists ) {
			return new WP_Error( 'already_enrolled', 'Student is already enrolled in this course' );
		}

		$result = $wpdb->insert(
			$this->table_name,
			array(
				'course_id'           => $course_id,
				'student_id'          => $user_id,
				'enrolled_at'         => current_time( 'mysql' ),
				'progress_percentage' => 0,
				'status'              => 'active',
			),
			array( '%d', '%d', '%s', '%d', '%s' )
		);
		// phpcs:enable

		return true;
	}
	/**
	 * Check if a student is enrolled in a specific course.
	 * Used by course-hub.php and other renderers.
	 *
	 * @param int $user_id   WordPress user ID.
	 * @param int $course_id LMS course ID.
	 * @return bool
	 */
	public function is_student_enrolled( $user_id, $course_id ) {
		global $wpdb;

		$user_id   = absint( $user_id );
		$course_id = absint( $course_id );

		if ( ! $user_id || ! $course_id ) {
			return false;
		}

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM %i 
                 WHERE student_id = %d AND course_id = %d 
                 AND status IN ( 'active', 'completed' )
                 LIMIT 1",
				$this->table_name,
				$user_id,
				$course_id
			)
		);
        // phpcs:enable

		return (bool) $exists;
	}

	/**
	 * Retrieve an enrollment by its ID.
	 *
	 * @param int $enrollment_id Enrollment ID.
	 * @return object|null Enrollment record, or null if not found.
	 */
	public function get_enrollment( $enrollment_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE id = %d',
				$this->table_name,
				intval( $enrollment_id )
			)
		);
		// phpcs:enable
		return $row;
	}

	/**
	 * Retrieve all enrollments for a user.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return object[] Enrollment records.
	 */
	public function get_user_enrollments( $user_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE student_id = %d ORDER BY enrolled_at DESC',
				$this->table_name,
				intval( $user_id )
			)
		);
		// phpcs:enable
		return $results;
	}

	/**
	 * Retrieve all enrollments for a course.
	 *
	 * @param int $course_id LMS course ID.
	 * @return object[] Enrollment records.
	 */
	public function get_course_enrollments( $course_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE course_id = %d ORDER BY enrolled_at DESC',
				$this->table_name,
				intval( $course_id )
			)
		);
		// phpcs:enable
		return $results;
	}
}

// Backward compatibility alias (important for legacy code in voltora-academy-for-divi.php).
if ( ! class_exists( 'DP_LMS_EnrollmentService' ) ) {
	class_alias( 'Voltora\Academy\Services\EnrollmentService', 'DP_LMS_EnrollmentService' );
}
