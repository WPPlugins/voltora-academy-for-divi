<?php
/**
 * Template:    Admin Question Editor
 *
 * @package Voltora Academy for Divi
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
// All direct queries in this file are custom‑table operations that are either cached via dp_lms_*_cache wrappers or are one‑time writes with proper nonce/capability checks.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) && isset( $data ) && is_array( $data ) ) {
	$dp_lms_data = $data;
}

if ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) {
	$dp_lms_data = array(
		'q'         => null,
		'module_id' => 0,
		'course_id' => 0,
		'accent'    => 'var(--dp-accent)',
	);
}

if ( ( empty( $dp_lms_data['q'] ) || ! is_object( $dp_lms_data['q'] ) ) && isset( $q ) && is_object( $q ) ) {
	$dp_lms_data['q'] = $q;
}

$dp_lms_question  = ( isset( $dp_lms_data['q'] ) && is_object( $dp_lms_data['q'] ) ) ? $dp_lms_data['q'] : null;
$dp_lms_module_id = isset( $dp_lms_data['module_id'] ) ? absint( $dp_lms_data['module_id'] ) : 0;
$dp_lms_course_id = isset( $dp_lms_data['course_id'] ) ? absint( $dp_lms_data['course_id'] ) : 0;
$dp_lms_accent    = isset( $dp_lms_data['accent'] ) ? $dp_lms_data['accent'] : 'var(--dp-accent)';

if ( ! $dp_lms_question ) {
	echo '<div class="wrap dp-lms-admin-wrap"><p>' . esc_html__( 'Question not found.', 'voltora-academy-for-divi' ) . '</p></div>';
	return;
}

$dp_lms_owner_module = class_exists( 'DP_LMS_ModuleRepository' )
	? ( new DP_LMS_ModuleRepository() )->get_module_by_id( $dp_lms_question->module_id )
	: null;
if ( ! $dp_lms_owner_module || ( function_exists( 'dp_lms_user_can_manage_course' ) && ! dp_lms_user_can_manage_course( $dp_lms_owner_module->course_id ) ) ) {
	wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
}
$dp_lms_module_id = absint( $dp_lms_owner_module->id );
$dp_lms_course_id = absint( $dp_lms_owner_module->course_id );
?>
<div class="wrap dp-lms-admin-wrap">
	<h1 class="dp-question-edit-title"><?php echo esc_html__( 'Edit Quiz Question', 'voltora-academy-for-divi' ); ?></h1>
	<div class="dp-question-edit-nav">
		<a href="?page=voltora-academy-for-divi&view=edit-module&id=<?php echo esc_attr( $dp_lms_module_id ); ?>&course_id=<?php echo esc_attr( $dp_lms_course_id ); ?>" class="dp-btn-outline">← Back to Quiz Builder</a>
		<a href="?page=voltora-academy-for-divi" class="dp-btn-outline">← Back to Dashboard</a>
	</div>
	<div class="dp-question-edit-wrap">
		<form method="post" action="">
			<?php wp_nonce_field( 'dp_lms_edit_question_' . $dp_lms_question->id ); ?>
			<input type="hidden" name="question_id" value="<?php echo (int) $dp_lms_question->id; ?>">
			<label class="dp-module-form-label">Question Text</label>
			<p class="dp-add-question-hint">No need to add a question number — it's added automatically on the quiz.</p>
			<textarea name="q_text" class="dp-module-form-textarea" rows="3" required><?php echo esc_textarea( $dp_lms_question->question_text ); ?></textarea>
			<label class="dp-module-form-label">Question Type</label>
			<select name="q_type" id="q_type_selector" class="dp-module-form-select">
				<option value="single_choice" <?php selected( $dp_lms_question->question_type, 'single_choice' ); ?>>Single Choice (Radio Buttons)</option>
				<option value="multiple_choice" <?php selected( $dp_lms_question->question_type, 'multiple_choice' ); ?>>Multiple Choice (Checkboxes)</option>
				<option value="true_false" <?php selected( $dp_lms_question->question_type, 'true_false' ); ?>>True/False</option>
				<option value="fill_blank" <?php selected( $dp_lms_question->question_type, 'fill_blank' ); ?>>Fill in the Blank</option>
			</select>
			<div id="options_section" class="dp-question-options<?php echo ( 'fill_blank' === $dp_lms_question->question_type ) ? ' is-hidden' : ''; ?>">
				<label class="dp-options-label">Answer Options</label>
				<p id="options_hint" class="dp-options-hint">Put each option on its own line. For True/False, just use:<br><code>True</code><br><code>False</code></p>
				<?php
				$dp_lms_rendered_options = $dp_lms_question->options;
				if ( is_serialized( $dp_lms_rendered_options ) ) {
					$dp_lms_unpacked = maybe_unserialize( $dp_lms_rendered_options );
					if ( is_array( $dp_lms_unpacked ) ) {
						$dp_lms_rendered_options = implode( "\n", $dp_lms_unpacked );
					}
				}
				?>
				<textarea name="q_options" id="q_options" class="dp-options-textarea" rows="5"><?php echo esc_textarea( $dp_lms_rendered_options ); ?></textarea>
			</div>
			<label class="dp-answer-label">Correct Answer(s)</label>
			<p id="answer_hint" class="dp-answer-hint">
				<?php
				if ( 'multiple_choice' === $dp_lms_question->question_type ) {
					echo 'List all correct answers on one line separated by commas. Example: <code>a) Apple, c) Cherry</code>';
				} elseif ( 'true_false' === $dp_lms_question->question_type ) {
					echo 'Just the word: <code>True</code> or <code>False</code>';
				} elseif ( 'fill_blank' === $dp_lms_question->question_type ) {
					echo 'Enter the exact answer. Not case-sensitive.';
				} else {
					echo 'Enter the full text of the correct option. Example: <code>b) 10 meters</code>';
				}
				?>
			</p>
			<input type="text" name="q_answer" value="<?php echo esc_attr( $dp_lms_question->correct_answer ); ?>" class="dp-answer-input" required>
			<input type="submit" name="save_question" value="<?php echo esc_attr__( 'Save Question', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button primary dp-question-save">
		</form>
	</div>
</div>
