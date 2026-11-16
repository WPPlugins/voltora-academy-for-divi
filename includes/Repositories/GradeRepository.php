<?php
/**
 * Grade Repository – Production Score Tracking Engine
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

/**
 * Repository for storing and retrieving learner grade records.
 */
class DP_LMS_GradeRepository extends DP_LMS_BaseRepository {

	/**
	 * Setup core grade repository properties and table naming conventions.
	 */
	public function __construct() {
		parent::__construct();
		$this->table_name = $this->wpdb->prefix . 'dp_lms_grades';
	}

	/**
	 * Fetch a learner's specific grade row entry matching quiz context identities.
	 *
	 * @param int $student_id The WordPress User ID tracking target student actions.
	 * @param int $module_id  The core modular identity index linked to the evaluation block.
	 * @return object|null Fully compiled grade entry object matrix row parameters or null.
	 */
	public function get_user_quiz_grade( $student_id, $module_id ) {
		$student_id = absint( $student_id );
		$module_id  = absint( $module_id );

		if ( empty( $student_id ) || empty( $module_id ) ) {
			return null;
		}

		$cache_key = 'dp_lms_grade_' . $student_id . '_mod_' . $module_id;
		$grade     = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $grade ) {
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$grade = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE student_id = %d AND module_id = %d LIMIT 1',
					$this->table_name,
					$student_id,
					$module_id
				)
			);
            // phpcs:enable

			if ( $grade ) {
				wp_cache_set( $cache_key, $grade, 'voltora_academy', DAY_IN_SECONDS );
			}
		}

		return $grade ? $grade : null;
	}
	/**
	 * Retrieve all historical grade marks recorded for a specific student.
	 *
	 * @param int $student_id The WordPress User ID tracking target student profiles.
	 * @return array Array collection mapping itemized historical score object elements rows.
	 */
	public function get_student_grades( $student_id ) {
		$student_id = absint( $student_id );
		if ( empty( $student_id ) ) {
			return array();
		}

		$cache_key = 'dp_lms_grades_summary_list_' . $student_id;
		$grades    = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $grades ) {
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$grades = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE student_id = %d ORDER BY id DESC',
					$this->table_name,
					$student_id
				)
			);
            // phpcs:enable

			wp_cache_set( $cache_key, $grades, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $grades ) ? $grades : array();
	}
		/**
		 * Overall average across all recorded grades for a student.
		 *
		 * @param int $student_id WordPress user id.
		 * @return int Rounded percent, or 0 if none.
		 */
	public function get_student_overall_average( $student_id ) {
		$student_id = absint( $student_id );
		if ( $student_id <= 0 ) {
			return 0;
		}

		$cache_key = 'dp_lms_student_overall_avg_' . $student_id;
		$cached    = wp_cache_get( $cache_key, 'voltora_academy' );
		if ( false !== $cached ) {
			return (int) $cached;
		}

		$wpdb = $this->wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$raw = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT AVG(grade) FROM %i WHERE student_id = %d',
				$this->table_name,
				$student_id
			)
		);
		// phpcs:enable

		$avg = ( null !== $raw && '' !== $raw ) ? (int) round( (float) $raw ) : 0;
		wp_cache_set( $cache_key, $avg, 'voltora_academy', HOUR_IN_SECONDS );

		return $avg;
	}
	/**
	 * Record or update a student evaluation performance metrics log entry.
	 *
	 * @param array $data Structural initialization properties containing scores datasets.
	 * @return int|false Newly captured primary operational row entry ID value or false.
	 */
	public function log_grade( array $data ) {
		// Map parameters onto active database column architecture fields cleanly.
		$student_key = isset( $data['student_id'] ) ? intval( $data['student_id'] ) : (
		isset( $data['user_id'] ) ? intval( $data['user_id'] ) : 0 );
		$module_key  = isset( $data['module_id'] ) ? intval( $data['module_id'] ) : ( isset(
			$data['quiz_id']
		) ? intval( $data['quiz_id'] ) : 0 );
		$score_val   = isset( $data['grade'] ) ? intval( $data['grade'] ) : ( isset(
			$data['score']
		) ? intval( $data['score'] ) : 0 );

		if ( empty( $student_key ) || empty( $module_key ) ) {
			return false;
		}

		$sanitized = array(
			'student_id' => $student_key,
			'module_id'  => $module_key,
			'grade'      => min( 100, max( 0, $score_val ) ),
			'graded_at'  => current_time( 'mysql' ),
		);

		// Use safe upsert semantics via unique schema constraint boundaries.
		$exists = $this->get_user_quiz_grade( $student_key, $module_key );

		$wpdb = $this->wpdb;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $exists ) {
			$updated = $wpdb->update(
				$this->table_name,
				array(
					'grade'     => $sanitized['grade'],
					'graded_at' => $sanitized['graded_at'],
				),
				array( 'id' => intval( $exists->id ) ),
				array( '%d', '%s' ),
				array( '%d' )
			);
			if ( false !== $updated ) {
				$this->purge_grade_cache( $student_key, $module_key );
				return intval( $exists->id );
			}
		} else {
			$inserted = $wpdb->insert( $this->table_name, $sanitized );
			if ( false !== $inserted ) {
				$new_id = intval( $wpdb->insert_id );
				$this->purge_grade_cache( $student_key, $module_key );
				return $new_id;
			}
		}
        // phpcs:enable

		return false;
	}
	/**
	 * Retrieve the grade change history for a specific student.
	 *
	 * @param int $student_id The WordPress user ID for the student.
	 * @return array Grade history records for the student.
	 */
	public function get_grade_history_by_student( $student_id ): array {
		$student_id = absint( $student_id );
		if ( empty( $student_id ) ) {
			return array();
		}

		$wpdb = $this->wpdb;

		// Pull data across audit structures cleanly.
		$modules_table = $wpdb->prefix . 'dp_lms_modules';
		$users_table   = $wpdb->prefix . 'users';
		$history_table = $wpdb->prefix . 'dp_lms_grade_history';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// Verify table structure matches before executing log retrieval.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $history_table ) ) !== $history_table ) {
            // phpcs:enable
			return array();
		}

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT h.*, m.title as module_title, u.display_name as changed_by_name
            FROM %i h
            LEFT JOIN %i m ON h.module_id = m.id
            LEFT JOIN %i u ON h.changed_by = u.ID
            WHERE h.student_id = %d
            ORDER BY h.altered_at DESC',
				$history_table,
				$modules_table,
				$users_table,
				$student_id
			),
			ARRAY_A
		);
        // phpcs:enable

		return is_array( $results ) ? $results : array();
	}
	/**
	 * Purge grade cache entries after update/insert.
	 *
	 * @param int $student_id The WordPress user ID for the student.
	 * @param int $module_id  The module ID associated with the grade.
	 */
	private function purge_grade_cache( $student_id, $module_id ) {
		$student_id = absint( $student_id );
		$module_id  = absint( $module_id );

		wp_cache_delete( 'dp_lms_grade_' . $student_id . '_mod_' . $module_id, 'voltora_academy' );
		wp_cache_delete( 'dp_lms_grades_summary_list_' . $student_id, 'voltora_academy' );
	}
}
