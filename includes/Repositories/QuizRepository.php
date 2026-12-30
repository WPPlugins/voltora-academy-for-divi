<?php
/**
 * Quiz Submission Repository – Handles all quiz responses and submission monitoring operations.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

require_once plugin_dir_path( __FILE__ ) . 'BaseRepository.php';

/**
 * Repository for quiz submission records.
 */
class DP_LMS_QuizRepository extends DP_LMS_BaseRepository {

	/**
	 * Setup core submission repository properties and table naming conventions.
	 */
	public function __construct() {
		parent::__construct();
		$this->table_name = $this->wpdb->prefix . 'dp_lms_quiz_submissions';
	}

	/**
	 * Retrieve all quiz submissions logged by a specific student account.
	 *
	 * @param int $student_id Target student WordPress User ID parameters.
	 * @return array Multi-dimensional array tracking matched submission rows.
	 */
	public function get_submissions_by_student( $student_id ) {
		$student_id = absint( $student_id );
		if ( empty( $student_id ) ) {
			return array();
		}

		$cache_key   = 'dp_lms_student_submissions_' . $student_id;
		$submissions = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $submissions ) {
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$submissions = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE student_id = %d ORDER BY submitted_at DESC',
					$this->table_name,
					$student_id
				)
			);
            // phpcs:enable

			wp_cache_set( $cache_key, $submissions, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $submissions ) ? $submissions : array();
	}
	/**
	 * Record a brand new quiz entry response log safely in the custom database table.
	 *
	 * @param array $data Multi-attribute transaction parameters received from services layers.
	 * @return int|false The newly recorded rows insert identifier or false on database write errors.
	 */
	public function log_submission( array $data ) {
		$student_id = isset( $data['student_id'] ) ? intval( $data['student_id'] ) : 0;
		$module_id  = isset( $data['module_id'] ) ? intval( $data['module_id'] ) : 0;

		if ( empty( $student_id ) || empty( $module_id ) ) {
			return false;
		}

		$sanitized = array(
			'student_id'   => $student_id,
			'module_id'    => $module_id,
			'responses'    => ! empty( $data['responses'] ) ? maybe_serialize( $data['responses'] ) : null,
			'status'       => sanitize_text_field( $data['status'] ?? 'pending' ),
			'submitted_at' => current_time( 'mysql' ),
		);

		$wpdb = $this->wpdb;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert( $this->table_name, $sanitized );

		if ( false !== $inserted ) {
			$new_id = intval( $wpdb->insert_id );
            // phpcs:enable
			wp_cache_delete( 'dp_lms_student_submissions_' . $student_id, 'voltora_academy' );
			return $new_id;
		}

		// phpcs:enable
		return false;
	}
}
