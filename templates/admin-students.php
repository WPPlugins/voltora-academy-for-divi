<?php
/**
 * Template: Student Management View
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Security Guard Execution Layer.
}

// Extract view context parameters securely via layout hydrators.
if ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) {
	$dp_lms_data = array(
		'students'       => array(),
		'enroll_courses' => array(),
		'accent'         => function_exists( 'dp_lms_get_safe_color' ) ? dp_lms_get_safe_color() : 'var(--dp-accent-color)',
		'base_slug'      => 'voltora-academy-for-divi',
	);
}

$dp_lms_students       = isset( $dp_lms_data['students'] ) ? $dp_lms_data['students'] : array();
$dp_lms_enroll_courses = isset( $dp_lms_data['enroll_courses'] ) ? $dp_lms_data['enroll_courses'] : array();
$dp_lms_base_slug      = isset( $dp_lms_data['base_slug'] ) ? sanitize_key( $dp_lms_data['base_slug'] ) : 'voltora-academy-for-divi';

// Harmonize with the Universal SafeColor Engine to eradicate hard-coded hex elements.
$dp_lms_accent_color = function_exists( 'dp_lms_get_safe_color' ) ? dp_lms_get_safe_color() : 'var(--dp-accent-color)';

// Repository-Driven Roster Fallback Engine.
if ( empty( $dp_lms_students ) && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
	$dp_lms_roster_enrollment_repo = new DP_LMS_EnrollmentRepository();
	$dp_lms_system_student_nodes   = get_users( array( 'role__in' => array( 'dp_student', 'subscriber' ) ) );

	if ( ! empty( $dp_lms_system_student_nodes ) && is_array( $dp_lms_system_student_nodes ) ) {
		foreach ( $dp_lms_system_student_nodes as $dp_lms_user_object ) {
			$dp_lms_enrolled_ids = $dp_lms_roster_enrollment_repo->get_enrolled_course_ids_by_student( $dp_lms_user_object->ID );
			if ( empty( $dp_lms_enrolled_ids ) ) {
				continue;
			}

			// Synthesize structured entities matching the expected renderer schema.
			$dp_lms_fallback_node               = new stdClass();
			$dp_lms_fallback_node->ID           = $dp_lms_user_object->ID;
			$dp_lms_fallback_node->display_name = $dp_lms_user_object->display_name;
			$dp_lms_fallback_node->user_email   = $dp_lms_user_object->user_email;
			$dp_lms_fallback_node->course_count = count( $dp_lms_enrolled_ids );
			$dp_lms_fallback_node->avg_grade    = 0; // Calculated dynamically downstream via ProgressService.

			$dp_lms_students[] = $dp_lms_fallback_node;
		}
	}
}
// Teacher course scope (stays null for administrators).
$dp_lms_teacher_course_ids = null;
// Teacher privacy filter: Only show students enrolled in courses this teacher teaches.
if ( current_user_can( 'dp_teacher' ) && ! current_user_can( 'manage_options' ) ) {
	$dp_lms_current_user_id = get_current_user_id();

	if ( class_exists( 'DP_LMS_CourseRepository' ) && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
		$dp_lms_course_repo = new DP_LMS_CourseRepository();
		$dp_lms_enroll_repo = new DP_LMS_EnrollmentRepository();

		// Get all courses this teacher owns (strict MVC via repository).
		$dp_lms_all_courses        = $dp_lms_course_repo->get_all_courses();
		$dp_lms_teacher_course_ids = array_map(
			fn( $c ) => intval( $c->id ),
			array_filter(
				$dp_lms_all_courses,
				function ( $c ) use ( $dp_lms_current_user_id ) {
					return isset( $c->teacher_id ) && intval( $c->teacher_id ) === $dp_lms_current_user_id;
				}
			)
		);

		// Keep only students who are enrolled in at least one of the teacher's courses.
		$dp_lms_students = array_filter(
			$dp_lms_students,
			function ( $student ) use ( $dp_lms_enroll_repo, $dp_lms_teacher_course_ids ) {
				$student_enrolled_course_ids = $dp_lms_enroll_repo->get_enrolled_course_ids_by_student( $student->ID );
				return ! empty( array_intersect( $student_enrolled_course_ids, $dp_lms_teacher_course_ids ) );
			}
		);

		$dp_lms_students = array_values( $dp_lms_students ); // re-index array.
	}
}

// Populate Avg Grade from recorded quiz grades (core GradeRepository).
if ( ! empty( $dp_lms_students ) && class_exists( 'DP_LMS_GradeRepository' ) ) {
	$dp_lms_grade_repo = new DP_LMS_GradeRepository();
	foreach ( $dp_lms_students as $dp_lms_student_node ) {
		if ( ! is_object( $dp_lms_student_node ) || empty( $dp_lms_student_node->ID ) ) {
			continue;
		}
		if ( is_array( $dp_lms_teacher_course_ids ) ) {
			// Teacher view: count and average only the courses this teacher teaches.
			$dp_lms_scope_repo                 = isset( $dp_lms_enroll_repo ) ? $dp_lms_enroll_repo : new DP_LMS_EnrollmentRepository();
			$dp_lms_scoped_ids                 = array_intersect( $dp_lms_scope_repo->get_enrolled_course_ids_by_student( $dp_lms_student_node->ID ), $dp_lms_teacher_course_ids );
			$dp_lms_student_node->course_count = count( $dp_lms_scoped_ids );
			$dp_lms_student_node->avg_grade    = $dp_lms_grade_repo->get_student_average_for_courses( (int) $dp_lms_student_node->ID, $dp_lms_scoped_ids );
		} elseif ( method_exists( $dp_lms_grade_repo, 'get_student_overall_average' ) ) {
			$dp_lms_student_node->avg_grade = $dp_lms_grade_repo->get_student_overall_average( (int) $dp_lms_student_node->ID );
		}
	}
}

$dp_lms_course_repo = new DP_LMS_CourseRepository();
$dp_lms_all_courses = ! empty( $dp_lms_enroll_courses ) ? $dp_lms_enroll_courses : $dp_lms_course_repo->get_all_courses();
?>

<div class="wrap dp-lms-admin-wrap">

	<div class="dp-back-header">
		<h1 class="dp-admin-heading"><?php echo esc_html__( 'Manage Students', 'voltora-academy-for-divi' ); ?></h1>
		<?php
		if ( function_exists( 'dp_lms_render_admin_flash_notice' ) ) {
			dp_lms_render_admin_flash_notice();
		}
		?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug ) ); ?>" class="dp-btn-outline">
			<?php echo esc_html__( '← Back to Dashboard', 'voltora-academy-for-divi' ); ?>
		</a>
	</div>

	<?php if ( current_user_can( 'manage_options' ) ) : ?>
	<!-- III. ENROLL STUDENT CONTROL LAYER -->
	<div class="dp-enroll-form-wrap">
		<h3 class="dp-enroll-form-heading dp-accent-text">➕ <?php echo esc_html__( 'Enroll Student in Course', 'voltora-academy-for-divi' ); ?></h3>
		<form method="post" action="" class="dp-enroll-form">
			<?php wp_nonce_field( 'dp_lms_enroll_student', 'dp_enroll_nonce' ); ?>

			<div class="dp-enroll-form-col">
				<label class="dp-enroll-form-label"><?php echo esc_html__( 'Student', 'voltora-academy-for-divi' ); ?></label>
				<select name="student_id" class="dp-enroll-form-select" required>
					<option value=""><?php echo esc_html__( 'Select Student...', 'voltora-academy-for-divi' ); ?></option>
					<?php
					$dp_lms_all_students = get_users( array( 'role__in' => array( 'subscriber', 'dp_student' ) ) );
					foreach ( $dp_lms_all_students as $dp_lms_stu ) :
						?>
						<option value="<?php echo intval( $dp_lms_stu->ID ); ?>">
							<?php echo esc_html( $dp_lms_stu->display_name ) . ' [' . esc_html( $dp_lms_stu->user_login ) . ']'; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="dp-enroll-form-col">
				<label class="dp-enroll-form-label"><?php echo esc_html__( 'Course', 'voltora-academy-for-divi' ); ?></label>
				<select name="course_id" class="dp-enroll-form-select" required>
					<option value=""><?php echo esc_html__( 'Select Course...', 'voltora-academy-for-divi' ); ?></option>
					<?php foreach ( $dp_lms_all_courses as $dp_lms_course ) : ?>
						<option value="<?php echo intval( $dp_lms_course->id ); ?>">
							<?php echo esc_html( $dp_lms_course->title ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<input type="hidden" name="dp_lms_action" value="enroll_student">
			<input type="submit" name="admin_enroll_student" value="<?php echo esc_attr__( 'Enroll', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button primary dp-enroll-form-submit">
		</form>
	</div>
	<?php endif; ?>
	<!-- IV. ENROLLED STUDENTS DATA TABLE -->
	<?php if ( ! empty( $dp_lms_students ) ) : ?>
		<table class="wp-list-table widefat fixed striped dp-table" id="dp-student-table">
			<thead>
				<tr>
					<th class="dp-sortable-th"><?php echo esc_html__( 'Student', 'voltora-academy-for-divi' ); ?> <span class="dp-sort-arrows">▲▼</span></th>
					<th class="dp-sortable-th"><?php echo esc_html__( 'Courses', 'voltora-academy-for-divi' ); ?> <span class="dp-sort-arrows">▲▼</span></th>
					<th class="dp-sortable-th"><?php echo esc_html__( 'Avg Grade', 'voltora-academy-for-divi' ); ?>
						<span class="dp-sort-arrows">▲▼</span>
					</th>
					<?php
					// Universal Extension Hook for Columns.
					do_action( 'dp_lms_admin_student_list_header_append' );
					?>
					<th><?php echo esc_html__( 'Actions', 'voltora-academy-for-divi' ); ?></th>

				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $dp_lms_students as $dp_lms_s ) :
					$dp_lms_user_id            = intval( $dp_lms_s->ID );
					$dp_lms_deletion_requested = get_user_meta( $dp_lms_user_id, 'dp_lms_deletion_requested', true );
					?>
					<tr class="dp-student-master-row js-dp-student-master" data-dp-student-drill="<?php echo esc_attr( (string) $dp_lms_user_id ); ?>">
						<td>
							<strong><?php echo esc_html( $dp_lms_s->display_name ); ?></strong><br>
							<?php if ( current_user_can( 'manage_options' ) ) : ?>
								<small class="dp-text-muted"><?php echo esc_html( $dp_lms_s->user_email ); ?></small>
							<?php endif; ?>
							<?php if ( $dp_lms_deletion_requested ) : ?>
								<span class="dp-deletion-badge"><?php echo esc_html__( 'DELETION REQUESTED ', 'voltora-academy-for-divi' ) . esc_html( wp_date( 'M j', strtotime( $dp_lms_deletion_requested ) ) ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo intval( $dp_lms_s->course_count ); ?></td>
						<td><?php echo esc_html( $dp_lms_s->avg_grade ); ?>%</td>
						<?php
						// Universal Extension Hook for Supplemental Row Elements.
						do_action( 'dp_lms_admin_student_list_row_append', $dp_lms_s );
						?>
						<td class="dp-student-actions-cell">
							<span class="dp-btn-outline dp-small-action-btn"><?php echo esc_html__( 'View Activity ▼', 'voltora-academy-for-divi' ); ?></span>
							<?php
							// Universal Extension Hook for Row Actions.
							do_action( 'dp_lms_admin_student_list_actions_append', $dp_lms_user_id, $dp_lms_base_slug );
							?>
						</td>
					</tr>

					<!-- SYSTEM RECORD DETAILED REGISTRATION MATRIX -->
					<tr class="dp-drilldown-row" id="dp-drilldown-row-<?php echo esc_attr( $dp_lms_user_id ); ?>">
						<td colspan="<?php echo esc_attr( (string) absint( apply_filters( 'dp_lms_admin_student_drilldown_colspan', 4 ) ) ); ?>" class="dp-drilldown-cell">
							<div class="dp-drilldown-card">
								<h3 class="dp-drilldown-heading dp-accent-text">📚 <?php echo esc_html__( 'Courses & Progress', 'voltora-academy-for-divi' ); ?></h3>
								<?php
								// Decoupled Data Hydration Loop leveraging Repositories instead of Raw Queries.
								$dp_lms_drilldown_enrollments = array();
								if ( class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
									// Load this student's enrollments through the repository.
									$dp_lms_drilldown_enroll_repo = new DP_LMS_EnrollmentRepository();
									$dp_lms_drilldown_enrollments = $dp_lms_drilldown_enroll_repo->get_student_enrollments( $dp_lms_user_id );
								}

								// Teacher filter: Only show courses this teacher actually teaches.
								if ( current_user_can( 'dp_teacher' ) && ! current_user_can( 'manage_options' ) ) {
									$dp_lms_current_user_id = get_current_user_id();
									if ( class_exists( 'DP_LMS_CourseRepository' ) ) {
										$dp_lms_course_repo_check     = new DP_LMS_CourseRepository();
										$dp_lms_drilldown_enrollments = array_filter(
											$dp_lms_drilldown_enrollments,
											function ( $dp_lms_enr_item ) use ( $dp_lms_current_user_id, $dp_lms_course_repo_check ) {
												$dp_lms_enr = (object) $dp_lms_enr_item;
												$course     = $dp_lms_course_repo_check->get_course_by_id( $dp_lms_enr->course_id );
												return $course && isset( $course->teacher_id ) && intval( $course->teacher_id ) === $dp_lms_current_user_id;
											}
										);
									}
								}

								if ( ! empty( $dp_lms_drilldown_enrollments ) && is_array( $dp_lms_drilldown_enrollments ) ) :
									foreach ( $dp_lms_drilldown_enrollments as $dp_lms_enr_item ) :
										$dp_lms_enr       = (object) $dp_lms_enr_item;
										$dp_lms_course_id = intval( $dp_lms_enr->course_id );

										// Resolve tracking progress values cleanly through your Service layers.
										$dp_lms_real_progress = 0;
										if ( class_exists( 'DP_LMS_ProgressService' ) ) {
											$dp_lms_drilldown_progress_service = new DP_LMS_ProgressService();
											if ( method_exists( $dp_lms_drilldown_progress_service, 'get_student_progress_percentage' ) ) {
												$dp_lms_real_progress = (int) $dp_lms_drilldown_progress_service->get_student_progress_percentage( $dp_lms_user_id, $dp_lms_course_id );
											} elseif ( method_exists( $dp_lms_drilldown_progress_service, 'calculate_student_percentage' ) ) {
												$dp_lms_real_progress = (int) $dp_lms_drilldown_progress_service->calculate_student_percentage( $dp_lms_course_id, $dp_lms_user_id );
											}
										}

										// Route status presentation logic safely via filter layers to protect the Data Integrity Boundary.
										$dp_lms_status_class = 'dp-status-active';
										$dp_lms_status_class = apply_filters( 'dp_lms_admin_student_enrollment_status_class', $dp_lms_status_class, $dp_lms_enr );
										$dp_lms_course_title = isset( $dp_lms_enr->course_title ) ? $dp_lms_enr->course_title : esc_html__( 'Course Track', 'voltora-academy-for-divi' );
										?>

										<div class="dp-enrollment-card">
											<div class="dp-enrollment-info">
												<strong class="dp-enrollment-title"><?php echo esc_html( $dp_lms_enr->course_title ); ?></strong>
												<div class="dp-enrollment-meta">
													<?php echo esc_html__( 'Enrolled: ', 'voltora-academy-for-divi' ) . esc_html( wp_date( 'M j, Y', strtotime( $dp_lms_enr->enrolled_at ) ) ); ?>
													<?php
													do_action( 'dp_lms_admin_student_enrollment_stat_row', $dp_lms_enr, $dp_lms_user_id );
													?>
												</div>
											</div>
											<div class="dp-enrollment-stats">
												<div class="dp-enrollment-stat">
													<div class="dp-enrollment-stat-label"><?php echo esc_html__( 'Progress', 'voltora-academy-for-divi' ); ?></div>
													<span class="dp-enrollment-progress dp-accent-text"><?php echo esc_html( $dp_lms_real_progress ); ?>%</span>
												</div>
												<div class="dp-enrollment-stat">
													<div class="dp-enrollment-stat-label"><?php echo esc_html__( 'Avg Grade', 'voltora-academy-for-divi' ); ?></div>
													<span class="dp-enrollment-progress dp-accent-text">
														<?php
														$dp_lms_course_grade = '--';
														if ( class_exists( 'DP_LMS_ProgressService' ) ) {
															$dp_lms_grade_svc    = new DP_LMS_ProgressService();
															$dp_lms_course_grade = $dp_lms_grade_svc->calculate_student_average_grade( $dp_lms_course_id, $dp_lms_user_id );
														}
														echo esc_html( $dp_lms_course_grade );
														?>
													</span>
												</div>
												<div class="dp-enrollment-stat">
													<div class="dp-enrollment-stat-label"><?php echo esc_html__( 'Status', 'voltora-academy-for-divi' ); ?></div>
													<span class="dp-enrollment-status <?php echo esc_attr( $dp_lms_status_class ); ?>">
														<?php
														$dp_lms_display_status = isset( $dp_lms_enr->status ) ? ucfirst( sanitize_text_field( $dp_lms_enr->status ) ) : __( 'Active', 'voltora-academy-for-divi' );
														echo esc_html( apply_filters( 'dp_lms_admin_student_enrollment_status_label', $dp_lms_display_status, $dp_lms_enr ) );
														?>
													</span>
												</div>
											</div>
											<div class="dp-enrollment-actions">
												<?php
												// Universal Enrollment Activity Action Extension Intersection Anchor.
												do_action( 'dp_lms_admin_student_enrollment_action_row', $dp_lms_enr, $dp_lms_user_id );
												?>
												<form method="post" action="" class="dp-inline-action-form">
													<input type="hidden" name="dp_lms_action" value="unenroll_student">
													<input type="hidden" name="enrollment_id" value="<?php echo intval( $dp_lms_enr->id ); ?>">
													<input type="hidden" name="student_id" value="<?php echo esc_attr( $dp_lms_user_id ); ?>">
													<?php wp_nonce_field( 'dp_lms_unenroll_' . $dp_lms_enr->id, 'dp_unenroll_nonce' ); ?>
													<input type="submit" value="<?php echo esc_attr__( 'Unenroll', 'voltora-academy-for-divi' ); ?>" class="dp-delete-btn dp-mini-btn" data-dp-confirm="<?php echo esc_attr__( 'Are you sure you want to unroll this student?', 'voltora-academy-for-divi' ); ?>">
												</form>
											</div>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>

								<!-- Isolated Extension Workspace Row Block Mapping Native Stylesheet Classes -->
								<div class="dp-student-workspace-append">
									<?php
									// Universal Workspace Append Action Hook (Allows decoupled functional expansion).
									do_action( 'dp_lms_admin_student_workspace_append', $dp_lms_user_id );
									?>
								</div>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p class="dp-empty-fallback-notice"><?php echo esc_html__( 'No students enrolled inside the system framework yet.', 'voltora-academy-for-divi' ); ?></p>
	<?php endif; ?>
</div>
