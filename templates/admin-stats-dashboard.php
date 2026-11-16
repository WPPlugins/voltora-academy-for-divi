<?php
/**
 * Admin Stats Dashboard View Template
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Security Guard Execution Layer.
}

// Extract view context parameters securely via controller hydration array maps.
if ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) {
	$dp_lms_data = array(
		'enrollments'  => array(),
		'accent_color' => '--dp-accent-color',
		'current_tab'  => 'current',
		'base_slug'    => 'voltora-academy-for-divi',
	);
}

$dp_lms_enrollments  = isset( $data['enrollments'] ) ? $data['enrollments'] : array();
$dp_lms_accent_color = isset( $data['accent_color'] ) ? sanitize_hex_color( $data['accent_color'] ) : '--dp-accent-color';
$dp_lms_base_slug    = isset( $data['base_slug'] ) ? sanitize_key( $data['base_slug'] ) : 'voltora-academy-for-divi';

// Securely detect active sub-tabs using RequestValidator standard formatting mechanisms.
$dp_lms_active_tab = 'current';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only view state; no state change
$dp_lms_raw_tab = isset( $_GET['tab'] ) ? wp_unslash( $_GET['tab'] ) : '';
if ( $dp_lms_raw_tab ) {
	$dp_lms_active_tab = class_exists( '\DP_LMS_RequestValidator' )
		? \DP_LMS_RequestValidator::sanitize_slug_string( $dp_lms_raw_tab )
		: sanitize_key( $dp_lms_raw_tab );
}
?>

<div class="wrap dp-lms-admin-wrap">
	<div class="dp-analytics-header">
		<h1 class="dp-analytics-heading"><?php echo esc_html__( 'Curriculum Analytics', 'voltora-academy-for-divi' ); ?></h1>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=manage-all' ) ); ?>" class="dp-btn-outline">
			<?php echo esc_html__( '← Back to Course List', 'voltora-academy-for-divi' ); ?>
		</a>
	</div>

	<h2 class="nav-tab-wrapper dp-nav-tab-spacer">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=stats-dashboard&tab=current' ) ); ?>" class="nav-tab <?php echo ( 'current' === $dp_lms_active_tab ) ? 'nav-tab-active' : ''; ?>">
			<?php echo esc_html__( 'Current', 'voltora-academy-for-divi' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=stats-dashboard&tab=upcoming' ) ); ?>" class="nav-tab <?php echo ( 'upcoming' === $dp_lms_active_tab ) ? 'nav-tab-active' : ''; ?>">
			<?php echo esc_html__( 'Upcoming', 'voltora-academy-for-divi' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=stats-dashboard&tab=past' ) ); ?>" class="nav-tab <?php echo ( 'past' === $dp_lms_active_tab ) ? 'nav-tab-active' : ''; ?>">
			<?php echo esc_html__( 'Past', 'voltora-academy-for-divi' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=stats-dashboard&tab=drafts' ) ); ?>" class="nav-tab <?php echo ( 'drafts' === $dp_lms_active_tab ) ? 'nav-tab-active' : ''; ?>">
			<?php echo esc_html__( 'Drafts', 'voltora-academy-for-divi' ); ?>
		</a>
	</h2>
	<div class="dp-analytics-table-wrap">
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th class="dp-analytics-th"><?php echo esc_html__( 'Student Name', 'voltora-academy-for-divi' ); ?></th>
					<th class="dp-analytics-th"><?php echo esc_html__( 'Course Enrolled', 'voltora-academy-for-divi' ); ?></th>
					<th class="dp-analytics-th"><?php echo esc_html__( 'Progress', 'voltora-academy-for-divi' ); ?></th>
					<th class="dp-analytics-th"><?php echo esc_html__( 'Grade/Status', 'voltora-academy-for-divi' ); ?></th>
					<th class="dp-analytics-th dp-text-right"><?php echo esc_html__( 'Actions', 'voltora-academy-for-divi' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $dp_lms_enrollments ) ) : ?>
					<tr>
						<td colspan="5" class="dp-empty-table-notice">
							<?php echo esc_html__( 'No active student data found for this period.', 'voltora-academy-for-divi' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $dp_lms_enrollments as $dp_lms_enrolled ) : ?>
						<?php
						$dp_lms_progress_percentage = isset( $dp_lms_enrolled->progress ) ? min( 100, max( 0, intval( $dp_lms_enrolled->progress ) ) ) : 0;
						?>
						<tr>
							<td class="dp-analytics-td dp-text-semibold">
								<?php echo esc_html( isset( $dp_lms_enrolled->display_name ) ? $dp_lms_enrolled->display_name : '' ); ?>
							</td>
							<td class="dp-analytics-td dp-text-muted">
								<?php echo esc_html( isset( $dp_lms_enrolled->course_title ) ? $dp_lms_enrolled->course_title : '' ); ?>
							</td>
							<td class="dp-analytics-td">
								<div class="dp-analytics-progress-bar-bg">
									<div class="dp-analytics-progress-bar-fill" style="--dp-progress: <?php echo esc_attr( (string) $dp_lms_progress_percentage ); ?>%;"></div>
								</div>
								<span class="dp-progress-percentage-text">
									<?php echo esc_html( $dp_lms_progress_percentage ); ?>% <?php echo esc_html__( 'Complete', 'voltora-academy-for-divi' ); ?>
								</span>
							</td>
							<td class="dp-analytics-td">
								<span class="dp-analytics-status">
									<?php echo esc_html( isset( $dp_lms_enrolled->status ) ? $dp_lms_enrolled->status : '' ); ?>
								</span>
							</td>
							<td class="dp-analytics-td dp-text-right">
								<a href="#" class="dp-btn-outline dp-btn-small-text">
									<?php echo esc_html__( 'View Log', 'voltora-academy-for-divi' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
