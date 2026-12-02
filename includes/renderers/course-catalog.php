<?php
/**
 * Voltora Academy for Divi – Universal Course Marketplace & Catalog Renderer Component
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the course catalog marketplace.
 *
 * Displays available courses with enrollment status and filtering controls.
 *
 * @return void
 */
function dp_lms_render_course_catalog() {
	if ( ! class_exists( 'DP_LMS_CourseRepository' ) || ! class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
		echo '<div class="dp-lms-error-alert" role="alert">' . esc_html__( 'LMS Data Layer Core components missing.', 'voltora-academy-for-divi' ) . '</div>';
		return;
	}

	$course_repo     = new DP_LMS_CourseRepository();
	$enrollment_repo = new DP_LMS_EnrollmentRepository();

	$courses = $course_repo->get_all_courses();
	$user_id = get_current_user_id();

	$enrolled_course_ids = array();
	if ( $user_id > 0 ) {
		$enrolled_course_ids = $enrollment_repo->get_accessible_course_ids_by_student( $user_id );
	}
	?>
	<div class="dp-lms-marketplace-container">

		<!-- Controls & Filtering Component Layout Row Header -->
		<div class="dp-lms-marketplace-filters" role="search" aria-label="<?php esc_attr_e( 'Course Catalog Filtering Controls', 'voltora-academy-for-divi' ); ?>">
			<div class="dp-lms-filter-field">
				<select class="dp-lms-filter-select" aria-label="<?php esc_attr_e( 'Filter courses by category selection', 'voltora-academy-for-divi' ); ?>">
					<option value="all"><?php esc_html_e( 'All Categories', 'voltora-academy-for-divi' ); ?></option>
				</select>
			</div>
			<div class="dp-lms-filter-field">
				<select class="dp-lms-filter-select" aria-label="<?php esc_attr_e( 'Sort courses directory listing criteria', 'voltora-academy-for-divi' ); ?>">
					<option value="title"><?php esc_html_e( 'Title A-Z', 'voltora-academy-for-divi' ); ?></option>
				</select>
			</div>
		</div>

		<!-- Grid Loop Display Frame Canvas -->
		<div class="dp-lms-courses-grid" role="region" aria-label="<?php esc_attr_e( 'Available sCourses Directory Grid', 'voltora-academy-for-divi' ); ?>">
			<?php if ( empty( $courses ) ) : ?>
				<p class="dp-lms-empty-notice" role="status"><?php esc_html_e( 'No items currently populated inside the directory track listing framework.', 'voltora-academy-for-divi' ); ?></p>
			<?php else : ?>
				<?php foreach ( $courses as $course ) : ?>
					<?php
					$cid         = absint( $course->id );
					$is_enrolled = in_array( $cid, $enrolled_course_ids, true );

					// Default basic structural routing parameters.
					if ( $is_enrolled ) {
						$action_url  = site_url( '/course-hub?course=' . rawurlencode( $course->slug ) );
						$action_text = __( 'Completed &rarr;', 'voltora-academy-for-divi' );
						$btn_class   = 'dp-lms-btn-completed';
						/* translators: %s: course title */
						$aria_desc  = sprintf( __( 'Course completed. Go to course hub for %s', 'voltora-academy-for-divi' ), $course->title );
						$status_tag = '';
					} else {
						$action_url  = site_url( '/course-hub?course=' . rawurlencode( $course->slug ) );
						$action_text = __( 'Enroll Free &rarr;', 'voltora-academy-for-divi' );
						$btn_class   = 'dp-lms-btn-enroll';
						/* translators: %s: course title */
						$aria_desc  = sprintf( __( 'Enroll for free in %s', 'voltora-academy-for-divi' ), $course->title );
						$status_tag = esc_html__( 'FREE', 'voltora-academy-for-divi' );
					}

					// Strict data array.
					$render_context = array(
						'action_url'  => $action_url,
						'action_text' => $action_text,
						'btn_class'   => $btn_class,
						'aria_desc'   => $aria_desc,
						'status_tag'  => $status_tag,
					);

					$render_context = apply_filters( 'dp_lms_marketplace_card_render_context', $render_context, $course, $is_enrolled );
					?>
					<article class="dp-lms-course-card" aria-label="<?php echo esc_attr( $course->title ); ?>">
						<div class="dp-lms-card-header">
							<h3><?php echo esc_html( $course->title ); ?></h3>
							<span class="dp-lms-card-badge"><?php echo esc_html( ! empty( $course->cat_name ) ? $course->cat_name : __( 'General', 'voltora-academy-for-divi' ) ); ?></span>

							<?php
							do_action( 'dp_lms_marketplace_card_after_meta', $course );
							?>
						</div>

						<div class="dp-lms-card-body">
							<p class="dp-lms-card-excerpt">
								<?php
								$dp_lms_card_excerpt = '';
								if ( ! empty( $course->course_description ) ) {
									$dp_lms_card_excerpt = (string) $course->course_description;
								} elseif ( ! empty( $course->description ) ) {
									$dp_lms_card_excerpt = (string) $course->description;
								}
								echo esc_html( wp_trim_words( wp_strip_all_tags( $dp_lms_card_excerpt ), 28, '…' ) );
								?>
							</p>

							<!-- Enforces adaptive style properties bound directly to frontend.css tokens -->
							<div class="dp-lms-card-status-badge <?php echo ( empty( $render_context['status_tag'] ) || esc_html__( 'FREE', 'voltora-academy-for-divi' ) === $render_context['status_tag'] ) ? 'dp-free-tag' : ''; ?>">
								<?php echo wp_kses_post( $render_context['status_tag'] ); ?>
							</div>

							<a href="<?php echo esc_url( $render_context['action_url'] ); ?>"
								class="dp-lms-card-action-btn <?php echo esc_attr( $render_context['btn_class'] ); ?>"
								aria-label="<?php echo esc_attr( $render_context['aria_desc'] ); ?>">
								<?php echo esc_html( $render_context['action_text'] ); ?>
							</a>
						</div>
					</article>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
	<?php
}