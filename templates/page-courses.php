<?php
/**
 * Template Name: Courses Archive Catalog Page
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

// Safely register local interface configuration styles.
wp_enqueue_style( 'dp-lms-lesson-style', plugin_dir_url( __DIR__ ) . 'assets/lesson-style.css', array(), '1.0.0' );

get_header();
?>

<div id="primary" class="content-area dp-lms-archive-container-wrap">
	<main id="main" class="site-main">
		<header class="page-header dp-lms-catalog-header">
			<h1 class="page-title dp-lms-catalog-title"><?php esc_html_e( 'Course Catalog', 'voltora-academy-for-divi' ); ?></h1>
		</header>

		<div class="dp-lms-courses-catalog-grid">
			<?php
			$dp_lms_course_repo = new DP_LMS_CourseRepository();
			$dp_lms_all_courses = $dp_lms_course_repo->get_all_courses();

			if ( ! empty( $dp_lms_all_courses ) ) :
				foreach ( $dp_lms_all_courses as $dp_lms_course_item ) :
					$dp_lms_course_id   = intval( $dp_lms_course_item->id );
					$dp_lms_catalog_url = home_url( '/courses/' . sanitize_title( $dp_lms_course_item->slug ) . '/' );
					?>
					<article id="dp-lms-course-card-<?php echo esc_attr( $dp_lms_course_id ); ?>" class="dp-lms-course-card">
						<div class="dp-lms-course-card-body">
							<h2 class="dp-lms-course-card-title">
								<a href="<?php echo esc_url( $dp_lms_catalog_url ); ?>" rel="bookmark">
									<?php echo esc_html( $dp_lms_course_item->title ); ?>
								</a>
							</h2>
							<div class="dp-lms-course-card-excerpt">
								<?php echo wp_kses_post( wpautop( $dp_lms_course_item->course_description ?? '' ) ); ?>
							</div>
							<div class="dp-lms-course-card-footer">
								<span class="dp-lms-course-duration">⌛ <?php echo intval( $dp_lms_course_item->duration_days ); ?> <?php esc_html_e( 'Days', 'voltora-academy-for-divi' ); ?></span>
								<a href="<?php echo esc_url( $dp_lms_catalog_url ); ?>" class="button dp-lms-view-course-btn">
									<?php esc_html_e( 'View Course', 'voltora-academy-for-divi' ); ?>
								</a>
							</div>
						</div>
					</article>
					<?php
				endforeach;
			else :
				?>
				<div class="dp-lms-no-courses-notice">
					<p><?php esc_html_e( 'No courses are currently available in the learning matrix catalog repository.', 'voltora-academy-for-divi' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</main>
</div>

<?php
get_footer();
