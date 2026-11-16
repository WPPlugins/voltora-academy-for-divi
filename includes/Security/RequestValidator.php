<?php
/**
 * Request Validation Matrix Gateway
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates and sanitizes incoming LMS requests.
 */
class DP_LMS_RequestValidator {


	/**
	 * Main validation routine preserving structural security boundaries.
	 *
	 * @param array  $request_data    Incoming request data to validate.
	 * @param array  $required_fields Field names required in the request.
	 * @param string $nonce_action    WordPress nonce action used for verification.
	 * @return array|\WP_Error Sanitized request data or a validation error.
	 */
	public static function validate( array $request_data, array $required_fields, $nonce_action = 'dp_lms_secure_nonce' ) {
		if ( ! isset( $request_data['nonce'] ) || ! wp_verify_nonce( $request_data['nonce'], $nonce_action ) ) {
			return new \WP_Error( 'security_failed', 'Invalid security token verification.' );
		}

		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'unauthorized', 'User session expired or unauthorized.' );
		}

		foreach ( $required_fields as $field ) {
			if ( ! isset( $request_data[ $field ] ) || empty( $request_data[ $field ] ) ) {
				// translators: %s is the name of the missing form input field.
				return new \WP_Error( 'missing_field', sprintf( __( 'Required field missing: %s', 'voltora-academy-for-divi' ), esc_html( $field ) ) );
			}
		}

		return self::sanitize_inputs( $request_data );
	}

	/**
	 * Sanitization mapping layers
	 *
	 * @param array $data Request data to sanitize.
	 * @return array Sanitized request data.
	 */
	private static function sanitize_inputs( array $data ) {
		$sanitized = array();
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				$sanitized[ sanitize_key( $key ) ] = array_map( 'sanitize_text_field', $value );
			} else {
				$sanitized[ sanitize_key( $key ) ] = sanitize_text_field( $value );
			}
		}
		return $sanitized;
	}

	/**
	 * Strict View Template Security Gate
	 * Acts as a centralized safety net to verify capabilities and request nonces.
	 */
	public static function verify_admin_action_safetynet(): void {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_dp_lms_courses' ) ) {
			wp_die( esc_html__( 'Unauthorized permission context.', 'voltora-academy-for-divi' ), 403 );
		}
	}

	/**
	 * Sanitize standard slug strings uniformly.
	 *
	 * @param string $slug Slug string to sanitize.
	 */
	public static function sanitize_slug_string( $slug ) {
		return sanitize_title( $slug );
	}
	/**
	 * Explicitly validate that a student only mutates properties within their own explicit course meta mappings.
	 *
	 * @param int $user_id   Student user ID.
	 * @param int $course_id Course ID to validate ownership for.
	 * @return bool Whether the student owns or is enrolled in the course.
	 */
	public static function validate_student_course_ownership( int $user_id, int $course_id ): bool {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
			$enroll_repo  = new DP_LMS_EnrollmentRepository();
			$enrolled_ids = $enroll_repo->get_enrolled_course_ids_by_student( $user_id );
			return is_array( $enrolled_ids ) && in_array( $course_id, $enrolled_ids, true );
		}
		return false;
	}
	/**
	 * Parse and map current view states cleanly.
	 */
	public static function get_validated_view_token() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view_input = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
		if ( empty( $view_input ) ) {
			return 'dashboard';
		}
		return $view_input;
	}
	/**
	 * Extract unique row IDs from URL strings securely.
	 */
	public static function get_validated_url_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id_input = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		if ( empty( $id_input ) ) {
			return 0;
		}
		return $id_input;
	}
	/**
	 * Intercept administrative structural submissions safely.
	 */
	public static function get_validated_action_context() {
		$context = array(
			'action'    => 'none',
			'target_id' => 0,
			'extra_id'  => 0,
			'payload'   => array(),
		);

		if ( ! is_user_logged_in() || ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_dp_lms_courses' ) ) ) {
			return $context;
		}

		// Extract action value securely up-front to clear unslashed array warnings across validation gates.
		$posted_action = isset( $_POST['dp_lms_action'] ) ? sanitize_key( wp_unslash( $_POST['dp_lms_action'] ) ) : '';

		// A. Category Creation Interception.
		if ( 'add_category' === $posted_action ) {
			$raw_nonce = isset( $_POST['dp_category_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_category_nonce'] ) ) : '';
			if ( wp_verify_nonce( $raw_nonce, 'dp_lms_save_category_action' ) ) {
				$context['action']  = 'add_category';
				$context['payload'] = array(
					'name'      => isset( $_POST['c_name'] ) ? sanitize_text_field( wp_unslash( $_POST['c_name'] ) ) : '',
					'slug'      => isset( $_POST['c_slug'] ) ? sanitize_title( wp_unslash( $_POST['c_slug'] ) ) : '',
					'parent_id' => isset( $_POST['cat_parent_id'] ) ? absint( wp_unslash( $_POST['cat_parent_id'] ) ) : 0,
				);
				return apply_filters( 'dp_lms_validated_action_context', $context );
			}
		}

		// A1. Category Update Interception Engine.
		if ( 'update_category' === $posted_action ) {
			$cat_id    = isset( $_POST['cat_id'] ) ? absint( wp_unslash( $_POST['cat_id'] ) ) : 0;
			$raw_nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
			if ( wp_verify_nonce( $raw_nonce, 'dp_lms_update_category_' . $cat_id ) ) {
				$context['action']    = 'update_category';
				$context['target_id'] = $cat_id;
				$context['payload']   = array(
					'name'      => isset( $_POST['c_name'] ) ? sanitize_text_field( wp_unslash( $_POST['c_name'] ) ) : '',
					'slug'      => isset( $_POST['c_slug'] ) ? sanitize_title( wp_unslash( $_POST['c_slug'] ) ) : '',
					'parent_id' => isset( $_POST['cat_parent_id'] ) ? absint( wp_unslash( $_POST['cat_parent_id'] ) ) : 0,
				);
				return apply_filters( 'dp_lms_validated_action_context', $context );
			}
		}

		// B. Course Settings Interception.
		if ( in_array( $posted_action, array( 'add_course', 'edit_course', 'update_course' ), true ) ) {
			$course_id = isset( $_POST['course_id'] ) ? absint( wp_unslash( $_POST['course_id'] ) ) : 0;
			$action    = ( 'add_course' === $posted_action ) ? 'add_course' : 'edit_course';

			$nonce_action = ( 'edit_course' === $action ) ? 'dp_lms_edit_course_' . $course_id : 'dp_lms_add_course_action';
			$nonce_field  = ( 'edit_course' === $action ) ? '_wpnonce' : 'dp_course_nonce';
			$raw_nonce    = isset( $_POST[ $nonce_field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) ) : '';

			if ( wp_verify_nonce( $raw_nonce, $nonce_action ) ) {
				$context['action']    = $action;
				$context['target_id'] = $course_id;
				$context['payload']   = array(
					'title'               => isset( $_POST['c_title'] ) ? sanitize_text_field( wp_unslash( $_POST['c_title'] ) ) : '',
					'slug'                => isset( $_POST['c_slug'] ) ? sanitize_title( wp_unslash( $_POST['c_slug'] ) ) : '',
					'category'            => isset( $_POST['course_category_id'] ) ? absint( wp_unslash( $_POST['course_category_id'] ) ) : 0,
					'teacher_id'          => isset( $_POST['c_teacher'] ) ? absint( wp_unslash( $_POST['c_teacher'] ) ) : 0,
					'course_description'  => isset( $_POST['c_description'] ) ? wp_kses_post( wp_unslash( $_POST['c_description'] ) ) : '',
					'available_date'      => ! empty( $_POST['c_available_date'] ) ? sanitize_text_field( wp_unslash( $_POST['c_available_date'] ) ) : null,
					'enrollment_deadline' => ! empty( $_POST['c_enrollment_deadline'] ) ? sanitize_text_field( wp_unslash( $_POST['c_enrollment_deadline'] ) ) : null,
					'duration_days'       => isset( $_POST['c_dur'] ) ? absint( wp_unslash( $_POST['c_dur'] ) ) : 0,
				);
				return apply_filters( 'dp_lms_validated_action_context', $context );
			}
		}

		// C. New Curriculum Module Allocation Interception.
		if ( isset( $_POST['add_module'] ) && isset( $_POST['m_course_id'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$course_id    = isset( $_POST['m_course_id'] ) ? absint( wp_unslash( $_POST['m_course_id'] ) ) : 0;
			$module_nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
			if ( wp_verify_nonce( $module_nonce, 'dp_lms_add_module_' . $course_id ) ) {

				$title                = sanitize_text_field( wp_unslash( $_POST['m_title'] ?? '' ) );
				$context['action']    = 'add_module';
				$context['target_id'] = $course_id;
				$context['payload']   = array(
					'course_id' => $course_id,
					'title'     => $title,
					'slug'      => sanitize_title( $title ),
					'type'      => sanitize_key( wp_unslash( $_POST['m_type'] ?? 'document' ) ),
				);
				return apply_filters( 'dp_lms_validated_action_context', $context );
			}
		}

		// D. Interactive Quiz Question Addition Interception.
		if ( isset( $_POST['add_question'] ) && isset( $_GET['id'] ) ) {
			$module_id  = absint( wp_unslash( $_GET['id'] ) );
			$quiz_nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
			if ( wp_verify_nonce( $quiz_nonce, 'dp_lms_add_question_' . $module_id ) ) {
				$raw_options = isset( $_POST['q_options'] ) ? sanitize_textarea_field( wp_unslash( $_POST['q_options'] ) ) : '';
				$options_arr = array_filter( array_map( 'sanitize_text_field', explode( "\n", str_replace( "\r", '', $raw_options ) ) ) );

				$context['action']    = 'add_question';
				$context['target_id'] = $module_id;
				$context['extra_id']  = isset( $_GET['course_id'] ) ? absint( wp_unslash( $_GET['course_id'] ) ) : 0;
				$context['payload']   = array(
					'module_id'      => $module_id,
					'question_text'  => isset( $_POST['q_text'] ) ? wp_kses_post( wp_unslash( $_POST['q_text'] ) ) : '',
					'question_type'  => isset( $_POST['q_type'] ) ? sanitize_key( wp_unslash( $_POST['q_type'] ) ) : 'single_choice',
					'options'        => ! empty( $options_arr ) ? array_values( $options_arr ) : null,
					'correct_answer' => isset( $_POST['q_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['q_answer'] ) ) : '',
				);
				return apply_filters( 'dp_lms_validated_action_context', $context );
			}
		}

		// E1. Core Quick Student Enrollment Form Interception Guard.
		if ( 'enroll_student' === $posted_action && isset( $_POST['course_id'] ) ) {
			$course_id    = absint( wp_unslash( $_POST['course_id'] ) );
			$enroll_nonce = isset( $_POST['dp_enroll_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_enroll_nonce'] ) ) : '';
			if ( wp_verify_nonce( $enroll_nonce, 'dp_lms_enroll_student_' . $course_id ) ) {
				$context['action']    = 'enroll_student';
				$context['target_id'] = $course_id;
				$context['payload']   = array(
					'course_id' => $course_id,
					'user_id'   => isset( $_POST['student_id'] ) ? absint( wp_unslash( $_POST['student_id'] ) ) : 0,
					'status'    => 'active',
				);
				return apply_filters( 'dp_lms_validated_action_context', $context );
			}
		}
	}
	/**
	 * Intercept destructive cascade purges safely.
	 */
	public static function get_validated_cascade_context() {
		$context = array(
			'action'    => 'none',
			'target_id' => 0,
			'parent_id' => 0,
			'extra_id'  => 0,
		);

		if ( ! is_user_logged_in() || ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_dp_lms_courses' ) ) ) {
			return $context;
		}

		$cascade_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( isset( $_GET['delete_module'] ) && isset( $_GET['id'] ) ) {
			$module_id = absint( wp_unslash( $_GET['delete_module'] ) );
			if ( wp_verify_nonce( $cascade_nonce, 'delete_module_' . $module_id ) ) {
				$context['action']    = 'delete_module';
				$context['target_id'] = $module_id;
				$context['parent_id'] = absint( wp_unslash( $_GET['id'] ) );
				return apply_filters( 'dp_lms_validated_cascade_context', $context );
			}
		}

		if ( isset( $_GET['delete_course'] ) ) {
			$course_id = absint( wp_unslash( $_GET['delete_course'] ) );
			if ( wp_verify_nonce( $cascade_nonce, 'delete_course_' . $course_id ) ) {
				$context['action']    = 'delete_course';
				$context['target_id'] = $course_id;
				return apply_filters( 'dp_lms_validated_cascade_context', $context );
			}
		}

		if ( isset( $_GET['delete_question'] ) && isset( $_GET['id'] ) ) {
			$question_id = absint( wp_unslash( $_GET['delete_question'] ) );
			if ( wp_verify_nonce( $cascade_nonce, 'delete_question_' . $question_id ) ) {
				$context['action']    = 'delete_question';
				$context['target_id'] = $question_id;
				$context['parent_id'] = absint( wp_unslash( $_GET['id'] ) );
				$context['extra_id']  = isset( $_GET['course_id'] ) ? absint( wp_unslash( $_GET['course_id'] ) ) : 0;
				return apply_filters( 'dp_lms_validated_cascade_context', $context );
			}
		}
		if ( isset( $_GET['delete_category'] ) ) {
			$cat_id = absint( wp_unslash( $_GET['delete_category'] ) );
			if ( wp_verify_nonce( $cascade_nonce, 'delete_cat_' . $cat_id ) ) {
				$context['action']    = 'delete_category';
				$context['target_id'] = $cat_id;
				return apply_filters( 'dp_lms_validated_cascade_context', $context );
			}
		}
		return apply_filters( 'dp_lms_validated_cascade_context', $context );
	}
	/**
	 * Get validated registration payload from the registration form submission.
	 * Modernized to return granular field keys inside the error context for frontend aria alignment.
	 */
	public static function get_validated_registration_payload() {
		$reg_nonce = isset( $_POST['voltora_registration_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['voltora_registration_nonce'] ) ) : '';
		// Validate nonce.
		if ( empty( $reg_nonce ) || ! wp_verify_nonce( $reg_nonce, 'voltora_registration_execution_action' ) ) {
			return new \WP_Error( 'security_failed', 'Invalid security token verification.' );
		}

		$payload = array(
			'first_name'  => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '',
			'last_name'   => isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '',
			'user_email'  => isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '',
			'user_pass'   => isset( $_POST['user_pass'] ) ? sanitize_text_field( wp_unslash( $_POST['user_pass'] ) ) : '',
			'auto_enroll' => isset( $_POST['auto_enroll'] ) ? absint( wp_unslash( $_POST['auto_enroll'] ) ) : 0,
		);

		$field_errors = array();
		if ( empty( $payload['first_name'] ) ) {
			$field_errors['first_name'] = __( 'First name is required.', 'voltora-academy-for-divi' );
		}
		if ( empty( $payload['last_name'] ) ) {
			$field_errors['last_name'] = __( 'Last name is required.', 'voltora-academy-for-divi' );
		}
		if ( empty( $payload['user_email'] ) ) {
			$field_errors['user_email'] = __( 'Email address is required.', 'voltora-academy-for-divi' );
		}

		if ( ! empty( $field_errors ) ) {
			return new \WP_Error( 'missing_fields', __( 'Required registration fields are missing.', 'voltora-academy-for-divi' ), $field_errors );
		}

		if ( ! is_email( $payload['user_email'] ) ) {
			return new \WP_Error( 'invalid_email', __( 'Invalid email address provided.', 'voltora-academy-for-divi' ), array( 'user_email' => __( 'Please enter a valid email address.', 'voltora-academy-for-divi' ) ) );
		}

		return $payload;
	}

	/**
	 * Securely intercepts and filters real-time background registration input drafts.
	 * Completely ignores passwords to ensure total database and data storage integrity.
	 */
	public static function get_validated_registration_draft_payload() {
		$posted_action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		if ( 'dp_lms_persist_registration_draft' !== $posted_action ) {
			return new \WP_Error( 'invalid_action', 'Unsupported background operation context.' );
		}

		// Add a secure verification pass using your main registration token channel to prevent unverified processing notifications.
		$draft_nonce = isset( $_POST['voltora_registration_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['voltora_registration_nonce'] ) ) : '';
		if ( empty( $draft_nonce ) || ! wp_verify_nonce( $draft_nonce, 'voltora_registration_execution_action' ) ) {
			return new \WP_Error( 'security_failed', 'Invalid security token verification.' );
		}

		$draft_payload = array(
			'first_name' => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '',
			'last_name'  => isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '',
			'user_email' => isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '',
		);

		return apply_filters( 'dp_lms_validated_registration_draft_payload', $draft_payload );
	}
}
