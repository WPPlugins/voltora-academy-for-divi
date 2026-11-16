<?php
/**
 * Course Workspace & Total Curriculum Management Canvas
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard Execution Layer.
}

if ( class_exists( 'DP_LMS_RequestValidator' ) ) {
	DP_LMS_RequestValidator::verify_admin_action_safetynet();
}

// Ensure all database data references use uniform fallback properties to protect option painting loops.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- $data is the standard controller-injected payload for all admin templates.
$dp_lms_course_id = isset( $data['course_id'] ) ? absint( $data['data']['course_id'] ?? $data['course_id'] ) : 0;
$dp_lms_course    = isset( $data['course'] ) ? $data['course'] : null;
$dp_lms_modules   = isset( $data['modules'] ) ? $data['modules'] : array();

// Add-course: never show another course's curriculum.
if ( $dp_lms_course_id <= 0 ) {
	$dp_lms_modules = array();
}

// 🌟 UNIFIED VARIABLE DATA MATRIX EXTRACTION MATCHING THE BOOTSTRAPPER KEYS.
// System Note: Normalized to inspect both flat arrays and nested wrapper arrays cleanly.
$dp_lms_all_categories = $data['all_cats'] ?? $data['data']['all_cats'] ?? array();
$dp_lms_teachers       = $data['all_teachers'] ?? $data['data']['all_teachers'] ?? array();

// FAILSAFE DATA HYDRATION: If the pipeline data packet is dropped, request clean data layers safely.
if ( empty( $dp_lms_all_categories ) && class_exists( 'DP_LMS_CategoryRepository' ) ) {
	$dp_lms_cat_repo       = new DP_LMS_CategoryRepository();
	$dp_lms_all_categories = method_exists( $dp_lms_cat_repo, 'get_all_categories' ) ? $dp_lms_cat_repo->get_all_categories() : array();
}

if ( empty( $dp_lms_teachers ) && class_exists( 'DP_LMS_TeacherRepository' ) ) {
	$dp_lms_teacher_repo = new DP_LMS_TeacherRepository();
	$dp_lms_teachers     = method_exists( $dp_lms_teacher_repo, 'get_all_teachers' ) ? $dp_lms_teacher_repo->get_all_teachers() : array();
}

$dp_lms_title       = ( $dp_lms_course && isset( $dp_lms_course->title ) ) ? sanitize_text_field( $dp_lms_course->title ) : '';
$dp_lms_slug        = ( $dp_lms_course && isset( $dp_lms_course->slug ) ) ? sanitize_title( $dp_lms_course->slug ) : '';
$dp_lms_description = ( $dp_lms_course && isset( $dp_lms_course->course_description ) ) ? wp_kses_post( $dp_lms_course->course_description ) : '';

// Support fallback data parameters safely.
$dp_lms_cat_id     = ( $dp_lms_course && isset( $dp_lms_course->category ) ) ? intval( $dp_lms_course->category ) : 0;
$dp_lms_teacher_id = ( $dp_lms_course && isset( $dp_lms_course->teacher_id ) ) ? intval( $dp_lms_course->teacher_id ) : 0;

$dp_lms_course_url_base = $dp_lms_slug ? home_url( '/courses/' . $dp_lms_slug . '/' ) : home_url( '/courses/' );
?>
<div class="wrap dp-lms-admin-wrap">

	<div class="dp-admin-header">
		<h1 class="dp-admin-heading dp-accent-text">
			<?php echo ! $dp_lms_course_id ? esc_html__( 'Add New Course', 'voltora-academy-for-divi' ) : esc_html__( 'Edit Course: ', 'voltora-academy-for-divi' ) . esc_html( $dp_lms_title ); ?>
		</h1>
		<?php
		if ( function_exists( 'dp_lms_render_admin_flash_notice' ) ) {
			dp_lms_render_admin_flash_notice();
		}
		?>
		<div class="dp-admin-buttons">
			<a href="?page=voltora-academy-for-divi" class="dp-btn-outline"><?php echo esc_html__( '← Back to Dashboard', 'voltora-academy-for-divi' ); ?></a>
			<a href="?page=voltora-academy-for-divi&view=manage-all" class="dp-btn-outline">📚 <?php echo esc_html__( 'Manage Courses', 'voltora-academy-for-divi' ); ?></a>
		</div>
	</div>

	<form method="post" action="">
		<?php
		if ( $dp_lms_course_id ) {
			wp_nonce_field( 'dp_lms_edit_course_' . $dp_lms_course_id );
			echo '<input type="hidden" name="dp_lms_action" value="edit_course">';
		} else {
			wp_nonce_field( 'dp_lms_add_course_action', 'dp_course_nonce' );
			echo '<input type="hidden" name="dp_lms_action" value="add_course">';
		}
		?>
		<input type="hidden" name="course_id" value="<?php echo esc_attr( $dp_lms_course_id ); ?>">

		<div class="dp-course-settings">
			<div class="dp-course-edit-grid">

				<!-- Left Column Form Panel Section, -->
				<div>
					<label class="dp-course-edit-label"><?php echo esc_html__( 'Course Title *', 'voltora-academy-for-divi' ); ?></label>
					<input type="text" name="c_title" value="<?php echo esc_attr( $dp_lms_title ); ?>" class="dp-course-edit-input" required>

					<label class="dp-course-edit-label"><?php echo esc_html__( 'Course Description', 'voltora-academy-for-divi' ); ?></label>
					<textarea name="c_description" rows="4" class="dp-course-edit-textarea" placeholder="<?php echo esc_attr__( 'A brief description of what students will learn...', 'voltora-academy-for-divi' ); ?>"><?php echo esc_textarea( $dp_lms_description ); ?></textarea>
					<p class="dp-course-edit-hint"><?php echo esc_html__( 'Displayed on the course catalog and course page to help prospective students decide to enroll.', 'voltora-academy-for-divi' ); ?></p>

					<label class="dp-course-edit-label"><?php echo esc_html__( 'URL Slug', 'voltora-academy-for-divi' ); ?></label>
					<input type="text" name="c_slug" value="<?php echo esc_attr( $dp_lms_slug ); ?>" class="dp-course-edit-input">
					<p class="dp-course-edit-slug-hint">URL: <?php echo esc_url( $dp_lms_course_url_base ); ?></p>

					<label class="dp-course-edit-label"><?php echo esc_html__( 'Category', 'voltora-academy-for-divi' ); ?></label>
					<select name="course_category_id" class="dp-course-edit-input">
						<option value="0"><?php echo esc_html__( 'Choose Category...', 'voltora-academy-for-divi' ); ?></option>
						<?php
						// Leverage the existing CategoryRepository for robust, nested layout generation.
						if ( class_exists( 'DP_LMS_CategoryRepository' ) ) {
							$dp_lms_category_repo = new DP_LMS_CategoryRepository();
							echo $dp_lms_category_repo->render_category_options_markup( $dp_lms_cat_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render method already escapes all output
						}
						?>
					</select>

					<label class="dp-course-edit-label"><?php echo esc_html__( 'Teacher', 'voltora-academy-for-divi' ); ?></label>
					<select name="c_teacher" class="dp-course-edit-input">
						<option value="0"><?php echo esc_html__( '— None —', 'voltora-academy-for-divi' ); ?></option>
						<?php foreach ( $dp_lms_teachers as $dp_lms_t ) : ?>
							<option value="<?php echo (int) $dp_lms_t->ID; ?>" <?php selected( $dp_lms_teacher_id, $dp_lms_t->ID ); ?>><?php echo esc_html( $dp_lms_t->display_name ); ?></option>
						<?php endforeach; ?>
					</select>

					<?php do_action( 'dp_lms_admin_course_edit_left_column_inside', $dp_lms_course_id, $dp_lms_course ); ?>
				</div>
				<!-- Right Parameter Metrics Layout Column, -->
				<div>
					<?php
					$dp_lms_avail_date = ( is_object( $dp_lms_course ) && ! empty( $dp_lms_course->available_date ) ) ? gmdate( 'Y-m-d', strtotime( $dp_lms_course->available_date ) ) : '';
					$dp_lms_deadline   = ( is_object( $dp_lms_course ) && ! empty( $dp_lms_course->enrollment_deadline ) ) ? gmdate( 'Y-m-d', strtotime( $dp_lms_course->enrollment_deadline ) ) : '';
					$dp_lms_duration   = ( is_object( $dp_lms_course ) && isset( $dp_lms_course->duration_days ) ) ? intval( $dp_lms_course->duration_days ) : 0;
					?>
					<label class="dp-course-edit-label"><?php echo esc_html__( 'Available Date', 'voltora-academy-for-divi' ); ?></label>
					<input type="date" name="c_available_date" value="<?php echo esc_attr( $dp_lms_avail_date ); ?>" class="dp-course-edit-input">

					<label class="dp-course-edit-label"><?php echo esc_html__( 'Enrollment Deadline', 'voltora-academy-for-divi' ); ?></label>
					<input type="date" name="c_enrollment_deadline" value="<?php echo esc_attr( $dp_lms_deadline ); ?>" class="dp-course-edit-input">

					<label class="dp-course-edit-label"><?php echo esc_html__( 'Duration (Days)', 'voltora-academy-for-divi' ); ?></label>
					<input type="number" name="c_dur" value="<?php echo esc_attr( $dp_lms_duration ); ?>" class="dp-course-edit-input">

					<?php do_action( 'dp_lms_admin_course_edit_right_column_inside', $dp_lms_course_id, $dp_lms_course ); ?>
				</div>

			</div> <!-- .dp-course-edit-grid, -->

			<div class="dp-course-edit-actions">
				<input type="submit" name="add_course_submit" value="<?php echo esc_attr__( 'Save Changes', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button primary">
				<a href="?page=voltora-academy-for-divi" class="dp-lms-button secondary"><?php echo esc_html__( 'Cancel', 'voltora-academy-for-divi' ); ?></a>
			</div>
		</div>
	</form>

	<!-- III. CURRICULUM MANAGEMENT WORKSPACE, -->
	<div class="dp-curriculum-wrap">
		<h2 class="dp-curriculum-heading"><span class="dp-accent-text">📖</span> <?php echo esc_html__( 'Curriculum', 'voltora-academy-for-divi' ); ?></h2>
		<p class="dp-curriculum-subtitle"><?php echo esc_html__( 'Modules and quizzes in this course. Drag to reorder.', 'voltora-academy-for-divi' ); ?></p>

		<div id="dp-curriculum-sortable">
			<?php if ( empty( $dp_lms_modules ) ) : ?>
				<p class="dp-empty-notice"><?php echo esc_html__( 'No items in curriculum yet.', 'voltora-academy-for-divi' ); ?></p>
				<?php
				else :
					$dp_lms_count = 1;
					foreach ( $dp_lms_modules as $dp_lms_module ) :
						$dp_lms_is_quiz = ( isset( $dp_lms_module->type ) && ( 'interactive_quiz' === $dp_lms_module->type || 'quiz' === $dp_lms_module->type ) );
						$dp_lms_icon    = $dp_lms_is_quiz ? '❓' : '📝';
						$dp_lms_label   = $dp_lms_is_quiz ? esc_html__( 'Quiz ', 'voltora-academy-for-divi' ) . $dp_lms_count : esc_html__( 'Module ', 'voltora-academy-for-divi' ) . $dp_lms_count;
						?>
					<div class="dp-curriculum-module-row" data-id="<?php echo (int) $dp_lms_module->id; ?>">
						<div class="dp-drag-handle">☰</div>
						<div class="dp-curriculum-module-icon"><?php echo esc_html( $dp_lms_icon ); ?></div>
						<div class="dp-curriculum-module-info">
							<div class="dp-curriculum-module-header">
								<strong class="dp-curriculum-module-title"><?php echo esc_html( $dp_lms_label ); ?>: <?php echo esc_html( $dp_lms_module->title ); ?></strong>
								<span class="dp-curriculum-module-type"><?php echo $dp_lms_is_quiz ? esc_html__( 'Quiz', 'voltora-academy-for-divi' ) : esc_html__( 'Lesson', 'voltora-academy-for-divi' ); ?></span>
							</div>
							<div class="dp-curriculum-module-slug">Slug: /<?php echo esc_html( $dp_lms_module->slug ); ?></div>
						</div>
						<div class="dp-curriculum-module-actions">
							<a href="?page=voltora-academy-for-divi&view=edit-module&id=<?php echo (int) $dp_lms_module->id; ?>&course_id=<?php echo esc_attr( $dp_lms_course_id ); ?>" class="dp-btn-outline dp-curriculum-module-edit">✏️ <?php echo esc_html__( 'Edit', 'voltora-academy-for-divi' ); ?></a>
							<a href="<?php echo esc_url( wp_nonce_url( '?page=voltora-academy-for-divi&view=edit-course&id=' . $dp_lms_course_id . '&delete_module=' . $dp_lms_module->id, 'delete_module_' . $dp_lms_module->id ) ); ?>" class="dp-btn-outline dp-curriculum-module-delete dp-btn-delete" data-dp-confirm="<?php echo esc_attr__( 'Delete this module?', 'voltora-academy-for-divi' ); ?>">🗑️ <?php echo esc_html__( 'Delete', 'voltora-academy-for-divi' ); ?></a>
						</div>
					</div>
						<?php
						++$dp_lms_count;
				endforeach;
			endif;
				?>
		</div>

		<!-- IV. ADD MODULE EXTENSION SECTION, -->
		<div class="dp-add-module-wrapper">
			<h3 class="dp-add-module-heading">+ <?php echo esc_html__( 'Add New Module', 'voltora-academy-for-divi' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=voltora-academy-for-divi&action=add_module' ) ); ?>" class="dp-add-module-form-row">
				<?php wp_nonce_field( 'dp_lms_add_module_' . $dp_lms_course_id ); ?>
				<input type="hidden" name="m_course_id" value="<?php echo esc_attr( $dp_lms_course_id ); ?>">
				<div class="dp-add-module-title-col">
					<label class="dp-add-module-label"><?php echo esc_html__( 'Module Title', 'voltora-academy-for-divi' ); ?></label>
					<input type="text" name="m_title" placeholder="<?php echo esc_attr__( 'e.g. Introduction to Basket Weaving', 'voltora-academy-for-divi' ); ?>" class="dp-add-module-input" required>
				</div>
				<div class="dp-add-module-type-col">
					<label class="dp-add-module-label"><?php echo esc_html__( 'Type', 'voltora-academy-for-divi' ); ?></label>
					<select name="m_type" class="dp-add-module-select">
						<option value="document">📖 <?php echo esc_html__( 'Lesson (PDF/Content)', 'voltora-academy-for-divi' ); ?></option>
						<option value="interactive_quiz">❓ <?php echo esc_html__( 'Quiz', 'voltora-academy-for-divi' ); ?></option>
					</select>
				</div>
				<input type="submit" name="add_module" value="+ Add" class="dp-lms-button primary">
			</form>
		</div>
	</div>

</div>

