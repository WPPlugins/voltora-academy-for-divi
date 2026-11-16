<?php
/**
 * Voltora Academy for Divi
 * Onboarding Success Template ("The Magic Moment")
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the high-impact onboarding verification welcome card.
 *
 * @param string $custom_headline The headline passed down from native Divi 5 block attribute sets.
 */
function dp_lms_render_welcome( $custom_headline = '' ) {
	// 1. Force all parameter extraction through the secure RequestValidator layer
	$user_context_id = 0;
	if ( class_exists( 'DP_LMS_RequestValidator' ) ) {
		$user_context_id = DP_LMS_RequestValidator::get_validated_user_context();
	}

	$current_user_id = get_current_user_id();
	$target_user_id  = ( $user_context_id > 0 ) ? $user_context_id : $current_user_id;
	$display_name    = '';

	// 2. Fetch profile attributes safely via standard WordPress user objects
	if ( $target_user_id > 0 ) {
		$user_object = get_userdata( $target_user_id );
		if ( $user_object instanceof WP_User ) {
			$display_name = $user_object->display_name;
		}
	}

	// 3. Resolve presentation strings
	$final_headline = ! empty( $custom_headline ) ? $custom_headline : __( 'Account Created Successfully!', 'voltora-academy-for-divi' );

	// 4. Enforce explicit manual routing pathways to preserve core verification logic
	if ( is_user_logged_in() ) {
		$next_step_url  = site_url( '/my-account' );
		$next_step_text = __( 'Go to Student Portal &rarr;', 'voltora-academy-for-divi' );
	} else {
		$next_step_url  = wp_login_url( site_url( '/my-account' ) );
		$next_step_text = __( 'Log In to Access Your Courses &rarr;', 'voltora-academy-for-divi' );
	}
	?>
	<div class="dp-lms-welcome-magic-card">
		<!-- High-Impact Success Visual Banner Component Badge -->
		<div class="dp-lms-welcome-celebration-badge">
			<span class="dp-lms-confetti-icon" aria-hidden="true">✨</span>
		</div>

		<h1 class="dp-lms-welcome-main-title"><?php echo esc_html( $final_headline ); ?></h1>
		
		<?php if ( ! empty( $display_name ) ) : ?>
			<p class="dp-lms-welcome-personalized-salutation">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: User's profile display name string token */
						__( 'Welcome aboard, %s!', 'voltora-academy-for-divi' ),
						$display_name
					)
				);
				?>
			</p>
		<?php endif; ?>

		<div class="dp-lms-welcome-instruction-block">
			<p><?php esc_html_e( 'Your profile has been created successfully. You will now be transferred to log into your Student Portal so you can begin your studies.', 'voltora-academy-for-divi' ); ?></p>
		</div>

		<!-- Action Control Workspace Navigation Anchors Footer -->
		<div class="dp-lms-welcome-action-footer">
			<a href="<?php echo esc_url( $next_step_url ); ?>" class="dp-lms-welcome-primary-cta">
				<?php echo esc_html( $next_step_text ); ?>
			</a>
		</div>
	</div>
	<?php
}
