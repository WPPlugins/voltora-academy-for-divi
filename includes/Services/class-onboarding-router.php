<?php
/**
 * Onboarding and Registration Flow Router
 * Expectations: Register -> Welcome (Magic Moment) -> Login -> Student Portal.
 *
 * @package Voltora Academy for Divi
 */

namespace DP_LMS\Services;

use DP_LMS\Repositories\DP_LMS_EnrollmentRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

class DP_LMS_Onboarding_Router {


	/**
	 * Initialize routing actions and registration filters loop.
	 */
	public function __construct() {
		// Hook into user registration to track parameters and route to magic welcome screen.
		add_action( 'user_register', array( $this, 'process_student_registration_flow' ), 10, 1 );

		// Process automatic safe background repository enrollment assignment post-login.
		add_action( 'wp_login', array( $this, 'process_post_login_enrollment' ), 10, 2 );

		// Enforce Student Portal navigation filtering rules post-login.
		add_filter( 'login_redirect', array( $this, 'enforce_student_portal_redirection' ), 10, 3 );
	}

	/**
	 * Captures registration targets and paths users directly to the introductory landing experience.
	 * Explicitly avoids automatic login mechanisms to comply with strict WordPress security manual audits.
	 *
	 * @param int $user_id The newly generated subscriber profile identity record key.
	 */
	public function process_student_registration_flow( $user_id ) {
		$user_id = intval( $user_id );

		$nonce = isset( $_REQUEST['voltora_registration_nonce'] )
			? sanitize_text_field( wp_unslash( $_REQUEST['voltora_registration_nonce'] ) )
			: '';

		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'voltora_registration_execution_action' ) ) {
			return;
		}

		$auto_enroll_id = isset( $_REQUEST['auto_enroll'] ) ? absint( wp_unslash( $_REQUEST['auto_enroll'] ) ) : 0;
		$redirect_to    = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';

		if ( $auto_enroll_id > 0 ) {
			update_user_meta( $user_id, '_dp_lms_pending_enroll', $auto_enroll_id );
		}

		// Post-login must go to the student portal, never back through Welcome.
		// Welcome is only the immediate post-register screen below.
		$portal_url = site_url( '/my-account/' );
		if ( ! empty( $redirect_to ) ) {
			$decoded = esc_url_raw( $redirect_to );
			// Ignore any pending target that points at Welcome (avoids double magic-moment).
			if ( $decoded && false === strpos( $decoded, '/welcome' ) ) {
				$portal_url = $decoded;
			}
		}
		update_user_meta( $user_id, '_dp_lms_pending_redirect', $portal_url );

		// If this is an AJAX request, do NOT redirect here – let the AJAX handler send the JSON response.
		if ( wp_doing_ajax() ) {
			return;
		}

		// Channel profiles directly into the custom introduction view workspace before login execution.
		$welcome_url = add_query_arg(
			array(
				'user_context' => $user_id,
				'flow'         => 'welcome',
			),
			site_url( '/welcome' )
		);

		wp_safe_redirect( $welcome_url );
		exit;
	}
	/**
	 * Automatically processes enrollment tracking rules using the repository layer post manual user authentication.
	 *
	 * @param string   $user_login Signed authentication identity profile key string.
	 * @param \WP_User $user       Core WordPress user object properties definition.
	 */
	public function process_post_login_enrollment( $user_login, $user ) {
		if ( ! isset( $user->ID ) ) {
			return;
		}

		$pending_course_id = absint( get_user_meta( $user->ID, '_dp_lms_pending_enroll', true ) );

		if ( $pending_course_id > 0 ) {
			$enroll_repo = new \DP_LMS_EnrollmentRepository();

			// Safely pull matching instances via the decoupled repository tracking matrix to prevent duplicate keys.
			$exists = $enroll_repo->get_enrollment( $user->ID, $pending_course_id );

			if ( ! $exists ) {
				$enroll_repo->enroll_user(
					array(
						'student_id' => intval( $user->ID ),
						'course_id'  => $pending_course_id,
						'status'     => 'active',
					)
				);
			}

			// Clean up operational tracking parameters cleanly post database mutation.
			delete_user_meta( $user->ID, '_dp_lms_pending_enroll' );
		}
	}

	/**
	 * Smart post-login redirect.
	 * Teachers → Unified Portal | Students → Portal | Others → default behavior.
	 *
	 * @param string             $redirect_to           The default login redirect URL.
	 * @param string             $requested_redirect_to The originally requested redirect URL.
	 * @param \WP_User|\WP_Error $user              The authenticated user or login error.
	 * @return string The URL to redirect to after login.
	 */
	public function enforce_student_portal_redirection( $redirect_to, $requested_redirect_to, $user ) {
		if ( is_wp_error( $user ) || ! isset( $user->ID ) ) {
			return $redirect_to;
		}

		$user_id = intval( $user->ID );

		// Check for pending redirect from registration flow.
		$pending_redirect = get_user_meta( $user_id, '_dp_lms_pending_redirect', true );
		if ( ! empty( $pending_redirect ) ) {
			delete_user_meta( $user_id, '_dp_lms_pending_redirect' );
			$pending_redirect = esc_url_raw( $pending_redirect );
			// Hard rule: after login, do not show Welcome again.
			if ( $pending_redirect && false !== strpos( $pending_redirect, '/welcome' ) ) {
				return site_url( '/my-account/' );
			}
			if ( $pending_redirect ) {
				return $pending_redirect;
			}
		}

		// Teachers (dp_teacher role or manage_dp_lms_courses capability) → Unified Portal.
		if ( in_array( 'dp_teacher', (array) $user->roles, true ) || user_can( $user_id, 'manage_dp_lms_courses' ) ) {
			return site_url( '/my-account' );
		}

		// Students / Subscribers with LMS activity → Portal.
		if ( in_array( 'dp_student', (array) $user->roles, true ) || in_array( 'subscriber', (array) $user->roles, true ) ) {
			return site_url( '/my-account' );
		}

		// Default fallback (regular Woo customers, etc.).
		return $redirect_to;
	}
}
// Automatically mount into operational runtime initialization hooks.
new DP_LMS_Onboarding_Router();
