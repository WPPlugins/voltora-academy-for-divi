<?php
/**
 * Single Lesson Front-End Modular View Template
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Security Guard Execution Layer.
}

if ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) {
	$dp_lms_data = array(
		'module'      => null,
		'all_modules' => array(),
		'questions'   => array(),
		'progress'    => 0,
		'prev_module' => null,
		'next_module' => null,
		'course_slug' => '',
		'module_slug' => '',
	);
}

$dp_lms_module      = $dp_lms_data['module'];
$dp_lms_questions   = isset( $dp_lms_data['questions'] ) ? $dp_lms_data['questions'] : array();
$dp_lms_progress    = min( 100, max( 0, intval( $dp_lms_data['progress'] ) ) );
$dp_lms_prev_module = $dp_lms_data['prev_module'];
$dp_lms_next_module = $dp_lms_data['next_module'];
$dp_lms_course_slug = sanitize_title( $dp_lms_data['course_slug'] );

if ( ! $dp_lms_module ) {
	wp_die( esc_html__( 'Error: Invalid item initialization context.', 'voltora-academy-for-divi' ) );
}

$dp_lms_is_quiz = ( 'interactive_quiz' === $dp_lms_module->type );

// Process standard viewer evaluation submissions safely across active sessions.
if ( isset( $_POST['quiz_module_id'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dp_lms_submit_quiz_' . intval( $dp_lms_module->id ) ) ) {
	$dp_lms_quiz_id         = intval( $_POST['quiz_module_id'] );
	$dp_lms_current_user_id = get_current_user_id();
	$dp_lms_responses       = array();

	foreach ( $_POST as $dp_lms_key => $dp_lms_value ) {
		if ( 0 === strpos( $dp_lms_key, 'q_' ) ) {
			$dp_lms_question_id = intval( substr( $dp_lms_key, 2 ) );
			if ( $dp_lms_question_id > 0 ) {
				$dp_lms_responses[ $dp_lms_question_id ] = is_array( $dp_lms_value ) ? array_map( 'sanitize_text_field', $dp_lms_value ) : sanitize_text_field( $dp_lms_value );
			}
		}
	}

	if ( class_exists( '\DP_LMS\Services\QuizService' ) ) {
		$dp_lms_quiz_service = new \DP_LMS\Services\QuizService();
		$dp_lms_final_grade  = $dp_lms_quiz_service->grade_quiz( $dp_lms_current_user_id, $dp_lms_quiz_id, $dp_lms_responses );

		if ( $dp_lms_final_grade >= 70 && class_exists( 'DP_LMS_ProgressService' ) ) {
			$dp_lms_progress_service = new DP_LMS_ProgressService();
			$dp_lms_progress_service->complete_module_item( $dp_lms_current_user_id, $dp_lms_module->course_id, $dp_lms_quiz_id );
		}

		$dp_lms_request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		wp_safe_redirect( add_query_arg( 'quiz_result', ( $dp_lms_final_grade >= 70 ) ? 'passed' : 'failed', home_url( $dp_lms_request_uri ) ) );
		exit;
	}
}

$dp_lms_is_quiz = ( 'interactive_quiz' === $dp_lms_module->type );

get_header(); // Render standard active theme navigation header elements cleanly.
?>

<div class="dp-lms-neutral-viewer-wrap">
	<div class="dp-lms-lesson-header">
		<div>
			<a href="<?php echo esc_url( home_url( '/courses/' . $dp_lms_course_slug . '/' ) ); ?>" class="dp-lms-lesson-back">
				<?php echo esc_html__( '← Back to Course Library', 'voltora-academy-for-divi' ); ?>
			</a>
			<span class="dp-lms-header-divider">›</span>
			<span class="dp-lms-module-title"><?php echo esc_html( $dp_lms_module->title ); ?></span>
		</div>
		<div class="dp-lms-lesson-progress">
			<span><?php echo esc_html( $dp_lms_progress ); ?>% <?php echo esc_html__( 'Complete', 'voltora-academy-for-divi' ); ?></span>
			<div class="dp-lms-lesson-progress-bar">
				<div class="dp-lms-lesson-progress-fill" style="--dp-progress: <?php echo esc_attr( (string) $dp_lms_progress ); ?>%;"></div>
			</div>
		</div>
	</div>

	<div class="dp-lms-lesson-content">
		<?php if ( $dp_lms_is_quiz && ! empty( $dp_lms_questions ) ) : ?>
			<h1><?php echo esc_html( $dp_lms_module->title ); ?></h1>
			<p class="dp-lms-quiz-intro">
				<?php
				/* translators: %d is the number of quiz questions. */
				printf( esc_html__( 'Complete this evaluation assignment. Contains %d items.', 'voltora-academy-for-divi' ), intval( count( $dp_lms_questions ) ) );
				?>
				</p>

			<form id="dp-lms-quiz-form" method="post" action="">
				<?php wp_nonce_field( 'dp_lms_submit_quiz_' . intval( $dp_lms_module->id ) ); ?>
				<input type="hidden" name="quiz_module_id" value="<?php echo intval( $dp_lms_module->id ); ?>">

				<?php foreach ( $dp_lms_questions as $dp_lms_index => $dp_lms_q ) : ?>
					<div class="dp-lms-quiz-question">
						<p><strong><?php echo intval( $dp_lms_index + 1 ) . '. '; ?></strong><?php echo esc_html( $dp_lms_q->question_text ); ?></p>
						<?php if ( 'true_false' === $dp_lms_q->question_type ) : ?>
							<label class="dp-lms-quiz-option"><input type="radio" name="q_<?php echo intval( $dp_lms_q->id ); ?>" value="True" required> <?php echo esc_html__( 'True', 'voltora-academy-for-divi' ); ?></label>
							<label class="dp-lms-quiz-option"><input type="radio" name="q_<?php echo intval( $dp_lms_q->id ); ?>" value="False" required> <?php echo esc_html__( 'False', 'voltora-academy-for-divi' ); ?></label>
						<?php elseif ( 'single_choice' === $dp_lms_q->question_type && ! empty( $dp_lms_q->options ) ) : ?>
							<?php foreach ( (array) $dp_lms_q->options as $dp_lms_opt ) : ?>
								<label class="dp-lms-quiz-option"><input type="radio" name="q_<?php echo intval( $dp_lms_q->id ); ?>" value="<?php echo esc_attr( trim( $dp_lms_opt ) ); ?>" required> <?php echo esc_html( trim( $dp_lms_opt ) ); ?></label>
							<?php endforeach; ?>
						<?php elseif ( 'multiple_choice' === $dp_lms_q->question_type && ! empty( $dp_lms_q->options ) ) : ?>
							<?php foreach ( (array) $dp_lms_q->options as $dp_lms_opt ) : ?>
								<label class="dp-lms-quiz-option"><input type="checkbox" name="q_<?php echo intval( $dp_lms_q->id ); ?>[]" value="<?php echo esc_attr( trim( $dp_lms_opt ) ); ?>"> <?php echo esc_html( trim( $dp_lms_opt ) ); ?></label>
							<?php endforeach; ?>
						<?php elseif ( 'fill_blank' === $dp_lms_q->question_type ) : ?>
							<input type="text" name="q_<?php echo intval( $dp_lms_q->id ); ?>" placeholder="<?php echo esc_attr__( 'Type response...', 'voltora-academy-for-divi' ); ?>" class="dp-quiz-input" required>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</form>
		<?php else : ?>
			<h1><?php echo esc_html( $dp_lms_module->title ); ?></h1>
			<?php if ( ! empty( $dp_lms_module->content ) ) : ?>
				<div class="dp-lms-lesson-body"><?php echo wp_kses_post( wpautop( $dp_lms_module->content ) ); ?></div>
			<?php elseif ( ! empty( $dp_lms_module->url ) ) : ?>
				<p class="dp-lms-lesson-placeholder"><?php echo esc_html__( 'This content assignment tracks structural downloadable external file elements.', 'voltora-academy-for-divi' ); ?></p>
				<a href="<?php echo esc_url( $dp_lms_module->url ); ?>" target="_blank" class="dp-lesson-resource">📄 <?php echo esc_html__( 'Download Supplemental Resource File', 'voltora-academy-for-divi' ); ?></a>
			<?php else : ?>
				<p class="dp-lms-lesson-placeholder"><?php echo esc_html__( 'Assignment layout material data parameters are pending initialization.', 'voltora-academy-for-divi' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<div class="dp-lms-lesson-footer">
		<div class="dp-lms-lesson-nav">
			<?php if ( $dp_lms_prev_module ) : ?>
				<a href="<?php echo esc_url( home_url( '/courses/' . $dp_lms_course_slug . '/' . sanitize_title( $dp_lms_prev_module->slug ) . '/' ) ); ?>" class="dp-lesson-btn secondary"><?php echo esc_html__( '← Previous Lesson', 'voltora-academy-for-divi' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="dp-lms-lesson-nav">
			<?php if ( ! $dp_lms_is_quiz ) : ?>
				<button type="button" class="dp-lms-lesson-btn primary" id="dp-mark-complete" data-module-id="<?php echo esc_attr( (string) intval( $dp_lms_module->id ) ); ?>" data-next-url="<?php echo $dp_lms_next_module ? esc_url( home_url( '/courses/' . $dp_lms_course_slug . '/' . sanitize_title( $dp_lms_next_module->slug ) . '/' ) ) : ''; ?>"><?php echo esc_html__( '✓ Mark Complete', 'voltora-academy-for-divi' ); ?></button>
			<?php elseif ( ! empty( $dp_lms_questions ) ) : ?>
				<button type="submit" form="dp-lms-quiz-form" class="dp-lms-lesson-btn primary"><?php echo esc_html__( 'Submit Evaluation Summary', 'voltora-academy-for-divi' ); ?></button>
			<?php endif; ?>
			<?php if ( $dp_lms_next_module ) : ?>
				<a href="<?php echo esc_url( home_url( '/courses/' . $dp_lms_course_slug . '/' . sanitize_title( $dp_lms_next_module->slug ) . '/' ) ); ?>" class="dp-lesson-btn primary"><?php echo esc_html__( 'Next Assignment →', 'voltora-academy-for-divi' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php

get_footer(); // Render standard active theme structural footer elements cleanly.
