<?php
/**
 * Teacher Repository – Handles all instructor profiles, courses mappings, and analytical reports data layers.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

require_once plugin_dir_path( __FILE__ ) . 'BaseRepository.php';

/**
 * Repository for instructor profiles, course mappings, and analytics data.
 */
class DP_LMS_TeacherRepository extends DP_LMS_BaseRepository {


	/**
	 * Setup core repository properties and default user account table mapping limits.
	 */
	public function __construct() {
		parent::__construct();
		$this->table_name = $this->wpdb->prefix . 'users';
	}

	/**
	 * Gather student enrollment metrics and course track progress milestones for
	 * all classes belonging to an instructor.
	 *
	 * @param int $teacher_id Target WordPress User Identity ID tracking instructor profiles.
	 * @return array Array compilation tracking tabular course analytical summary records.
	 */
	public function get_teacher_analytics( $teacher_id ) {
		$teacher_id = absint( $teacher_id );
		if ( empty( $teacher_id ) ) {
			return array();
		}

		$cache_key = 'dp_lms_teacher_analytics_summary_' . $teacher_id;
		$analytics = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $analytics ) {
			$wpdb              = $this->wpdb;
			$courses_table     = $wpdb->prefix . 'dp_lms_courses';
			$enrollments_table = $wpdb->prefix . 'dp_lms_enrollments';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$analytics = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT c.id AS course_id, c.title,
                    COUNT(e.id) AS total_students,
                    AVG(e.progress_percentage) AS average_progress
                    FROM %i c
                    LEFT JOIN %i e ON c.id = e.course_id
                    WHERE c.teacher_id = %d
                    GROUP BY c.id ORDER BY c.title ASC',
					$courses_table,
					$enrollments_table,
					$teacher_id
				)
			);
			// phpcs:enable

			wp_cache_set( $cache_key, $analytics, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $analytics ) ? $analytics : array();
	}
	/**
	 * Retrieve all active course objects managed by an explicit teacher user ID.
	 *
	 * @param int $teacher_id Target WordPress User ID of the instructor profile.
	 * @return array Array collection mapping itemized active course data objects.
	 */
	public function get_courses_by_teacher( $teacher_id ) {
		$teacher_id = absint( $teacher_id );
		if ( empty( $teacher_id ) ) {
			return array();
		}

		$cache_key = 'dp_lms_teacher_courses_list_' . $teacher_id;
		$courses   = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $courses ) {
			$wpdb          = $this->wpdb;
			$courses_table = $wpdb->prefix . 'dp_lms_courses';
			$cats_table    = $wpdb->prefix . 'dp_lms_categories';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$query = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT c.id, c.title, c.slug, cat.name AS cat_name
                    FROM %i c
                    LEFT JOIN %i cat ON c.category = cat.id
                    WHERE c.teacher_id = %d
                    ORDER BY c.title ASC',
					$courses_table,
					$cats_table,
					$teacher_id
				)
			);
			// phpcs:enable

			$courses = ! empty( $query ) ? $query : array();
			wp_cache_set( $cache_key, $courses, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $courses ) ? $courses : array();
	}
	/**
	 * Fetch all teacher records matching target layout parameter models.
	 *
	 * @return array Array containing fully hydrated core teacher objects.
	 */
	public function get_all_teachers(): array {
		$users = get_users(
			array(
				'role__in' => array( 'dp_teacher' ),
				'orderby'  => 'display_name',
				'order'    => 'ASC',
			)
		);

		$teachers          = array();
		$wpdb              = $this->wpdb;
		$courses_table     = $wpdb->prefix . 'dp_lms_courses';
		$enrollments_table = $wpdb->prefix . 'dp_lms_enrollments';
		$grades_table      = $wpdb->prefix . 'dp_lms_grades';
		$modules_table     = $wpdb->prefix . 'dp_lms_modules';

		foreach ( $users as $user ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$course_count = intval(
				$wpdb->get_var(
					$wpdb->prepare(
						'SELECT COUNT(*) FROM %i WHERE teacher_id = %d',
						$courses_table,
						$user->ID
					)
				)
			);

			$student_count = intval(
				$wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(DISTINCT e.student_id)
					 FROM %i e
					 INNER JOIN %i c ON e.course_id = c.id
					 WHERE c.teacher_id = %d AND e.status IN ( 'active', 'completed' )",
						$enrollments_table,
						$courses_table,
						$user->ID
					)
				)
			);

			$avg_grade_raw = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT AVG(g.grade)
				 FROM %i g
				 INNER JOIN %i m ON g.module_id = m.id
				 INNER JOIN %i c ON m.course_id = c.id
				 WHERE c.teacher_id = %d',
					$grades_table,
					$modules_table,
					$courses_table,
					$user->ID
				)
			);
			// phpcs:enable

			$avg_grade = ( null !== $avg_grade_raw && '' !== $avg_grade_raw )
				? (int) round( (float) $avg_grade_raw )
				: 0;

			$teachers[] = (object) array(
				'ID'            => $user->ID,
				'display_name'  => ! empty( $user->display_name ) ? $user->display_name : $user->user_login,
				'user_email'    => $user->user_email,
				'course_count'  => $course_count,
				'student_count' => $student_count,
				'avg_grade'     => $avg_grade,
			);
		}

		return $teachers;
	}
	/**
	 * Retrieve fully hydrated course items taught by a teacher along with structural metrics.
	 *
	 * @param int $teacher_id The teacher's user ID.
	 */
	public function get_assigned_courses_with_stats( $teacher_id ): array {
		$teacher_id = absint( $teacher_id );
		if ( empty( $teacher_id ) ) {
			return array();
		}

		$wpdb              = $this->wpdb;
		$courses_table     = $wpdb->prefix . 'dp_lms_courses';
		$categories_table  = $wpdb->prefix . 'dp_lms_categories';
		$enrollments_table = $wpdb->prefix . 'dp_lms_enrollments';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.*, COALESCE(cat.name, 'General') as cat_name,
            (SELECT COUNT(*) FROM %i WHERE course_id = c.id AND status IN ( 'active', 'completed' )) as enrolled_count
            FROM %i c
            LEFT JOIN %i cat ON c.category = cat.id
            WHERE c.teacher_id = %d
            ORDER BY c.title ASC",
				$enrollments_table,
				$courses_table,
				$categories_table,
				$teacher_id
			)
		);
		// phpcs:enable

		return is_array( $results ) ? $results : array();
	}
	/**
	 * Retrieve historical evaluation audit overrides recorded for an instructor profile.
	 *
	 * @param int $teacher_id The teacher's user ID.
	 */
	public function get_teacher_grade_alterations( $teacher_id ): array {
		$teacher_id = absint( $teacher_id );
		if ( empty( $teacher_id ) ) {
			return array();
		}

		$wpdb        = $this->wpdb;
		$audit_table = $wpdb->prefix . 'dp_lms_audit_log';
		$users_table = $wpdb->prefix . 'users';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $audit_table ) ) !== $audit_table ) {
			// phpcs:enable
			return array();
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT al.*, u.display_name as changed_by
            FROM %i al
            LEFT JOIN %i u ON al.user_id = u.ID
            WHERE al.action = 'Grade Overwrite' AND al.details LIKE %s
            ORDER BY al.recorded_at DESC LIMIT 5",
				$audit_table,
				$users_table,
				'%' . $wpdb->esc_like( 'Teacher ID: ' . $teacher_id ) . '%'
			)
		);
		// phpcs:enable

		return is_array( $results ) ? $results : array();
	}
}
