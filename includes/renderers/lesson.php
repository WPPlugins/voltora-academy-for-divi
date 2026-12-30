<?php
/**
 * Voltora Academy for Divi
 * Dynamic Lesson Viewer Template Engine
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a lesson and process completion or quiz submissions.
 *
 * @param string $course_slug Course slug.
 * @param string $lesson_slug Lesson slug.
 * @return void
 */
function dp_lms_render_lesson( $course_slug = '', $lesson_slug = '' ) {
	if ( ! is_user_logged_in() ) {
		// Use WP core request normalization for clean redirect.
		$dp_lms_req_uri = isset( $GLOBALS['wp']->request ) ? $GLOBALS['wp']->request : '';
		wp_safe_redirect( wp_login_url( home_url( $dp_lms_req_uri ) ) );
		exit;
	}

	if ( ! class_exists( 'DP_LMS_ModuleRepository' ) ) {
		wp_die( esc_html__( 'LMS Core Components missing.', 'voltora-academy-for-divi' ), 500 );
	}

	$module_repo = new DP_LMS_ModuleRepository();
	$lesson      = null;

	// Resolve lesson by ID or slug - direct GET fallback for reliability.
	if ( ! empty( $_GET['dp_lesson_id'] ) ) {
		$lesson_id = absint( wp_unslash( $_GET['dp_lesson_id'] ) );
		$lesson    = $module_repo->get_module_by_id( $lesson_id );
	} elseif ( ! empty( $_GET['id'] ) ) {
		$lesson_id = absint( wp_unslash( $_GET['id'] ) );
		$lesson    = $module_repo->get_module_by_id( $lesson_id );
	} elseif ( ! empty( $lesson_slug ) ) {
		$lesson = $module_repo->get_module_by_slug( $lesson_slug );
	}

	if ( ! $lesson ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		include get_404_template();
		exit;
	}

	// Authorization and Access Verification - Strictly tracking standardized system specs.
	$current_user = wp_get_current_user();

	// Progress and quiz submissions require course access (course staff excepted).
	$dp_lms_can_use_course = current_user_can( 'manage_dp_lms_courses' ) || ( class_exists( 'DP_LMS_EnrollmentRepository' ) && ( new DP_LMS_EnrollmentRepository() )->student_can_access_course( $current_user->ID, $lesson->course_id ) );

	// Process curriculum milestones safely through Service orchestration layers.
	if ( $dp_lms_can_use_course && isset( $_POST['dp_lms_complete'] ) && ! empty( $_POST['lesson_id'] ) ) {
		$submitted_lesson_id = absint( wp_unslash( $_POST['lesson_id'] ) );
		if ( absint( $lesson->id ) === $submitted_lesson_id ) {
			check_admin_referer( 'dp_lms_complete_lesson_' . $lesson->id );

			if ( class_exists( 'DP_LMS_ProgressService' ) ) {
				$progress_service = new DP_LMS_ProgressService();
				$progress_service->complete_module_item( $current_user->ID, $lesson->course_id, $submitted_lesson_id );
			}

			$dp_lms_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			wp_safe_redirect( home_url( $dp_lms_request_uri ) );
			exit;
		}
	}

	// Process interactive evaluation quiz forms via the centralized QuizService orchestration layer.
	$quiz_nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( $dp_lms_can_use_course && isset( $_POST['quiz_module_id'] ) && wp_verify_nonce( $quiz_nonce, 'dp_lms_submit_quiz_' . intval( $lesson->id ) ) ) {
		$submitted_quiz_id  = absint( wp_unslash( $_POST['quiz_module_id'] ) );
		$authorized_quiz_id = absint( $lesson->id );
		$is_quiz_lesson     = isset( $lesson->type ) && 'interactive_quiz' === $lesson->type;

		if ( ! $is_quiz_lesson || $submitted_quiz_id !== $authorized_quiz_id ) {
			wp_die( esc_html__( 'Invalid quiz submission.', 'voltora-academy-for-divi' ), 403 );
		}

		$responses = array();

		// Parse and isolate all incoming response fields keyed by question ID.
		foreach ( $_POST as $key => $value ) {
			if ( 0 === strpos( $key, 'q_' ) ) {
				$question_id = intval( substr( $key, 2 ) );
				if ( $question_id > 0 ) {
					$responses[ $question_id ] = is_array( $value ) ? array_map( 'sanitize_text_field', wp_unslash( $value ) ) : sanitize_text_field( wp_unslash( $value ) );
				}
			}
		}

		if ( class_exists( '\DP_LMS\Services\QuizService' ) ) {
			$quiz_service = new \DP_LMS\Services\QuizService();
			$final_grade  = $quiz_service->grade_quiz( $current_user->ID, $authorized_quiz_id, $responses, absint( $lesson->course_id ) );

			if ( false === $final_grade ) {
				wp_die( esc_html__( 'Invalid quiz submission.', 'voltora-academy-for-divi' ), 403 );
			}

			// Automatically register completion state if final mark meets or exceeds passing score (70%).
			if ( $final_grade >= 70 && class_exists( 'DP_LMS_ProgressService' ) ) {
				$progress_service = new DP_LMS_ProgressService();
				$progress_service->complete_module_item( $current_user->ID, absint( $lesson->course_id ), $authorized_quiz_id );
			}

			$dp_lms_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			wp_safe_redirect( add_query_arg( 'quiz_result', ( $final_grade >= 70 ) ? 'passed' : 'failed', remove_query_arg( 'quiz_result', home_url( $dp_lms_request_uri ) ) ) );
			exit;
		}
	}
	$is_teacher = false;

	if ( ! empty( $current_user->roles ) && is_array( $current_user->roles ) ) {
		if ( in_array( 'dp_teacher', $current_user->roles, true ) || in_array( 'administrator', $current_user->roles, true ) ) {
			$is_teacher = true;
		}
	}

	// Instructor Preview Overrides – Utilizing explicit teacher specification definitions.
	$is_preview          = ( isset( $_GET['preview'] ) && 1 === absint( wp_unslash( $_GET['preview'] ) ) ) || $is_teacher;
	$is_enrolled         = false;
	$progress_percentage = 0;

	if ( ! $is_teacher && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
		$enroll_repo = new DP_LMS_EnrollmentRepository();
		$is_enrolled = $enroll_repo->student_can_access_course( $current_user->ID, $lesson->course_id );
		if ( ! $is_enrolled ) {
			wp_die( esc_html__( 'You are not enrolled in this course.', 'voltora-academy-for-divi' ), 403 );
		}
		if ( class_exists( 'DP_LMS_ProgressService' ) ) {
			$progress_service    = new DP_LMS_ProgressService();
			$progress_percentage = $progress_service->calculate_student_percentage( $lesson->course_id, $current_user->ID );
		}
	}

	$accent_color = dp_lms_get_safe_color();

	// Dynamically load the base distraction-free style layer before header compilation.
	wp_enqueue_style(
		'dp-lms-lesson-style',
		plugins_url( 'assets/css/lesson-style.css', dirname( __DIR__ ) ),
		array(),
		'1.1.0'
	);

	// Bridge hook to inject styles.
	do_action( 'dp_lms_lesson_assets_enqueue' );

	get_header(); ?>
	<div class="dp-lms-lesson-body-wrapper">
		<div class="dp-lms-lesson-wrapper">

			<!-- Activated Tablet Frame Selector Node (Line 22 in lesson-style.css) -->
			<div class="dp-lms-lesson-tablet">

				<!-- Activated Tablet Screen Flex Wrapper Node (Line 30 in lesson-style.css) -->
				<div class="dp-lms-lesson-screen">

					<!-- Header Bar Component Layout (Line 40 in lesson-style.css) -->
					<header class="dp-lms-lesson-header">
						<a href="<?php echo esc_url( site_url( '/courses/' . $course_slug ) ); ?>" class="dp-lms-lesson-back">
							<span aria-hidden="true">&larr;</span> <?php esc_html_e( 'Back to Course', 'voltora-academy-for-divi' ); ?>
						</a>
						<span class="dp-module-title"><?php echo esc_html( $lesson->title ); ?></span>
						<div class="dp-lms-lesson-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( $is_teacher ? '100' : $progress_percentage ); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="
						<?php
						// translators: progress gauge label for lesson page.
						esc_attr_e( 'Course execution track progress gauge', 'voltora-academy-for-divi' );
						?>
																																																						">
							<span><?php echo esc_html( $is_teacher ? '100' : $progress_percentage ); ?>% <?php esc_html_e( 'Complete', 'voltora-academy-for-divi' ); ?></span>
							<div class="dp-lms-lesson-progress-bar">
								<div class="dp-lms-lesson-progress-fill" style="--dp-progress: <?php echo esc_attr( (string) ( $is_teacher ? 100 : $progress_percentage ) ); ?>%;"></div>
							</div>
						</div>
					</header>

					<!-- Scrollable Document Content Box Frame (Line 89 in lesson-style.css) -->
					<div class="dp-lms-lesson-content">
						<?php if ( $is_preview ) : ?>
							<div class="dp-lms-lesson-placeholder dp-lms-teacher-preview">
								<span aria-hidden="true">⚠️</span> <?php esc_html_e( 'Teacher Preview Mode — Form Submissions and Operations Are Simulation Only', 'voltora-academy-for-divi' ); ?>
							</div>
						<?php endif; ?>

						<article class="dp-lms-lesson-body">
							<h1><?php echo esc_html( $lesson->title ); ?></h1>
							<div class="dp-lms-lesson-html-output-block">
								<?php if ( isset( $lesson->type ) && 'interactive_quiz' === $lesson->type ) : ?>
									<?php
									$quiz_questions = array();
									if ( class_exists( 'DP_LMS_QuestionRepository' ) ) {
										$q_repo = new DP_LMS_QuestionRepository();
										if ( method_exists( $q_repo, 'get_questions_by_quiz' ) ) {
											$quiz_questions = $q_repo->get_questions_by_quiz( $lesson->id );
										} elseif ( method_exists( $q_repo, 'get_questions_by_module' ) ) {
											$quiz_questions = $q_repo->get_questions_by_module( $lesson->id );
										}
									}

									if ( ! empty( $quiz_questions ) ) :
										?>
										<?php
										$quiz_result = isset( $_GET['quiz_result'] ) ? sanitize_key( wp_unslash( $_GET['quiz_result'] ) ) : '';
										// Only show the banner if a real recorded result exists for this student+module.
										if ( $quiz_result ) {
											$verified_result = '';
											if ( class_exists( '\\DP_LMS\\Services\\QuizService' ) ) {
												$verify_service  = new \DP_LMS\Services\QuizService();
												$verified_result = $verify_service->get_last_quiz_result( $lesson->id, $current_user->ID );
											}
											if ( $verified_result !== $quiz_result ) {
												$quiz_result = '';
											}
										}
										if ( $quiz_result ) :
											?>
											<?php if ( 'passed' === $quiz_result ) : ?>
												<div class="dp-lms-quiz-alert pass">
													<strong><?php echo esc_html__( 'Quiz Passed!', 'voltora-academy-for-divi' ); ?></strong>
													<p><?php echo esc_html__( 'Excellent work. Your completion status has been recorded and the next module is unlocked.', 'voltora-academy-for-divi' ); ?></p>
												</div>
											<?php else : ?>
												<div class="dp-lms-quiz-alert fail">
													<strong><?php echo esc_html__( 'Quiz Failed', 'voltora-academy-for-divi' ); ?></strong>
													<p><?php echo esc_html__( 'You did not meet the 70% passing threshold. Please review the material and try again.', 'voltora-academy-for-divi' ); ?></p>
												</div>
											<?php endif; ?>
										<?php endif; ?>

										<form id="dp-lms-quiz-form" method="post" action="">
											<?php wp_nonce_field( 'dp_lms_submit_quiz_' . intval( $lesson->id ) ); ?>
											<input type="hidden" name="quiz_module_id" value="<?php echo intval( $lesson->id ); ?>">

											<?php foreach ( $quiz_questions as $index => $q ) : ?>
												<div class="dp-lms-quiz-question">
													<p><strong><?php echo intval( $index + 1 ) . '. '; ?></strong><?php echo esc_html( $q->question_text ); ?></p>

													<?php
													$raw_opts = isset( $q->options ) ? $q->options : '';
													$opts     = array();

													if ( ! empty( $raw_opts ) ) {
														$unserialized = maybe_unserialize( $raw_opts );
														if ( is_array( $unserialized ) ) {
															$opts = array_values( $unserialized );
														} else {
															$opts = explode( "\n", str_replace( "\r", '', $raw_opts ) );
														}
													}
													?>

													<?php if ( 'true_false' === $q->question_type ) : ?>
														<label class="dp-lms-quiz-option"><input type="radio" name="q_<?php echo intval( $q->id ); ?>" value="True" required> <?php echo esc_html__( 'True', 'voltora-academy-for-divi' ); ?></label>
														<label class="dp-lms-quiz-option"><input type="radio" name="q_<?php echo intval( $q->id ); ?>" value="False" required> <?php echo esc_html__( 'False', 'voltora-academy-for-divi' ); ?></label>

													<?php elseif ( 'single_choice' === $q->question_type ) : ?>
														<?php
														foreach ( $opts as $opt ) :
															$opt = trim( $opt );
															if ( '' === $opt ) {
																continue;
															}
															?>
															<label class="dp-lms-quiz-option dp-lms-quiz-option-card"><input type="radio" name="q_<?php echo intval( $q->id ); ?>" value="<?php echo esc_attr( $opt ); ?>" required> <?php echo esc_html( $opt ); ?></label>
														<?php endforeach; ?>

													<?php elseif ( 'multiple_choice' === $q->question_type && ! empty( $opts ) ) : ?>
														<?php
														foreach ( $opts as $opt ) :
															if ( trim( $opt ) === '' ) {
																continue;}
															?>
															<label class="dp-lms-quiz-option"><input type="checkbox" name="q_<?php echo intval( $q->id ); ?>[]" value="<?php echo esc_attr( trim( $opt ) ); ?>"> <?php echo esc_html( trim( $opt ) ); ?></label>
														<?php endforeach; ?>

													<?php elseif ( 'fill_blank' === $q->question_type ) : ?>
														<input type="text" name="q_<?php echo intval( $q->id ); ?>" placeholder="<?php echo esc_attr__( 'Type response...', 'voltora-academy-for-divi' ); ?>" class="dp-quiz-input" required>
													<?php endif; ?>
												</div>
											<?php endforeach; ?>
										</form>
									<?php else : ?>
										<p class="dp-lms-lesson-placeholder"><?php echo esc_html__( 'Lesson has not yet been published.', 'voltora-academy-for-divi' ); ?></p>
									<?php endif; ?>
								<?php else : ?>
									<?php echo wp_kses_post( (string) $lesson->content ); ?>
								<?php endif; ?>
							</div>
						</article>

						<?php if ( isset( $lesson->type ) && 'interactive_quiz' !== $lesson->type ) : ?>
							<div class="dp-lms-lesson-after-content">
								<?php do_action( 'dp_lms_lesson_canvas_after_content', $lesson->id, $current_user->ID ); ?>
							</div>
						<?php endif; ?>
					</div>

					<!-- Bottom Action Navigation Controls Deck Frame (Line 151 in lesson-style.css) -->
					<footer class="dp-lms-lesson-footer">
						<button type="button" class="dp-lms-lesson-btn secondary dp-lms-history-back">
							<span aria-hidden="true">&larr;</span> <?php esc_html_e( 'Previous', 'voltora-academy-for-divi' ); ?>
						</button>

						<!-- Flexbox Controls Group Anchor (Line 160 in lesson-style.css) -->
						<div class="dp-lms-lesson-nav">
							<!-- Extension Hook Interface Block -->
							<?php do_action( 'dp_lms_lesson_action_footer_before_submit', $lesson->id, $current_user->ID ); ?>

							<?php if ( $is_preview ) : ?>
								<button type="button" class="dp-lms-lesson-btn primary" disabled>
									<span aria-hidden="true">✓ </span><?php esc_html_e( 'Mark Complete', 'voltora-academy-for-divi' ); ?>
								</button>
							<?php else : ?>
								<?php
								$is_current_lesson_completed = false;
								if ( ! $is_teacher && class_exists( 'DP_LMS_ProgressService' ) ) {
									$progress_service = new DP_LMS_ProgressService();
									$curriculum       = $progress_service->get_course_curriculum_for_student( $lesson->course_id, $current_user->ID );
									if ( is_array( $curriculum ) ) {
										foreach ( $curriculum as $item ) {
											if ( isset( $item['id'] ) && intval( $item['id'] ) === intval( $lesson->id ) && ! empty( $item['completed'] ) ) {
												$is_current_lesson_completed = true;
												break;
											}
										}
									}
								}

								$quiz_result = '';
								if ( class_exists( '\DP_LMS\Services\QuizService' ) ) {
									$quiz_service = new \DP_LMS\Services\QuizService();
									$quiz_result  = $quiz_service->get_last_quiz_result( $lesson->id, $current_user->ID );
								}
								$is_quiz_completed = $is_current_lesson_completed || ( 'passed' === $quiz_result );

								if ( 'interactive_quiz' === $lesson->type ) :
									?>
									<button type="submit" form="dp-lms-quiz-form" class="dp-lms-lesson-btn primary" <?php echo $is_quiz_completed ? 'disabled' : ''; ?>>
										<?php esc_html_e( 'Submit Answers', 'voltora-academy-for-divi' ); ?>
									</button>
								<?php else : ?>
									<form method="post" action="" class="dp-lms-complete-form">
										<?php wp_nonce_field( 'dp_lms_complete_lesson_' . $lesson->id ); ?>
										<input type="hidden" name="lesson_id" value="<?php echo esc_attr( $lesson->id ); ?>">
										<button type="submit" name="dp_lms_complete" class="dp-lms-lesson-btn primary" <?php echo $is_current_lesson_completed ? 'disabled' : ''; ?>>
											<?php echo $is_current_lesson_completed ? esc_html__( 'Completed', 'voltora-academy-for-divi' ) : esc_html__( 'Mark Complete', 'voltora-academy-for-divi' ); ?>
										</button>
									</form>
								<?php endif; ?>
								<?php
								$next_lesson_url = site_url( '/courses/' . $course_slug );
								if ( isset( $module_repo ) ) {
									$course_modules = $module_repo->get_modules_by_course( $lesson->course_id );
									$grab_next      = false;
									foreach ( $course_modules as $mod ) {
										if ( $grab_next ) {
											$next_lesson_url = add_query_arg( 'dp_lesson_id', $mod->id, remove_query_arg( array( 'dp_lesson_id', 'id', 'lesson_slug', 'quiz_result' ) ) );
											break;
										}
										if ( intval( $mod->id ) === intval( $lesson->id ) ) {
											$grab_next = true;
										}
									}
								}
								?>
								<?php if ( $is_current_lesson_completed || $is_teacher ) : ?>
									<a href="<?php echo esc_url( $next_lesson_url ); ?>" class="dp-lms-lesson-btn primary">
										<?php esc_html_e( 'Next', 'voltora-academy-for-divi' ); ?><span aria-hidden="true"> →</span>
									</a>
								<?php else : ?>
									<button type="button" class="dp-lms-lesson-btn primary" disabled>
										<?php esc_html_e( 'Next', 'voltora-academy-for-divi' ); ?><span aria-hidden="true"> →</span>
									</button>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</footer>

				</div>
			</div>
		</div>
	</div>
	<?php
	get_footer();
	exit;
}
