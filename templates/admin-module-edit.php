<?php
/**
 * Edit Module Content & Quiz Builder Template
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Ensure the editor sees standard Unix line endings for this template.
	exit; // Strict Security Guard Execution Layer.
}

// Extract view parameters safely pre-hydrated by the controller pipeline.
if ( ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) && isset( $data ) && is_array( $data ) ) {
	$dp_lms_data = $data;
}

if ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) {
	$dp_lms_data = array(
		'module'    => null,
		'course'    => null,
		'course_id' => 0,
		'module_id' => 0,
		'questions' => array(),
		'base_slug' => 'voltora-academy-for-divi',
	);
}

$dp_lms_module    = $dp_lms_data['module'];
$dp_lms_course    = $dp_lms_data['course'];
$dp_lms_course_id = intval( $dp_lms_data['course_id'] );
$dp_lms_module_id = intval( $dp_lms_data['module_id'] );
$dp_lms_questions = isset( $dp_lms_data['questions'] ) ? $dp_lms_data['questions'] : array();
$dp_lms_base_slug = isset( $dp_lms_data['base_slug'] ) ? sanitize_key( $dp_lms_data['base_slug'] ) : 'voltora-academy-for-divi';

if ( ! $dp_lms_module || ! $dp_lms_course ) {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Error: Invalid item initialization context.', 'voltora-academy-for-divi' ) . '</p></div>';
	return;
}

if ( function_exists( 'dp_lms_user_can_manage_course' ) && ! dp_lms_user_can_manage_course( $dp_lms_module->course_id ) ) {
	wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
}

$dp_lms_is_quiz = ( 'interactive_quiz' === $dp_lms_module->type );
?>

<div class="wrap dp-lms-admin-wrap">
	<!-- NAVIGATION & BREADCRUMBS -->
	<div class="dp-admin-header">
		<div>
			<h1 class="dp-admin-heading dp-accent-text">
				<?php
				if ( $dp_lms_is_quiz ) {
					echo esc_html__( '❓ Quiz', 'voltora-academy-for-divi' );
				} else {
					echo esc_html__( '📖 Lesson', 'voltora-academy-for-divi' );
				}
				echo ': ' . esc_html( $dp_lms_module->title );
				?>
			</h1>
			<p class="dp-course-breadcrumb"><?php echo esc_html__( 'Course: ', 'voltora-academy-for-divi' ) . esc_html( $dp_lms_course->title ); ?></p>
		</div>
		<div class="dp-module-back-buttons">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug ) ); ?>" class="dp-btn-outline">
				<?php echo esc_html__( '← Back to Dashboard', 'voltora-academy-for-divi' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=edit-course&id=' . $dp_lms_course_id ) ); ?>" class="dp-btn-outline">
				<?php echo esc_html__( '← Back to Course', 'voltora-academy-for-divi' ); ?>
			</a>
		</div>
	</div>

	<div class="dp-module-edit-grid">
		
		<!-- LEFT COLUMN: LESSON DETAILS AND CONTENT CORE EDITOR -->
		<div class="dp-module-panel">
			<form method="post" action="">
				<?php wp_nonce_field( 'dp_lms_edit_module_' . intval( $dp_lms_module->id ) ); ?>
				<h3 class="dp-panel-heading"><?php echo esc_html__( '📝 Module Details', 'voltora-academy-for-divi' ); ?></h3>

				<label class="dp-module-form-label"><?php echo esc_html__( 'Module Title', 'voltora-academy-for-divi' ); ?></label>
				<input type="text" name="m_title" value="<?php echo esc_attr( $dp_lms_module->title ); ?>" class="dp-module-form-input" required>

				<label class="dp-module-form-label"><?php echo esc_html__( 'URL Slug', 'voltora-academy-for-divi' ); ?></label>
				<input type="text" name="m_slug" value="<?php echo esc_attr( $dp_lms_module->slug ); ?>" class="dp-module-form-input">

				<label class="dp-module-form-label"><?php echo esc_html__( 'Module Type', 'voltora-academy-for-divi' ); ?></label>
				<select name="m_type" class="dp-module-form-select">
					<option value="document" <?php selected( $dp_lms_module->type, 'document' ); ?>>
						<?php echo esc_html__( '📖 Document (Lesson with Content Editor)', 'voltora-academy-for-divi' ); ?>
					</option>
					<option value="interactive_quiz" <?php selected( $dp_lms_module->type, 'interactive_quiz' ); ?>>
						<?php echo esc_html__( '❓ Interactive Quiz', 'voltora-academy-for-divi' ); ?>
					</option>
				</select>

				<?php if ( ! $dp_lms_is_quiz ) : ?>
					<label class="dp-module-form-label"><?php echo esc_html__( 'Lesson Content', 'voltora-academy-for-divi' ); ?></label>
					<?php
					wp_editor(
						(string) $dp_lms_module->content,
						'm_content',
						array(
							'textarea_name' => 'm_content',
							'media_buttons' => true,
							'editor_height' => 350,
						)
					);
					?>
					
					<label class="dp-module-form-label"><?php echo esc_html__( '📄 PDF Resource URL', 'voltora-academy-for-divi' ); ?></label>
					<div class="dp-pdf-upload-row">
						<input type="url" name="m_url" id="m_url" value="<?php echo esc_url( $dp_lms_module->url ?? '' ); ?>" class="dp-pdf-upload-input" placeholder="https://...">
						<button type="button" class="dp-lms-button primary" id="upload_pdf_button"><?php echo esc_html__( 'Upload', 'voltora-academy-for-divi' ); ?></button>
					</div>
				<?php else : ?>
					<div class="dp-quiz-mode-info">
						<strong><?php echo esc_html__( '❓ Quiz Mode Active', 'voltora-academy-for-divi' ); ?></strong>
						<p><?php echo esc_html__( 'Content elements are compiled using the Quiz Builder workspace located in the adjacent grid column panel.', 'voltora-academy-for-divi' ); ?></p>
					</div>
				<?php endif; ?>

				<div class="dp-module-save-row">
					<input type="submit" name="edit_module" value="<?php echo esc_attr__( 'Save Module Changes', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button primary dp-module-save-btn">
				</div>
			</form>
		</div>
		<!-- RIGHT COLUMN: INTERACTIVE QUIZ CONSTRUCTOR WORKSPACE -->
		<?php if ( $dp_lms_is_quiz ) : ?>
			<div class="dp-module-panel dp-quiz-builder">
				<h3 class="dp-panel-heading"><?php echo esc_html__( '❓ Quiz Questions', 'voltora-academy-for-divi' ); ?></h3>

				<div id="dp-quiz-questions" class="dp-quiz-questions-margin">
					<?php if ( empty( $dp_lms_questions ) ) : ?>
						<p class="dp-empty-quiz-notice"><?php echo esc_html__( 'No questions built inside this module configuration matrix yet.', 'voltora-academy-for-divi' ); ?></p>
					<?php else : ?>
						<?php foreach ( $dp_lms_questions as $dp_lms_q ) : ?>
							<div class="dp-question-card">
								<strong class="dp-question-text"><?php echo esc_html( $dp_lms_q->question_text ); ?></strong>
								<span class="dp-question-type-badge"><?php echo esc_html( $dp_lms_q->question_type ); ?></span>
								<div class="dp-question-correct">
									<?php echo esc_html__( 'Correct: ', 'voltora-academy-for-divi' ); ?><strong><?php echo esc_html( $dp_lms_q->correct_answer ); ?></strong>
								</div>
								
								<div class="dp-question-action-links">
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $dp_lms_base_slug . '&view=edit-question&id=' . intval( $dp_lms_q->id ) . '&course_id=' . $dp_lms_course_id . '&module_id=' . $dp_lms_module_id ) ); ?>" class="dp-question-edit-link" title="<?php echo esc_attr__( 'Edit question', 'voltora-academy-for-divi' ); ?>">✏️</a>
									<a href="<?php echo esc_url( wp_nonce_url( '?page=' . $dp_lms_base_slug . '&view=edit-module&id=' . $dp_lms_module_id . '&course_id=' . $dp_lms_course_id . '&delete_question=' . intval( $dp_lms_q->id ), 'delete_question_' . intval( $dp_lms_q->id ) ) ); ?>" class="dp-question-delete-link" data-dp-confirm="<?php echo esc_attr__( 'Delete permanently?', 'voltora-academy-for-divi' ); ?>">🗑️</a>
								</div>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>

				<div class="dp-add-question-wrap">
					<h4 class="dp-add-question-heading"><?php echo esc_html__( '+ Add Question', 'voltora-academy-for-divi' ); ?></h4>
					<form method="post" action="">
						<?php wp_nonce_field( 'dp_lms_add_question_' . intval( $dp_lms_module->id ) ); ?>

						<textarea name="q_text" class="dp-module-form-textarea" rows="2" placeholder="<?php echo esc_attr__( 'Question Text...', 'voltora-academy-for-divi' ); ?>" required></textarea>
						<p class="dp-add-question-hint"><?php echo esc_html__( 'Item enumeration markers are calculated automatically at runtime.', 'voltora-academy-for-divi' ); ?></p>

						<select name="q_type" id="q_type_selector_module" class="dp-add-question-select">
							<option value="single_choice"><?php echo esc_html__( 'Single Choice (Radio Buttons)', 'voltora-academy-for-divi' ); ?></option>
							<option value="multiple_choice"><?php echo esc_html__( 'Multiple Choice (Checkboxes)', 'voltora-academy-for-divi' ); ?></option>
							<option value="true_false"><?php echo esc_html__( 'True/False', 'voltora-academy-for-divi' ); ?></option>
							<option value="fill_blank"><?php echo esc_html__( 'Fill in the Blank', 'voltora-academy-for-divi' ); ?></option>
						</select>

						<div id="options_section_module">
							<label class="dp-options-label"><?php echo esc_html__( 'Answer Options', 'voltora-academy-for-divi' ); ?></label>
							<p id="options_hint_module" class="dp-options-hint"><?php echo esc_html__( 'List one isolated answer item alternative choice structural string per line row entry.', 'voltora-academy-for-divi' ); ?></p>
							<textarea name="q_options" id="q_options_module" class="dp-options-textarea" rows="4" placeholder="<?php echo esc_attr( "Option 1\nOption 2\nOption 3\nOption 4" ); ?>"></textarea>
						</div>

						<label class="dp-answer-label"><?php echo esc_html__( 'Correct Answer(s)', 'voltora-academy-for-divi' ); ?></label>
						<p id="answer_hint_module" class="dp-answer-hint"><?php echo esc_html__( 'Enter the full string value tracking targeted correct answer match expectations precisely.', 'voltora-academy-for-divi' ); ?></p>
						<input type="text" name="q_answer" placeholder="<?php echo esc_attr__( 'Correct Answer', 'voltora-academy-for-divi' ); ?>" class="dp-answer-input" required>

						<input type="submit" name="add_question" value="<?php echo esc_attr__( 'Add Question', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button secondary dp-add-question-submit">
					</form>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>

