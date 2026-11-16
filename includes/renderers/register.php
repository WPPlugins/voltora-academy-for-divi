<?php
/**
 * Registration Form presentation Controller Component
 *
 * Handles native formatting generation for registration contexts.
 * Enforces strict compliance with SafeColor Design and Additive MVC rules.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registration form presentation renderer.
 */
class Voltora_Register_Renderer {

	/**
	 * Build the presentation form markup string layout wrapper.
	 * Consumes standard CSS property design tokens safely.
	 *
	 * @param array $errors Existing input validation error messages from the request gateway.
	 * @return string Valid layout content context.
	 */
	public function render_form( $errors = array() ) {
		if ( is_user_logged_in() ) {
			return '<div class="voltora-register-success-msg">You are already logged in.</div>';
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- read-only view state; values sanitized immediately below
		$dp_lms_raw_auto_enroll = isset( $_GET['auto_enroll'] ) ? wp_unslash( $_GET['auto_enroll'] ) : '';
		$dp_lms_raw_redirect_to = isset( $_GET['redirect_to'] ) ? wp_unslash( $_GET['redirect_to'] ) : '';
		$dp_lms_raw_tab         = isset( $_GET['tab'] ) ? wp_unslash( $_GET['tab'] ) : '';
		// phpcs:enable

		$auto_enroll = $dp_lms_raw_auto_enroll ? absint( $dp_lms_raw_auto_enroll ) : 0;
		$redirect_to = $dp_lms_raw_redirect_to ? esc_url_raw( $dp_lms_raw_redirect_to ) : '';
		$active_tab  = ( 'login' === sanitize_key( $dp_lms_raw_tab ) ) ? 'login' : 'register';

		ob_start();
		?>
		<div class="dp-lms-register-card">

			<!-- Tabs -->
			<div class="dp-lms-auth-tabs">
				<button type="button" class="dp-lms-auth-tab <?php echo 'login' === $active_tab ? 'active' : ''; ?>" data-tab="login">
					<?php esc_html_e( 'Login', 'voltora-academy-for-divi' ); ?>
				</button>
				<button type="button" class="dp-lms-auth-tab <?php echo 'register' === $active_tab ? 'active' : ''; ?>" data-tab="register">
					<?php esc_html_e( 'Register', 'voltora-academy-for-divi' ); ?>
				</button>
			</div>

			<!-- LOGIN FORM -->
			<div class="dp-lms-auth-form-wrapper<?php echo ( 'login' === $active_tab ) ? ' is-active' : ''; ?>" data-form="login">
				<h2 class="dp-lms-register-title">
				<?php
				// translators: login welcome heading.
				esc_html_e( 'Welcome Back', 'voltora-academy-for-divi' );
				?>
				</h2>

				<form id="dp-lms-login-ajax-form" class="dp-lms-register-form" method="post">
					<?php wp_nonce_field( 'voltora_login_action', 'voltora_login_nonce' ); ?>
					<?php
					// Extra hidden login fields from extensions. Free login never enrolls (see process_login_ajax()).
					do_action( 'dp_lms_register_login_form_fields', $auto_enroll );
					?>

					<div class="voltora-form-row-group">
						<input type="text" name="log" placeholder="<?php esc_attr_e( 'Username or Email', 'voltora-academy-for-divi' ); ?>" required autocomplete="username">
					</div>
					<div class="voltora-form-row-group">
						<input type="password" name="pwd" placeholder="<?php esc_attr_e( 'Password', 'voltora-academy-for-divi' ); ?>" required autocomplete="current-password">
					</div>

					<div class="voltora-form-submission-track">
						<button type="submit" class="dp-lms-register-button"><?php esc_html_e( 'Log In', 'voltora-academy-for-divi' ); ?></button>
					</div>
				</form>
			</div>

			<!-- REGISTER FORM -->
			<div class="dp-lms-auth-form-wrapper<?php echo ( 'register' === $active_tab ) ? ' is-active' : ''; ?>" data-form="register">
				<h2 class="dp-lms-register-title"><?php esc_html_e( 'Create New Account', 'voltora-academy-for-divi' ); ?></h2>

				<?php if ( ! empty( $errors ) ) : ?>
					<div class="dp-lms-register-error"><?php echo esc_html( implode( ' ', $errors ) ); ?></div>
				<?php endif; ?>

				<form id="dp-lms-register-ajax-form" class="dp-lms-register-form" method="post">
					<?php wp_nonce_field( 'voltora_registration_execution_action', 'voltora_registration_nonce' ); ?>
					<input type="hidden" name="dp_lms_action" value="submit_registration">
					<?php
					if ( $auto_enroll ) :
						?>
						<input type="hidden" name="auto_enroll" value="<?php echo esc_attr( $auto_enroll ); ?>"><?php endif; ?>
					<?php
					if ( $redirect_to ) :
						?>
						<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>"><?php endif; ?>
					<?php
					// Extra hidden register fields from extensions.
					do_action( 'dp_lms_register_form_fields', $auto_enroll );
					?>

					<div class="voltora-form-row-group">
						<input type="text" name="first_name" placeholder="<?php esc_attr_e( 'First Name', 'voltora-academy-for-divi' ); ?>" required autocomplete="given-name">
					</div>
					<div class="voltora-form-row-group">
						<input type="text" name="last_name" placeholder="<?php esc_attr_e( 'Last Name', 'voltora-academy-for-divi' ); ?>" required autocomplete="family-name">
					</div>
					<div class="voltora-form-row-group">
						<input type="text" name="user_login" placeholder="<?php esc_attr_e( 'Username', 'voltora-academy-for-divi' ); ?>" required autocomplete="username">
					</div>
					<div class="voltora-form-row-group">
						<input type="email" name="user_email" placeholder="<?php esc_attr_e( 'Email Address', 'voltora-academy-for-divi' ); ?>" required autocomplete="email">
					</div>
					<div class="voltora-form-row-group">
						<input type="password" name="user_pass" placeholder="<?php esc_attr_e( 'Password', 'voltora-academy-for-divi' ); ?>" required autocomplete="new-password">
					</div>
					<div class="voltora-form-row-group">
						<input type="password" name="user_pass_confirm" placeholder="<?php esc_attr_e( 'Confirm Password', 'voltora-academy-for-divi' ); ?>" required autocomplete="new-password">
					</div>

					<div class="dp-lms-consent-wrapper">
						<input type="checkbox" id="dp_lms_consent" name="dp_lms_consent" value="1" required>
						<label for="dp_lms_consent"><?php esc_html_e( 'I consent to the collection and retention of my educational records.', 'voltora-academy-for-divi' ); ?></label>
					</div>

					<div class="voltora-form-submission-track">
						<button type="submit" class="dp-lms-register-button"><?php esc_html_e( 'Register Account', 'voltora-academy-for-divi' ); ?></button>
					</div>
				</form>
			</div>

		</div>

		<?php
		return ob_get_clean();
	}

	/**
	 * Process registration form submission via AJAX.
	 *
	 * @return void
	 */
	public function process_registration_ajax() {

		// Verify nonce.
		if ( ! isset( $_POST['voltora_registration_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['voltora_registration_nonce'] ) ), 'voltora_registration_execution_action' ) ) {
			wp_send_json_error( __( 'Security check failed.', 'voltora-academy-for-divi' ) );
			return;
		}

		// Validate form data.
		$first_name = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
		$last_name  = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
		$user_login = sanitize_user( wp_unslash( $_POST['user_login'] ?? '' ) );
		$user_email = sanitize_email( wp_unslash( $_POST['user_email'] ?? '' ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized
		$user_pass = isset( $_POST['user_pass'] ) ? wp_unslash( $_POST['user_pass'] ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized
		$user_pass_confirm = isset( $_POST['user_pass_confirm'] ) ? wp_unslash( $_POST['user_pass_confirm'] ) : '';

		// Basic validation.
		$errors = array();
		if ( empty( $first_name ) ) {
			$errors[] = __( 'First name is required.', 'voltora-academy-for-divi' );
		}
		if ( empty( $last_name ) ) {
			$errors[] = __( 'Last name is required.', 'voltora-academy-for-divi' );
		}
		if ( empty( $user_login ) ) {
			$errors[] = __( 'Username is required.', 'voltora-academy-for-divi' );
		}
		if ( empty( $user_email ) ) {
			$errors[] = __( 'Email is required.', 'voltora-academy-for-divi' );
		} elseif ( ! is_email( $user_email ) ) {
			$errors[] = __( 'Invalid email format.', 'voltora-academy-for-divi' );
		}
		if ( empty( $user_pass ) ) {
			$errors[] = __( 'Password is required.', 'voltora-academy-for-divi' );
		} elseif ( strlen( $user_pass ) < 8 ) {
			$errors[] = __( 'Password must be at least 8 characters long.', 'voltora-academy-for-divi' );
		}
		if ( $user_pass !== $user_pass_confirm ) {
			$errors[] = __( 'Passwords do not match.', 'voltora-academy-for-divi' );
		}

		// Consent checkbox (the form marks it required; enforce it on the server too).
		$consent = isset( $_POST['dp_lms_consent'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_lms_consent'] ) ) : '';
		if ( '1' !== $consent ) {
			$errors[] = __( 'Please tick the consent box to register.', 'voltora-academy-for-divi' );
		}

		// Check for existing user.
		if ( username_exists( $user_login ) ) {
			$errors[] = __( 'Username already exists.', 'voltora-academy-for-divi' );
		}
		if ( email_exists( $user_email ) ) {
			$errors[] = __( 'Email address is already registered.', 'voltora-academy-for-divi' );
		}

		if ( ! empty( $errors ) ) {
			wp_send_json_error( implode( ' ', $errors ) );
			return;
		}

		// Create user.
		$user_id = wp_insert_user(
			array(
				'user_login' => $user_login,
				'user_email' => $user_email,
				'user_pass'  => $user_pass,
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'role'       => 'dp_student',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( $user_id->get_error_message() );
			return;
		}

		// Capture course ID from auto_enroll.
		$course_id = ! empty( $_POST['auto_enroll'] ) ? absint( $_POST['auto_enroll'] ) : 0;

		// dp_lms_can_enroll_from_request: true in Free (every course is free). Context: 'ajax_register',
		// 'legacy_register' or 'hub_free'. dp_lms_after_request_enrollment fires after the enrollment.
		if ( $course_id && class_exists( 'Voltora\\Academy\\Services\\EnrollmentService' ) && apply_filters( 'dp_lms_can_enroll_from_request', true, $course_id, $user_id, 'ajax_register' ) ) {
			$enrollment_service = new Voltora\Academy\Services\EnrollmentService();
			$enrollment_service->enroll_student( $user_id, $course_id );
			do_action( 'dp_lms_after_request_enrollment', $course_id, $user_id, 'ajax_register' );
		}

		// Send success response.
		$course_id   = ! empty( $_POST['auto_enroll'] ) ? absint( $_POST['auto_enroll'] ) : 0;
		$redirect_to = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';

		// Priority 1: auto_enroll → Welcome. Priority 2: redirect_to. Else: Welcome fallback.
		if ( $course_id > 0 ) {
			$redirect_url = add_query_arg(
				array(
					'user_context' => $user_id,
					'auto_enroll'  => $course_id,
				),
				home_url( '/welcome/' )
			);
		} elseif ( ! empty( $redirect_to ) ) {
			$redirect_url = wp_validate_redirect( $redirect_to, home_url( '/welcome/' ) );
		} else {
			$redirect_url = home_url( '/welcome/' );
		}

		wp_send_json_success(
			array(
				'message'  => __( 'Registration successful!', 'voltora-academy-for-divi' ),
				'redirect' => $redirect_url,
			)
		);
	}
	/**
	 * Register AJAX handlers - this should be called from outside the class.
	 */
	public static function register_ajax_handlers() {
		add_action( 'wp_ajax_nopriv_dp_lms_submit_registration', array( new self(), 'process_registration_ajax' ) );
		add_action( 'wp_ajax_dp_lms_submit_registration', array( new self(), 'process_registration_ajax' ) );

		// New AJAX Login Handler.
		add_action( 'wp_ajax_nopriv_voltora_ajax_login', array( new self(), 'process_login_ajax' ) );
		add_action( 'wp_ajax_voltora_ajax_login', array( new self(), 'process_login_ajax' ) );
	}

	/**
	 * Process Login via AJAX.
	 */
	public function process_login_ajax() {
		// Extract the submission token directly from the primary variable field or core fallback tracking targets.
		$posted_nonce = '';
		if ( ! empty( $_POST['voltora_login_nonce'] ) ) {
			$posted_nonce = sanitize_text_field( wp_unslash( $_POST['voltora_login_nonce'] ) );
		} elseif ( ! empty( $_POST['_wpnonce'] ) ) {
			$posted_nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
		}

		if ( empty( $posted_nonce ) || ! wp_verify_nonce( $posted_nonce, 'voltora_login_action' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'voltora-academy-for-divi' ) ) );
		}

		$creds = array(
			'user_login'    => sanitize_text_field( wp_unslash( $_POST['log'] ?? '' ) ),
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Password must not be sanitized.
			'user_password' => isset( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : '',
			'remember'      => true,
		);
		$user  = wp_signon( $creds, is_ssl() );

		if ( is_wp_error( $user ) ) {
			wp_send_json_error( array( 'message' => $user->get_error_message() ) );
		}
		$dp_lms_course_id = ! empty( $_POST['auto_enroll'] ) ? absint( $_POST['auto_enroll'] ) : 0;
		// Login enrolls only if an extension allows it (dp_lms_can_enroll_on_login defaults to false).
		if ( $dp_lms_course_id && class_exists( 'Voltora\\Academy\\Services\\EnrollmentService' ) && apply_filters( 'dp_lms_can_enroll_on_login', false, $dp_lms_course_id, $user->ID ) ) {
			if ( ! in_array( 'dp_student', (array) $user->roles, true ) && ! user_can( $user, 'manage_dp_lms_courses' ) ) {
				$user->add_role( 'dp_student' );
			}
			( new Voltora\Academy\Services\EnrollmentService() )->enroll_student( $user->ID, $dp_lms_course_id );
			do_action( 'dp_lms_after_request_enrollment', $dp_lms_course_id, $user->ID, 'ajax_login' );
		}

		// Success — return redirect URL (let onboarding router handle final destination).
		wp_send_json_success(
			array(
				'message'  => __( 'Login successful!', 'voltora-academy-for-divi' ),
				'redirect' => apply_filters( 'voltora_login_redirect', home_url( '/my-account' ), '', $user ),
			)
		);
	}
}
