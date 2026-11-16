<?php
/**
 * Manage All Courses Table Template
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Security Guard Execution Layer.
}

// Extract view context dataset pre-hydrated safely by the repository controllers pipeline.
if ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) {
	$dp_lms_data = array(
		'courses'      => array(),
		'all_cats'     => array(),
		'teacher_name' => '',
		'base_slug'    => 'voltora-academy-for-divi',
	);
}

$dp_lms_courses      = isset( $data['courses'] ) ? $data['courses'] : array();
$dp_lms_all_cats     = isset( $data['all_cats'] ) ? $data['all_cats'] : array();
$dp_lms_teacher_name = isset( $data['teacher_name'] ) ? $data['teacher_name'] : '';

$dp_lms_base_slug = isset( $data['base_slug'] ) ? sanitize_key( $data['base_slug'] ) : 'voltora-academy-for-divi';

// FAILSAFE DATA HYDRATION: If the pipeline data packet is dropped, request clean data layers safely.
if ( empty( $dp_lms_all_cats ) && class_exists( 'DP_LMS_CategoryRepository' ) ) {
	$dp_lms_cat_repo = new DP_LMS_CategoryRepository();
	$dp_lms_all_cats = method_exists( $dp_lms_cat_repo, 'get_all_categories' ) ? $dp_lms_cat_repo->get_all_categories() : array();
}
?>

<div class="wrap dp-lms-admin-wrap">
	<div class="dp-back-header">
		<?php if ( ! empty( $dp_lms_teacher_name ) ) : ?>
			<h1 class="dp-page-title"><?php echo esc_html__( 'Courses by ', 'voltora-academy-for-divi' ) . esc_html( $dp_lms_teacher_name ); ?></h1>
		<?php else : ?>
			<h1 class="dp-page-title"><?php echo esc_html__( 'Manage Courses', 'voltora-academy-for-divi' ); ?></h1>
		<?php endif; ?>

		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug ) ); ?>" class="dp-btn-outline">
			<?php echo esc_html__( '← Back to Dashboard', 'voltora-academy-for-divi' ); ?>
		</a>
	</div>

	<table class="wp-list-table widefat fixed striped dp-table">
		<thead>
			<tr>
				<th class="dp-sortable-th">
					<?php echo esc_html__( 'Course Title', 'voltora-academy-for-divi' ); ?> <span class="dp-sort-arrows">▲▼</span>
				</th>
				<th class="dp-sortable-th">
					<?php echo esc_html__( 'Category', 'voltora-academy-for-divi' ); ?> <span class="dp-sort-arrows">▲▼</span>
				</th>
				<th class="dp-sortable-th">
					<?php echo esc_html__( 'Students', 'voltora-academy-for-divi' ); ?> <span class="dp-sort-arrows">▲▼</span>
				</th>

				<?php
				/**
				 * Action Hook: Dynamic Table Header Extension Boundary.
				 */
				do_action( 'dp_lms_admin_manage_courses_table_header' );
				?>

				<th><?php echo esc_html__( 'Actions', 'voltora-academy-for-divi' ); ?></th>
			</tr>
		</thead>
		<tbody id="dp-course-table">
			<?php if ( ! empty( $dp_lms_courses ) ) : ?>
				<?php foreach ( $dp_lms_courses as $dp_lms_c ) : ?>
					<?php
					// Pre-hydrated attributes from our controller repository logic.
					$dp_lms_course_id     = intval( $dp_lms_c->id );
					$dp_lms_student_count = isset( $dp_lms_c->student_count ) ? intval( $dp_lms_c->student_count ) : 0;

					// Resolve matching category tags cleanly.
					$dp_lms_cat_name = __( 'General', 'voltora-academy-for-divi' );
					foreach ( $dp_lms_all_cats as $dp_lms_cat ) {
						if ( intval( $dp_lms_cat->id ) === intval( $dp_lms_c->category ) ) {
							$dp_lms_cat_name = $dp_lms_cat->name;
							break;
						}
					}
					?>
					<tr>
						<td><strong><?php echo esc_html( $dp_lms_c->title ); ?></strong></td>
						<td><?php echo esc_html( $dp_lms_cat_name ); ?></td>
						<td><?php echo esc_html( $dp_lms_student_count ); ?></td>

						<?php
						/**
						 * Dynamic Table Body Cell Row Extensibility.
						 */
						do_action( 'dp_lms_admin_manage_courses_table_row_inside', $dp_lms_c );
						?>

						<td class="dp-course-table-actions">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=edit-course&id=' . $dp_lms_course_id ) ); ?>" class="dp-btn-outline">
								✏️ <?php echo esc_html__( 'Edit', 'voltora-academy-for-divi' ); ?>
							</a>

							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&clone_course=' . $dp_lms_course_id ), 'dp_lms_clone_course_' . $dp_lms_course_id ) ); ?>" class="dp-btn-outline" data-dp-confirm="<?php echo esc_attr__( 'Clone this course with all modules and quiz questions? Student enrollments and grades will not be copied.', 'voltora-academy-for-divi' ); ?>">
								<?php echo esc_html__( 'Clone', 'voltora-academy-for-divi' ); ?>
							</a>

								<?php
								/**
								 * Dynamic Admin Actions Item Extension.
								 */
								do_action( 'dp_lms_admin_manage_courses_actions_buttons', $dp_lms_course_id, $dp_lms_c );
								?>

								<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&delete_course=' . $dp_lms_course_id ), 'delete_course_' . $dp_lms_course_id ) ); ?>" class="dp-delete-btn" data-dp-confirm="<?php echo esc_attr__( 'WARNING: This will permanently delete ALL course data. Are you sure?', 'voltora-academy-for-divi' ); ?>">
									🗑️ <?php echo esc_html__( 'Delete', 'voltora-academy-for-divi' ); ?>
								</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr>
					<td colspan="5" class="dp-table-empty-notice">
						<?php echo esc_html__( 'No courses found.', 'voltora-academy-for-divi' ); ?>
					</td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>
</div>
