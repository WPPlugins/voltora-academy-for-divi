<?php
/**
 * Academy Management Dashboard View
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Security Boundary Guard Execution Layer.
}

/**
 * 1. Strict Security & Request Validation Gate.
 */
if ( class_exists( '\DP_LMS_RequestValidator' ) ) {
	\DP_LMS_RequestValidator::verify_admin_action_safetynet();
}

// Global fallback dataset parameters map for stable fallback loops.
if ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) {
	$dp_lms_data = array(
		'stats'   => array(
			'total_courses'   => 0,
			'active_students' => 0,
			'current_courses' => 0,
		),
		'tabs'    => array(
			'current'  => 0,
			'upcoming' => 0,
			'past'     => 0,
			'drafts'   => 0,
		),
		'courses' => array(),
	);
}

$dp_lms_stats   = isset( $data['stats'] ) ? $data['stats'] : array();
$dp_lms_tabs    = isset( $data['tabs'] ) ? $data['tabs'] : array();
$dp_lms_courses = isset( $data['courses'] ) ? $data['courses'] : array();

// Determine which tab should be active from the URL.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view state; no state change.
$dp_lms_requested_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'current';
$dp_lms_valid_tabs    = array( 'current', 'upcoming', 'past', 'drafts' );
if ( ! in_array( $dp_lms_requested_tab, $dp_lms_valid_tabs, true ) ) {
	$dp_lms_requested_tab = 'current';
}
$dp_lms_active_tab_id = 'tab-' . $dp_lms_requested_tab;

/**
 * 2. Setup Base Actions Array (Core Elements).
 * Enforces unified icon branding styles across all admin dashboards.
 */
$dp_lms_admin_actions = array(
	'add_course' => array(
		'label' => __( '➕ Add New Course', 'voltora-academy-for-divi' ),
		'url'   => admin_url( 'admin.php?page=voltora-academy-for-divi&view=add-course' ),
		'class' => 'dp-btn dp-btn-primary',
		'type'  => 'link',
	),
	'courses'    => array(
		'label' => __( '📋 Manage Courses', 'voltora-academy-for-divi' ),
		'url'   => admin_url( 'admin.php?page=voltora-academy-for-divi&view=manage-all' ),
		'class' => 'dp-btn dp-btn-secondary',
		'type'  => 'link',
	),
	'categories' => array(
		'label' => __( '🗂️ Manage Categories', 'voltora-academy-for-divi' ),
		'url'   => admin_url( 'admin.php?page=voltora-academy-for-divi&view=categories' ),
		'class' => 'dp-btn dp-btn-secondary',
		'type'  => 'link',
	),
	'students'   => array(
		'label' => __( '👥 Manage Students', 'voltora-academy-for-divi' ),
		'url'   => admin_url( 'admin.php?page=voltora-academy-for-divi&view=students' ),
		'class' => 'dp-btn dp-btn-secondary',
		'type'  => 'link',
	),
);

/**
 * Filter Hook: Dynamic UI Extension Point.
 */
$dp_lms_admin_actions = apply_filters( 'dp_lms_admin_dashboard_actions', $dp_lms_admin_actions );
do_action( 'dp_lms_admin_dashboard_utility_panels', $dp_lms_courses );
?>

<div class="wrap">
	<div class="dp-lms-admin-wrap">

		<div class="dp-lms-admin-header">
			<h1 class="wp-heading-inline"><?php echo esc_html__( 'Academy Management Dashboard', 'voltora-academy-for-divi' ); ?></h1>
			<?php
			if ( function_exists( 'dp_lms_render_admin_flash_notice' ) ) {
				dp_lms_render_admin_flash_notice();
			}
			do_action( 'dp_lms_admin_dashboard_notices' );
			?>

			<!-- Administrative Control Row Grid Layout. -->
			<div class="dp-lms-action-header-row dp-lms-nav-bar">
				<?php foreach ( $dp_lms_admin_actions as $dp_lms_action_key => $dp_lms_action ) : ?>
					<?php if ( 'button' === $dp_lms_action['type'] ) : ?>
						<?php if ( ! empty( $dp_lms_action['url'] ) ) : ?>
							<a href="<?php echo esc_url( $dp_lms_action['url'] ); ?>" class="<?php echo esc_attr( $dp_lms_action['class'] ); ?>">
								<?php echo esc_html( $dp_lms_action['label'] ); ?>
							</a>
						<?php else : ?>
							<button type="button" class="<?php echo esc_attr( $dp_lms_action['class'] ); ?>">
								<?php echo esc_html( $dp_lms_action['label'] ); ?>
							</button>
						<?php endif; ?>
					<?php else : ?>
						<a href="<?php echo esc_url( $dp_lms_action['url'] ); ?>" class="<?php echo esc_attr( $dp_lms_action['class'] ); ?>">
							<?php echo esc_html( $dp_lms_action['label'] ); ?>
						</a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<!-- 3. Key Metrics Counter Panel Matrix Grid. -->
		<div class="dp-lms-stats-grid dp-stat-cards">
			<div class="dp-stat-card">
				<span class="dp-stat-label">🔳 <?php echo esc_html__( 'TOTAL COURSES', 'voltora-academy-for-divi' ); ?></span>
				<span class="dp-stat-value"><?php echo esc_html( isset( $dp_lms_stats['total_courses'] ) ? intval( $dp_lms_stats['total_courses'] ) : 0 ); ?></span>
			</div>
			<div class="dp-stat-card">
				<span class="dp-stat-label">👤 <?php echo esc_html__( 'ACTIVE STUDENTS', 'voltora-academy-for-divi' ); ?></span>
				<span class="dp-stat-value"><?php echo esc_html( isset( $dp_lms_stats['active_students'] ) ? intval( $dp_lms_stats['active_students'] ) : 0 ); ?></span>
			</div>

			<?php
			/**
			 * Action Hook: Context-Aware Stats Rendering Boundary.
			 */
			do_action( 'dp_lms_admin_dashboard_stats_grid_inside', $dp_lms_stats );
			?>

			<div class="dp-stat-card">
				<span class="dp-stat-label">⏳ <?php echo esc_html__( 'CURRENT COURSES', 'voltora-academy-for-divi' ); ?></span>
				<span class="dp-stat-value"><?php echo esc_html( isset( $dp_lms_stats['current_courses'] ) ? intval( $dp_lms_stats['current_courses'] ) : 0 ); ?></span>
			</div>
		</div>

		<!-- 4. Course Inventory Filtration Navigation Sub-Tabs. -->
		<div class="dp-lms-tab-navigation">
			<a href="?page=voltora-academy-for-divi&tab=current" class="dp-tab-item <?php echo 'current' === $dp_lms_requested_tab ? 'active' : ''; ?>">🔳 <?php echo esc_html__( 'CURRENT', 'voltora-academy-for-divi' ); ?> (<?php echo esc_html( isset( $dp_lms_tabs['current'] ) ? intval( $dp_lms_tabs['current'] ) : 0 ); ?>)</a>
			<a href="?page=voltora-academy-for-divi&tab=upcoming" class="dp-tab-item <?php echo 'upcoming' === $dp_lms_requested_tab ? 'active' : ''; ?>">📅 <?php echo esc_html__( 'UPCOMING', 'voltora-academy-for-divi' ); ?> (<?php echo esc_html( isset( $dp_lms_tabs['upcoming'] ) ? intval( $dp_lms_tabs['upcoming'] ) : 0 ); ?>)</a>
			<a href="?page=voltora-academy-for-divi&tab=past" class="dp-tab-item <?php echo 'past' === $dp_lms_requested_tab ? 'active' : ''; ?>">✅ <?php echo esc_html__( 'PAST', 'voltora-academy-for-divi' ); ?> (<?php echo esc_html( isset( $dp_lms_tabs['past'] ) ? intval( $dp_lms_tabs['past'] ) : 0 ); ?>)</a>
			<a href="?page=voltora-academy-for-divi&tab=drafts" class="dp-tab-item <?php echo 'drafts' === $dp_lms_requested_tab ? 'active' : ''; ?>">📝 <?php echo esc_html__( 'DRAFTS', 'voltora-academy-for-divi' ); ?> (<?php echo esc_html( isset( $dp_lms_tabs['drafts'] ) ? intval( $dp_lms_tabs['drafts'] ) : 0 ); ?>)</a>
		</div>
		<!-- IV. UNIFIED COURSE ACCORDION LIST MATRIX ENGINE (PART 1 OF 2). -->
		<?php
		$dp_lms_tabs_matrix = array(
			'tab-current'  => isset( $data['courses'] ) ? $data['courses'] : array(),
			'tab-upcoming' => isset( $data['upcoming_courses'] ) ? $data['upcoming_courses'] : array(),
			'tab-past'     => isset( $data['past_courses'] ) ? $data['past_courses'] : array(),
			'tab-drafts'   => isset( $data['draft_courses'] ) ? $data['draft_courses'] : array(),
		);

		// Pre-map category dictionary for raw index string lookups.
		$dp_lms_cat_dictionary = array();
		if ( ! empty( $data['all_cats'] ) && is_array( $data['all_cats'] ) ) {
			foreach ( $data['all_cats'] as $dp_lms_cat_obj ) {
				$dp_lms_c_val = (array) $dp_lms_cat_obj;
				if ( isset( $dp_lms_c_val['id'] ) ) {
					$dp_lms_cat_dictionary[ intval( $dp_lms_c_val['id'] ) ] = isset( $dp_lms_c_val['name'] ) ? $dp_lms_c_val['name'] : '';
				}
			}
		}

		foreach ( $dp_lms_tabs_matrix as $dp_lms_tab_id => $dp_lms_course_collection ) :
			$dp_lms_active_view_style = ( $dp_lms_active_tab_id === $dp_lms_tab_id ) ? 'block' : 'none';
			?>
			<div id="<?php echo esc_attr( $dp_lms_tab_id ); ?>" class="dp-view-content<?php echo ( 'none' === $dp_lms_active_view_style ) ? '' : ' is-open'; ?>">
				<?php
				if ( ! empty( $dp_lms_course_collection ) && is_array( $dp_lms_course_collection ) ) :
					foreach ( $dp_lms_course_collection as $dp_lms_raw_course ) :
						$dp_lms_course_arr = (array) $dp_lms_raw_course;

						$dp_lms_course_id     = isset( $dp_lms_course_arr['id'] ) ? intval( $dp_lms_course_arr['id'] ) : 0;
						$dp_lms_course_title  = isset( $dp_lms_course_arr['title'] ) ? sanitize_text_field( $dp_lms_course_arr['title'] ) : '';
						$dp_lms_raw_available = isset( $dp_lms_course_arr['available_date'] ) ? $dp_lms_course_arr['available_date'] : '';
						$dp_lms_start_date    = ( ! empty( $dp_lms_raw_available ) && '0000-00-00 00:00:00' !== $dp_lms_raw_available )
							? date_i18n( get_option( 'date_format' ), strtotime( $dp_lms_raw_available ) )
							: 'TBD';

						$dp_lms_duration_days = isset( $dp_lms_course_arr['duration_days'] ) ? intval( $dp_lms_course_arr['duration_days'] ) : 0;
						$dp_lms_duration      = $dp_lms_duration_days > 0 ? $dp_lms_duration_days . 'd' : '0d';

						$dp_lms_raw_cat_id    = isset( $dp_lms_course_arr['category'] ) ? intval( $dp_lms_course_arr['category'] ) : 0;
						$dp_lms_category_name = isset( $dp_lms_cat_dictionary[ $dp_lms_raw_cat_id ] ) ? $dp_lms_cat_dictionary[ $dp_lms_raw_cat_id ] : 'GENERAL';
						$dp_lms_cat_slug      = sanitize_title( $dp_lms_category_name );

						$dp_lms_students      = isset( $dp_lms_course_arr['students'] ) && is_array( $dp_lms_course_arr['students'] ) ? $dp_lms_course_arr['students'] : array();
						$dp_lms_progress_rate = isset( $dp_lms_course_arr['completion_rate'] ) ? intval( $dp_lms_course_arr['completion_rate'] ) : 0;

						$dp_lms_curriculum = isset( $dp_lms_course_arr['curriculum'] ) && is_array( $dp_lms_course_arr['curriculum'] ) ? $dp_lms_course_arr['curriculum'] : array();
						if ( empty( $dp_lms_curriculum ) && $dp_lms_course_id > 0 && class_exists( 'DP_LMS_ModuleRepository' ) ) {
							$dp_lms_dashboard_module_repo = new DP_LMS_ModuleRepository();
							$dp_lms_curriculum            = $dp_lms_dashboard_module_repo->get_modules_by_course( $dp_lms_course_id );
						}
						?>
						<div class="dp-course-card" id="dp-course-wrapper-<?php echo esc_attr( $dp_lms_course_id ); ?>">
							<div class="dp-course-card-header js-dp-accordion-header">
								<div class="dp-course-card-left">
									<span class="dp-cat-pill dp-cat-<?php echo esc_attr( $dp_lms_cat_slug ); ?>">
										<?php echo esc_html( strtoupper( $dp_lms_category_name ) ); ?>
									</span>
									<strong class="dp-course-card-title"><?php echo esc_html( $dp_lms_course_title ); ?></strong>
									<span class="dp-course-card-meta">📅 <?php echo esc_html( $dp_lms_start_date ); ?></span>
									<span class="dp-course-card-meta">⏳ <?php echo esc_html( $dp_lms_duration ); ?></span>
								</div>

								<div class="dp-course-card-right">
									<?php
									// Always get accurate student count from the Repository for the header.
									$dp_lms_live_student_count = 0;

									if ( $dp_lms_course_id > 0 && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
										$dp_lms_dashboard_enroll_repo = new DP_LMS_EnrollmentRepository();
										$dp_lms_enrollment_rows       = $dp_lms_dashboard_enroll_repo->get_students_by_course( $dp_lms_course_id );
										$dp_lms_live_student_count    = is_array( $dp_lms_enrollment_rows ) ? count( $dp_lms_enrollment_rows ) : 0;

										// Only update $dp_lms_students if it's currently empty (so we don't break the list below).
										if ( empty( $dp_lms_students ) ) {
											$dp_lms_students = $dp_lms_enrollment_rows;
										}
									} else {
										$dp_lms_live_student_count = is_array( $dp_lms_students ) ? count( $dp_lms_students ) : 0;
									}

									// Keep this for hooks.
									$dp_lms_course_arr['students'] = $dp_lms_students;

									// Live Aggregate Course Calculation Engine Integration.
									$dp_lms_live_global_course_avg = '0%';
									if ( class_exists( 'DP_LMS_ProgressService' ) ) {
										$dp_lms_header_progress_service = new DP_LMS_ProgressService();
										$dp_lms_live_global_course_avg  = $dp_lms_header_progress_service->calculate_global_course_average( $dp_lms_course_id );
									}
									?>
									<!-- Universal Core Metrics. -->
									<span title="<?php esc_attr_e( 'Active Student Enrollment Roll', 'voltora-academy-for-divi' ); ?>">👥 <?php echo esc_html( $dp_lms_live_student_count ); ?></span>
									<span title="<?php esc_attr_e( 'Average Course Tracking Progression Rate', 'voltora-academy-for-divi' ); ?>">🏆 <?php echo esc_html( $dp_lms_live_global_course_avg ); ?></span>

									<!-- Decoupled Hook Insertion. -->
									<?php do_action( 'dp_lms_admin_dashboard_accordion_metrics_right', $dp_lms_course_arr ); ?>
									<span class="dp-course-card-arrow">▼</span>
								</div>

							</div>
							<!-- Side-by-Side Flex Columns Grid — Controlled by admin-style.css Page 3/4 .-->
							<div class="dp-accordion-grid">

								<!-- Left Grid Panel Workspace: Curriculum Update Controls .-->
								<div>
									<h3 class="dp-curriculum-heading">📚 <?php echo esc_html__( 'Curriculum', 'voltora-academy-for-divi' ); ?></h3>
									<div class="dp-modules-container">
										<?php if ( ! empty( $dp_lms_curriculum ) && is_array( $dp_lms_curriculum ) ) : ?>
											<?php
											foreach ( $dp_lms_curriculum as $dp_lms_mod ) :
												$dp_lms_mod_arr   = (array) $dp_lms_mod;
												$dp_lms_mod_id    = isset( $dp_lms_mod_arr['id'] ) ? intval( $dp_lms_mod_arr['id'] ) : 0;
												$dp_lms_mod_type  = isset( $dp_lms_mod_arr['type'] ) ? sanitize_key( $dp_lms_mod_arr['type'] ) : 'document';
												$dp_lms_mod_title = isset( $dp_lms_mod_arr['title'] ) ? sanitize_text_field( $dp_lms_mod_arr['title'] ) : '';
												$dp_lms_icon      = ( 'interactive_quiz' === $dp_lms_mod_type || 'quiz' === $dp_lms_mod_type ) ? '❓' : '📖';
												?>
												<div class="dp-module-row">
													<span><?php echo esc_html( $dp_lms_icon ); ?> <?php echo esc_html( $dp_lms_mod_title ); ?></span>
													<a href="?page=voltora-academy-for-divi&action=edit_item&id=<?php echo esc_attr( $dp_lms_mod_id ); ?>" class="dp-edit-btn">
														<?php echo esc_html__( 'Edit', 'voltora-academy-for-divi' ); ?>
													</a>
												</div>
											<?php endforeach; ?>
										<?php else : ?>
											<p class="dp-course-edit-hint">
												<?php echo esc_html__( 'No modules or quizzes have been added to this curriculum yet.', 'voltora-academy-for-divi' ); ?>
											</p>
										<?php endif; ?>
									</div>

									<form method="post" class="dp-add-module-form">
										<?php wp_nonce_field( 'dp_lms_add_module_' . $dp_lms_course_id, 'dp_module_nonce' ); ?>
										<input type="hidden" name="m_course_id" value="<?php echo esc_attr( $dp_lms_course_id ); ?>">
										<input type="text" name="m_title" placeholder="<?php echo esc_attr__( 'New module title...', 'voltora-academy-for-divi' ); ?>" class="dp-add-module-input" required>
										<select name="m_type" class="dp-add-module-select">
											<option value="document"><?php echo esc_html__( 'Lesson', 'voltora-academy-for-divi' ); ?></option>
											<option value="interactive_quiz"><?php echo esc_html__( 'Quiz', 'voltora-academy-for-divi' ); ?></option>
										</select>
										<input type="submit" name="add_module" value="+" class="dp-lms-button primary">
									</form>
								</div>

								<!-- Right Grid Panel Workspace: Student Rosters & Core Quick Enrollment. -->
								<div>
									<h3 class="dp-curriculum-heading">👥 <?php echo esc_html__( 'Students', 'voltora-academy-for-divi' ); ?></h3>
									<div class="dp-students-container">
										<?php
										// Dynamic Hydration Interceptor Gate: Retrieve using the verified Repository layer.
										if ( $dp_lms_course_id > 0 && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
											$dp_lms_dashboard_enroll_repo = new DP_LMS_EnrollmentRepository();
											$dp_lms_enrollment_rows       = $dp_lms_dashboard_enroll_repo->get_students_by_course( $dp_lms_course_id );
											$dp_lms_live_student_count    = is_array( $dp_lms_enrollment_rows ) ? count( $dp_lms_enrollment_rows ) : 0;
											$dp_lms_students              = $dp_lms_enrollment_rows;
										} else {
											$dp_lms_live_student_count = is_array( $dp_lms_students ) ? count( $dp_lms_students ) : 0;
										}

										if ( ! empty( $dp_lms_students ) && is_array( $dp_lms_students ) ) :
											?>
											<?php
											foreach ( $dp_lms_students as $dp_lms_student ) :
												$dp_lms_student_arr = (array) $dp_lms_student;

												// Robust key lookup — handles student_id, user_id, or ID from the repo.
												$dp_lms_student_id = 0;
												if ( isset( $dp_lms_student_arr['student_id'] ) ) {
													$dp_lms_student_id = intval( $dp_lms_student_arr['student_id'] );
												} elseif ( isset( $dp_lms_student_arr['user_id'] ) ) {
													$dp_lms_student_id = intval( $dp_lms_student_arr['user_id'] );
												} elseif ( isset( $dp_lms_student_arr['ID'] ) ) {
													$dp_lms_student_id = intval( $dp_lms_student_arr['ID'] );
												}

												$dp_lms_user_data = get_userdata( $dp_lms_student_id );

												if ( ! $dp_lms_user_data ) {
													continue;
												}

												$dp_lms_display_name = sanitize_text_field( $dp_lms_user_data->display_name );
												$dp_lms_progress     = isset( $dp_lms_student_arr['progress_percentage'] ) ? intval( $dp_lms_student_arr['progress_percentage'] ) : 0;

												// Dynamic Grade Resolution Engine: Leverage the aggregate progress calculator to extract true database percentages.
												$dp_lms_live_avg_string = '—';
												if ( class_exists( 'DP_LMS_ProgressService' ) ) {
													$dp_lms_dashboard_progress_service = new DP_LMS_ProgressService();
													$dp_lms_live_avg_string            = $dp_lms_dashboard_progress_service->calculate_student_average_grade( $dp_lms_course_id, $dp_lms_student_id );
												}
												?>

												<div class="dp-student-row js-dp-student-row">
													<strong>👤 <?php echo esc_html( $dp_lms_display_name ); ?></strong>
													<small class="dp-student-row-meta">📊 <?php echo esc_html( $dp_lms_progress ); ?>% | 🏆 Avg: <?php echo esc_html( $dp_lms_live_avg_string ); ?></small>
												</div>

												<div class="dp-student-detail">
													<?php do_action( 'dp_lms_admin_dashboard_student_detail_row', $dp_lms_course_id, $dp_lms_student_id ); ?>
												</div>
											<?php endforeach; ?>
										<?php else : ?>
											<p class="dp-course-edit-hint">
												<?php echo esc_html__( 'No students are currently enrolled in this course segment.', 'voltora-academy-for-divi' ); ?>
											</p>
										<?php endif; ?>
									</div>

									<?php do_action( 'dp_lms_admin_dashboard_student_panel_actions', $dp_lms_course_arr ); ?>

									<?php if ( current_user_can( 'manage_options' ) ) : ?>
									<!-- Core Quick Enrollment Form Matrix — Using the verified 'dp_student' role configuration. -->
									<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=voltora-academy-for-divi' ) ); ?>" class="dp-enroll-form">
										<?php wp_nonce_field( 'dp_lms_enroll_student_' . $dp_lms_course_id, 'dp_enroll_nonce' ); ?>
										<input type="hidden" name="dp_lms_action" value="enroll_student">
										<input type="hidden" name="course_id" value="<?php echo esc_attr( $dp_lms_course_id ); ?>">

										<select name="student_id" class="dp-enroll-select" required>
											<option value=""><?php echo esc_html__( 'Choose Student...', 'voltora-academy-for-divi' ); ?></option>
											<?php
											$dp_lms_all_students = get_users(
												array(
													'role__in' => array( 'dp_student', 'subscriber' ),
													'orderby'  => 'display_name',
													'order'    => 'ASC',
												)
											);
											if ( ! empty( $dp_lms_all_students ) ) {
												foreach ( $dp_lms_all_students as $dp_lms_s_user ) {
													echo '<option value="' . esc_attr( $dp_lms_s_user->ID ) . '">' . esc_html( $dp_lms_s_user->display_name ) . ' [' . esc_html( $dp_lms_s_user->user_login ) . ']</option>';
												}
											}
											?>
										</select>

										<input type="submit" name="enroll_student_submit" value="<?php echo esc_attr__( 'Enroll', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button primary dp-enroll-submit">
									</form>
									<?php endif; ?>
								</div>

							</div> <!-- Closes .dp-accordion-grid. -->
						</div> <!-- Closes .dp-course-card. -->
						<?php
					endforeach;
				else :
					?>
					<div class="dp-empty-table-notice">
						<p><?php echo esc_html__( 'No records matched the active tracking criteria.', 'voltora-academy-for-divi' ); ?></p>
					</div>
				<?php endif; ?>
			</div> <!-- Closes .dp-view-content. -->
			<?php
		endforeach;
		?>
