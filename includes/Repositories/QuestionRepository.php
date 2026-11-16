<?php
/**
 * Question Repository – Handles all quiz question database storage operations.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

require_once plugin_dir_path( __FILE__ ) . 'BaseRepository.php';

/**
 * Handles database storage operations for quiz questions.
 */
class DP_LMS_QuestionRepository extends DP_LMS_BaseRepository {


	/**
	 * Initialize the question repository.
	 */
	public function __construct() {
		parent::__construct();
		// Global uniform custom table naming configuration rule mapping.
		$this->table_name = $this->wpdb->prefix . 'dp_lms_questions';
	}

	/**
	 * Secondary structural entrypoint to maintain strict interface compliance.
	 *
	 * @param int $module_id The parent module or quiz ID.
	 * @return array
	 */
	public function get_questions_by_module( $module_id ) {
		return $this->get_questions_by_quiz( $module_id );
	}

	/**
	 * Retrieve all structured questions belonging to a specific parent module/quiz entity.
	 *
	 * @param int $module_id The parent module or quiz ID.
	 * @return array
	 */
	public function get_questions_by_quiz( $module_id ) {
		$cache_key = 'quiz_questions_' . (int) $module_id;
		$questions = $this->get_cache( $cache_key );

		if ( false === $questions ) {
			$questions = $this->wpdb->get_results(
				$this->wpdb->prepare(
					"SELECT * FROM {$this->table_name} WHERE module_id = %d ORDER BY id ASC",
					$module_id
				)
			);
			$this->set_cache( $cache_key, $questions, HOUR_IN_SECONDS );
		}
		return $questions;
	}

	/**
	 * Fetch a single question tracking record entry row by its primary key ID.
	 *
	 * @param int $question_id The question primary key ID.
	 * @return object|null
	 */
	public function get_question_by_id( $question_id ) {
		$cache_key = 'question_id_' . (int) $question_id;
		$question  = $this->get_cache( $cache_key );

		if ( false === $question ) {
			$question = $this->wpdb->get_row(
				$this->wpdb->prepare(
					"SELECT * FROM {$this->table_name} WHERE id = %d",
					$question_id
				)
			);
			if ( $question ) {
				$this->set_cache( $cache_key, $question, HOUR_IN_SECONDS );
			}
		}
		return $question;
	}

	/**
	 * Store a brand new question item row tracking structure.
	 *
	 * @param array $data Sanitized array structure via RequestValidator.
	 * @return int|false Newly assigned auto-increment primary key ID or false.
	 */
	public function create_question( $data ) {
		// The add-question form sends options as an array (one item per line); store them as newline text, the format the edit form and lesson renderer read.
		$options = $data['options'] ?? ( $data['answer_options'] ?? '' );
		if ( is_array( $options ) ) {
			$options = implode( "\n", array_map( 'sanitize_text_field', $options ) );
		}

		$inserted = $this->wpdb->insert(
			$this->table_name,
			array(
				'module_id'      => (int) ( $data['module_id'] ?? $data['quiz_id'] ),
				'question_text'  => wp_kses_post( $data['question_text'] ?? '' ),
				'question_type'  => sanitize_text_field( $data['question_type'] ?? 'multiple_choice' ),
				'options'        => sanitize_textarea_field( (string) $options ),
				'correct_answer' => sanitize_text_field( $data['correct_answer'] ?? '' ),
			)
		);

		if ( $inserted ) {
			$this->delete_cache( 'quiz_questions_' . ( $data['module_id'] ?? $data['quiz_id'] ) );
			return $this->wpdb->insert_id;
		}
		return false;
	}

	/**
	 * Completely strip a question entry and clear corresponding parent item caches.
	 *
	 * @param int $question_id The question primary key ID to delete.
	 * @return bool
	 */
	public function delete_question( $question_id ) {
		$question_id = (int) $question_id;
		$question    = $this->get_question_by_id( $question_id );

		if ( ! $question ) {
			return false;
		}

		$result = $this->wpdb->delete( $this->table_name, array( 'id' => $question_id ) );
		if ( $result ) {
			$target_id = isset( $question->module_id ) ? $question->module_id : ( isset( $question->quiz_id ) ? $question->quiz_id : 0 );
			$this->delete_cache( 'quiz_questions_' . $target_id );
			$this->delete_cache( 'question_id_' . $question_id );
			return true;
		}
		return false;
	}
}
