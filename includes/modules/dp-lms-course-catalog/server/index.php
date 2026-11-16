<?php
/**
 * Server-side implementation of the Voltora Course Catalog module.
 *
 * @package Voltora Academy for Divi
 */

namespace DpLmsCourseCatalog;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

$dp_lms_dependency_interface = get_template_directory() . '/includes/builder-5/server/Framework/DependencyManagement/Interfaces/DependencyInterface.php';
if ( file_exists( $dp_lms_dependency_interface ) ) {
	require_once $dp_lms_dependency_interface;
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

/**
 * Class that handles "Voltora Course Catalog" module output in frontend.
 */
class DpLmsCourseCatalog implements DependencyInterface {


	/**
	 * Register module callbacks inside the Divi 5 lifecycle.
	 */
	public function load() {
		add_action( 'init', array( self::class, 'register_module' ) );
	}

	/**
	 * Register module path manifest structure.
	 */
	public static function register_module() {
		// Moving up exactly one directory level out of server/ matches the root folder.
		$module_json_folder_path = dirname( __DIR__, 1 ) . '/';

		ModuleRegistration::register_module(
			$module_json_folder_path,
			array(
				'render_callback' => array( self::class, 'render_callback' ),
			)
		);
	}

	/**
	 * Render module style custom tokens.
	 *
	 * @param array $args Module style arguments.
	 */
	public static function module_styles( $args ) {
		$attrs    = $args['attrs'] ?? array();
		$elements = $args['elements'];

		Style::add(
			array(
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => array(
					$elements->style(
						array(
							'attrName'   => 'module',
							'styleProps' => array(
								'disabledOn' => array(
									'disabledModuleVisibility' => $args['settings']['disabledModuleVisibility'] ?? null,
								),
							),
						)
					),
					$elements->style( array( 'attrName' => 'title' ) ),
					$elements->style( array( 'attrName' => 'content' ) ),
				),
			)
		);
	}

	/**
	 * Render module script parameters.
	 *
	 * @param array $args Module script arguments.
	 */
	public static function module_script_data( $args ) {
		$elements = $args['elements'];
		$elements->script_data( array( 'attrName' => 'module' ) );
	}

	/**
	 * Render module decorative class selectors.
	 *
	 * @param array $args Module class name arguments.
	 */
	public static function module_classnames( $args ) {
		$classnames_instance = $args['classnamesInstance'];
		$attrs               = $args['attrs'];

		$classnames_instance->add(
			ElementClassnames::classnames(
				array(
					'attrs' => $attrs['module']['decoration'] ?? array(),
				)
			)
		);
	}

	/**
	 * Render module HTML template markup layout.
	 *
	 * @param array  $attrs    Module attributes.
	 * @param string $content  Module content.
	 * @param object $block    Block instance.
	 * @param object $elements Module elements instance.
	 */
	public static function render_callback( $attrs, $content, $block, $elements ) {
		// Plugin root = four levels up from server/ (server → module → modules → includes → root).
		// assets/js lives on the root, NOT under includes/.
		$dp_lms_plugin_file = dirname( __DIR__, 4 ) . '/voltora-academy-for-divi.php';
		if ( ! file_exists( $dp_lms_plugin_file ) ) {
			$dp_lms_plugin_file = dirname( __DIR__, 4 ) . '/voltora-academy-for-divi.php';
		}
		if ( file_exists( $dp_lms_plugin_file ) && ! wp_script_is( 'voltora-registration-js', 'enqueued' ) ) {
			wp_enqueue_script(
				'voltora-registration-js',
				plugins_url( 'assets/js/register-auth.js', $dp_lms_plugin_file ),
				array( 'jquery' ),
				'1.0.2',
				true
			);
			wp_localize_script(
				'voltora-registration-js',
				'dpLmsRegister',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				)
			);
		}
		// Synchronized with class-router-engine.php custom whitelisted rewrite variables.
		$requested_course_slug = get_query_var( 'dp_lms_course_target' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- read-only course slug; sanitized immediately below
		$dp_lms_raw_course = isset( $_GET['course'] ) ? wp_unslash( $_GET['course'] ) : '';
		// phpcs:enable
		if ( empty( $requested_course_slug ) && $dp_lms_raw_course ) {
			$requested_course_slug = sanitize_title( $dp_lms_raw_course );
		}

		// Determine the active workspace state context using standard framework URL verification flags.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only Divi builder flag; no state change
		$is_builder_active = isset( $_GET['et_fb'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['et_fb'] ) );

		$marketplace_html = '';
		$courses          = array();

		if ( class_exists( 'DP_LMS_CourseRepository' ) ) {
			$course_repo = new \DP_LMS_CourseRepository();
			$courses     = $course_repo->get_all_courses();
		}

		// Intercept and stream the unified course hub canvas layout for both frontend and builder contexts.
		if ( ! empty( $requested_course_slug ) ) {
			$includes_dir = dirname( __DIR__, 3 );
			$hub_renderer = $includes_dir . '/renderers/course-hub.php';

			if ( file_exists( $hub_renderer ) ) {
				ob_start();
				include_once $hub_renderer;

				if ( function_exists( 'dp_lms_render_course_hub' ) ) {
					dp_lms_render_course_hub( $requested_course_slug );
				}
				$marketplace_html = ob_get_clean();
			}
		}

		// Process Standard Catalog Grid View Loop Context if no single item is active.
		if ( ! empty( $courses ) && empty( $requested_course_slug ) && empty( $marketplace_html ) ) {
			$category_map = array();
			if ( class_exists( 'DP_LMS_CategoryRepository' ) ) {
				$cat_repo       = new \DP_LMS_CategoryRepository();
				$all_categories = $cat_repo->get_all_categories();
				if ( ! empty( $all_categories ) ) {
					foreach ( $all_categories as $cat ) {
						$category_map[ $cat->id ] = $cat->name;
					}
				}
			}

			ob_start();
			?>
			<div class="dp-lms-marketplace-filters" role="search" aria-label="<?php esc_attr_e( 'Course catalog filters', 'voltora-academy-for-divi' ); ?>">
				<select id="dp-lms-filter-category" class="dp-lms-filter-select" aria-label="<?php esc_attr_e( 'Filter by category', 'voltora-academy-for-divi' ); ?>">
					<option value="0"><?php esc_html_e( 'All Categories', 'voltora-academy-for-divi' ); ?></option>
					<?php
					if ( class_exists( 'DP_LMS_CategoryRepository' ) ) {
						echo $cat_repo->render_category_options_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render method already escapes all output
					}
					?>
				</select>
				<select id="dp-lms-filter-sort" class="dp-lms-filter-select" aria-label="<?php esc_attr_e( 'Sort courses', 'voltora-academy-for-divi' ); ?>">
					<option value="title_asc"><?php esc_html_e( 'Title A-Z', 'voltora-academy-for-divi' ); ?></option>
					<option value="title_desc"><?php esc_html_e( 'Title Z-A', 'voltora-academy-for-divi' ); ?></option>
				</select>
			</div>

			<div class="dp-lms-courses-grid">
				<?php
				foreach ( $courses as $course_item ) :
					$course = (object) $course_item;

					// Marketplace: omit courses whose delivery window has ended.
					// Leading \ required — this file is namespaced (DpLmsCourseCatalog).
					$dp_lms_window_open = true;
					if ( class_exists( '\DP_LMS_CourseRepository' ) ) {
						$dp_lms_window_repo = new \DP_LMS_CourseRepository();
						if ( method_exists( $dp_lms_window_repo, 'is_delivery_window_open' ) ) {
							$dp_lms_window_open = $dp_lms_window_repo->is_delivery_window_open( $course );
						} else {
							// Fallback if method not deployed yet — same rules, pure object fields.
							$dp_lms_dur   = isset( $course->duration_days ) ? (int) $course->duration_days : 0;
							$dp_lms_avail = isset( $course->available_date ) ? trim( (string) $course->available_date ) : '';
							if ( $dp_lms_dur > 0 && '' !== $dp_lms_avail && 0 !== strpos( $dp_lms_avail, '0000-00-00' ) ) {
								$dp_lms_start = strtotime( $dp_lms_avail );
								if ( false !== $dp_lms_start ) {
									$dp_lms_end         = strtotime( '+' . $dp_lms_dur . ' days', $dp_lms_start );
									$dp_lms_now         = strtotime( 'today', current_time( 'timestamp' ) );
									$dp_lms_window_open = ( false !== $dp_lms_end && $dp_lms_end >= $dp_lms_now );
								}
							}
						}
					}
					if ( ! $dp_lms_window_open ) {
						continue;
					}

					// Native hook processing sequence ensuring clean repo isolation.
					$course = apply_filters( 'dp_lms_get_course_hydration', $course );

					$is_enrolled = false;
					if ( is_user_logged_in() && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
						$enroll_repo      = new \DP_LMS_EnrollmentRepository();
						$enrollment_check = $enroll_repo->get_enrollment( get_current_user_id(), $course->id );
						$is_enrolled      = ! empty( $enrollment_check );
					}

					$course_slug = ! empty( $course->slug ) ? $course->slug : sanitize_title( $course->title );

					// Pure Abstract Core Footprint.
					$card_context = array(
						'action_url'  => site_url( '/courses/' . $course_slug . '/' ),
						'action_text' => 'Learn More →',
						'btn_class'   => 'dp-lms-btn-enroll',
						'status_tag'  => '',
					);

					$card_context = apply_filters( 'dp_lms_marketplace_card_render_context', $card_context, $course, $is_enrolled );

					$course_cat_id = intval( $course->category ?? 0 );
					$category_name = $category_map[ $course_cat_id ] ?? 'General';
					?>
					<div class="dp-lms-course-card" data-category="<?php echo esc_attr( (string) $course_cat_id ); ?>" data-title="<?php echo esc_attr( mb_strtolower( (string) $course->title ) ); ?>">
						<div class="dp-lms-card-header">
							<h3><?php echo esc_html( $course->title ); ?></h3>
							<span class="dp-lms-card-badge"><?php echo esc_html( $category_name ); ?></span>
						</div>
						<div class="dp-lms-card-body">
							<?php do_action( 'dp_lms_marketplace_card_after_meta', $course ); ?>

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

							<div class="dp-lms-card-status-badge">
								<?php echo esc_html( $card_context['status_tag'] ); ?>
							</div>

							<div class="dp-lms-card-actions">
								<?php if ( $is_enrolled ) : ?>
									<a href="<?php echo esc_url( $card_context['action_url'] ); ?>" class="dp-lms-card-action-btn dp-lms-btn-completed">
										<?php esc_html_e( 'Open course →', 'voltora-academy-for-divi' ); ?>
									</a>
								<?php else : ?>
									<a href="<?php echo esc_url( $card_context['action_url'] ); ?>" class="dp-lms-card-action-btn <?php echo esc_attr( $card_context['btn_class'] ); ?>"><?php echo esc_html( $card_context['action_text'] ); ?></a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			/* Securely capture the grid markup only inside its active buffer lifecycle */
			$marketplace_html = ob_get_clean();
		}

		// Protect the data stream: only apply the fallback if no course hub content was loaded.
		if ( empty( $marketplace_html ) ) {
			$marketplace_html = '<p class="dp-lms-catalog-empty">' . esc_html__( 'No courses available at this time.', 'voltora-academy-for-divi' ) . '</p>';
		}
		$module_inner = HTMLUtility::render(
			array(
				'tag'               => 'div',
				'attributes'        => array(
					'class' => 'dp-lms-marketplace-container et_pb_module_inner',
				),
				'childrenSanitizer' => 'et_core_esc_previously',
				'children'          => $marketplace_html,
			)
		);

		$module_elements           = $elements->style_components( array( 'attrName' => 'module' ) );
		$module_container_children = $module_elements . $module_inner;

		return Module::render(
			array(
				'orderIndex'          => $block->parsed_block['orderIndex'],
				'storeInstance'       => $block->parsed_block['storeInstance'],
				'attrs'               => $attrs,
				'elements'            => $elements,
				'id'                  => $block->parsed_block['id'],

				'moduleClassName'     => 'dp_lms_course_catalog',
				'name'                => 'dp/lms-course-catalog',

				'classnamesFunction'  => array( self::class, 'module_classnames' ),
				'moduleCategory'      => $block->block_type->category ?? 'module',
				'stylesComponent'     => array( self::class, 'module_styles' ),
				'scriptDataComponent' => array( self::class, 'module_script_data' ),
				'children'            => $module_container_children,
			)
		);
	}
}

// Register module with Divi 5's dependency tree.
add_action(
	'divi_module_library_modules_dependency_tree',
	function ( $dependency_tree ) {
		$dependency_tree->add_dependency( new DpLmsCourseCatalog() );
	}
);
