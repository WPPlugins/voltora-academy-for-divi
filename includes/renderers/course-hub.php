<?php
/**
 * Voltora Academy for Divi
 * Unified Course Hub View Renderer - Controller Layer
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the unified Course Hub module canvas.
 *
 * @param string $course_slug Course slug used to identify the course.
 */
function dp_lms_render_course_hub( $course_slug = '' ) {
	global $wp;

	// Sanitize.
	if ( class_exists( 'DP_LMS_RequestValidator' ) ) {
		$course_slug = DP_LMS_RequestValidator::sanitize_slug_string( $course_slug );
	} else {
		$course_slug = sanitize_title( $course_slug );
	}

	if ( empty( $course_slug ) ) {
		echo '<div class="dp-lms-error-alert">' . esc_html__( 'No routing parameters provided.', 'voltora-academy-for-divi' ) . '</div>';
		return;
	}

	if ( ! class_exists( 'DP_LMS_CourseRepository' ) ) {
		echo '<div class="dp-lms-error-alert">' . esc_html__( 'LMS Data Layer Engine missing.', 'voltora-academy-for-divi' ) . '</div>';
		return;
	}

	$course_repo = new DP_LMS_CourseRepository();
	$course_data = $course_repo->get_course_by_slug( $course_slug );

	if ( ! $course_data ) {
		echo '<div class="dp-lms-error-alert">' . esc_html__(
			'Course record could not be
resolved.',
			'voltora-academy-for-divi'
		) . '</div>';
		return;
	}

	// Intercept incoming query paths and route directly to the lesson controller engine
	// Pretty Permalinks-Aware Lesson Routing Layer.
	$target_lesson_slug = '';

	// Use WP query vars + path parsing (clean for renderer, strict human review preferred).
	$target_lesson_slug = sanitize_title( get_query_var( 'lesson_slug' ) );

	if ( empty( $target_lesson_slug ) && ! empty( $_GET['lesson_slug'] ) ) {
		$target_lesson_slug = sanitize_title( wp_unslash( $_GET['lesson_slug'] ) );
	}

	if ( empty( $target_lesson_slug ) && empty( $_GET['dp_lesson_id'] ) ) {
		// Path-based slug extraction for pretty permalinks.
		$request_uri   = isset( $GLOBALS['wp']->request ) ? $GLOBALS['wp']->request : '';
		$path_segments = array_filter( explode( '/', trim( $request_uri, '/' ) ) );
		if ( count( $path_segments ) >= 3 && in_array( 'courses', $path_segments, true ) ) {
			$target_lesson_slug = sanitize_title( end( $path_segments ) );
		}
	}

	// Trigger lesson renderer if needed.
	// A logged-in student without access to this course gets the guest hub below instead.
	$dp_lms_viewer     = wp_get_current_user();
	$dp_lms_is_staff   = (bool) array_intersect( array( 'dp_teacher', 'administrator' ), (array) $dp_lms_viewer->roles );
	$dp_lms_show_guest = is_user_logged_in() && ! $dp_lms_is_staff && class_exists( 'DP_LMS_EnrollmentRepository' ) && ! ( new DP_LMS_EnrollmentRepository() )->student_can_access_course( $dp_lms_viewer->ID, absint( $course_data->id ) );
	if ( ! $dp_lms_show_guest && ( ! empty( $target_lesson_slug ) || ! empty( $_GET['dp_lesson_id'] ) ) ) {
		$renderer_path = __DIR__ . '/lesson.php';
		if ( file_exists( $renderer_path ) ) {
			require_once $renderer_path;
		}
		if ( function_exists( 'dp_lms_render_lesson' ) ) {
			dp_lms_render_lesson( $course_slug, $target_lesson_slug );
			return;
		}
	}

	$course_id   = absint( $course_data->id );
	$course_name = $course_data->title;
	$category    = ! empty( $course_data->cat_name ) ? $course_data->cat_name : __( 'General', 'voltora-academy-for-divi' );
	$description = wp_kses_post( $course_data->course_description );

	// User state.
	$is_logged_in      = is_user_logged_in();
	$current_user      = $is_logged_in ? wp_get_current_user() : null;
	$user_id           = $is_logged_in ? (int) $current_user->ID : 0;
	$is_course_teacher = false;
	$is_enrolled       = false;

	// Instructor Mode only for this course's teacher (or full site admin).
	// Other teachers who do not teach and are not enrolled see the guest hub.
	if ( $is_logged_in && $current_user ) {
		$course_teacher_id = isset( $course_data->teacher_id ) ? (int) $course_data->teacher_id : 0;

		if ( current_user_can( 'manage_options' ) ) {
			$is_course_teacher = true;
		} elseif ( $course_teacher_id > 0 && $course_teacher_id === $user_id ) {
			$is_course_teacher = true;
		}

		if ( class_exists( 'DP_LMS_EnrollmentService' ) ) {
			$service_class      = apply_filters( 'dp_lms_enrollment_service_class', 'DP_LMS_EnrollmentService' );
			$enrollment_service = new $service_class();
			$is_enrolled        = $enrollment_service->is_student_enrolled( $user_id, $course_id );
			// Extensions may restrict course access through the shared access filter.
			$is_enrolled = $is_enrolled && (bool) apply_filters( 'dp_lms_student_can_access_course', true, (int) $course_id, (int) $user_id );
		}
	}

	if ( ! $is_logged_in || ( ! $is_course_teacher && ! $is_enrolled ) ) {
		dp_lms_render_hub_guest_view( $course_id, $course_name, $category, $description, $course_data );
	} elseif ( $is_course_teacher ) {
		dp_lms_render_hub_teacher_view( $course_id, $course_name, $course_data, $category, $course_slug );
	} else {
		dp_lms_render_hub_student_view( $course_id, $course_name, $category, $description, $course_data, $user_id, $course_slug );
	}

	// FREE ENROLLMENT HANDLER (for already logged-in users).
	$dp_lms_posted_action = isset( $_POST['dp_lms_action'] ) ? sanitize_key( wp_unslash( $_POST['dp_lms_action'] ) ) : '';
	if ( 'enroll_free' === $dp_lms_posted_action && is_user_logged_in() ) {
		$posted_course_id = isset( $_POST['course_id'] ) ? absint( wp_unslash( $_POST['course_id'] ) ) : 0;
		$enroll_nonce     = isset( $_POST['enroll_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['enroll_nonce'] ) ) : '';

		if ( $posted_course_id && wp_verify_nonce( $enroll_nonce, 'dp_lms_enroll_free_' . $posted_course_id ) && apply_filters( 'dp_lms_can_enroll_from_request', true, $posted_course_id, get_current_user_id(), 'hub_free' ) ) {
			if ( class_exists( 'DP_LMS_EnrollmentService' ) ) {
				$enrollment_service = new DP_LMS_EnrollmentService();
				$result             = $enrollment_service->enroll_student(
					get_current_user_id(),
					$posted_course_id
				);

				if ( ! is_wp_error( $result ) ) {
					do_action( 'dp_lms_after_request_enrollment', $posted_course_id, get_current_user_id(), 'hub_free' );
					wp_safe_redirect( add_query_arg( array(), home_url( $wp->request ) ) );
					exit;
				}
			}
		}
	}
}
/**
 * Render the guest/public course hub view.
 *
 * @param int    $course_id   Course ID.
 * @param string $course_name Course name.
 * @param string $category    Course category.
 * @param string $description Course description.
 * @param array  $course_data Course data.
 */
function dp_lms_render_hub_guest_view( $course_id, $course_name, $category, $description, $course_data ) {
	$public_curriculum = array();

	if ( class_exists( 'DP_LMS_ModuleRepository' ) ) {
		$module_repo       = new DP_LMS_ModuleRepository();
		$public_curriculum = $module_repo->get_modules_by_course( $course_id );
	}

	$is_logged_in = is_user_logged_in();

	// Setup strict flat configuration payload for human review compliance.
	$render_context = array(
		'requires_access' => false,
	);

	if ( has_filter( 'dp_lms_hub_guest_render_context' ) ) {
		$render_context = apply_filters( 'dp_lms_hub_guest_render_context', $render_context, $course_id, $course_data );
	}

	$requires_access = ( isset( $render_context['requires_access'] ) && true === $render_context['requires_access'] );
	?>
	<div class="dp-lms-hub-layout dp-lms-guest-canvas">
		<a href="#dp-lms-main-content" class="dp-lms-skip-link">Skip to main content</a>

		<div class="dp-lms-sidebar dp-guest-sidebar-left">
			<div class="dp-lms-sidebar-widget dp-guest-account-widget">
				<?php if ( $is_logged_in ) : ?>
					<div class="dp-widget-icon-cap" aria-hidden="true">🔓</div>
					<p><?php esc_html_e( "You've already registered! Enroll in this course to unlock the full curriculum and track your progress.", 'voltora-academy-for-divi' ); ?></p>
				<?php else : ?>
					<div class="dp-widget-icon-cap" aria-hidden="true">🎓</div>
					<p><?php esc_html_e( 'Create an account to track your progress and access course lessons.', 'voltora-academy-for-divi' ); ?></p>
				<?php endif; ?>
			</div>
			<div>
				<?php
				do_action( 'dp_lms_hub_guest_sidebar_top', $course_id, $course_data );
				?>
			</div>
		</div>


		<div id="dp-lms-main-content" class="dp-lms-main-content">
			<div class="dp-lms-course-hero-banner">
				<span class="dp-lms-badge"><?php echo esc_html( $category ); ?></span>
				<h1><?php echo esc_html( $course_name ); ?></h1>
				<?php
				// Extension point for extra course header meta.
				if ( ! empty( $course_id ) ) {
					do_action( 'dp_lms_course_title_header_append', (int) $course_id );
				}
				?>
			</div>

			<div class="dp-lms-public-description-card">
				<?php echo wp_kses_post( $description ); ?>
			</div>

			<!-- Smart CTA Execution Section -->
			<div class="dp-lms-cta-enrollment-action-wrapper">
				<h3><?php esc_html_e( 'Ready to start learning?', 'voltora-academy-for-divi' ); ?></h3>

				<?php if ( $requires_access ) : ?>
					<?php do_action( 'dp_lms_hub_restricted_cta_route', $course_id, $course_data ); ?>

				<?php elseif ( $is_logged_in ) : ?>
					<!-- Free Flow (Logged In): Direct Ajax/Form enrollment processing block -->
					<form method="post" action="">
						<?php wp_nonce_field( 'dp_lms_enroll_free_' . $course_id, 'enroll_nonce' ); ?>
						<input type="hidden" name="dp_lms_action" value="enroll_free">
						<input type="hidden" name="course_id" value="<?php echo esc_attr( $course_id ); ?>">
						<button type="submit" class="dp-lms-main-cta-button dp-free-enroll-cta">
							<?php esc_html_e( 'Enroll Free Now', 'voltora-academy-for-divi' ); ?>
						</button>
					</form>

				<?php else : ?>
					<!-- Free Flow (Guest): Production-Grade Route Selection Engine -->
					<?php
					global $wp;
					$current_url = home_url( add_query_arg( array(), $wp->request ) );

					$register_post = get_page_by_path( 'register' );

					if ( $register_post instanceof WP_Post ) {
						// If clean permalinks are enabled, utilize the canonical system wrapper structure.
						if ( get_option( 'permalink_structure' ) ) {
							$base_target_url = home_url( '/register/' );
							$cta_url         = add_query_arg(
								array(
									'redirect_to' => rawurlencode( $current_url ),
									'auto_enroll' => absint( $course_id ),
								),
								$base_target_url
							);
						} else {
							// Plain permalink backup configuration loop protecting base structures.
							$cta_url = add_query_arg(
								array(
									'page_id'     => $register_post->ID,
									'redirect_to' => rawurlencode( $current_url ),
									'auto_enroll' => absint( $course_id ),
								),
								home_url( '/' )
							);
						}
					} else {
						// Fail-safe protection mapping natively to active core application loops.
						$cta_url = add_query_arg(
							array(
								'redirect_to' => rawurlencode( $current_url ),
								'auto_enroll' => absint( $course_id ),
							),
							wp_registration_url()
						);
					}
					?>
					<a href="<?php echo esc_url( $cta_url ); ?>" class="dp-lms-main-cta-button dp-free-register-cta">
						<?php esc_html_e( 'Enroll Free &rarr;', 'voltora-academy-for-divi' ); ?>
					</a>
				<?php endif; ?>

			</div>

			<!-- Locked Curriculum Section -->
			<div class="dp-lms-curriculum-container">
				<div class="dp-lms-curriculum-header-lock">
					<span class="dp-lms-curriculum-header-icon">📋</span>
					<h3><?php esc_html_e( 'Course Curriculum', 'voltora-academy-for-divi' ); ?></h3>
				</div>
				<ul class="dp-lms-curriculum-list public-locked-list">
					<?php if ( empty( $public_curriculum ) ) : ?>
						<li class="dp-lms-curriculum-row dp-item-locked">
							<div class="dp-lms-curriculum-left">
								<span class="dp-lms-curriculum-icon" aria-hidden="true">📖</span>
								<span class="dp-lms-curriculum-title"><?php esc_html_e( 'Curriculum processing.', 'voltora-academy-for-divi' ); ?></span>
							</div>
							<div class="dp-lms-curriculum-right"><span class="dp-lms-status-tag dp-lms-tag-locked" aria-label="<?php esc_attr_e( 'Locked', 'voltora-academy-for-divi' ); ?>">🔒</span></div>
						</li>
					<?php else : ?>
						<?php foreach ( $public_curriculum as $item ) : ?>
							<?php $is_quiz_item = ( isset( $item->type ) && ( 'quiz' === $item->type || 'interactive_quiz' === $item->type ) ); ?>
							<li class="dp-lms-curriculum-row dp-item-locked">
								<div class="dp-lms-curriculum-left">
									<span class="dp-lms-curriculum-icon" aria-hidden="true"><?php echo $is_quiz_item ? '❓' : '📖'; ?></span>
									<span class="dp-lms-curriculum-title"><?php echo esc_html( $item->title ?? '' ); ?></span>
								</div>
								<div class="dp-lms-curriculum-right"><span class="dp-lms-status-tag dp-lms-tag-locked" aria-label="<?php esc_attr_e( 'Locked', 'voltora-academy-for-divi' ); ?>">🔒</span></div>
							</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</div>
	<?php
}
/**
 * Teacher / Instructor View
 *
 * @param int    $course_id   Course ID.
 * @param string $course_name Course name.
 * @param array  $course_data Course data.
 * @param string $category    Course category.
 * @param string $course_slug Course slug.
 */
function dp_lms_render_hub_teacher_view( $course_id, $course_name, $course_data, $category, $course_slug = '' ) {
	$students_enrolled  = array();
	$teacher_curriculum = array();

	if ( class_exists( 'DP_LMS_ModuleRepository' ) ) {
		$module_repo        = new DP_LMS_ModuleRepository();
		$teacher_curriculum = $module_repo->get_modules_by_course( $course_id );
	}

	// Use existing public method already used elsewhere in the system for "students by course".
	if ( class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
		$enrollment_repo   = new DP_LMS_EnrollmentRepository();
		$enrolled_records  = $enrollment_repo->get_students_by_course( $course_id );
		$students_enrolled = wp_list_pluck( $enrolled_records, 'student_id' );
	}

	// Coordinate with ProgressService for per-student completion % in the loop below.
	if ( empty( $students_enrolled ) && class_exists( 'DP_LMS_ProgressService' ) ) {
		$students_enrolled = ( new DP_LMS_ProgressService() )->get_enrolled_student_ids( $course_id );
	}
	?>
	<div class="dp-lms-hub-layout dp-lms-teacher-dashboard">

		<!-- SIDEBAR (LEFT) -->
		<div id="teacher-hub-sidebar" class="dp-lms-sidebar">
			<div class="dp-lms-sidebar-widget">
				<h3><?php esc_html_e( 'Enrolled Students', 'voltora-academy-for-divi' ); ?></h3>
				<?php if ( empty( $students_enrolled ) ) : ?>
					<p class="dp-no-students"><?php esc_html_e( 'No students currently enrolled.', 'voltora-academy-for-divi' ); ?></p>
				<?php else : ?>
					<ul class="dp-lms-student-progress-list">
						<?php foreach ( $students_enrolled as $student_id ) : ?>
							<?php
							$student_user = get_userdata( absint( $student_id ) );
							if ( ! $student_user ) {
								continue;
							}

							$pct = class_exists( 'DP_LMS_ProgressService' ) ? ( new DP_LMS_ProgressService() )->calculate_student_percentage( $course_id, $student_user->ID ) : 0;
							?>
							<li>
								<span class="dp-lms-student-name"><?php echo esc_html( $student_user->display_name ); ?></span>
								<div class="dp-lms-hero-progress-bar" role="progressbar" aria-valuenow="<?php echo esc_attr( $pct ); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="
								<?php
								/* translators: %s is the student's display name */
								echo esc_attr( sprintf( __( 'Completion tracker for %s', 'voltora-academy-for-divi' ), $student_user->display_name ) );
								?>
								">
									<div class="dp-lms-hero-progress-fill" style="--dp-progress: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
								</div>
								<span class="dp-lms-progress-pct"><?php echo esc_html( $pct ); ?>% <?php esc_html_e( 'Complete', 'voltora-academy-for-divi' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>

		<!-- MAIN CONTENT (RIGHT) -->
		<div id="dp-lms-main-content" class="dp-lms-main-content">
			<button type="button" class="dp-lms-sidebar-toggle" aria-controls="teacher-hub-sidebar" aria-expanded="false">☰ Show Sidebar</button>

			<!-- Hero Banner -->
			<div class="dp-lms-course-hero-banner">
				<span class="dp-lms-badge"><?php echo esc_html( $category ); ?></span>
				<h2><?php echo esc_html( $course_name ); ?>
					<small><?php esc_html_e( '(Instructor Mode)', 'voltora-academy-for-divi' ); ?></small>
				</h2>
			</div>

			<!-- Curriculum -->
			<div class="dp-lms-curriculum-container">
				<h3><?php esc_html_e( 'Course Curriculum (Instructor Preview)', 'voltora-academy-for-divi' ); ?></h3>

				<ul class="dp-lms-curriculum-list instructor-preview-list">
					<?php if ( empty( $teacher_curriculum ) ) : ?>
						<li class="dp-lms-curriculum-row">
							<div class="dp-lms-curriculum-left">
								<span class="dp-lms-curriculum-title"><?php esc_html_e( 'No curriculum modules created yet.', 'voltora-academy-for-divi' ); ?></span>
							</div>
						</li>
					<?php else : ?>
						<?php
						foreach ( $teacher_curriculum as $item ) :
							$module_slug = sanitize_title( $item->slug ?? '' );
							$type        = strtolower( trim( $item->type ?? 'lesson' ) );
							$is_quiz     = in_array( $type, array( 'quiz', 'interactive_quiz' ), true );
							?>
							<li class="dp-lms-curriculum-row dp-teacher-row">
								<div class="dp-lms-curriculum-left">
									<span class="dp-lms-curriculum-icon" aria-hidden="true"><?php echo $is_quiz ? '❓' : '📖'; ?></span>
									<span class="dp-lms-curriculum-title"><?php echo esc_html( $item->title ?? '' ); ?></span>
								</div>

								<div class="dp-lms-curriculum-right">
									<div class="dp-lms-module-actions">
										<?php $teacher_view_url = ! empty( $course_slug ) ? site_url( '/courses/' . sanitize_title( $course_slug ) . '/' . $module_slug ) : site_url( '/lesson/' . $module_slug ); ?>
										<a href="<?php echo esc_url( $teacher_view_url ); ?>" class="dp-lms-action-link dp-view-link" target="_self" rel="noopener">
											<?php esc_html_e( 'View', 'voltora-academy-for-divi' ); ?>
										</a>

										<!-- Edit (admin module editor) -->
										<?php
										$target_module_id = isset( $item->id ) ? absint( $item->id ) : 0;
										if ( $target_module_id > 0 ) :
											$teacher_edit_url = admin_url(
												sprintf(
													'admin.php?page=voltora-academy-for-divi&view=edit-module&id=%d&course_id=%d',
													$target_module_id,
													absint( $course_id )
												)
											);
											?>
											<a href="<?php echo esc_url( $teacher_edit_url ); ?>" class="dp-lms-action-link dp-edit-link">
												<?php esc_html_e( 'Edit', 'voltora-academy-for-divi' ); ?>
											</a>
										<?php endif; ?>
									</div>
								</div>
							</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</div>
	<?php
}
/**
 * Student View
 *
 * @param int|string $course_id    Course ID.
 * @param string     $course_name  Course name.
 * @param string     $category     Course category.
 * @param string     $description  Course description.
 * @param mixed      $course_data  Course data.
 * @param int|string $user_id      Student user ID.
 * @param string     $course_slug  Course slug.
 */
function dp_lms_render_hub_student_view( $course_id, $course_name, $category, $description, $course_data, $user_id, $course_slug = '' ) {
	$curriculum          = array();
	$progress_percentage = 0;
	$next_up_index       = null;

	if ( class_exists( 'DP_LMS_ProgressService' ) ) {
		$progress_service    = new DP_LMS_ProgressService();
		$curriculum          = $progress_service->get_course_curriculum_for_student( $course_id, $user_id );
		$progress_percentage = $progress_service->calculate_student_percentage( $course_id, $user_id );

		foreach ( $curriculum as $index => $item ) {
			if ( empty( $item['completed'] ) ) {
				$next_up_index = $index;
				break;
			}
		}
	}
	?>
	<div class="dp-lms-hub-layout dp-lms-student-dashboard">

		<!-- SIDEBAR LEFT -->
		<div id="course-hub-sidebar" class="dp-lms-sidebar">
			<div>
			<?php
			do_action( 'dp_lms_hub_student_sidebar_top', $course_id, $course_data );
			?>
			</div>
			<div class="dp-lms-sidebar-widget dp-lms-widget-progress">
				<h3><?php esc_html_e( 'Your Progress', 'voltora-academy-for-divi' ); ?></h3>
				<div class="dp-lms-progress-ring-container" aria-label="
				<?php
				// translators: %d is the progress percentage (0-100).
				echo esc_attr( sprintf( __( '%d percent complete', 'voltora-academy-for-divi' ), $progress_percentage ) );
				?>
				">
					<svg class="dp-lms-progress-ring" width="120" height="120" aria-hidden="true" role="none">
						<circle class="dp-lms-progress-ring-bg" stroke="#f0f0f0" stroke-width="8" fill="transparent" r="50" cx="60" cy="60" />
						<circle class="dp-lms-progress-ring-fill" stroke="var(--dp-accent-color, #2b87da)" stroke-width="8" fill="transparent" r="50" cx="60" cy="60"
							stroke-dasharray="314.16"
							stroke-dashoffset="<?php echo esc_attr( 314.16 - ( 314.16 * ( $progress_percentage / 100 ) ) ); ?>" />
					</svg>
					<div class="dp-lms-progress-ring-text">
						<span class="dp-lms-pct-number" aria-hidden="true"><?php echo esc_html( $progress_percentage ); ?>%</span>
					</div>
				</div>
			</div>

			<!-- UP NEXT WIDGET -->
			<div class="dp-lms-sidebar-widget dp-lms-widget-next">
				<h3><?php esc_html_e( 'Up Next', 'voltora-academy-for-divi' ); ?></h3>

				<?php
				if ( null !== $next_up_index && isset( $curriculum[ $next_up_index ] ) ) :
					$next_item = $curriculum[ $next_up_index ];
					$next_slug = ! empty( $next_item['slug'] ) ? sanitize_title( $next_item['slug'] ) : sanitize_title( $next_item['title'] ?? '' );
					?>
					<?php
					// Route through the functional course page base to prevent 404 breaks.
					$next_widget_url = add_query_arg(
						array( 'lesson_slug' => $next_slug ),
						site_url( '/courses/' . sanitize_title( $course_slug ) . '/' )
					);
					?>
					<a href="<?php echo esc_url( $next_widget_url ); ?>" class="dp-lms-next-link">
						<p class="dp-lms-next-title">
							<?php echo esc_html( $next_item['title'] ?? __( 'Next Lesson', 'voltora-academy-for-divi' ) ); ?>
						</p>
						<span class="dp-lms-next-arrow">→</span>
					</a>
				<?php else : ?>
					<p class="dp-lms-next-title">
						<?php esc_html_e( 'Course Completed!', 'voltora-academy-for-divi' ); ?>
					</p>
				<?php endif; ?>
				<?php do_action( 'dp_lms_course_hub_footer_append', $course_id, $user_id, $progress_percentage, $next_up_index ); ?>
			</div>

			<?php
			/**
			 * After student hub sidebar widgets (progress, up next, etc.).
			 *
			 * @param int    $course_id           Course ID.
			 * @param object $course_data         Course row object.
			 * @param int    $progress_percentage Progress 0–100.
			 */
			do_action( 'dp_lms_course_hub_sidebar_after_widgets', $course_id, $course_data, $progress_percentage );
			?>
		</div>

		<!-- MAIN CONTENT -->
		<div id="dp-lms-main-content" class="dp-lms-main-content">
			<button type="button" class="dp-lms-sidebar-toggle" aria-controls="course-hub-sidebar" aria-expanded="false">☰ Course Menu</button>

			<div class="dp-lms-course-hero-banner student-card-hero">
				<span class="dp-lms-badge"><?php echo esc_html( $category ); ?></span>
				<h2><?php echo esc_html( $course_name ); ?></h2>

				<?php do_action( 'dp_lms_course_title_header_append', $course_id ); ?>

				<div class="dp-lms-hub-description">
					<?php echo wp_kses_post( $description ); ?>
				</div>

				<div class="dp-lms-hero-progress-bar" role="progressbar" aria-valuenow="<?php echo esc_attr( $progress_percentage ); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="
				<?php
				// translators: %d is the progress percentage (0-100) for the student course.
				echo esc_attr( sprintf( __( '%d percent complete', 'voltora-academy-for-divi' ), $progress_percentage ) );
				?>
				">
					<div class="dp-lms-hero-progress-fill" style="--dp-progress: <?php echo esc_attr( (string) $progress_percentage ); ?>%;"></div>
				</div>
				<p class="dp-lms-hero-status-text"><?php echo esc_html( $progress_percentage ); ?>% <?php esc_html_e( 'Complete', 'voltora-academy-for-divi' ); ?></p>
			</div>

			<div class="dp-lms-curriculum-container">
				<h3>Course Curriculum</h3>

				<?php if ( empty( $curriculum ) ) : ?>
					<p>Curriculum is being updated.</p>
				<?php else : ?>
					<ul class="dp-lms-curriculum-list">
						<?php
						$found_next_incomplete = false;
						foreach ( $curriculum as $index => $item ) :
							$is_completed = ! empty( $item['completed'] );

							// Enforce strict sequential tracking rule mapping logic.
							$is_next = false;
							if ( ! $is_completed && ! $found_next_incomplete ) {
								$is_next               = true;
								$found_next_incomplete = true;
							}

							$class_modifier = $is_completed ? 'dp-item-completed' : ( $is_next ? 'dp-item-active' : 'dp-item-locked' );

							// Determine type-safe resource link using query args to pass validation checks.
							$base_course_url = site_url( '/courses/' . sanitize_title( $course_slug ) . '/' );
							$start_url       = '';

							if ( ! empty( $item['slug'] ) ) {
								$start_url = add_query_arg( array( 'lesson_slug' => sanitize_title( $item['slug'] ) ), $base_course_url );
							} elseif ( ! empty( $item['url'] ) ) {
								$start_url = $item['url'];
							} elseif ( ! empty( $item['post_id'] ) || ! empty( $item['id'] ) ) {
								$lesson_id = absint( $item['post_id'] ?? $item['id'] );
								$start_url = add_query_arg( array( 'dp_lesson_id' => $lesson_id ), $base_course_url );
							}
							?>
							<li class="dp-lms-curriculum-row <?php echo esc_attr( $class_modifier ); ?>">
								<div class="dp-lms-curriculum-left">
									<span class="dp-lms-curriculum-icon" aria-hidden="true">
										<?php
										$type = strtolower( trim( $item['type'] ?? '' ) );
										echo ( 'quiz' === $type || 'interactive_quiz' === $type ) ? '❓' : '📖';
										?>
									</span>
									<span class="dp-lms-curriculum-title"><?php echo esc_html( $item['title'] ?? '' ); ?></span>
								</div>

								<div class="dp-lms-curriculum-right">
									<?php if ( $is_completed ) : ?>
										<span class="dp-lms-status-tag dp-lms-tag-done"><span aria-hidden="true">✓ </span><?php esc_html_e( 'Completed', 'voltora-academy-for-divi' ); ?></span>
									<?php elseif ( $is_next && ! empty( $start_url ) ) : ?>
										<a href="<?php echo esc_url( $start_url ); ?>" class="dp-lms-start-link" role="button">
											<?php esc_html_e( 'Start', 'voltora-academy-for-divi' ); ?><span aria-hidden="true"> →</span>
										</a>
									<?php else : ?>
										<span class="dp-lms-status-tag dp-lms-tag-locked" aria-label="<?php esc_attr_e( 'Locked lesson content', 'voltora-academy-for-divi' ); ?>">🔒</span>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}
