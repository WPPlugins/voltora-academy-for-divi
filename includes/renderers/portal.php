<?php
/**
 * Voltora Academy for Divi
 * Unified Account Portal Interface
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a course delivery window is still open (available_date + duration_days).
 * Missing available_date or non-positive duration => treated as open.
 * Pure object logic — no database access.
 *
 * @param object|null $course Course row with optional available_date, duration_days.
 * @return bool
 */
function dp_lms_portal_course_window_is_open( $course ): bool {
	if ( ! is_object( $course ) ) {
		return false;
	}

	$duration  = isset( $course->duration_days ) ? (int) $course->duration_days : 0;
	$available = isset( $course->available_date ) ? trim( (string) $course->available_date ) : '';

	if ( $duration <= 0 || '' === $available || '0000-00-00' === $available ) {
		return true;
	}

	$start = strtotime( $available );
	if ( false === $start ) {
		return true;
	}

	$end = strtotime( '+' . $duration . ' days', $start );
	$now = strtotime( current_time( 'Y-m-d' ) );

	return false !== $end && $end >= $now;
}

/**
 * Render the unified user portal layout canvas.
 */
function dp_lms_render_account_portal() {
	$current_user = wp_get_current_user();
	$user_id      = $current_user->ID;

	$is_teacher = false;
	if ( ! empty( $current_user->roles ) && is_array( $current_user->roles ) ) {
		if ( in_array( 'dp_teacher', $current_user->roles, true ) || in_array( 'administrator', $current_user->roles, true ) ) {
			$is_teacher = true;
		}
	}

	$meta_metrics = apply_filters( 'dp_lms_portal_meta_metrics', array(), $user_id );
	?>
	<div class="dp-lms-portal-wrapper">

		<div class="dp-lms-portal-welcome-banner dp-lms-welcome-heading">
			<h2>
			<?php
				// translators: %s is the user's display name.
				echo esc_html( sprintf( __( 'Welcome back, %s!', 'voltora-academy-for-divi' ), $current_user->display_name ) );
			?>
				</h2>
		</div>

		<?php if ( ! empty( $meta_metrics ) && is_array( $meta_metrics ) ) : ?>
			<div class="dp-lms-portal-metrics-grid">
				<?php foreach ( $meta_metrics as $metric ) : ?>
					<span class="dp-lms-portal-metric-pill <?php echo esc_attr( $metric['class'] ?? '' ); ?>">
						<span aria-hidden="true"><?php echo esc_html( $metric['icon'] ?? '' ); ?></span>
						<span class="sr-only"><?php echo esc_html( $metric['screen_reader_label'] ?? '' ); ?></span>
						<?php echo esc_html( $metric['value'] ?? '' ); ?>
					</span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="dp-lms-portal-layout">

			<button type="button" class="dp-lms-sidebar-toggle" aria-controls="portal-sidebar" aria-expanded="false">☰ Menu</button>

			<aside id="portal-sidebar" class="dp-lms-portal-sidebar">
				<nav class="dp-lms-portal-nav-menu" aria-label="
				<?php
				// translators: screen reader label for the portal navigation menu.
				esc_attr_e( 'Account Portal Navigation', 'voltora-academy-for-divi' );
				?>
				">
					<?php
					$sidebar_menu = array();

					$taught_courses = array();
					$taught_courses = array();
					if ( $is_teacher && class_exists( 'DP_LMS_TeacherRepository' ) ) {
						$teacher_repo   = new DP_LMS_TeacherRepository();
						$taught_courses = $teacher_repo->get_courses_by_teacher( $user_id );

						// Portal only: drop teach rows whose delivery window ended (repo list methods unchanged).
						if ( ! empty( $taught_courses ) && class_exists( 'DP_LMS_CourseRepository' ) ) {
							$course_repo_for_window = new DP_LMS_CourseRepository();
							$taught_courses         = array_values(
								array_filter(
									(array) $taught_courses,
									static function ( $t_course ) use ( $course_repo_for_window ) {
										$full = $course_repo_for_window->get_course_by_id( (int) $t_course->id );
										return dp_lms_portal_course_window_is_open( $full ? $full : $t_course );
									}
								)
							);
						}

						if ( ! empty( $taught_courses ) ) {
							$teacher_links = array();
							foreach ( $taught_courses as $t_course ) {
								$teacher_links[] = array(
									'label' => $t_course->title,
									'url'   => site_url( '/courses/' . $t_course->slug ),
								);
							}
							$sidebar_menu['teacher_courses'] = array(
								'heading' => __( '👨‍🏫 Courses You Teach', 'voltora-academy-for-divi' ),
								'links'   => $teacher_links,
							);
						}
					}

					$student_links        = array();
					$enrolled_course_ids  = array();
					$current_enrolled_ids = array();
					if ( class_exists( 'DP_LMS_EnrollmentRepository' ) && class_exists( 'DP_LMS_CourseRepository' ) ) {
						$enroll_repo = new DP_LMS_EnrollmentRepository();
						$course_repo = new DP_LMS_CourseRepository();

						// Enrolled course IDs the student may still use, for sidebar filters.
						$enrolled_course_ids = $enroll_repo->get_accessible_course_ids_by_student( $user_id );

						// Current Courses / My Courses: active enrollments via repository, then open window only.
						$active_ids = array();
						if ( method_exists( $enroll_repo, 'get_active_enrolled_course_ids_by_student' ) ) {
							$active_ids = $enroll_repo->get_active_enrolled_course_ids_by_student( $user_id );
						}

						foreach ( array_intersect( (array) $active_ids, $enrolled_course_ids ) as $cid ) {
							$course_row = $course_repo->get_course_by_id( (int) $cid );
							if ( ! $course_row || ! dp_lms_portal_course_window_is_open( $course_row ) ) {
								continue;
							}
							$current_enrolled_ids[] = (int) $cid;
							$student_links[]        = array(
								'label' => $course_row->title,
								'url'   => site_url( '/courses/' . $course_row->slug ),
							);
						}

						// Completed courses stay visible (status 'completed' at 100%); no window check for finished work.
						$completed_links = array();
						foreach ( $enroll_repo->get_student_enrollments( $user_id ) as $dp_lms_enr_row ) {
							if ( 'completed' !== ( $dp_lms_enr_row['status'] ?? '' ) || ! in_array( (int) $dp_lms_enr_row['course_id'], $enrolled_course_ids, true ) ) {
								continue;
							}
							$course_row = $course_repo->get_course_by_id( (int) $dp_lms_enr_row['course_id'] );
							if ( $course_row ) {
								$current_enrolled_ids[] = (int) $course_row->id;
								$completed_links[]      = array(
									'label' => $course_row->title,
									'url'   => site_url( '/courses/' . $course_row->slug ),
								);
							}
						}
					}

					$sidebar_menu['current_courses'] = array(
						'heading' => __( '📖 Current Courses', 'voltora-academy-for-divi' ),
						'links'   => ! empty( $student_links ) ? $student_links : array(
							array(
								'label' => __( 'No active course enrollments.', 'voltora-academy-for-divi' ),
								'url'   => '#',
								'class' => 'dp-empty-item',
							),
						),
					);

					if ( ! empty( $completed_links ) ) {
						$sidebar_menu['completed_courses'] = array(
							'heading' => __( '✅ Completed Courses', 'voltora-academy-for-divi' ),
							'links'   => $completed_links,
						);
					}

					// Establish base local core tracking menus first.
					$wc_links = array();
					if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
						$wc_links[] = array(
							'label' => __( 'My Orders', 'voltora-academy-for-divi' ),
							'url'   => wc_get_account_endpoint_url( 'orders' ),
							'class' => 'dp-lms-sidebar-link dp-wc-orders',
						);
						$wc_links[] = array(
							'label' => __( 'Account Details', 'voltora-academy-for-divi' ),
							'url'   => wc_get_account_endpoint_url( 'edit-account' ),
							'class' => 'dp-lms-sidebar-link dp-wc-account',
						);
						$wc_links[] = array(
							'label' => __( 'Addresses', 'voltora-academy-for-divi' ),
							'url'   => wc_get_account_endpoint_url( 'edit-address' ),
							'class' => 'dp-lms-sidebar-link dp-wc-addresses',
						);
						$wc_links[] = array(
							'label' => __( 'Downloads', 'voltora-academy-for-divi' ),
							'url'   => wc_get_account_endpoint_url( 'downloads' ),
							'class' => 'dp-lms-sidebar-link dp-wc-downloads',
						);
					}

					$sidebar_menu['account_commerce'] = array(
						'heading' => __( 'ACCOUNT & ORDERS', 'voltora-academy-for-divi' ),
						'links'   => $wc_links,
					);

					// Core Local Placeholder Structuring for My Data Links Grouping.
					$sidebar_menu['my_data_links'] = array(
						'heading' => __( '📥 MY DATA', 'voltora-academy-for-divi' ),
						'links'   => array(
							array(
								'label' => __( 'Download My Data', 'voltora-academy-for-divi' ),
								'url'   => '?action=download_lms_data',
								'class' => 'dp-lms-sidebar-link dp-lms-my-data-link',
							),
							array(
								'label' => __( 'Request Deletion', 'voltora-academy-for-divi' ),
								'url'   => '?action=request_lms_deletion',
								'class' => 'dp-lms-sidebar-link dp-lms-deletion-link',
							),
						),
					);

					// Let layers dynamically append and reorder menus conditionally via the filter tree.
					$sidebar_menu = apply_filters( 'dp_lms_portal_sidebar_menu', $sidebar_menu, $user_id, $is_teacher, $enrolled_course_ids );

					foreach ( $sidebar_menu as $menu_group ) :
						if ( empty( $menu_group['links'] ) ) {
							continue;
						}
						?>
						<div class="dp-lms-nav-group">
							<h4 class="dp-lms-sidebar-heading"><?php echo esc_html( $menu_group['heading'] ); ?></h4>
							<div class="dp-lms-sidebar-links-wrap">
								<?php foreach ( $menu_group['links'] as $link ) : ?>
									<?php $link_class = ! empty( $link['class'] ) ? $link['class'] : 'dp-lms-sidebar-link'; ?>
									<a href="<?php echo esc_url( $link['url'] ); ?>" class="<?php echo esc_attr( $link_class ); ?>"><?php echo esc_html( $link['label'] ); ?></a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</nav>
			</aside>

			<main class="dp-lms-portal-main">
				<?php
				if ( $is_teacher && ! empty( $taught_courses ) ) :
					?>
					<section class="dp-lms-portal-section-block teacher-courses-block">
						<h3 class="dp-lms-teacher-courses-heading">📚 <?php esc_html_e( 'Courses You Teach', 'voltora-academy-for-divi' ); ?></h3>
						<div class="dp-lms-teacher-courses-wrap">
							<?php foreach ( $taught_courses as $t_course ) : ?>
								<div class="dp-lms-teacher-course-card" role="region" aria-label="<?php echo esc_attr( $t_course->title ); ?>">
									<div class="dp-lms-teacher-course-meta">
										<span class="dp-lms-teacher-course-cat"><?php echo esc_html( ! empty( $t_course->cat_name ) ? $t_course->cat_name : __( 'General', 'voltora-academy-for-divi' ) ); ?></span>
										<span class="dp-lms-teacher-course-title"><strong><?php echo esc_html( $t_course->title ); ?></strong></span>
									</div>
									<div class="dp-lms-teacher-course-actions">
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-course&id=' . absint( $t_course->id ) ) ); ?>" class="dp-lms-teacher-edit-btn"><?php esc_html_e( 'Edit Course', 'voltora-academy-for-divi' ); ?></a>
										<a href="<?php echo esc_url( site_url( '/courses/' . $t_course->slug ) ); ?>" class="dp-lms-teacher-view-btn"><?php esc_html_e( 'View Course &rarr;', 'voltora-academy-for-divi' ); ?></a>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<section class="dp-lms-portal-section-block student-courses-block">
					<h3 class="dp-lms-my-courses-heading">🎓 <?php esc_html_e( 'My Courses', 'voltora-academy-for-divi' ); ?></h3>
					<div class="dp-lms-portal-main-inner">
						<?php if ( empty( $current_enrolled_ids ) ) : ?>
							<p class="dp-lms-no-courses-notice"><?php esc_html_e( 'You are not currently enrolled in any courses at this time.', 'voltora-academy-for-divi' ); ?></p>
						<?php else : ?>
							<?php
							foreach ( $current_enrolled_ids as $cid ) :
								$course_repo = new DP_LMS_CourseRepository();
								$s_course    = $course_repo->get_course_by_id( $cid );

								if ( ! $s_course ) {
									continue;
								}

								$progress_pct      = 0;
								$next_lesson_title = __( 'Start Module 1', 'voltora-academy-for-divi' );
								$curriculum        = array();
								if ( class_exists( 'DP_LMS_ProgressService' ) ) {
									$prog_service = new DP_LMS_ProgressService();
									$progress_pct = $prog_service->calculate_student_percentage( $s_course->id, $user_id );
									$curriculum   = $prog_service->get_course_curriculum_for_student( $s_course->id, $user_id );

									foreach ( $curriculum as $item ) {
										if ( empty( $item['completed'] ) ) {
											$next_lesson_title = sprintf(
												// translators: %s is the next lesson title.
												__( 'Next: %s', 'voltora-academy-for-divi' ),
												$item['title']
											);
											break;
										}
									}
								}
								?>
								<div class="dp-lms-my-courses-card">
									<details class="dp-lms-portal-details-wrapper">
										<summary class="dp-lms-my-courses-header" aria-label="
										<?php
										// translators: %s is the course title.
										echo esc_attr( sprintf( __( 'Course curriculum details for %s', 'voltora-academy-for-divi' ), $s_course->title ) );
										?>
																								">
											<div class="dp-lms-my-courses-title">
												<strong><?php echo esc_html( $s_course->title ); ?></strong>
												<small class="dp-lms-my-courses-next"><?php echo esc_html( $next_lesson_title ); ?></small>
											</div>
											<div class="dp-lms-my-courses-progress-row">
												<span class="dp-lms-my-courses-pct"><?php echo esc_html( $progress_pct ); ?>%</span>
												<div class="dp-lms-my-courses-bar-bg" aria-hidden="true">
													<div class="dp-lms-my-courses-bar-fill" style="--dp-progress: <?php echo esc_attr( (string) $progress_pct ); ?>%;"></div>
												</div>
												<a href="<?php echo esc_url( site_url( '/courses/' . $s_course->slug ) ); ?>" class="dp-lms-my-courses-resume-btn" aria-label="
												<?php
												// translators: %s is the course title.
												echo esc_attr( sprintf( __( 'Resume %s course', 'voltora-academy-for-divi' ), $s_course->title ) );
												?>
												"><?php esc_html_e( 'Resume &rarr;', 'voltora-academy-for-divi' ); ?></a>
											</div>
										</summary>

										<div class="dp-lms-my-courses-modules">
											<?php if ( ! empty( $curriculum ) ) : ?>
												<ul class="dp-lms-portal-inline-curriculum-sheet" role="list">
													<?php foreach ( $curriculum as $c_item ) : ?>
														<?php
														$is_done       = ! empty( $c_item['completed'] );
														$row_class     = $is_done ? 'dp-lms-my-courses-module-done' : 'dp-lms-my-courses-module-undone';
														$checkbox_icon = $is_done ? '✅' : '🔲';
														?>
														<li class="<?php echo esc_attr( $row_class ); ?>" role="listitem">
															<span class="dp-lms-module-checkbox" aria-hidden="true"><?php echo esc_html( $checkbox_icon ); ?></span>
															<span class="dp-lms-portal-module-title"><?php echo esc_html( $c_item['title'] ?? '' ); ?></span>
														</li>
													<?php endforeach; ?>
												</ul>
											<?php endif; ?>
											<?php do_action( 'dp_lms_portal_course_details_bottom', $s_course->id, $user_id ); ?>
										</div>
									</details>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</section>

				<?php do_action( 'dp_lms_portal_main_content_bottom', $user_id, $is_teacher ); ?>

			</main>
		</div>
		<div class="dp--lms-portal-footer-spacer" aria-hidden="true"></div>
	</div>
	<?php
}
/**
 * Render login form for the portal when user is not logged in.
 */
function dp_lms_render_login_form() {
	ob_start();
	?>
	<div class="dp-lms-register-card">
		<h2 class="dp-lms-register-title"><?php esc_html_e( 'Welcome Back', 'voltora-academy-for-divi' ); ?></h2>

		<form id="dp-lms-login-ajax-form" class="dp-lms-register-form" method="post">
			<?php wp_nonce_field( 'voltora_login_action', 'voltora_login_nonce' ); ?>

			<div class="voltora-form-row-group">
				<input type="text" name="log" placeholder="<?php esc_attr_e( 'Username or Email', 'voltora-academy-for-divi' ); ?>" required autocomplete="username">
			</div>
			<div class="voltora-form-row-group">
				<input type="password" name="pwd" placeholder="<?php esc_attr_e( 'Password', 'voltora-academy-for-divi' ); ?>" required autocomplete="current-password">
			</div>

			<div class="voltora-form-submission-track">
				<button type="submit" class="dp-lms-register-button">
					<?php esc_html_e( 'Log In', 'voltora-academy-for-divi' ); ?>
				</button>
			</div>

			<p class="dp-lms-portal-login-footer">
				<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot your password?', 'voltora-academy-for-divi' ); ?></a>
			</p>
		</form>
	</div>

	<?php
	return ob_get_clean();
}
