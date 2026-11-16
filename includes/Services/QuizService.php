<?php
/**
 * Quiz Service – Auto‑grading and submission logic orchestration layer.
 *
 * @package Voltora Academy for Divi
 */

namespace DP_LMS\Services;

use DP_LMS\Repositories\QuestionRepository;
use DP_LMS\Repositories\QuizRepository;
use DP_LMS\Repositories\GradeRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

/**
 * Quiz submission grading and result orchestration service.
 */
class QuizService {


	/**
	 * Question Management Data Repository.
	 *
	 * @var QuestionRepository
	 */
	private $question_repo;

	/**
	 * Quiz Submissions Log Data Repository
	 *
	 * @var QuizRepository
	 */
	private $quiz_repo;

	/**
	 * Grade Log Storage Data Repository
	 *
	 * @var GradeRepository
	 */
	private $grade_repo;

	/**
	 * Constructor instantiates encapsulated system data repositories natively.
	 */
	public function __construct() {
		$this->question_repo = class_exists( '\DP_LMS\Repositories\QuestionRepository' ) ? new QuestionRepository() : ( class_exists( 'DP_LMS_QuestionRepository' ) ? new \DP_LMS_QuestionRepository() : null );
		$this->quiz_repo     = class_exists( '\DP_LMS\Repositories\QuizRepository' ) ? new QuizRepository() : ( class_exists( 'DP_LMS_QuizRepository' ) ? new \DP_LMS_QuizRepository() : null );
		$this->grade_repo    = class_exists( '\DP_LMS\Repositories\GradeRepository' ) ? new GradeRepository() : ( class_exists( 'DP_LMS_GradeRepository' ) ? new \DP_LMS_GradeRepository() : null );
	}

	/**
	 * Auto‑grade a quiz submission and log operations securely via repositories.
	 *
	 * @param int   $student_id WordPress User Identity ID tracking student profiles.
	 * @param int   $module_id  Target module primary identification key (interactive_quiz block).
	 * @param array $responses  Associative payload array of answers keyed by question database ID.
	 * @return int Calculated evaluation percentage grade mark score scaled to a 0‑100 integer bounds.
	 */
	public function grade_quiz( $student_id, $module_id, array $responses ) {
		$student_id = absint( $student_id );
		$module_id  = absint( $module_id );

		if ( empty( $student_id ) || empty( $module_id ) ) {
			return 0;
		}

		// Corrected architectural loop mapping to extract questions via QuestionRepository.
		$questions = $this->question_repo->get_questions_by_quiz( $module_id );
		if ( empty( $questions ) ) {
			return 0;
		}

		$total   = count( $questions );
		$correct = 0;

		foreach ( $questions as $q ) {
			$q_id        = intval( $q->id );
			$user_answer = isset( $responses[ $q_id ] ) ? $responses[ $q_id ] : '';

			if ( $this->is_answer_correct( $q, $user_answer ) ) {
				++$correct;
			}
		}

		$grade = ( $total > 0 ) ? intval( round( ( $correct / $total ) * 100 ) ) : 0;
		$grade = min( 100, max( 0, $grade ) );

		// 1. Commit grade (required for Avg Grade / reports).
		if ( ! $this->grade_repo ) {
			return 0;
		}
		$grade_id = $this->grade_repo->log_grade(
			array(
				'student_id' => $student_id,
				'module_id'  => $module_id,
				'grade'      => $grade,
			)
		);
		if ( false === $grade_id ) {
			return 0;
		}

		// 2. Commit submission log when repository is available.
		if ( $this->quiz_repo ) {
			$this->quiz_repo->log_submission(
				array(
					'student_id' => $student_id,
					'module_id'  => $module_id,
					'responses'  => $responses,
					'status'     => 'completed',
				)
			);
		}

		// Invalidate internal transient structures immediately to prevent interface stale reads.
		wp_cache_delete( 'quiz_submitted_' . $student_id . '_' . $module_id, 'voltora_academy' );

		return $grade;
	}
	/**
	 * Compare a student's answer payload item with the correct matching answer configuration strings.
	 *
	 * @param object $question    Question structural parameters database object tracking correct values.
	 * @param mixed  $user_answer Unsanitized incoming answer string values or evaluation choice index arrays.
	 * @return bool True if value arrays or matching character strings conform identically, false otherwise.
	 */
	private function is_answer_correct( $question, $user_answer ) {
		if ( ! is_object( $question ) || ! isset( $question->correct_answer ) ) {
			return false;
		}

		$correct = trim( (string) $question->correct_answer );
		$type    = isset( $question->question_type ) ? sanitize_key( $question->question_type ) : 'single_choice';

		switch ( $type ) {
			case 'true_false':
			case 'single_choice':
			case 'fill_blank':
				// Handle basic string evaluations using secure case-insensitive criteria.
				$normalized_user = trim( is_array( $user_answer ) ? implode( '', $user_answer ) : (string) $user_answer );
				return 0 === strcasecmp( $normalized_user, $correct );

			case 'multiple_choice':
				// Resolve multi-checkbox items dynamically by cross-referencing choice matrices.
				$user_array = is_array( $user_answer ) ? $user_answer : explode( ',', (string) $user_answer );

				// Handle variation row splits formatting criteria matching common newline lists entries.
				$correct_array = explode( ',', str_replace( array( "\r", "\n" ), ',', $correct ) );

				$user_array    = array_filter( array_map( 'trim', $user_array ) );
				$correct_array = array_filter( array_map( 'trim', $correct_array ) );

				sort( $user_array );
				sort( $correct_array );

				return $user_array === $correct_array;

			default:
				return false;
		}
	}
	/**
	 * Get last quiz result for clean renderer access (MVC delegation).
	 *
	 * @param int $module_id Quiz module ID.
	 * @param int $student_id Student ID.
	 * @return string 'passed'|'failed'|''
	 */
	public function get_last_quiz_result( $module_id, $student_id ) {
		$student_id = absint( $student_id );
		$module_id  = absint( $module_id );

		if ( empty( $student_id ) || empty( $module_id ) || ! $this->grade_repo ) {
			return '';
		}

		$grade = $this->grade_repo->get_user_quiz_grade( $student_id, $module_id );

		if ( $grade && isset( $grade->grade ) ) {
			return ( $grade->grade >= 70 ) ? 'passed' : 'failed';
		}

		return '';
	}
}
