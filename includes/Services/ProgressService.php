<?php
/**
 * Progress Service – Calculates student course progression and navigation flows.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates student course progression and navigation flows.
 */
class DP_LMS_ProgressService {

	/**
	 * Enrollment repository used to persist learner progress.
	 *
	 * @var DP_LMS_EnrollmentRepository
	 */
	private $enrollment_repo;

	/**
	 * Module repository used to retrieve course modules.
	 *
	 * @var DP_LMS_ModuleRepository
	 */
	private $module_repo;

	/**
	 * Initialize the repositories used by the progress service.
	 */
	public function __construct() {
		// Safe relative path binding leveraging standard monorepo folder depth.
		require_once dirname( __DIR__ ) . '/Repositories/EnrollmentRepository.php';
		require_once dirname( __DIR__ ) . '/Repositories/ModuleRepository.php';

		$this->enrollment_repo = new DP_LMS_EnrollmentRepository();
		$this->module_repo     = new DP_LMS_ModuleRepository();
	}

	/**
	 * Recalculate and update a learner's progression metrics within a course.
	 * Compares completed module milestones against the total available structures.
	 *
	 * @param int   $user_id              Student user ID.
	 * @param int   $course_id            Course ID.
	 * @param array $completed_module_ids Array of module IDs the student has finalized.
	 * @return int|WP_Error The newly updated progress percentage integer or error.
	 */
	public function calculate_and_save_progress( $user_id, $course_id, array $completed_module_ids ) {
		$user_id   = (int) $user_id;
		$course_id = (int) $course_id;

		// 1. Fetch total modules available in this course via its repository
		$all_modules = $this->module_repo->get_modules_by_course( $course_id );
		$total_count = count( $all_modules );

		// 2. Prevent division-by-zero errors if a course is empty
		if ( 0 === $total_count ) {
			return 0;
		}

		// 3. Extract the total number of match completions within this specific course context
		$course_module_ids   = wp_list_pluck( $all_modules, 'id' );
		$valid_completed_ids = array_intersect( $completed_module_ids, $course_module_ids );
		$completed_count     = count( $valid_completed_ids );

		// 4. Calculate strict integer mathematical percentage tracking values
		$percentage = (int) round( ( $completed_count / $total_count ) * 100 );
		$percentage = min( 100, max( 0, $percentage ) );

		// 5. Update data records cleanly via the Enrollment Repository layer
		$updated = $this->enrollment_repo->update_progress(
			$user_id,
			$course_id,
			$percentage
		);
		if ( ! $updated ) {
			return new WP_Error( 'progress_update_failed', 'Failed to update enrollment progress records inside the database.' );
		}

		// Universal Cache Eviction Engine (Clears Stale Dashboard Row States).
		wp_cache_delete( 'student_progress_pct_' . $course_id . '_' . $user_id, 'voltora_academy' );
		wp_cache_delete( 'student_avg_grade_' . $course_id . '_' . $user_id, 'voltora_academy' );
		wp_cache_delete( 'global_course_avg_' . $course_id, 'voltora_academy' );
		wp_cache_delete( 'student_curriculum_sheet_' . $course_id . '_' . $user_id, 'voltora_academy' );
		wp_cache_delete( 'dp_lms_course_students_roster_' . $course_id, 'voltora_academy' );

		// 6. Fire system action hooks on absolute structural milestone completion.

		if ( 100 === $percentage ) {
			do_action( 'dp_lms_course_completed', $user_id, $course_id );
		}

		return $percentage;
	}

	/**
	 * Fetch the raw progress metrics object payload for a given student assignment tracking key.
	 *
	 * @param int $user_id Student WordPress user ID.
	 * @param int $course_id Course record ID.
	 * @return int Progress percentage (0-100).
	 */
	public function get_student_progress_percentage( $user_id, $course_id ) {
		$enrollment = $this->enrollment_repo->get_enrollment( $user_id, $course_id );
		if ( ! $enrollment ) {
			return 0;
		}
		return (int) $enrollment->progress_percentage;
	}
	/**
	 * Compute the overall completion percentage metric for an enrolled student.
	 *
	 * @param int $course_id  Target course row tracking identifier.
	 * @param int $student_id WordPress User ID of the tracking target.
	 * @return int Non-negative integer value representing 0-100 completion scale.
	 */
	public function calculate_student_percentage( $course_id, $student_id ) {
		global $wpdb;
		$course_id  = absint( $course_id );
		$student_id = absint( $student_id );

		if ( 0 === $course_id || 0 === $student_id ) {
			return 0;
		}

		$cache_key = 'student_progress_pct_' . $course_id . '_' . $student_id;
		$pct       = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $pct ) {
			$table_enrollments = $wpdb->prefix . 'dp_lms_enrollments';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			// Extract tracking values securely from custom schema parameters.
			$result = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT progress_percentage FROM %i WHERE course_id = %d AND student_id = %d LIMIT 1',
					$table_enrollments,
					$course_id,
					$student_id
				)
			);
			// phpcs:enable
			$pct = ( null !== $result ) ? absint( $result ) : 0;

			wp_cache_set(
				$cache_key,
				$pct,
				'voltora_academy',
				HOUR_IN_SECONDS
			);
		}

		return $pct;
	}

	/**
	 * Compute a learner's dynamic average score across all graded modules in a course.
	 *
	 * @param int $course_id  Target course record container tracking identifier.
	 * @param int $student_id WordPress User ID of the student.
	 * @return string Formatted percentage average integer string or '--' if unearned.
	 */
	public function calculate_student_average_grade( $course_id, $student_id ) {
		global $wpdb;
		$course_id  = absint( $course_id );
		$student_id = absint( $student_id );

		if ( 0 === $course_id || 0 === $student_id ) {
			return '--';
		}

		$cache_key = 'student_avg_grade_' . $course_id . '_' . $student_id;
		$avg_grade = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $avg_grade ) {
			$table_grades  = $wpdb->prefix . 'dp_lms_grades';
			$table_modules = $wpdb->prefix . 'dp_lms_modules';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			// Relational Aggregate Query: Average module grades matching this specific course container.
			$result = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT AVG(g.grade)
            FROM %i g
            INNER JOIN %i m ON g.module_id = m.id
            WHERE m.course_id = %d AND g.student_id = %d',
					$table_grades,
					$table_modules,
					$course_id,
					$student_id
				)
			);
			// phpcs:enable

			if ( null !== $result && '' !== $result ) {
				$avg_grade = round( floatval( $result ) ) . '%';
			} else {
				$avg_grade = '--';
			}

			wp_cache_set( $cache_key, $avg_grade, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return $avg_grade;
	}

	/**
	 * Compute a course-wide composite average grade across all enrolled students.
	 *
	 * @param int $course_id Target course container identifier tracking token.
	 * @return string Formatted percentage string or '0%' if no records are found.
	 */
	public function calculate_global_course_average( $course_id ) {
		global $wpdb;
		$course_id = absint( $course_id );

		if ( 0 === $course_id ) {
			return '0%';
		}

		$cache_key  = 'global_course_avg_' . $course_id;
		$global_avg = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $global_avg ) {
			$table_grades  = $wpdb->prefix . 'dp_lms_grades';
			$table_modules = $wpdb->prefix . 'dp_lms_modules';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			// Extract the true mathematical mean of all recorded student scores for this course item.
			$result = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT AVG(g.grade)
            FROM %i g
            INNER JOIN %i m ON g.module_id = m.id
            WHERE m.course_id = %d',
					$table_grades,
					$table_modules,
					$course_id
				)
			);
			// phpcs:enable

			if ( null !== $result && '' !== $result ) {
				$global_avg = round( floatval( $result ) ) . '%';
			} else {
				$global_avg = '0%';
			}

			wp_cache_set( $cache_key, $global_avg, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return $global_avg;
	}


	/**
	 * Assembles a structural map of the course curriculum items flagged with real-time completion states.
	 *
	 * @param int $course_id  Target course layout container tracking identifier.
	 * @param int $student_id WordPress User ID of the reviewing entity.
	 * @return array Multi-dimensional array representing sequential curriculum records.
	 */
	public function get_course_curriculum_for_student( $course_id, $student_id ) {
		global $wpdb;
		$course_id  = absint( $course_id );
		$student_id = absint( $student_id );

		if ( 0 === $course_id || 0 === $student_id ) {
			return array();
		}

		$cache_key  = 'student_curriculum_sheet_' . $course_id . '_' . $student_id;
		$curriculum = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $curriculum ) {
			$table_modules = $wpdb->prefix . 'dp_lms_modules';
			$table_history = $wpdb->prefix . 'dp_lms_progress_history'; // Secure transactional complete/incomplete tracking log table.

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			// Pull modules bounded linearly to the specific target tracking scope.
			$modules = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, title, 'module' AS type FROM %i WHERE course_id = %d ORDER BY sort_order ASC",
					$table_modules,
					$course_id
				),
				ARRAY_A
			);

			if ( empty( $modules ) ) {
				return array();
			}

			// Cross-reference completed elements recorded inside your historic tracking entries.
			$completed_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT item_id FROM %i WHERE student_id = %d AND course_id = %d AND item_type = 'module'",
					$table_history,
					$student_id,
					$course_id
				)
			);
			// phpcs:enable
			$completed_ids = array_map( 'absint', $completed_ids );

			$curriculum = array();
			foreach ( $modules as $mod ) {
				$mid          = absint( $mod['id'] );
				$is_completed = in_array( $mid, $completed_ids, true );
				$curriculum[] = array(
					'id'        => $mid,
					'title'     => $mod['title'],
					'type'      => $mod['type'],
					'completed' => $is_completed,
				);
			}

			wp_cache_set( $cache_key, $curriculum, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return $curriculum;
	}
	/**
	 * Compute the structural course progression percentage for a student.
	 * Approved: Clean Decoupled Separation of Concerns via Repository Models.
	 *
	 * @param int $student_id Target WordPress User ID.
	 * @param int $course_id  Target Course Table Entity ID.
	 * @return int Calculated course progression rate between 0 and 100.
	 */
	public function calculate_student_course_progress( $student_id, $course_id ): int {
		$student_id = absint( $student_id );
		$course_id  = absint( $course_id );

		if ( empty( $student_id ) || empty( $course_id ) ) {
			return 0;
		}

		global $wpdb;
		$modules_table = $wpdb->prefix . 'dp_lms_modules';
		$grades_table  = $wpdb->prefix . 'dp_lms_grades';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		// Identify overall scope.
		$total_modules = intval(
			$wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE course_id = %d',
					$modules_table,
					$course_id
				)
			)
		);

		if ( 0 === $total_modules ) {
			return 0;
		}

		// Identify evaluations finished.
		$completed_modules = intval(
			$wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(DISTINCT g.module_id) FROM %i g JOIN %i m ON g.module_id = m.id WHERE g.student_id = %d AND m.course_id = %d',
					$grades_table,
					$modules_table,
					$student_id,
					$course_id
				)
			)
		);
		// phpcs:enable

		return intval( round( ( $completed_modules / $total_modules ) * 100 ) );
	}
	/**
	 * Enterprise entrypoint to register a milestone completion and update course progress metrics.
	 *
	 * @param int $user_id   Student tracking key identifier.
	 * @param int $course_id Target course collection identifier.
	 * @param int $item_id   Completed structural module tracking token.
	 * @return bool True on successful pipeline execution, false otherwise.
	 */
	public function complete_module_item( $user_id, $course_id, $item_id ) {
		$user_id   = absint( $user_id );
		$course_id = absint( $course_id );
		$item_id   = absint( $item_id );

		if ( empty( $user_id ) || empty( $course_id ) || empty( $item_id ) ) {
			return false;
		}

		// Progress is recorded only for students who may use the course (course staff excepted).
		if ( ! user_can( $user_id, 'manage_dp_lms_courses' ) && class_exists( 'DP_LMS_EnrollmentRepository' ) && ! ( new DP_LMS_EnrollmentRepository() )->student_can_access_course( $user_id, $course_id ) ) {
			return false;
		}

		// Confirm the target module belongs to the authorized course before recording progress.
		if ( ! class_exists( 'DP_LMS_ModuleRepository' ) ) {
			return false;
		}
		$module = ( new DP_LMS_ModuleRepository() )->get_module_by_id( $item_id );
		if ( ! $module || absint( $module->course_id ) !== $course_id ) {
			return false;
		}

		// 1. Record structural tracking change via repository mutation boundaries.
		$logged = $this->enrollment_repo->log_progress_history( $user_id, $course_id, $item_id, 'module' );
		if ( ! $logged ) {
			return false;
		}

		// 2. Fetch the fresh curriculum layout to extract up-to-date completion lists.
		$curriculum    = $this->get_course_curriculum_for_student( $course_id, $user_id );
		$completed_ids = array();

		if ( is_array( $curriculum ) ) {
			foreach ( $curriculum as $item ) {
				if ( ! empty( $item['completed'] ) || intval( $item['id'] ) === $item_id ) {
					$completed_ids[] = intval( $item['id'] );
				}
			}
		}

		// 3. Re-calculate metrics, clear memory pools, and flush caches.
		$this->calculate_and_save_progress( $user_id, $course_id, $completed_ids );

		// NEW – notify the system that a module was completed.
		do_action( 'dp_lms_module_completed', $user_id, $course_id, $item_id );
		return true;
	}
	/**
	 * Fetch all unique student IDs with historical progress records in a specific course.
	 * Built safely off the transactional dp_lms_progress_history schema index.
	 *
	 * @param int $course_id Course identifier to query historical module progress for.
	 * @return array Array of integers representing student user IDs.
	 */
	public function get_enrolled_student_ids( $course_id ) {
		global $wpdb;
		$course_id = absint( $course_id );

		if ( 0 === $course_id ) {
			return array();
		}

		// Safe database connection leveraging the active progress history table.
		$table_history = $wpdb->prefix . 'dp_lms_progress_history';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$results = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT student_id FROM %i WHERE course_id = %d AND item_type = 'module'",
				$table_history,
				$course_id
			)
		);
		// phpcs:enable

		return ! empty( $results ) ? array_map( 'absint', $results ) : array();
	}
}
