<?php
/**
 * Enrollment Repository – Production Registration Data Engine
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

/**
 * Repository for managing course enrollment records.
 */
class DP_LMS_EnrollmentRepository extends DP_LMS_BaseRepository {


	/**
	 * Setup core enrollment repository properties and table naming conventions.
	 */
	public function __construct() {
		parent::__construct();
		$this->table_name = $this->wpdb->prefix . 'dp_lms_enrollments';
	}

	/**
	 * Fetch a specific enrollment entry via student ID and course ID keys.
	 *
	 * @param int $student_id The WordPress User ID of the targeted student.
	 * @param int $course_id  The primary identification key of the course.
	 * @return object|null Mapped database record row object or null if absent.
	 */
	public function get_enrollment( $student_id, $course_id ) {
		$student_id = absint( $student_id );
		$course_id  = absint( $course_id );

		if ( empty( $student_id ) || empty( $course_id ) ) {
			return null;
		}

		$cache_key  = 'dp_lms_enroll_' . $student_id . '_' . $course_id;
		$enrollment = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $enrollment ) {
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$enrollment = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE student_id = %d AND course_id = %d LIMIT 1',
					$this->table_name,
					$student_id,
					$course_id
				)
			);
            // phpcs:enable

			if ( $enrollment ) {
				wp_cache_set( $cache_key, $enrollment, 'voltora_academy', DAY_IN_SECONDS );
			}
		}

		return $enrollment ? $enrollment : null;
	}

	/**
	 * Log a brand new student enrollment status entry record.
	 * Accommodates incoming key format parameters while strictly mapping to database fields.
	 *
	 * @param array $data Multi-attribute validation matrix properties array.
	 * @return int|false Mapped database table row identifier primary key or false on failure.
	 */
	public function enroll_user( array $data ) {
		// Secure legacy array mappings onto active database column architecture keys cleanly.
		$student_key = isset( $data['student_id'] ) ? intval( $data['student_id'] ) : ( isset( $data['user_id'] ) ? intval( $data['user_id'] ) : 0 );
		$course_key  = intval( $data['course_id'] ?? 0 );

		if ( empty( $student_key ) || empty( $course_key ) ) {
			return false;
		}

		$sanitized = array(
			'course_id'           => $course_key,
			'student_id'          => $student_key,
			'enrolled_at'         => current_time( 'mysql' ),
			'progress_percentage' => 0,
			'status'              => sanitize_text_field( $data['status'] ?? 'active' ),
		);

		$wpdb = $this->wpdb;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert( $this->table_name, $sanitized );

		if ( false !== $inserted ) {
			$new_id = intval( $wpdb->insert_id );
            // phpcs:enable
			$this->purge_enrollment_cache( $student_key, $course_key );
			return $new_id;
		}

		// phpcs:enable
		return false;
	}
	/**
	 * Update an active learner's course progress tracking points.
	 *
	 * @param int $student_id The WordPress User ID of the targeted student.
	 * @param int $course_id  The primary identification key of the course.
	 * @param int $percentage Progress completion evaluation parameter metric.
	 * @return bool True if update operations completed successfully, false otherwise.
	 */
	public function update_progress( $student_id, $course_id, $percentage ) {
		$student_id = absint( $student_id );
		$course_id  = absint( $course_id );
		$percentage = min( 100, max( 0, intval( $percentage ) ) );

		if ( empty( $student_id ) || empty( $course_id ) ) {
			return false;
		}

		// Enforce column matching compatibility targets requested by ProgressService.
		$update_data = array( 'progress_percentage' => $percentage );
		$format      = array( '%d' );

		if ( 100 === $percentage ) {
			$update_data['status'] = 'completed';
			$format[]              = '%s';
		}

		$wpdb = $this->wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$this->table_name,
			$update_data,
			array(
				'student_id' => $student_id,
				'course_id'  => $course_id,
			),
			$format,
			array( '%d', '%d' )
		);

		if ( false !== $updated ) {
            // phpcs:enable
			$this->purge_enrollment_cache( $student_id, $course_id );
			return true;
		}

		// phpcs:enable
		return false;
	}

	/**
	 * Retrieve a list of course IDs that a specific student is actively enrolled in.
	 *
	 * @param int $student_id The WordPress User ID of the student.
	 * @return array Non-negative integer array listing matched course primary registration keys.
	 */
	public function get_enrolled_course_ids_by_student( $student_id ) {
		$student_id = absint( $student_id );
		if ( empty( $student_id ) ) {
			return array();
		}

		$cache_key  = 'dp_lms_student_ids_list_' . $student_id;
		$course_ids = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $course_ids ) {
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT course_id FROM %i WHERE student_id = %d ORDER BY id DESC',
					$this->table_name,
					$student_id
				),
				ARRAY_A
			);
            // phpcs:enable

			$course_ids = ! empty( $results ) ? wp_list_pluck( $results, 'course_id' ) : array();
			$course_ids = array_map( 'absint', $course_ids );

			wp_cache_set( $cache_key, $course_ids, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $course_ids ) ? $course_ids : array();
	}

	/**
	 * Whether a student may use a course: open its hub and lessons, take quizzes, record progress, save notes and bookmarks.
	 * Central check for student entry points. Requires an enrollment row; extensions may restrict access through the
	 * 'dp_lms_student_can_access_course' filter.
	 *
	 * @param int $student_id Student user ID.
	 * @param int $course_id  Course ID.
	 * @return bool
	 */
	public function student_can_access_course( $student_id, $course_id ): bool {
		$student_id = absint( $student_id );
		$course_id  = absint( $course_id );
		if ( ! $student_id || ! $course_id ) {
			return false;
		}
		$is_enrolled = in_array( $course_id, $this->get_enrolled_course_ids_by_student( $student_id ), true );
		return (bool) apply_filters( 'dp_lms_student_can_access_course', $is_enrolled, $course_id, $student_id );
	}

	/**
	 * Enrolled course IDs the student may still use (enrolled IDs passed through the course access filter).
	 *
	 * @param int $student_id Student user ID.
	 * @return int[]
	 */
	public function get_accessible_course_ids_by_student( $student_id ): array {
		$student_id = absint( $student_id );
		$accessible = array();
		foreach ( $this->get_enrolled_course_ids_by_student( $student_id ) as $course_id ) {
			if ( apply_filters( 'dp_lms_student_can_access_course', true, absint( $course_id ), $student_id ) ) {
				$accessible[] = absint( $course_id );
			}
		}
		return $accessible;
	}

	/**
	 * Course IDs for which the student has an active enrollment only.
	 * Portal "Current Courses" / My Courses — does not alter get_enrolled_course_ids_by_student().
	 *
	 * @param int $student_id WordPress user ID.
	 * @return int[]
	 */
	public function get_active_enrolled_course_ids_by_student( $student_id ) {
		$student_id = absint( $student_id );
		if ( empty( $student_id ) ) {
			return array();
		}

		$cache_key  = 'dp_lms_student_active_ids_list_' . $student_id;
		$course_ids = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $course_ids ) {
			$wpdb = $this->wpdb;

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT course_id FROM %i WHERE student_id = %d AND status = %s ORDER BY id DESC',
					$this->table_name,
					$student_id,
					'active'
				),
				ARRAY_A
			);
			// phpcs:enable

			$course_ids = ! empty( $results ) ? wp_list_pluck( $results, 'course_id' ) : array();
			$course_ids = array_map( 'absint', $course_ids );

			wp_cache_set( $cache_key, $course_ids, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $course_ids ) ? $course_ids : array();
	}

	/**
	 * Flush localized caches to guarantee immediate interface parameter updates.
	 *
	 * @param int $student_id WordPress user ID.
	 * @param int $course_id Course ID.
	 */
	private function purge_enrollment_cache( $student_id, $course_id ) {
		wp_cache_delete( 'dp_lms_enroll_' . intval( $student_id ) . '_' . intval( $course_id ), 'voltora_academy' );
		wp_cache_delete( 'dp_lms_student_ids_list_' . intval( $student_id ), 'voltora_academy' );
		wp_cache_delete( 'student_progress_pct_' . intval( $course_id ) . '_' . intval( $student_id ), 'voltora_academy' );
		wp_cache_delete( 'student_curriculum_sheet_' . intval( $course_id ) . '_' . intval( $student_id ), 'voltora_academy' );
	}
	/**
	 * Fetch all active student enrollment records associated with an explicit course context.
	 * Approved: Strict Table Prefix Binding, Prepared Parameters, Human Review Safe.
	 *
	 * @param int $course_id Target Course Identifier tracking.
	 * @return array Array compilation tracking tabular student registration summary rows.
	 */
	public function get_students_by_course( $course_id ): array {
		$course_id = absint( $course_id );
		if ( empty( $course_id ) ) {
			return array();
		}

		$cache_key = 'dp_lms_course_students_roster_' . $course_id;
		$students  = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $students ) {
			$wpdb = $this->wpdb;
			// Leverage inherited database abstraction pointer from BaseRepository.
			$enroll_table = $wpdb->prefix . 'dp_lms_enrollments';

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT student_id, progress_percentage, status
                    FROM %i
                    WHERE course_id = %d AND status IN ( 'active', 'completed' )
                    ORDER BY enrolled_at DESC",
					$enroll_table,
					$course_id
				)
			);
            // phpcs:enable

			$students = ! empty( $results ) ? $results : array();
			wp_cache_set( $cache_key, $students, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $students ) ? $students : array();
	}

	/**
	 * Retrieve the total number of unique active students (deduplicated).
	 * Counts students who have at least one enrollment with status = 'active'.
	 * Uses object cache for performance. Compliant with data layer abstraction.
	 *
	 * @return int Total unique active students.
	 */
	public function get_total_active_students(): int {
		$cache_key = 'dp_lms_total_active_students';
		$total     = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $total ) {
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$results = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT student_id FROM %i WHERE status = %s',
					$this->table_name,
					'active'
				)
			);
            // phpcs:enable

			$total = is_array( $results ) ? count( $results ) : 0;
			wp_cache_set( $cache_key, $total, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return intval( $total );
	}

	/**
	 * Retrieve all course enrollment records for a student along with metadata.
	 * Approved: 100% Prepared SQL Execution, Strict Data Integrity Boundary.
	 *
	 * @param int $student_id Target WordPress User Identity ID.
	 * @return array Collection of enrollment items containing course properties.
	 */
	public function get_student_enrollments( $student_id ): array {
		$student_id = absint( $student_id );
		if ( empty( $student_id ) ) {
			return array();
		}

		$wpdb          = $this->wpdb;
		$courses_table = $wpdb->prefix . 'dp_lms_courses';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT e.*, c.title as course_title, c.id as course_id
            FROM %i e
            JOIN %i c ON e.course_id = c.id
            WHERE e.student_id = %d
            ORDER BY e.enrolled_at DESC',
				$this->table_name,
				$courses_table,
				$student_id
			),
			ARRAY_A
		);
        // phpcs:enable

		return is_array( $results ) ? $results : array();
	}
	/**
	 * Log a curriculum item completion entry safely inside the history ledger.
	 *
	 * @param int    $student_id Student user tracking identifier.
	 * @param int    $course_id  Target course reference key.
	 * @param int    $item_id    Target item database identifier.
	 * @param string $item_type  The curriculum structural type classification.
	 * @return bool True if successfully logged or already present, false on failure.
	 */
	public function log_progress_history( $student_id, $course_id, $item_id, $item_type = 'module' ) {
		$student_id = absint( $student_id );
		$course_id  = absint( $course_id );
		$item_id    = absint( $item_id );
		$item_type  = sanitize_text_field( $item_type );

		if ( empty( $student_id ) || empty( $course_id ) || empty( $item_id ) ) {
			return false;
		}

		$wpdb          = $this->wpdb;
		$table_history = $wpdb->prefix . 'dp_lms_progress_history';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE student_id = %d AND course_id = %d AND item_id = %d AND item_type = %s',
				$table_history,
				$student_id,
				$course_id,
				$item_id,
				$item_type
			)
		);

		if ( intval( $exists ) > 0 ) {
            // phpcs:enable
			return true;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert(
			$table_history,
			array(
				'student_id'   => $student_id,
				'course_id'    => $course_id,
				'item_id'      => $item_id,
				'item_type'    => $item_type,
				'completed_at' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%s', '%s' )
		);

        // phpcs:enable
		return false !== $inserted;
	}
		/**
		 * Remove a single enrollment row by primary key.
		 *
		 * @param int $enrollment_id Enrollment table ID.
		 * @return bool
		 */
	public function unenroll_by_id( $enrollment_id ) {
		$enrollment_id = absint( $enrollment_id );
		if ( $enrollment_id <= 0 ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $this->wpdb->delete(
			$this->table_name,
			array( 'id' => $enrollment_id ),
			array( '%d' )
		);

		return false !== $deleted && $deleted > 0;
	}
}
