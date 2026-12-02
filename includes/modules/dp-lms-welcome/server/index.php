<?php
/**
 * Divi LMS welcome module server implementation.
 *
 * @package Voltora Academy for Divi
 */

namespace DpLmsWelcome;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

/**
 * Registers and renders the Divi LMS welcome module.
 */
class DpLmsWelcome implements DependencyInterface {


	/**
	 * Loads the module registration hook.
	 */
	public function load() {
		add_action( 'init', array( self::class, 'register_module' ) );
	}

	/**
	 * Registers the module with Divi's module library.
	 */
	public static function register_module() {
		if ( ! class_exists( 'ET\\Builder\\Packages\\ModuleLibrary\\ModuleRegistration' ) ) {
			return;
		}

		$module_json_folder_path = dirname( __DIR__, 1 ) . '/';

		ModuleRegistration::register_module(
			$module_json_folder_path,
			array( 'render_callback' => array( self::class, 'render_callback' ) )
		);
	}

	/**
	 * Renders the welcome module.
	 *
	 * @param array       $attrs    Module attributes.
	 * @param string|null $content  Module content.
	 * @param object|null $block    Parsed block data.
	 * @param object|null $elements Module elements.
	 * @return string Rendered module markup.
	 */
	public static function render_callback( $attrs, $content = null, $block = null, $elements = null ) {
		try {
			$headline   = $attrs['headline'] ?? '';
			$portal_url = site_url( '/my-account/' );

			ob_start();
			?>
			<div class="dp-lms-welcome-container et_pb_module_inner">
				<div class="dp-lms-welcome-card"<?php echo ( ! is_admin() && ( ! function_exists( 'et_core_is_fb_enabled' ) || ! et_core_is_fb_enabled() ) ) ? ' data-dp-welcome-redirect="' . esc_url( $portal_url ) . '"' : ''; ?>>
					<div class="dp-lms-welcome-badge">
						<span class="dp-lms-welcome-icon" aria-hidden="true"></span>
					</div>
					<h1 class="dp-lms-welcome-title"><?php echo esc_html( $headline ? $headline : __( 'Account Created Successfully!', 'voltora-academy-for-divi' ) ); ?></h1>
					<p class="dp-lms-welcome-salutation"><?php esc_html_e( 'Welcome aboard!', 'voltora-academy-for-divi' ); ?></p>
					<div class="dp-lms-welcome-instruction">
						<p>
							<?php
							if ( ! is_user_logged_in() ) {
								esc_html_e( "You'll log in and be directed to your Student Portal.", 'voltora-academy-for-divi' );
							} else {
								esc_html_e( 'Your profile has been created successfully. You will now be transferred to your Student Portal.', 'voltora-academy-for-divi' );
							}
							?>
						</p>
					</div>
					<div class="dp-lms-welcome-footer">
						<a href="<?php echo esc_url( $portal_url ); ?>" class="dp-lms-welcome-cta">
							<?php esc_html_e( 'Go to Student Portal →', 'voltora-academy-for-divi' ); ?>
						</a>
					</div>
				</div>
			</div>
			<?php
			$welcome_html = ob_get_clean();

			// Defensive: ensure $elements is an object.
			$safe_elements = $elements ?? new \ET\Builder\FrontEnd\Block\Elements();
			$block_id      = isset( $block->parsed_block['id'] ) ? $block->parsed_block['id'] : '';

			return Module::render(
				array(
					'attrs'               => $attrs,
					'elements'            => $safe_elements,
					'id'                  => $block_id,
					'moduleClassName'     => 'dp_lms_welcome',
					'name'                => 'dp/lms-welcome',
					'classnamesFunction'  => array( self::class, 'module_classnames' ),
					'stylesComponent'     => array( self::class, 'module_styles' ),
					'scriptDataComponent' => array( self::class, 'module_script_data' ),
					'children'            => $welcome_html,
				)
			);
		} catch ( \Exception $e ) {
			unset( $e );
			return '<div class="dp-lms-welcome-error">' . esc_html__( 'Welcome module temporarily unavailable.', 'voltora-academy-for-divi' ) . '</div>';
		}
	}

	/**
	 * Applies styles configured for the module elements.
	 *
	 * @param array $args Module rendering arguments.
	 */
	public static function module_styles( $args ) {
		if ( ! isset( $args['elements'] ) || ! $args['elements'] ) {
			return;
		}
		$elements = $args['elements'];
		$elements->style( array( 'attrName' => 'module' ) );
		$elements->style( array( 'attrName' => 'title' ) );
		$elements->style( array( 'attrName' => 'content' ) );
	}

	/**
	 * Adds script data configured for the module.
	 *
	 * @param array $args Module rendering arguments.
	 */
	public static function module_script_data( $args ) {
		// Defensive: only proceed if elements exist.
		if ( ! isset( $args['elements'] ) || ! $args['elements'] ) {
			return;
		}
		$args['elements']->script_data( array( 'attrName' => 'module' ) );
	}

	/**
	 * Applies configured module decoration classes.
	 *
	 * @param array $args Module rendering arguments.
	 */
	public static function module_classnames( $args ) {
		$classnames_instance = $args['classnamesInstance'];
		$classnames_instance->add(
			ElementClassnames::classnames(
				array(
					'attrs' => $args['attrs']['module']['decoration'] ?? array(),
				)
			)
		);
	}
}

// Register the module with Divi 5's dependency tree.
add_action(
	'divi_module_library_modules_dependency_tree',
	function ( $dependency_tree ) {
		$dependency_tree->add_dependency( new DpLmsWelcome() );
	}
);
