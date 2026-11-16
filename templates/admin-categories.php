<?php
/**
 * Categories Management Canvas View
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'DP_LMS_RequestValidator' ) ) {
	\DP_LMS_RequestValidator::verify_admin_action_safetynet();
}
if ( ( ! isset( $dp_lms_data ) || ! is_array( $dp_lms_data ) ) && isset( $data ) && is_array( $data ) ) {
	$dp_lms_data = $data;
}

$dp_lms_all_cats = isset( $dp_lms_data['all_cats'] ) ? $dp_lms_data['all_cats'] : array();
?>
<div class="wrap dp-lms-admin-wrap">

	<!-- Header Layout Bar Row -->
	<div class="dp-admin-header">
		<h1 class="dp-admin-heading dp-accent-text"><?php echo esc_html__( 'Manage Categories', 'voltora-academy-for-divi' ); ?></h1>
		<div class="dp-admin-buttons">
			<a href="?page=voltora-academy-for-divi" class="dp-btn-outline"><?php echo esc_html__( '← Back to Dashboard', 'voltora-academy-for-divi' ); ?></a>
		</div>
	</div>

	<!-- 1. UPPER WORKSPACE: Inline Existing Categories Management Rows Matrix -->
	<div class="dp-manage-categories-matrix">
		<div class="dp-category-matrix-header">
			<div><?php echo esc_html__( 'Category Name', 'voltora-academy-for-divi' ); ?></div>
			<div><?php echo esc_html__( 'Parent', 'voltora-academy-for-divi' ); ?></div>
			<div><?php echo esc_html__( 'Actions', 'voltora-academy-for-divi' ); ?></div>
		</div>

		<?php if ( empty( $dp_lms_all_cats ) ) : ?>
			<div class="dp-empty-notice">
				<p><?php echo esc_html__( 'No custom categories created yet.', 'voltora-academy-for-divi' ); ?></p>
			</div>
		<?php else : ?>
			<?php foreach ( $dp_lms_all_cats as $dp_lms_cat_row ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=voltora-academy-for-divi&view=categories' ) ); ?>" class="dp-category-matrix-row">
					<input type="hidden" name="dp_lms_action" value="update_category">
					<input type="hidden" name="cat_id" value="<?php echo (int) $dp_lms_cat_row->id; ?>">
					<?php wp_nonce_field( 'dp_lms_update_category_' . $dp_lms_cat_row->id ); ?>

					<div>
						<input type="text" name="c_name" value="<?php echo esc_attr( $dp_lms_cat_row->name ); ?>" class="dp-course-edit-input" required />
					</div>
					<div>
						<select name="cat_parent_id" class="dp-course-edit-input">
							<option value="0">— <?php echo esc_html__( 'Root', 'voltora-academy-for-divi' ); ?> —</option>
							<?php foreach ( $dp_lms_all_cats as $dp_lms_parent_opt ) : ?>
								<?php if ( $dp_lms_parent_opt->id !== $dp_lms_cat_row->id ) : ?>
									<option value="<?php echo (int) $dp_lms_parent_opt->id; ?>" <?php selected( $dp_lms_cat_row->parent_id, $dp_lms_parent_opt->id ); ?>><?php echo esc_html( $dp_lms_parent_opt->name ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="dp-category-row-buttons">
						<input type="submit" value="<?php echo esc_attr__( 'Update', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button secondary">
												<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=voltora-academy-for-divi&view=categories&delete_category=' . $dp_lms_cat_row->id ), 'delete_cat_' . $dp_lms_cat_row->id ) ); ?>" class="dp-lms-button secondary dp-btn-delete" data-dp-confirm="<?php echo esc_attr__( 'Delete this category?', 'voltora-academy-for-divi' ); ?>">🗑️ <?php echo esc_html__( 'Delete', 'voltora-academy-for-divi' ); ?></a>
					</div>
				</form>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<!-- 2. LOWER WORKSPACE: Dedicated Add New Category Card Component Box -->
	<div class="dp-add-module-wrapper dp-add-category-card">
		<h3 class="dp-add-module-heading"><?php echo esc_html__( 'Add New Category', 'voltora-academy-for-divi' ); ?></h3>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=voltora-academy-for-divi&view=categories' ) ); ?>" class="dp-add-module-form-row">
			<input type="hidden" name="dp_lms_action" value="add_category">
			<?php wp_nonce_field( 'dp_lms_save_category_action', 'dp_category_nonce' ); ?>

			<div class="dp-add-module-title-col">
				<label class="dp-add-module-label"><?php echo esc_html__( 'Category Name', 'voltora-academy-for-divi' ); ?></label>
				<input type="text" name="c_name" placeholder="<?php echo esc_attr__( 'e.g. Art, Permaculture...', 'voltora-academy-for-divi' ); ?>" class="dp-add-module-input" required />
			</div>

			<div class="dp-add-module-type-col">
				<label class="dp-add-module-label"><?php echo esc_html__( 'Parent Category', 'voltora-academy-for-divi' ); ?></label>
				<select name="cat_parent_id" class="dp-add-module-select">
					<option value="0">— <?php echo esc_html__( 'None (Root Category)', 'voltora-academy-for-divi' ); ?> —</option>
					<?php foreach ( $dp_lms_all_cats as $dp_lms_cat ) : ?>
						<option value="<?php echo (int) $dp_lms_cat->id; ?>"><?php echo esc_html( $dp_lms_cat->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<input type="submit" name="add_category_submit" value="<?php echo esc_attr__( 'Add Category', 'voltora-academy-for-divi' ); ?>" class="dp-lms-button primary" />
		</form>
	</div>

</div> <!-- .wrap -->
