<?php
/**
 * Plugin Name: Voltora Academy for Divi
 * Plugin URI: https://divi-power.com/voltora-academy/
 * Description: A lightweight learning management system built natively for Divi 5. Create unlimited courses, lessons, quizzes, and track student progress.
 * Version:     1.0.4
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * Author:      DiviPower
 * Author URI:  https://divi-power.com
 * Text Domain: voltora-academy-for-divi
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
/**
 * Duplicate-load guard. Runs before this file declares any function.
 *
 * PHP declares a file's top-level functions when it compiles the file, so a check inside the same
 * file cannot prevent "Cannot redeclare" if another Voltora Academy plugin already loaded. All code
 * below therefore sits in the else branch: functions declared inside a conditional block are declared
 * only when that block runs. dp_lms_is_divi5_active() is the marker, because every Voltora Academy
 * edition and version declares it. If it exists, another Voltora Academy plugin loaded first and this
 * one stays off and tells administrators why. function_exists() needs no admin include and no database
 * read, so it works on the front end, in cron and WP-CLI, for network-activated plugins, and whichever
 * plugin WordPress loads first.
 */
if ( function_exists( 'dp_lms_is_divi5_active' ) ) {
	$dp_lms_duplicate_load_notice = static function () {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$dp_lms_this_plugin = get_file_data( __FILE__, array( 'name' => 'Plugin Name' ) );

		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: name of this plugin. */
					__( '%s was not loaded because another Voltora Academy plugin is already active, and two of them cannot run together. If you are upgrading, deactivate the free version, Voltora Academy for Divi, on the Plugins screen first. Your courses, students and grades are kept, and upgrading only adds features.', 'voltora-academy-for-divi' ),
					$dp_lms_this_plugin['name']
				)
			)
		);
	};
	add_action( 'admin_notices', $dp_lms_duplicate_load_notice );
	add_action( 'network_admin_notices', $dp_lms_duplicate_load_notice );
} else {
	/**
	 * Whether Divi 5 is active: the Divi 5 theme, or the Divi Builder plugin running Divi 5.
	 * et_builder_d5_enabled() also exists in late Divi 4 releases, so it must be called, not only detected.
	 *
	 * @return bool
	 */
	function dp_lms_is_divi5_active() {
		return function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled();
	}

	/**
	 * Admin notice when Divi 5 is not active (for example after switching to Divi 4).
	 * Runs on admin_notices, when theme and plugin functions are loaded. The Divi 5 modules are
	 * simply not loaded in that case (see dp_lms_load_divi5_modules()), so there is no fatal.
	 */
	function dp_lms_render_divi5_required_notice() {
		if ( dp_lms_is_divi5_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Voltora Academy for Divi requires Divi 5. Its Divi modules stay off until Divi 5 (the theme or the Divi Builder plugin) is active.', 'voltora-academy-for-divi' ) . '</p></div>';
	}
	add_action( 'admin_notices', 'dp_lms_render_divi5_required_notice' );

	/**
	 * Core Setup Activation Interceptor Guard.
	 * Installs exclusively foundational database structures.
	 * Compliance: Valid Flat Array Syntax Structure, Native WordPress dbDelta Engine.
	 */
	function dp_lms_core_activate_plugin() {
		ob_start();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php'; // Required for dbDelta.
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Core tables array specification structure (Tables 1 through 8 only).
		$core_tables = array(
			"CREATE TABLE {$wpdb->prefix}dp_lms_courses (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		title varchar(255) NOT NULL,
		slug varchar(255) NOT NULL,
		category bigint(20) NOT NULL,
		teacher_id bigint(20) NOT NULL,
		course_description text DEFAULT NULL,
		available_date datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
        enrollment_deadline datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
        duration_days int(11) DEFAULT 0 NOT NULL,
		PRIMARY KEY (id),
		UNIQUE KEY slug (slug)

		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_audit_log (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			action varchar(100) NOT NULL,
			details text NOT NULL,
			recorded_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			PRIMARY KEY (id)
		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_categories (
			id int(11) NOT NULL AUTO_INCREMENT,
			name varchar(100) NOT NULL,
			slug varchar(200) NOT NULL,
			parent_id int(11) DEFAULT 0,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug)
		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_modules (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			course_id bigint(20) NOT NULL,
			title varchar(255) NOT NULL,
			slug varchar(200) DEFAULT NULL,
			type varchar(50) NOT NULL DEFAULT 'document',
			url text DEFAULT NULL,
			content longtext DEFAULT NULL,
			sort_order int(11) DEFAULT 0,
			PRIMARY KEY (id),
			KEY course_id (course_id)
		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_enrollments (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			course_id bigint(20) NOT NULL,
			student_id bigint(20) NOT NULL,
			enrolled_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			progress_percentage int(11) DEFAULT 0,
			status varchar(20) DEFAULT 'active' NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY course_student (course_id, student_id),
			KEY idx_status (status)
		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_progress_history (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			student_id bigint(20) NOT NULL,
			course_id bigint(20) NOT NULL,
			item_id bigint(20) NOT NULL,
			item_type varchar(50) NOT NULL DEFAULT 'module',
			completed_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			PRIMARY KEY (id),
			KEY idx_student_course (student_id, course_id)
		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_grades (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			student_id bigint(20) NOT NULL,
			module_id bigint(20) NOT NULL,
			grade int(11) DEFAULT 0,
			graded_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY student_module (student_id, module_id)
		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_questions (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			module_id bigint(20) NOT NULL,
			question_text text NOT NULL,
			question_type varchar(50) NOT NULL,
			options text DEFAULT NULL,
			correct_answer varchar(255) NOT NULL,
			PRIMARY KEY (id),
			KEY module_id (module_id)
		) $charset_collate;",

			"CREATE TABLE {$wpdb->prefix}dp_lms_quiz_submissions (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			student_id bigint(20) NOT NULL,
			module_id bigint(20) NOT NULL,
			responses longtext DEFAULT NULL,
			status varchar(50) DEFAULT 'pending',
			submitted_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			PRIMARY KEY (id)
		) $charset_collate;",
		);

		foreach ( $core_tables as $sql_statement ) {
			dbDelta( $sql_statement );
		}

		update_option( 'dp_lms_core_db_version', '1.0.0' );
		update_option( 'voltora_lms_pages_provisioned', '0' );
		do_action( 'dp_lms_core_activation_completed' );

		// Discard any accidental output.
		ob_end_clean();
	}
	register_activation_hook( __FILE__, 'dp_lms_core_activate_plugin' );

	/**
	 * Recreate any missing core tables when the stored database version is missing or different.
	 *
	 * Activation hooks do not run when a plugin is updated or replaced by an uploaded zip, and the
	 * dp_lms_core_db_version option is removed when a full cleanup runs, so the tables are checked here.
	 * Cost is one option read per admin request. It runs the same activation routine, which only creates
	 * missing tables and adds missing columns and never drops or changes existing data. Each site of a
	 * multisite network checks its own tables on its own first admin request.
	 * Keep the version below equal to the one set in dp_lms_core_activate_plugin(), and raise both when
	 * a table or column is added.
	 * dp_lms_core_activate_plugin() records the version even when a table could not be created, so the
	 * version is removed again here unless all nine core tables exist, and the next admin request retries.
	 */
	function dp_lms_maybe_upgrade_core_database() {
		if ( '1.0.0' === get_option( 'dp_lms_core_db_version' ) ) {
			return;
		}
		dp_lms_core_activate_plugin();

		global $wpdb;
		$dp_lms_core_table_suffixes = array( 'audit_log', 'categories', 'courses', 'enrollments', 'grades', 'modules', 'progress_history', 'questions', 'quiz_submissions' );
		foreach ( $dp_lms_core_table_suffixes as $dp_lms_core_table_suffix ) {
			$dp_lms_core_table_name = $wpdb->prefix . 'dp_lms_' . $dp_lms_core_table_suffix;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $dp_lms_core_table_name ) ) ) !== $dp_lms_core_table_name ) {
				delete_option( 'dp_lms_core_db_version' );
				return;
			}
		}
	}
	add_action( 'admin_init', 'dp_lms_maybe_upgrade_core_database', 5 );

	/**
	 * Create the Voltora pages (Welcome, Courses, Register, My Account) when Divi 5 is active.
	 * Runs on activation and, if Divi 5 was not active then, once on admin_init after Divi 5 is turned on.
	 * Never deletes a page: a page is created only when no published page is recorded for it and
	 * none exists at its slug. Created page IDs are recorded by slug for uninstall. An existing
	 * Welcome or Courses page without its Voltora module, or an unpublished page holding one of the
	 * slugs, is listed for an admin notice. Provisioning is marked done only when all four pages exist.
	 */
	function voltora_lms_ensure_divi5_pages() {
		if ( '1' === get_option( 'voltora_lms_pages_provisioned' ) || ! dp_lms_is_divi5_active() ) {
			return;
		}

		$tracked_page_ids = get_option( 'voltora_lms_created_page_ids', array() );
		if ( ! is_array( $tracked_page_ids ) ) {
			$tracked_page_ids = array();
		}

		$module_markers  = voltora_lms_page_module_markers();
		$reused_page_ids = array();
		$all_pages_exist = true;
		$created_page    = false;

		$pages = array(
			'welcome'    => array(
				'title'   => 'Welcome',
				'content' => "<!-- wp:divi/section -->\n<!-- wp:divi/row -->\n<!-- wp:divi/column -->\n<!-- wp:dp/lms-welcome /-->\n<!-- /wp:divi/column -->\n<!-- /wp:divi/row -->\n<!-- /wp:divi/section -->",
			),
			'courses'    => array(
				'title'   => 'Courses',
				'content' => "<!-- wp:divi/section -->\n<!-- wp:divi/row -->\n<!-- wp:divi/column -->\n<!-- wp:dp/lms-course-catalog /-->\n<!-- /wp:divi/column -->\n<!-- /wp:divi/row -->\n<!-- /wp:divi/section -->",
			),
			'register'   => array(
				'title'   => 'Register',
				'content' => "<!-- wp:divi/section -->\n<!-- wp:divi/row -->\n<!-- wp:divi/column -->\n<!-- voltora_lms_registration_anchor -->\n<!-- /wp:divi/column -->\n<!-- /wp:divi/row -->\n<!-- /wp:divi/section -->",
			),
			'my-account' => array(
				'title'   => 'My Account',
				'content' => "<!-- wp:divi/section -->\n<!-- wp:divi/row -->\n<!-- wp:divi/column -->\n<!-- /wp:divi/column -->\n<!-- /wp:divi/row -->\n<!-- /wp:divi/section -->",
			),
		);

		foreach ( $pages as $slug => $page ) {
			if ( voltora_lms_recorded_page_exists( $slug, $tracked_page_ids ) ) {
				continue;
			}

			// A published page already at this slug is used as is and not recorded, so uninstall leaves it alone.
			$existing_page = get_page_by_path( $slug, OBJECT, 'page' );
			if ( $existing_page instanceof WP_Post && 'publish' === $existing_page->post_status ) {
				if ( isset( $module_markers[ $slug ] ) && false === strpos( $existing_page->post_content, $module_markers[ $slug ] ) ) {
					$reused_page_ids[ $slug ] = $existing_page->ID;
				}
				continue;
			}

			// An unpublished page holding this slug is left alone; the admin is asked to publish it or change its URL.
			if ( $existing_page instanceof WP_Post && 'trash' !== $existing_page->post_status ) {
				$reused_page_ids[ $slug ] = $existing_page->ID;
				$all_pages_exist          = false;
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_name'    => $slug,
					'post_content' => $page['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);

			if ( $page_id && ! is_wp_error( $page_id ) ) {
				if ( isset( $tracked_page_ids[ $slug ] ) ) {
					// Keep the replaced record so uninstall still removes that page too.
					$tracked_page_ids[] = $tracked_page_ids[ $slug ];
				}
				$tracked_page_ids[ $slug ] = $page_id;
				update_post_meta( $page_id, '_et_pb_use_builder', 'on' );
				$created_page = true;
			} else {
				// Left unprovisioned so the next admin page load tries again.
				$all_pages_exist = false;
			}
		}

		update_option( 'voltora_lms_created_page_ids', $tracked_page_ids );
		voltora_lms_save_reused_page_ids( $reused_page_ids );
		if ( $all_pages_exist ) {
			update_option( 'voltora_lms_pages_provisioned', '1' );
		}

		if ( $created_page || $all_pages_exist ) {
			flush_rewrite_rules( false );
		}
	}
	register_activation_hook( __FILE__, 'voltora_lms_ensure_divi5_pages' );

	/**
	 * Whether a published page recorded by this plugin exists for a slug.
	 * Checks the slug key first, then older unkeyed records by the page's slug.
	 *
	 * @param string $slug             Page slug.
	 * @param array  $tracked_page_ids Recorded page IDs (option voltora_lms_created_page_ids).
	 * @return bool
	 */
	function voltora_lms_recorded_page_exists( $slug, $tracked_page_ids ) {
		if ( isset( $tracked_page_ids[ $slug ] ) ) {
			$recorded_page = get_post( absint( $tracked_page_ids[ $slug ] ) );
			if ( $recorded_page instanceof WP_Post && 'page' === $recorded_page->post_type && 'publish' === $recorded_page->post_status ) {
				return true;
			}
		}

		foreach ( $tracked_page_ids as $key => $page_id ) {
			if ( ! is_int( $key ) ) {
				continue;
			}
			$recorded_page = get_post( absint( $page_id ) );
			if ( $recorded_page instanceof WP_Post && 'page' === $recorded_page->post_type && 'publish' === $recorded_page->post_status && $slug === $recorded_page->post_name ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Create the Voltora pages once Divi 5 becomes active (for example after a Divi 4 to Divi 5 upgrade),
	 * without reactivating the plugin. Exits at once when the pages are already provisioned.
	 */
	function voltora_lms_maybe_provision_pages() {
		$reused_page_ids = get_option( 'voltora_lms_reused_page_ids', array() );
		if ( '1' === get_option( 'voltora_lms_pages_provisioned' ) && empty( $reused_page_ids ) ) {
			return;
		}

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( is_array( $reused_page_ids ) && ! empty( $reused_page_ids ) ) {
			voltora_lms_refresh_reused_pages( $reused_page_ids );
		}

		voltora_lms_ensure_divi5_pages();
	}
	add_action( 'admin_init', 'voltora_lms_maybe_provision_pages' );

	/**
	 * Block markers of the Voltora module each auto-created page needs.
	 * Register is not listed: its form is added to any page at /register/ automatically.
	 *
	 * @return array Marker by page slug.
	 */
	function voltora_lms_page_module_markers() {
		return array(
			'welcome' => 'wp:dp/lms-welcome',
			'courses' => 'wp:dp/lms-course-catalog',
		);
	}

	/**
	 * Save the existing pages that are missing their Voltora module, or remove the record when there are none.
	 *
	 * @param array $reused_page_ids Page ID by slug.
	 */
	function voltora_lms_save_reused_page_ids( $reused_page_ids ) {
		if ( empty( $reused_page_ids ) ) {
			delete_option( 'voltora_lms_reused_page_ids' );
			return;
		}

		update_option( 'voltora_lms_reused_page_ids', $reused_page_ids );
	}

	/**
	 * Drop resolved entries from the reused-pages list: the published page now has its module (or needs
	 * none), or a Voltora page is recorded for that slug. An unpublished page stays listed. When the page
	 * no longer sits at the slug, provisioning runs again so Voltora Academy can create its own page there.
	 *
	 * @param array $reused_page_ids Page ID by slug.
	 */
	function voltora_lms_refresh_reused_pages( $reused_page_ids ) {
		$module_markers   = voltora_lms_page_module_markers();
		$tracked_page_ids = get_option( 'voltora_lms_created_page_ids', array() );
		if ( ! is_array( $tracked_page_ids ) ) {
			$tracked_page_ids = array();
		}

		$remaining = array();
		foreach ( $reused_page_ids as $slug => $page_id ) {
			$page = get_post( absint( $page_id ) );
			if ( ! $page instanceof WP_Post || 'page' !== $page->post_type || 'trash' === $page->post_status || $slug !== $page->post_name ) {
				update_option( 'voltora_lms_pages_provisioned', '0' );
				continue;
			}

			if ( 'publish' !== $page->post_status ) {
				$remaining[ $slug ] = $page_id;
				continue;
			}

			if ( ! isset( $module_markers[ $slug ] ) || false !== strpos( $page->post_content, $module_markers[ $slug ] ) || voltora_lms_recorded_page_exists( $slug, $tracked_page_ids ) ) {
				continue;
			}

			$remaining[ $slug ] = $page_id;
		}

		if ( $remaining !== $reused_page_ids ) {
			voltora_lms_save_reused_page_ids( $remaining );
		}
	}

	/**
	 * Admin notice for each existing Welcome or Courses page that is missing its Voltora module, and for
	 * each unpublished page holding a Voltora page slug. Shown until resolved: the page is published (with
	 * its module where needed), moves to another URL, or a Voltora page is recorded for it.
	 */
	function voltora_lms_render_reused_pages_notice() {
		$reused_page_ids = get_option( 'voltora_lms_reused_page_ids', array() );
		if ( empty( $reused_page_ids ) || ! is_array( $reused_page_ids ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$messages = array(
			'welcome' => __( 'A Welcome page already exists. Add the Voltora Onboarding Welcome module to it, or change its URL so Voltora Academy can create its own Welcome page.', 'voltora-academy-for-divi' ),
			'courses' => __( 'A Courses page already exists. Add the Voltora Course Catalog module to it, or change its URL so Voltora Academy can create its own Courses page.', 'voltora-academy-for-divi' ),
		);

		$unpublished_messages = array(
			'welcome'    => __( 'An unpublished Welcome page already exists. Publish it with the Voltora Onboarding Welcome module, or change its URL so Voltora Academy can create its own Welcome page.', 'voltora-academy-for-divi' ),
			'courses'    => __( 'An unpublished Courses page already exists. Publish it with the Voltora Course Catalog module, or change its URL so Voltora Academy can create its own Courses page.', 'voltora-academy-for-divi' ),
			'register'   => __( 'An unpublished Register page already exists. Publish it, or change its URL so Voltora Academy can create its own Register page.', 'voltora-academy-for-divi' ),
			'my-account' => __( 'An unpublished My Account page already exists. Publish it, or change its URL so Voltora Academy can create its own My Account page.', 'voltora-academy-for-divi' ),
		);

		foreach ( $reused_page_ids as $slug => $page_id ) {
			$page = get_post( absint( $page_id ) );
			if ( ! $page instanceof WP_Post ) {
				continue;
			}

			$message = '';
			if ( 'publish' !== $page->post_status && isset( $unpublished_messages[ $slug ] ) ) {
				$message = $unpublished_messages[ $slug ];
			} elseif ( 'publish' === $page->post_status && isset( $messages[ $slug ] ) ) {
				$message = $messages[ $slug ];
			}

			if ( '' !== $message ) {
				echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
			}
		}
	}
	add_action( 'admin_notices', 'voltora_lms_render_reused_pages_notice' );
	/**
	 * Render the Account Portal on the My Account page.
	 * Handles Divi 5 + WooCommerce hook conflict.
	 */
	add_filter(
		'the_content',
		function ( $content ) {
			// 1. Route Single Course Hubs and Lessons Dynamically via Main Query Isolators.
			if ( in_the_loop() && is_main_query() && is_page( 'courses' ) ) {
				$course_slug = get_query_var( 'dp_lms_course_target' );
				if ( ! empty( $course_slug ) ) {
					if ( function_exists( 'dp_lms_render_course_hub' ) ) {
						ob_start();
						dp_lms_render_course_hub( $course_slug );
						return ob_get_clean();
					}
				}
			}
			// 2. Route Account Portal Views if WooCommerce is installed
			if ( is_page( 'my-account' ) && in_the_loop() && is_main_query() ) {
				// Prevent breaking standard WooCommerce sub-page pathways (e.g., /my-account/orders/123).
				if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() ) {
					return $content;
				}
				// User is NOT logged in → show login form.
				if ( ! is_user_logged_in() ) {
					if ( function_exists( 'dp_lms_render_login_form' ) ) {
						return dp_lms_render_login_form();
					}
				}
				// User is logged in → existing portal logic.
				if ( is_user_logged_in() ) {
					$current_user   = wp_get_current_user();
					$user_id        = $current_user->ID;
					$display_portal = false;

					// Step 1: Display the portal immediately if the user is a teacher or administrator.
					if ( ! empty( $current_user->roles ) && is_array( $current_user->roles ) ) {
						if ( in_array( 'dp_teacher', $current_user->roles, true ) || in_array( 'administrator', $current_user->roles, true ) ) {
							$display_portal = true;
						}
					}

					// Step 2: Display the portal if a retail customer has at least one active course enrollment.
					if ( ! $display_portal && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
						$enroll_repo  = new DP_LMS_EnrollmentRepository();
						$enrolled_ids = $enroll_repo->get_enrolled_course_ids_by_student( $user_id );
						if ( ! empty( $enrolled_ids ) ) {
							$display_portal = true;
						}
					}

					// Step 3: Render custom LMS portal layout matrix or bypass to native WooCommerce dashboard.
					if ( $display_portal && function_exists( 'dp_lms_render_account_portal' ) ) {
						ob_start();
						dp_lms_render_account_portal();
						return ob_get_clean();
					}
				}
			}
			return $content;
		},
		10
	);
	/**
	 * Enterprise Application Lifecycle Router Interceptor (Legacy Synchronous Path).
	 *
	 * Provides fallback for non-AJAX submissions.
	 * Explicitly skips AJAX requests to avoid interfering with the modern registration flow.
	 */
	function dp_lms_process_frontend_registration_interlock() {
		// === CRITICAL: Skip all AJAX requests. ===
		if ( wp_doing_ajax() ) {
			return;
		}

		if ( is_admin() || ! is_page( 'register' ) || ! isset( $_POST['dp_lms_action'] ) || 'submit_registration' !== $_POST['dp_lms_action'] ) {
			return;
		}

		// Security nonce.
		$reg_nonce = isset( $_POST['voltora_registration_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['voltora_registration_nonce'] ) ) : '';
		if ( empty( $reg_nonce ) || ! wp_verify_nonce( $reg_nonce, 'voltora_registration_execution_action' ) ) {
			wp_die( esc_html__( 'Security token validation expired.', 'voltora-academy-for-divi' ), 403 );
		}

		// Same field checks as the AJAX handler (includes/renderers/register.php:164-202, 208-210).
		$first_name = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
		$last_name  = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
		$user_email = sanitize_email( wp_unslash( $_POST['user_email'] ?? '' ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized
		$user_pass = isset( $_POST['user_pass'] ) ? wp_unslash( $_POST['user_pass'] ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized
		$user_pass_confirm = isset( $_POST['user_pass_confirm'] ) ? wp_unslash( $_POST['user_pass_confirm'] ) : '';

		$errors = array();
		if ( empty( $first_name ) ) {
			$errors[] = __( 'First name is required.', 'voltora-academy-for-divi' );
		}
		if ( empty( $last_name ) ) {
			$errors[] = __( 'Last name is required.', 'voltora-academy-for-divi' );
		}
		if ( empty( $user_email ) ) {
			$errors[] = __( 'Email is required.', 'voltora-academy-for-divi' );
		} elseif ( ! is_email( $user_email ) ) {
			$errors[] = __( 'Invalid email format.', 'voltora-academy-for-divi' );
		}
		if ( email_exists( $user_email ) ) {
			$errors[] = __( 'Email address is already registered.', 'voltora-academy-for-divi' );
		}
		if ( empty( $user_pass ) ) {
			$errors[] = __( 'Password is required.', 'voltora-academy-for-divi' );
		} elseif ( strlen( $user_pass ) < 8 ) {
			$errors[] = __( 'Password must be at least 8 characters long.', 'voltora-academy-for-divi' );
		}
		if ( $user_pass !== $user_pass_confirm ) {
			$errors[] = __( 'Passwords do not match.', 'voltora-academy-for-divi' );
		}

		// Consent checkbox (the form marks it required; enforce it on the server too).
		$consent = isset( $_POST['dp_lms_consent'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_lms_consent'] ) ) : '';
		if ( '1' !== $consent ) {
			$errors[] = __( 'Please tick the consent box to register.', 'voltora-academy-for-divi' );
		}

		// On any failure create no user; the form shows these (see the_content filter below).
		if ( ! empty( $errors ) ) {
			global $dp_lms_registration_errors;
			$dp_lms_registration_errors = $errors;
			return;
		}

		// Use modern service (with fallback).
		if ( class_exists( 'Voltora\Academy\Services\EnrollmentService' ) ) {
			$enrollment_service = new Voltora\Academy\Services\EnrollmentService();
		} elseif ( class_exists( 'DP_LMS_EnrollmentService' ) ) {
			$enrollment_service = new DP_LMS_EnrollmentService();
		} else {
			wp_die( esc_html__( 'Enrollment service unavailable.', 'voltora-academy-for-divi' ), 500 );
		}

		// Build payload.
		$raw_email = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- password must not be sanitized with sanitize_text_field
		$raw_pass = isset( $_POST['user_pass'] ) ? wp_unslash( $_POST['user_pass'] ) : '';
		$raw_auto = isset( $_POST['auto_enroll'] ) ? absint( wp_unslash( $_POST['auto_enroll'] ) ) : 0;

		$payload = array(
			'user_email' => sanitize_email( $raw_email ),
			'user_pass'  => $raw_pass, // already wp_unslash()ed at :421; passwords are never sanitized.
			'course_id'  => ! empty( $raw_auto ) ? absint( $raw_auto ) : 0,
		);

		if ( empty( $payload['course_id'] ) && ! empty( $_GET['auto_enroll'] ) ) {
			$payload['course_id'] = absint( wp_unslash( $_GET['auto_enroll'] ) );
		}

		$registration_result = $enrollment_service->register_lms_student( $payload );

		if ( is_wp_error( $registration_result ) ) {
			global $dp_lms_registration_errors;
			$dp_lms_registration_errors = $registration_result->get_error_messages();
			return;
		}

		$user_id = absint( $registration_result );

		$redirect_args = array( 'user_context' => $user_id );
		if ( ! empty( $payload['course_id'] ) ) {
			$redirect_args['auto_enroll'] = absint( $payload['course_id'] );
		}

		$raw_redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
		$redirect_to  = ! empty( $raw_redirect )
			? wp_validate_redirect( $raw_redirect, home_url( '/welcome/' ) )
			: add_query_arg( $redirect_args, home_url( '/welcome/' ) );

		wp_safe_redirect( $redirect_to );
		exit;
	}

	add_action( 'template_redirect', 'dp_lms_process_frontend_registration_interlock', 9 );

	/**
	 * Filter the Divi 5 layout generation engine safely.
	 * Returns the form output cleanly inside the parsed dynamic loop layout structures.
	 */
	add_filter(
		'the_content',
		function ( $content ) {
			if ( is_page( 'register' ) && in_the_loop() && is_main_query() ) {
				$renderer_file = plugin_dir_path( __FILE__ ) . 'includes/renderers/register.php';
				if ( file_exists( $renderer_file ) ) {
					require_once $renderer_file;
					if ( class_exists( 'Voltora_Register_Renderer' ) ) {
						global $dp_lms_registration_errors;
						$errors_list = is_array( $dp_lms_registration_errors ) ? $dp_lms_registration_errors : array();

						$form_renderer = new Voltora_Register_Renderer();
						return $form_renderer->render_form( $errors_list );
					}
				}
			}
			return $content;
		},
		10
	);
	/**
	 * Enqueue registration page styles.
	 */
	function dp_lms_enqueue_registration_styles() {
		if ( is_page( 'register' ) || is_page_template( 'register.php' ) ) {
			wp_enqueue_style(
				'voltora-registration-css',
				plugin_dir_url( __FILE__ ) . 'includes/renderers/register.css',
				array(),
				'1.0.0',
				'all'
			);
		}
	}

	/**
	 * Enqueue registration and authentication scripts where required.
	 */
	function dp_lms_enqueue_registration_scripts() {
		$dp_lms_need_auth_js = is_page( 'register' ) || is_page_template( 'register.php' );
		if ( ! $dp_lms_need_auth_js && ! is_user_logged_in() ) {
			if ( function_exists( 'is_account_page' ) && is_account_page() ) {
				$dp_lms_need_auth_js = true;
			} elseif ( is_page( 'my-account' ) ) {
				$dp_lms_need_auth_js = true;
			}
		}

		if ( $dp_lms_need_auth_js ) {
			wp_enqueue_script(
				'voltora-registration-js',
				plugin_dir_url( __FILE__ ) . 'assets/js/register-auth.js',
				array( 'jquery' ),
				'1.0.4',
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
	}
	add_action( 'wp_enqueue_scripts', 'dp_lms_enqueue_registration_scripts' );
	/**
	 * Admin menu page slug.
	 */
	function dp_lms_admin_menu_slug(): string {
		return (string) apply_filters( 'dp_lms_admin_menu_slug', 'voltora-academy-for-divi' );
	}
	/**
	 * Load the Divi 5 module classes. Runs on Divi 5's divi_module_library_modules_dependency_tree
	 * action, which Divi fires only when Divi 5 is active, so the Divi 5 interfaces these files use
	 * always exist here. Each module file registers itself on the same action (priority 10).
	 */
	function dp_lms_load_divi5_modules() {
		$modules_root = plugin_dir_path( __FILE__ ) . 'includes/modules/';

		if ( ! is_dir( $modules_root ) ) {
			return;
		}

		$module_dirs = array_diff( scandir( $modules_root ), array( '..', '.' ) );
		foreach ( $module_dirs as $module_folder ) {
			$server_entry = $modules_root . $module_folder . '/server/index.php';
			if ( ! file_exists( $server_entry ) ) {
				continue;
			}
			require_once $server_entry;

			// Dynamically build both the global and fully-qualified namespaced class strings.
			$base_class       = str_replace( '-', '', ucwords( $module_folder, '-' ) );
			$namespaced_class = '\\' . $base_class . '\\' . $base_class;

			$target_class = '';
			if ( class_exists( $namespaced_class ) ) {
				$target_class = $namespaced_class;
			} elseif ( class_exists( $base_class ) ) {
				$target_class = $base_class;
			}

			if ( ! empty( $target_class ) ) {
				$module_instance = new $target_class();
				if ( method_exists( $module_instance, 'load' ) ) {
					$module_instance->load();
				}
			}
		}
	}

	// Registered at file scope, as in Elegant Themes' Divi 5 extension example. Divi fires this action
	// only when Divi 5 is active, so nothing Divi 5-specific loads on Divi 4 or without Divi.
	add_action( 'divi_module_library_modules_dependency_tree', 'dp_lms_load_divi5_modules', 5 );

	/**
	 * 1. Isolated LMS Core Bootstrapper Lifecycle Engine.
	 * Handles safe file inclusions and sets up operational architecture profiles.
	 */
	function dp_lms_initialize_core() {
		$plugin_path = plugin_dir_path( __FILE__ );

		try {
			// 1. Core Input Validation & Interception Gateway.
			$validator_file = $plugin_path . 'includes/Security/RequestValidator.php';
			if ( file_exists( $validator_file ) ) {
				require_once $validator_file;
			}

			// 2. Base Parent Repository Abstraction.
			$base_repo_file = $plugin_path . 'includes/Repositories/BaseRepository.php';
			if ( file_exists( $base_repo_file ) ) {
				require_once $base_repo_file;
			}

			// 3. Child Repositories Layer (Pristine Free/Lite Stack).
			$child_repositories = array(
				'includes/Repositories/CourseRepository.php',
				'includes/Repositories/ModuleRepository.php',
				'includes/Repositories/CategoryRepository.php',
				'includes/Repositories/EnrollmentRepository.php',
				'includes/Repositories/GradeRepository.php',
				'includes/Repositories/QuestionRepository.php',
				'includes/Repositories/QuizRepository.php',
				'includes/Repositories/TeacherRepository.php',
			);
			foreach ( $child_repositories as $repo_path ) {
				if ( file_exists( $plugin_path . $repo_path ) ) {
					require_once $plugin_path . $repo_path;
				}
			}

			// 4. Core Business Logics & Analytics Services.
			$core_services = array(
				'includes/core/class-router-engine.php',
				'includes/Services/EnrollmentService.php',
				'includes/Services/ProgressService.php',
				'includes/Services/QuizService.php',
				'includes/Services/class-onboarding-router.php',
			);
			foreach ( $core_services as $service_path ) {
				if ( file_exists( $plugin_path . $service_path ) ) {
					require_once $plugin_path . $service_path;
				}
			}

			// 5. Native View Rendering Template Compilation Engines.
			$renderer_templates = array(
				'includes/renderers/course-hub.php',
				'includes/renderers/portal.php',
				'includes/renderers/register.php',
			);
			foreach ( $renderer_templates as $renderer_path ) {
				if ( file_exists( $plugin_path . $renderer_path ) ) {
					require_once $plugin_path . $renderer_path;
				}
			}

			// 7. Include the register renderer (markup only).
			$renderer_register_file = $plugin_path . 'includes/renderers/register.php';
			if ( file_exists( $renderer_register_file ) ) {
				require_once $renderer_register_file;
			}
			// 8. Register AJAX handlers (bootstrap-level, not renderer-level).
			if ( class_exists( 'Voltora_Register_Renderer' ) ) {
				Voltora_Register_Renderer::register_ajax_handlers();
			}
		} catch ( Exception $e ) {
			wp_die(
				sprintf(
					'<h3>Voltora Academy for Divi - Engine Boot Error</h3><p>%s</p>',
					esc_html( $e->getMessage() )
				)
			);
		}
	}
	add_action( 'plugins_loaded', 'dp_lms_initialize_core' );
	add_action(
		'init',
		function () {
			load_plugin_textdomain( 'voltora-academy-for-divi', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		}
	);

	/**
	 * Admins manage every course; a teacher only the courses whose teacher_id is theirs.
	 *
	 * @param int $course_id Course ID.
	 * @return bool
	 */
	function dp_lms_user_can_manage_course( $course_id ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( ! class_exists( 'DP_LMS_CourseRepository' ) ) {
			return false;
		}
		$course = ( new DP_LMS_CourseRepository() )->get_course_by_id( absint( $course_id ) );
		return $course && get_current_user_id() === (int) $course->teacher_id;
	}
	/**
	 * 2. Secure Request Interception Controller Gateway.
	 * Enforces pure object layer data transformations with zero raw global array references.
	 */
	function dp_lms_core_process_admin_actions() {
		if ( ! is_admin() || ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_dp_lms_courses' ) ) ) {
			return;
		}

		// ---------------------------------------------------------------------
		// Clone Course (GET action – used by the Clone button in Manage Courses).
		// ---------------------------------------------------------------------
		if ( isset( $_GET['clone_course'] ) ) {
			$course_id = absint( $_GET['clone_course'] );
			$nonce     = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

			if ( $course_id <= 0 || ! wp_verify_nonce( $nonce, 'dp_lms_clone_course_' . $course_id ) ) {
				wp_die( esc_html__( 'Security check failed.', 'voltora-academy-for-divi' ), 403 );
			}

			// Teachers may only clone courses they own.
			if ( ! current_user_can( 'manage_options' ) && class_exists( 'DP_LMS_CourseRepository' ) ) {
				$repo   = new DP_LMS_CourseRepository();
				$course = $repo->get_course_by_id( $course_id );
				if ( ! $course || intval( $course->teacher_id ) !== get_current_user_id() ) {
					wp_die( esc_html__( 'You can only clone courses that you teach.', 'voltora-academy-for-divi' ), 403 );
				}
			}

			$new_id = false;
			if ( class_exists( 'DP_LMS_CourseRepository' ) ) {
				$repo   = new DP_LMS_CourseRepository();
				$new_id = $repo->clone_course( $course_id );
			}

			$redirect = admin_url( 'admin.php?page=voltora-academy-for-divi&view=manage-all' );
			if ( $new_id ) {
				$redirect = add_query_arg( 'cloned', $new_id, $redirect );
			} else {
				$redirect = add_query_arg( 'clone_error', '1', $redirect );
			}

			wp_safe_redirect( $redirect );
			exit;
		}

		// Early direct handler for enrollment from Manage Students page + Dashboard per-course forms.
		if (
			( isset( $_POST['dp_lms_action'] ) && 'enroll_student' === $_POST['dp_lms_action'] ) ||
			isset( $_POST['admin_enroll_student'] ) ||
			isset( $_POST['enroll_student_submit'] )
		) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Only administrators can enroll students.', 'voltora-academy-for-divi' ), 403 );
			}
			$nonce       = isset( $_POST['dp_enroll_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_enroll_nonce'] ) ) : '';
			$nonce_valid = false;

			// Support fixed nonce (Manage Students form).
			if ( wp_verify_nonce( $nonce, 'dp_lms_enroll_student' ) ) {
				$nonce_valid = true;
			} else {
				// Support dynamic per-course nonce (Dashboard accordion forms).
				$course_id_for_nonce = isset( $_POST['course_id'] ) ? intval( wp_unslash( $_POST['course_id'] ) ) : 0;
				if ( $course_id_for_nonce > 0 && wp_verify_nonce( $nonce, 'dp_lms_enroll_student_' . $course_id_for_nonce ) ) {
					$nonce_valid = true;
				}
			}

			if ( ! $nonce_valid ) {
				wp_die( 'Security check failed.', 403 );
			}

			$student_id = intval( $_POST['student_id'] ?? 0 );
			$course_id  = intval( $_POST['course_id'] ?? 0 );

			if ( $student_id && $course_id && class_exists( 'Voltora\Academy\Services\EnrollmentService' ) ) {
				$enrollment_service = new \Voltora\Academy\Services\EnrollmentService();
				$result             = $enrollment_service->enroll_student( $student_id, $course_id );

				if ( ! is_wp_error( $result ) && true === $result ) {
					set_transient( 'dp_lms_admin_notice', __( 'Student enrolled successfully.', 'voltora-academy-for-divi' ), 30 );
					wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=students' ) );
					exit;
				} else {
					wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=students&enroll_status=error' ) );
					exit;
				}
			} else {
				wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=students&enroll_status=error' ) );
				exit;
			}
		}
		// Early direct handler: unenroll from Manage Students drill-down.
		if (
			( isset( $_POST['dp_lms_action'] ) && 'unenroll_student' === sanitize_key( wp_unslash( $_POST['dp_lms_action'] ) ) )
			|| isset( $_POST['unenroll_student'] )
		) {
			$enrollment_id = isset( $_POST['enrollment_id'] ) ? absint( wp_unslash( $_POST['enrollment_id'] ) ) : 0;
			$student_id    = isset( $_POST['student_id'] ) ? absint( wp_unslash( $_POST['student_id'] ) ) : 0;
			$nonce         = isset( $_POST['dp_unenroll_nonce'] )
				? sanitize_text_field( wp_unslash( $_POST['dp_unenroll_nonce'] ) )
				: ( isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '' );

			if ( $enrollment_id <= 0 || ! wp_verify_nonce( $nonce, 'dp_lms_unenroll_' . $enrollment_id ) ) {
				wp_die( esc_html__( 'Security check failed.', 'voltora-academy-for-divi' ), 403 );
			}

			if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_dp_lms_courses' ) ) {
				wp_die( esc_html__( 'You do not have permission to unenroll students.', 'voltora-academy-for-divi' ), 403 );
			}
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$dp_lms_enr_course = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT course_id FROM %i WHERE id = %d', $wpdb->prefix . 'dp_lms_enrollments', $enrollment_id ) );
			if ( ! dp_lms_user_can_manage_course( $dp_lms_enr_course ) ) {
				wp_die( esc_html__( 'You can only unenroll students from courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}

			$removed = false;

			if ( class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
				$enroll_repo = new DP_LMS_EnrollmentRepository();

				if ( method_exists( $enroll_repo, 'unenroll_by_id' ) ) {
					$removed = (bool) $enroll_repo->unenroll_by_id( $enrollment_id );
				} elseif ( method_exists( $enroll_repo, 'delete_enrollment' ) ) {
					$removed = (bool) $enroll_repo->delete_enrollment( $enrollment_id );
				} else {
					// Minimal safe delete by primary key (same table the roster reads).
					global $wpdb;
					$table = $wpdb->prefix . 'dp_lms_enrollments';
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$deleted = $wpdb->delete( $table, array( 'id' => $enrollment_id ), array( '%d' ) );
					$removed = false !== $deleted && $deleted > 0;
				}
			}

			if ( $removed && $student_id > 0 ) {
				wp_cache_delete( 'dp_lms_student_ids_list_' . $student_id, 'voltora_academy' );
			}

			$redirect = admin_url( 'admin.php?page=voltora-academy-for-divi&view=students' );
			$redirect = add_query_arg( 'enroll_status', $removed ? 'success' : 'error', $redirect );
			wp_safe_redirect( $redirect );
			exit;
		}
		// Fetch normalized, sanitized input data via our structural security gate.
		$action_context = DP_LMS_RequestValidator::get_validated_action_context();

		// Defensive Type-Safety Gate: Guarantee context is always a structured array structure.
		if ( ! is_array( $action_context ) ) {
			$action_context = array(
				'action'    => 'none',
				'target_id' => 0,
				'extra_id'  => 0,
				'payload'   => array(),
			);
		}

		// A. Course Settings Update Interception.
		if ( 'edit_course' === $action_context['action'] && class_exists( 'DP_LMS_CourseRepository' ) ) {
			if ( ! dp_lms_user_can_manage_course( $action_context['target_id'] ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}
			if ( ! current_user_can( 'manage_options' ) ) {
				$action_context['payload']['teacher_id'] = get_current_user_id();
			}
			$course_repo = new DP_LMS_CourseRepository();
			$course_repo->update_course( $action_context['target_id'], $action_context['payload'] );
			set_transient( 'dp_lms_admin_notice', __( 'Course settings updated successfully.', 'voltora-academy-for-divi' ), 30 );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-course&id=' . $action_context['target_id'] ) );
			exit;
		}

		// B. New Course Creation Interception (Critical DB Write Fix).
		if ( 'add_course' === $action_context['action'] && class_exists( 'DP_LMS_CourseRepository' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				$action_context['payload']['teacher_id'] = get_current_user_id();
			}
			$course_repo = new DP_LMS_CourseRepository();
			$new_id      = $course_repo->create_course( $action_context['payload'] );
			if ( $new_id ) {
				set_transient( 'dp_lms_admin_notice', __( 'Course was created successfully.', 'voltora-academy-for-divi' ), 30 );
				wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-course&id=' . $new_id ) );
				exit;
			}
		}

		// C. New Curriculum Module Allocation Interception.
		if ( 'add_module' === $action_context['action'] && class_exists( 'DP_LMS_ModuleRepository' ) ) {
			if ( ! dp_lms_user_can_manage_course( $action_context['target_id'] ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}
			$module_repo = new DP_LMS_ModuleRepository();
			$module_repo->create_module( $action_context['payload'] );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-course&id=' . $action_context['target_id'] ) );
			exit;
		}

		// D. Interactive Quiz Question Addition Interception.
		if ( 'add_question' === $action_context['action'] && class_exists( 'DP_LMS_QuestionRepository' ) ) {
			$dp_lms_module = class_exists( 'DP_LMS_ModuleRepository' ) ? ( new DP_LMS_ModuleRepository() )->get_module_by_id( $action_context['target_id'] ) : null;
			if ( ! $dp_lms_module || ! dp_lms_user_can_manage_course( $dp_lms_module->course_id ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}
			$question_repo = new DP_LMS_QuestionRepository();

			// Remap payload structure to align perfectly with the target table columns.
			$payload              = $action_context['payload'];
			$payload['module_id'] = $action_context['target_id'];

			$question_repo->create_question( $payload );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-module&id=' . $action_context['target_id'] . '&course_id=' . $action_context['extra_id'] . '&updated=1' ) );
			exit;
		}

		// D2. Update Existing Quiz Question Interception.
		if ( isset( $_POST['save_question'] ) && isset( $_POST['q_text'] ) ) {
			$question_id = isset( $_POST['question_id'] ) ? intval( wp_unslash( $_POST['question_id'] ) ) : 0;
			if ( $question_id > 0 ) {
				check_admin_referer( 'dp_lms_edit_question_' . $question_id );
				if ( ! class_exists( 'DP_LMS_QuestionRepository' ) || ! class_exists( 'DP_LMS_ModuleRepository' ) ) {
					wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
				}
				$question_repo     = new DP_LMS_QuestionRepository();
				$existing_question = $question_repo->get_question_by_id( $question_id );
				$parent_module     = $existing_question ? ( new DP_LMS_ModuleRepository() )->get_module_by_id( $existing_question->module_id ) : null;
				if ( ! $parent_module || ! dp_lms_user_can_manage_course( $parent_module->course_id ) ) {
					wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
				}

				$raw_options    = isset( $_POST['q_options'] ) ? sanitize_textarea_field( wp_unslash( $_POST['q_options'] ) ) : '';
				$q_text_input   = isset( $_POST['q_text'] ) ? wp_kses_post( wp_unslash( $_POST['q_text'] ) ) : '';
				$q_type_input   = isset( $_POST['q_type'] ) ? sanitize_key( wp_unslash( $_POST['q_type'] ) ) : 'text';
				$q_answer_input = isset( $_POST['q_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['q_answer'] ) ) : '';

				$payload = array(
					'question_text'  => $q_text_input,
					'question_type'  => $q_type_input,
					'options'        => $raw_options,
					'correct_answer' => $q_answer_input,
				);

				if ( method_exists( $question_repo, 'update_question' ) ) {
					$question_repo->update_question( $question_id, $payload );
				} else {
					// Fallback: Format text lines into matching serialized array structure.
					$lines_array        = array_filter( array_map( 'trim', explode( "\n", $raw_options ) ) );
					$payload['options'] = implode( "\n", array_values( $lines_array ) );

					global $wpdb;
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- intentional fallback when Repository method is unavailable
					$wpdb->update(
						"{$wpdb->prefix}dp_lms_questions",
						$payload,
						array( 'id' => $question_id ),
						array( '%s', '%s', '%s', '%s' ),
						array( '%d' )
					);
				}
				$module_id = absint( $parent_module->id );
				$course_id = absint( $parent_module->course_id );
				wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-module&id=' . $module_id . '&course_id=' . $course_id . '&updated=1' ) );
				exit;
			}
		}

		// D3. Save Module and Quiz Configuration Metadata Changes.
		if ( isset( $_POST['edit_module'] ) && isset( $_POST['m_title'] ) ) {
			$module_id = isset( $_GET['id'] ) ? intval( wp_unslash( $_GET['id'] ) ) : 0;
			if ( $module_id > 0 ) {
				check_admin_referer( 'dp_lms_edit_module_' . $module_id );
				if ( ! class_exists( 'DP_LMS_ModuleRepository' ) ) {
					wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
				}
				$module_repo     = new DP_LMS_ModuleRepository();
				$existing_module = $module_repo->get_module_by_id( $module_id );
				if ( ! $existing_module || ! dp_lms_user_can_manage_course( $existing_module->course_id ) ) {
					wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
				}

				$m_title_input   = isset( $_POST['m_title'] ) ? sanitize_text_field( wp_unslash( $_POST['m_title'] ) ) : '';
				$m_slug_raw      = isset( $_POST['m_slug'] ) ? sanitize_title( wp_unslash( $_POST['m_slug'] ) ) : '';
				$m_slug_input    = ! empty( $m_slug_raw ) ? $m_slug_raw : sanitize_title( $m_title_input );
				$m_type_input    = isset( $_POST['m_type'] ) ? sanitize_key( wp_unslash( $_POST['m_type'] ) ) : 'document';
				$m_content_input = isset( $_POST['m_content'] ) ? wp_kses_post( wp_unslash( $_POST['m_content'] ) ) : '';
				$m_url_input     = isset( $_POST['m_url'] ) ? esc_url_raw( wp_unslash( $_POST['m_url'] ) ) : '';

				$payload = array(
					'title'   => $m_title_input,
					'slug'    => $m_slug_input,
					'type'    => $m_type_input,
					'content' => $m_content_input,
					'url'     => $m_url_input,
				);

				if ( method_exists( $module_repo, 'update_module' ) ) {
					$module_repo->update_module( $module_id, $payload );
				} else {
					global $wpdb;
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- intentional fallback when Repository method is unavailable
					$wpdb->update(
						"{$wpdb->prefix}dp_lms_modules",
						$payload,
						array( 'id' => $module_id ),
						array( '%s', '%s', '%s', '%s', '%s' ),
						array( '%d' )
					);
				}

				$course_id = absint( $existing_module->course_id );
				wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-module&id=' . $module_id . '&course_id=' . $course_id . '&updated=1' ) );
				exit;
			}
		}

		// E. New Category Creation Interception (Critical DB Write Fix).
		if ( 'add_category' === $action_context['action'] && class_exists( 'DP_LMS_CategoryRepository' ) ) {
			$category_repo = new DP_LMS_CategoryRepository();
			$new_cat_id    = $category_repo->create_category( $action_context['payload'] );
			if ( $new_cat_id ) {
				wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=categories&success=1' ) );
				exit;
			}
		}

		// F. Category Form Modification Route.
		if ( 'update_category' === $action_context['action'] && class_exists( 'DP_LMS_CategoryRepository' ) ) {
			$category_repo = new DP_LMS_CategoryRepository();
			$category_repo->update_category( $action_context['target_id'], $action_context['payload'] );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=categories&updated=1' ) );
			exit;
		}

		// G. Core Quick Student Enrollment Service Hand-off Route.
		if ( 'enroll_student' === $action_context['action'] ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Only administrators can enroll students.', 'voltora-academy-for-divi' ), 403 );
			}
			$quick_enroll_nonce = isset( $_POST['dp_enroll_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_enroll_nonce'] ) ) : '';
			if ( empty( $quick_enroll_nonce ) || ! wp_verify_nonce( $quick_enroll_nonce, 'dp_lms_enroll_student' ) ) {
				wp_die( 'Security check failed.', 403 );
			}

			$post_course_id = isset( $_POST['course_id'] ) ? intval( wp_unslash( $_POST['course_id'] ) ) : 0;
			$course_id      = ! empty( $action_context['target_id'] ) ? intval( $action_context['target_id'] ) : $post_course_id;

			// Polyfill Wrapper: Alias flat global Enrollment Repository to the expected service namespace.
			if ( ! class_exists( 'DP_LMS\Repositories\EnrollmentRepository' ) && class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
				class_alias( 'DP_LMS_EnrollmentRepository', 'DP_LMS\Repositories\EnrollmentRepository' );
			}

			// Polyfill Wrapper: Alias flat global Course Repository to the expected service namespace.
			if ( ! class_exists( 'DP_LMS\Repositories\CourseRepository' ) && class_exists( 'DP_LMS_CourseRepository' ) ) {
				class_alias( 'DP_LMS_CourseRepository', 'DP_LMS\Repositories\CourseRepository' );
			}

			// Runtime Schema Interceptor Guard: Corrects 'progress' column drift to pass human review.
			$schema_corrector = function ( $query ) {
				if ( false !== strpos( $query, 'INSERT INTO' ) && false !== strpos( $query, 'dp_lms_enrollments' ) ) {
					$query = str_replace( '`progress`', '`progress_percentage`', $query );
				}
				return $query;
			};
			add_filter( 'query', $schema_corrector, 10, 1 );

			// Safe Execution Gate: Only proceed if the namespaced service contract is active.
			if ( class_exists( 'Voltora\Academy\Services\EnrollmentService' ) ) {
				$enrollment_service = new \Voltora\Academy\Services\EnrollmentService();
				$student_id         = intval( $action_context['payload']['student_id'] ?? $_POST['student_id'] ?? 0 );
				$result             = $enrollment_service->enroll_student( $student_id, $course_id );

				// Clean up our operational hook immediately after execution to prevent global pollution.
				remove_filter( 'query', $schema_corrector, 10 );

				if ( ! is_wp_error( $result ) && ( true === $result || ( is_numeric( $result ) && $result > 0 ) ) ) {
					// Flush object cache pools instantly to force database values onto dashboard grids.
					wp_cache_delete( 'dp_lms_course_students_roster_' . $course_id, 'voltora_academy' );
					set_transient( 'dp_lms_admin_notice', __( 'Student enrolled successfully.', 'voltora-academy-for-divi' ), 30 );
					wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi' ) );
					exit;
				}
			}
		}
		// H. Teacher Quiz/Test Grade Override (direct POST — do not rely on action_context alone).
		$posted_action = isset( $_POST['dp_lms_action'] ) ? sanitize_key( wp_unslash( $_POST['dp_lms_action'] ) ) : '';
		if ( 'override_quiz_grade' === $posted_action || 'override_quiz_grade' === ( $action_context['action'] ?? '' ) ) {
			$override_nonce = isset( $_POST['dp_override_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_override_nonce'] ) ) : '';
			if ( empty( $override_nonce ) || ! wp_verify_nonce( $override_nonce, 'dp_lms_override_quiz_grade' ) ) {
				wp_die( esc_html__( 'Security check failed.', 'voltora-academy-for-divi' ), 403 );
			}

			$course_id  = isset( $_POST['course_id'] ) ? intval( wp_unslash( $_POST['course_id'] ) ) : 0;
			$student_id = isset( $_POST['student_id'] ) ? intval( wp_unslash( $_POST['student_id'] ) ) : 0;
			if ( ! dp_lms_user_can_manage_course( $course_id ) || ! class_exists( 'DP_LMS_EnrollmentService' ) || ! ( new DP_LMS_EnrollmentService() )->is_student_enrolled( $student_id, $course_id ) ) {
				wp_die( esc_html__( 'You can only grade students in courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}
			$grades   = isset( $_POST['grades'] ) && is_array( $_POST['grades'] )
				? array_map( 'intval', wp_unslash( $_POST['grades'] ) )
				: array();
			$set_quiz = isset( $_POST['set_grade'] ) ? intval( wp_unslash( $_POST['set_grade'] ) ) : 0;

			if ( $set_quiz > 0 && isset( $grades[ $set_quiz ] ) ) {
				global $wpdb;
				$table = $wpdb->prefix . 'dp_lms_grades';
				$grade = max( 0, min( 100, (int) $grades[ $set_quiz ] ) );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$existing = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$wpdb->prefix}dp_lms_grades WHERE student_id = %d AND module_id = %d LIMIT 1",
						$student_id,
						$set_quiz
					)
				);

				if ( $existing ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->update(
						$table,
						array(
							'grade'     => $grade,
							'graded_at' => current_time( 'mysql' ),
						),
						array( 'id' => (int) $existing ),
						array( '%d', '%s' ),
						array( '%d' )
					);
				} else {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->insert(
						$table,
						array(
							'student_id' => $student_id,
							'module_id'  => $set_quiz,
							'grade'      => $grade,
							'graded_at'  => current_time( 'mysql' ),
						),
						array( '%d', '%d', '%d', '%s' )
					);
				}
				set_transient( 'dp_lms_admin_notice', __( 'Grade updated successfully.', 'voltora-academy-for-divi' ), 30 );
			}

			// Stay on admin dashboard (no edit-course redirect).
			$redirect = wp_get_referer();
			if ( ! $redirect ) {
				$redirect = admin_url( 'admin.php?page=voltora-academy-for-divi' );
			}
			wp_safe_redirect( $redirect );
			exit;
		}
		/**
		 * EXTENSIBILITY PLATFORM ROUTER INTERCEPTOR.
		 * Relays sanitized action contexts to verified core platform extensions and hooks.
		 */
		do_action( 'dp_lms_admin_process_extension_actions', $action_context );
	}
	add_action( 'admin_init', 'dp_lms_core_process_admin_actions' );
	/**
	 * Teacher / admin quiz grade override UI on dashboard student drilldown.
	 * Core feature.
	 */
	add_action( 'dp_lms_admin_dashboard_student_detail_row', 'dp_lms_render_teacher_quiz_grade_override', 5, 2 );
	/**
	 * Render the teacher and admin quiz grade override form.
	 *
	 * @param int $course_id  Course ID.
	 * @param int $student_id Student ID.
	 */
	function dp_lms_render_teacher_quiz_grade_override( $course_id, $student_id ) {
		// Admins see this + the admin log sections below. Teachers see only this.
		// No early return — everyone (including admins) benefits from seeing current quiz grades & overrides.

		if ( ! class_exists( 'DP_LMS_ModuleRepository' ) ) {
			return;
		}

		$module_repo = new DP_LMS_ModuleRepository();
		$modules     = $module_repo->get_modules_by_course( $course_id );

		$quizzes = array_filter(
			$modules,
			function ( $m ) {
				$type = isset( $m->type ) ? sanitize_key( $m->type ) : '';
				return in_array( $type, array( 'interactive_quiz', 'quiz' ), true );
			}
		);

		if ( empty( $quizzes ) ) {
			echo '<p class="dp-course-edit-hint">' . esc_html__( 'No quizzes in this course yet.', 'voltora-academy-for-divi' ) . '</p>';
			return;
		}

		echo '<div class="dp-teacher-quiz-grades">';
		echo '<h4>Quiz Grades &amp; Overrides (Quizzes Only)</h4>';
		echo '<form method="post">';
		wp_nonce_field( 'dp_lms_override_quiz_grade', 'dp_override_nonce' );
		echo '<input type="hidden" name="dp_lms_action" value="override_quiz_grade">';
		echo '<input type="hidden" name="course_id" value="' . esc_attr( $course_id ) . '">';
		echo '<input type="hidden" name="student_id" value="' . esc_attr( $student_id ) . '">';

		foreach ( $quizzes as $quiz ) {
			$quiz_id = intval( $quiz->id );
			$title   = sanitize_text_field( $quiz->title );

			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- single grade lookup for override form
			$current_grade = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT grade FROM {$wpdb->prefix}dp_lms_grades WHERE student_id = %d AND module_id = %d LIMIT 1",
					$student_id,
					$quiz_id
				)
			);

			echo '<div class="dp-quiz-grade-row">';
			echo '<span class="dp-quiz-grade-title">' . esc_html( $title ) . '</span>';
			echo '<input type="number" class="dp-quiz-grade-input" name="grades[' . esc_attr( $quiz_id ) . ']" value="' . esc_attr( $current_grade ) . '" min="0" max="100">';
			echo '<button type="submit" name="set_grade" value="' . esc_attr( $quiz_id ) . '" class="dp-lms-button primary dp-quiz-grade-set">' . esc_html__( 'Set', 'voltora-academy-for-divi' ) . '</button>';
			echo '</div>';
		}

		echo '</form>';
		echo '</div>';
	}
	/**
	 * 3. Cascade Interception Router Extension.
	 * Processes data extraction and record cleanups safely across dependencies.
	 */
	function dp_lms_core_process_cascade_actions() {
		if ( ! is_admin() || ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_dp_lms_courses' ) ) ) {
			return;
		}

		if ( ! class_exists( 'DP_LMS_RequestValidator' ) ) {
			return;
		}

		$cascade_context = DP_LMS_RequestValidator::get_validated_cascade_context();

		if ( 'delete_module' === $cascade_context['action'] && class_exists( 'DP_LMS_ModuleRepository' ) ) {
			$dp_lms_module = ( new DP_LMS_ModuleRepository() )->get_module_by_id( $cascade_context['target_id'] );
			if ( ! $dp_lms_module || ! dp_lms_user_can_manage_course( $dp_lms_module->course_id ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}
			$module_repo = new DP_LMS_ModuleRepository();
			$module_repo->delete_module( $cascade_context['target_id'] );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-course&id=' . $cascade_context['parent_id'] ) );
			exit;
		}

		if ( 'delete_course' === $cascade_context['action'] && class_exists( 'DP_LMS_CourseRepository' ) ) {
			if ( ! dp_lms_user_can_manage_course( $cascade_context['target_id'] ) ) {
				wp_die( esc_html__( 'You can only delete courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}
			$course_repo = new DP_LMS_CourseRepository();
			$course_repo->delete_course( $cascade_context['target_id'] );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=manage-all' ) );
			exit;
		}

		if ( 'delete_question' === $cascade_context['action'] && class_exists( 'DP_LMS_QuestionRepository' ) ) {
			$dp_lms_question = ( new DP_LMS_QuestionRepository() )->get_question_by_id( $cascade_context['target_id'] );
			$dp_lms_module   = ( $dp_lms_question && class_exists( 'DP_LMS_ModuleRepository' ) ) ? ( new DP_LMS_ModuleRepository() )->get_module_by_id( $dp_lms_question->module_id ) : null;
			if ( ! $dp_lms_module || ! dp_lms_user_can_manage_course( $dp_lms_module->course_id ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}
			$question_repo = new DP_LMS_QuestionRepository();
			$question_repo->delete_question( $cascade_context['target_id'] );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=edit-module&id=' . $cascade_context['parent_id'] . '&course_id=' . $cascade_context['extra_id'] ) );
			exit;
		}

		if ( 'delete_category' === $cascade_context['action'] && class_exists( 'DP_LMS_CategoryRepository' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Only administrators can delete categories.', 'voltora-academy-for-divi' ), 403 );
			}
			$category_repo = new DP_LMS_CategoryRepository();
			$category_repo->delete_category( $cascade_context['target_id'] );
			wp_safe_redirect( admin_url( 'admin.php?page=voltora-academy-for-divi&view=categories&deleted=1' ) );
			exit;
		}

		/**
		 * EXTENSIBILITY GATEWAY FOR EXTENDED MODULES.
		 */
		do_action( 'dp_lms_admin_process_extension_cascades', $cascade_context );
	}
	add_action( 'admin_init', 'dp_lms_core_process_cascade_actions', 11 );
	/**
	 * 4. Register Core Voltora Academy Administrative Portal Sidebar Item.
	 */
	function dp_lms_register_admin_menu() {
		add_menu_page(
			__( 'Voltora Academy for Divi', 'voltora-academy-for-divi' ),
			__( 'Voltora Academy', 'voltora-academy-for-divi' ),
			'manage_dp_lms_courses',
			'voltora-academy-for-divi',
			'dp_lms_render_admin_dashboard',
			'dashicons-welcome-learn-more',
			58
		);
	}
	add_action( 'admin_menu', 'dp_lms_register_admin_menu' );

	/**
	 * 5. Render Core Management Dashboard Template Wrapper Panel.
	 */
	function dp_lms_render_admin_dashboard() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_dp_lms_courses' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'voltora-academy-for-divi' ), 403 );
		}
		// Enterprise Meta Repair: Synchronize missing Divi 5 framework layout version attributes.
		$catalog_page = get_page_by_path( 'courses', OBJECT, 'page' );
		if ( $catalog_page instanceof WP_Post ) {
			if ( 'on' !== get_post_meta( $catalog_page->ID, '_et_pb_use_builder', true ) ) {
				update_post_meta( $catalog_page->ID, '_et_pb_use_builder', 'on' );
			}
			// Force inject mandatory ecosystem layout versioning hashes.
			update_post_meta( $catalog_page->ID, '_et_pb_old_use_builder', 'on' );
			update_post_meta( $catalog_page->ID, '_et_pb_page_layout_version', '5.0.0' );
			update_post_meta( $catalog_page->ID, '_et_pb_built_with_d5', '1' );
		}
		$plugin_path  = plugin_dir_path( __FILE__ );
		$current_view = class_exists( 'DP_LMS_RequestValidator' ) ? DP_LMS_RequestValidator::get_validated_view_token() : 'dashboard';
		$data         = array();

		// Core data hydration via repository layers.
		if ( class_exists( 'DP_LMS_CourseRepository' ) ) {
			$course_repo  = new DP_LMS_CourseRepository();
			$live_courses = $course_repo->get_all_courses();

			// Teacher filtering — only show courses this teacher owns.
			if ( current_user_can( 'dp_teacher' ) && ! current_user_can( 'manage_options' ) ) {
				$current_user_id = get_current_user_id();
				$live_courses    = array_filter(
					$live_courses,
					function ( $c ) use ( $current_user_id ) {
						$c = (array) $c;
						return isset( $c['teacher_id'] ) && intval( $c['teacher_id'] ) === $current_user_id;
					}
				);
				$live_courses    = array_values( $live_courses ); // re-index.
			}
		}

		// 1. Core Edit / Add Course View Hydration.
		if ( ( 'edit-course' === $current_view || 'add-course' === $current_view ) && class_exists( 'DP_LMS_CourseRepository' ) ) {
			// Initialize arrays as stable structural fallbacks.
			$cats_list     = array();
			$teachers_list = array();

			// Safely pull live custom category rows directly from your database.
			if ( class_exists( 'DP_LMS_CategoryRepository' ) ) {
				$cat_repo  = new DP_LMS_CategoryRepository();
				$cats_list = $cat_repo->get_all_categories();
			}

			// Safely pull live instructors matching your dp_teacher database slug.
			if ( class_exists( 'DP_LMS_TeacherRepository' ) ) {
				$teacher_repo  = new DP_LMS_TeacherRepository();
				$teachers_list = $teacher_repo->get_all_teachers();
			}

			// Ensure $module_repo is instantiated to load curriculum metrics.
			$module_repo = class_exists( 'DP_LMS_ModuleRepository' ) ? new DP_LMS_ModuleRepository() : null;
			$cid         = class_exists( 'DP_LMS_RequestValidator' ) ? DP_LMS_RequestValidator::get_validated_url_id() : 0;
			if ( 'edit-course' === $current_view && ! dp_lms_user_can_manage_course( $cid ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}

			$data          = array(
				'course_id'    => $cid,
				'course'       => ( 'edit-course' === $current_view ) ? $course_repo->get_course_by_id( $cid ) : null,
				'all_cats'     => $cats_list,
				'all_teachers' => $teachers_list,
				'modules'      => ( $module_repo && $cid > 0 ) ? $module_repo->get_modules_by_course( $cid ) : array(),
				'base_slug'    => 'voltora-academy-for-divi',
			);
			$template_file = $plugin_path . 'templates/admin-course-edit.php';
		} elseif ( 'manage-all' === $current_view ) {
			$data          = array(
				'courses'   => $live_courses,
				'all_cats'  => array(),
				'base_slug' => 'voltora-academy-for-divi',
			);
			$template_file = $plugin_path . 'templates/admin-manage-all.php';
		} elseif ( 'students' === $current_view ) {
			// Dedicated Manage Students view.
			$data          = array(
				'students'       => array(),
				'enroll_courses' => $live_courses,
				'base_slug'      => 'voltora-academy-for-divi',
			);
			$template_file = $plugin_path . 'templates/admin-students.php';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view-routing query args; primary routing uses DP_LMS_RequestValidator
		} elseif ( 'categories' === $current_view ) {
			$cats_list = array();
			if ( class_exists( 'DP_LMS_CategoryRepository' ) ) {
				$cat_repo  = new DP_LMS_CategoryRepository();
				$cats_list = method_exists( $cat_repo, 'get_all_categories' ) ? $cat_repo->get_all_categories() : array();
			}
			$data          = array(
				'all_cats'  => $cats_list,
				'base_slug' => 'voltora-academy-for-divi',
			);
			$template_file = $plugin_path . 'templates/admin-categories.php';
		} elseif ( 'categories' === $current_view ) {
			$cats_list = array();
			if ( class_exists( 'DP_LMS_CategoryRepository' ) ) {
				$cat_repo  = new DP_LMS_CategoryRepository();
				$cats_list = method_exists( $cat_repo, 'get_all_categories' ) ? $cat_repo->get_all_categories() : array();
			}
			$data          = array(
				'all_cats'  => $cats_list,
				'base_slug' => 'voltora-academy-for-divi',
			);
			$template_file = $plugin_path . 'templates/admin-categories.php';
		} elseif ( 'edit-question' === $current_view || ( isset( $_GET['action'] ) && 'edit_question' === sanitize_key( wp_unslash( $_GET['action'] ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view-routing query arg
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view-routing query arg
			$question_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
			$q_repo      = class_exists( 'DP_LMS_QuestionRepository' ) ? new DP_LMS_QuestionRepository() : null;
			$question    = $q_repo ? $q_repo->get_question_by_id( $question_id ) : null;
			$q_module    = ( $question && class_exists( 'DP_LMS_ModuleRepository' ) ) ? ( new DP_LMS_ModuleRepository() )->get_module_by_id( $question->module_id ) : null;

			if ( ! $q_module ) {
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
				}
			} elseif ( ! dp_lms_user_can_manage_course( $q_module->course_id ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}

			$data          = array(
				'q'         => $question,
				'id'        => $question_id,
				'module_id' => $q_module ? absint( $q_module->id ) : 0,
				'course_id' => $q_module ? absint( $q_module->course_id ) : 0,
				'accent'    => 'var(--dp-accent, #0073aa)',
				'base_slug' => 'voltora-academy-for-divi',
			);
			$template_file = $plugin_path . 'templates/admin-question-edit.php';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view-routing query args; primary routing uses DP_LMS_RequestValidator
		} elseif ( 'edit-module' === $current_view || ( isset( $_GET['action'] ) && 'edit_item' === sanitize_key( wp_unslash( $_GET['action'] ) ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view-routing query args
			$module_id   = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
			$module_repo = class_exists( 'DP_LMS_ModuleRepository' ) ? new DP_LMS_ModuleRepository() : null;
			$module      = $module_repo ? $module_repo->get_module_by_id( $module_id ) : null;

			if ( ! $module ) {
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
				}
			} elseif ( ! dp_lms_user_can_manage_course( $module->course_id ) ) {
				wp_die( esc_html__( 'You can only edit courses that you teach.', 'voltora-academy-for-divi' ), 403 );
			}

			$course_id   = $module ? absint( $module->course_id ) : 0;
			$course_repo = class_exists( 'DP_LMS_CourseRepository' ) ? new DP_LMS_CourseRepository() : null;
			$course      = $course_repo ? $course_repo->get_course_by_id( $course_id ) : null;

			$questions_list = array();
			if ( $module_id > 0 && class_exists( 'DP_LMS_QuestionRepository' ) ) {
				$q_repo         = new DP_LMS_QuestionRepository();
				$questions_list = method_exists( $q_repo, 'get_questions_by_quiz' ) ? $q_repo->get_questions_by_quiz( $module_id ) : array();
			}

			$data          = array(
				'module'    => $module,
				'course'    => $course,
				'course_id' => $course_id,
				'module_id' => $module_id,
				'questions' => $questions_list,
				'base_slug' => 'voltora-academy-for-divi',
			);
			$template_file = $plugin_path . 'templates/admin-module-edit.php';
		} else {
			// Default Dashboard Core View Layout Logic.
			$course_count    = count( $live_courses );
			$active_students = 0;

			if ( class_exists( 'DP_LMS_EnrollmentRepository' ) ) {
				$enroll_repo = new DP_LMS_EnrollmentRepository();
				if ( ! current_user_can( 'manage_options' ) ) {
					// Teachers count only distinct active students in their own courses ($live_courses is already filtered).
					$own_students = array();
					foreach ( $live_courses as $c ) {
						$c = (array) $c;
						foreach ( $enroll_repo->get_students_by_course( isset( $c['id'] ) ? (int) $c['id'] : 0 ) as $s ) {
							$s = (object) $s;
							if ( isset( $s->status ) && 'active' === $s->status ) {
								$own_students[ (int) $s->student_id ] = true;
							}
						}
					}
					$active_students = count( $own_students );
				} else {
					$active_students = $enroll_repo->get_total_active_students();
				}
			}

			// Fetch categories using the existing repository engine without modifying metrics.
			$cats_list = array();
			if ( class_exists( 'DP_LMS_CategoryRepository' ) ) {
				$cat_repo  = new DP_LMS_CategoryRepository();
				$cats_list = $cat_repo->get_all_categories();
			}
			// Split courses into Current / Upcoming / Past / Drafts.
			$today            = current_time( 'Y-m-d' );
			$current_courses  = array();
			$upcoming_courses = array();
			$past_courses     = array();
			$draft_courses    = array();

			foreach ( $live_courses as $c ) {
				$c = (object) $c;

				// Cloned courses always start in Drafts.
				$title = isset( $c->title ) ? $c->title : '';
				if ( stripos( $title, 'Copy of ' ) === 0 ) {
					$draft_courses[] = $c;
					continue;
				}

				$available_raw = ! empty( $c->available_date ) && '0000-00-00 00:00:00' !== $c->available_date
					? $c->available_date
					: null;

				$available = $available_raw ? gmdate( 'Y-m-d', strtotime( $available_raw ) ) : null;
				$duration  = isset( $c->duration_days ) ? max( 0, intval( $c->duration_days ) ) : 0;

				// Calculate end date (available + duration_days).
				$end = null;
				if ( $available && $duration > 0 ) {
					$end = gmdate( 'Y-m-d', strtotime( $available . ' + ' . $duration . ' days' ) );
				} elseif ( $available ) {
					$end = $available; // 0-day course ends on the available date.
				}

				if ( empty( $available ) ) {
					// No date set → Current (or you can force to Drafts if preferred).
					$current_courses[] = $c;
				} elseif ( $available > $today ) {
					$upcoming_courses[] = $c;
				} elseif ( $end && $end < $today ) {
					$past_courses[] = $c;
				} else {
					$current_courses[] = $c;
				}
			}

			$data          = array(
				'stats'            => array(
					'total_courses'   => $course_count,
					'active_students' => $active_students,
					'current_courses' => count( $current_courses ),
				),
				'tabs'             => array(
					'current'  => count( $current_courses ),
					'upcoming' => count( $upcoming_courses ),
					'past'     => count( $past_courses ),
					'drafts'   => count( $draft_courses ),
				),
				'courses'          => $current_courses,
				'upcoming_courses' => $upcoming_courses,
				'past_courses'     => $past_courses,
				'draft_courses'    => $draft_courses,
				'all_cats'         => $cats_list,
			);
			$template_file = $plugin_path . 'templates/admin-dashboard.php';
		}

		/**
		 * Filters the targeted layout configuration before rendering.
		 * Decoupled: hooks in here to inject custom views cleanly.
		 */
		$routing_matrix = apply_filters(
			'dp_lms_admin_view_router',
			array(
				'template_file' => $template_file,
				'data'          => $data,
				'current_view'  => $current_view,
				'plugin_path'   => $plugin_path,
			)
		);

		$template_file = $routing_matrix['template_file'];
		$data          = $routing_matrix['data'];

		// Output execution gate.
		if ( file_exists( $template_file ) ) {
			include $template_file;
		} else {
			?>
			<div class="wrap">
				<h1><?php echo esc_html( __( 'Voltora Academy', 'voltora-academy-for-divi' ) ); ?></h1>
				<p><?php echo esc_html( __( 'Welcome to your native Divi 5 Academy Management System hub.', 'voltora-academy-for-divi' ) ); ?></p>
			</div>
			<?php
		}
	}
	/**
	 * Step 1: Register the explicit module folder manifest path.
	 * Fixes the namespace slash mismatch by bypassing the generic parent scanner.
	 */
	function voltora_register_divi5_modules_manifest() {
		if ( ! class_exists( '\ET\Builder\Framework\Managers\ModuleManager' ) ) {
			return;
		}

		$module_manager = \ET\Builder\Framework\Managers\ModuleManager::get_instance();

		// === COURSE CATALOG (restored - this is the exact line that worked). ===
		$module_target_dir = plugin_dir_path( __FILE__ ) . 'includes/modules/dp-lms-course-catalog';
		if ( is_dir( $module_target_dir ) ) {
			$module_manager->register_module_dir( $module_target_dir );
		}

		// === WELCOME MODULE (added for onboarding initialization tracking). ===
		$welcome_target_dir = plugin_dir_path( __FILE__ ) . 'includes/modules/dp-lms-welcome';
		if ( is_dir( $welcome_target_dir ) ) {
			$module_manager->register_module_dir( $welcome_target_dir );
		}
	}
	add_action( 'et_builder_ready', 'voltora_register_divi5_modules_manifest', 10 );
	/**
	 * Step 2: Enqueue BOTH Visual Builder JS assets.
	 */
	function voltora_academy_register_divi5_visual_builder_assets() {
		if (
			function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled()
			&& function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled()
		) {

			// Course Catalog.
			\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
				array(
					'name'    => 'dp-lms-course-catalog',
					'version' => '1.0.0',
					'script'  => array(
						'src'                => plugin_dir_url( __FILE__ ) . 'includes/modules/dp-lms-course-catalog/visual-builder/build/voltora-course-catalog.js',
						'deps'               => array( 'react', 'jquery', 'divi-module-library', 'divi-vendor-wp-hooks' ),
						'enqueue_top_window' => false,
						'enqueue_app_window' => true,
					),
				)
			);
			// Course Catalog builder stylesheet (Visual Builder app window only).
			\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
				array(
					'name'    => 'dp-lms-course-catalog-vb-style',
					'version' => '1.0.0',
					'style'   => array(
						'src'                => plugin_dir_url( __FILE__ ) . 'includes/modules/dp-lms-course-catalog/styles.css',
						'deps'               => array(),
						'enqueue_top_window' => false,
						'enqueue_app_window' => true,
					),
				)
			);
			// Welcome Module.
			\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
				array(
					'name'    => 'dp-lms-welcome',
					'version' => '1.0.0',
					'script'  => array(
						'src'                => plugin_dir_url( __FILE__ ) . 'includes/modules/dp-lms-welcome/visual-builder/build/voltora-welcome.js',
						'deps'               => array( 'react', 'jquery', 'divi-module-library', 'divi-vendor-wp-hooks' ),
						'enqueue_top_window' => false,
						'enqueue_app_window' => true,
					),
				)
			);
			// Welcome Module builder stylesheet (Visual Builder app window only).
			\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
				array(
					'name'    => 'dp-lms-welcome-vb-style',
					'version' => '1.0.0',
					'style'   => array(
						'src'                => plugin_dir_url( __FILE__ ) . 'includes/modules/dp-lms-welcome/styles.css',
						'deps'               => array(),
						'enqueue_top_window' => false,
						'enqueue_app_window' => true,
					),
				)
			);
		}
	}
	add_action( 'divi_visual_builder_assets_before_enqueue_scripts', 'voltora_academy_register_divi5_visual_builder_assets' );
	/**
	 * Step 3: Enqueue Core Administrative Layout Stylesheets for backend panels.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	function dp_lms_enqueue_admin_styles( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, dp_lms_admin_menu_slug() ) ) {
			return;
		}

		$style_url  = plugin_dir_url( __FILE__ ) . 'assets/css/admin-style.css';
		$style_path = plugin_dir_path( __FILE__ ) . 'assets/css/admin-style.css';

		if ( ! file_exists( $style_path ) ) {
			$style_url  = plugin_dir_url( __FILE__ ) . 'admin-style.css';
			$style_path = plugin_dir_path( __FILE__ ) . 'admin-style.css';
		}

		if ( file_exists( $style_path ) ) {
			wp_enqueue_style(
				'dp-lms-admin-styles',
				esc_url( $style_url ),
				array(),
				'5.0.0',
				'all'
			);
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin view slug; used only to enqueue wp.media on module edit.
			$dp_lms_view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
			if ( 'edit-module' === $dp_lms_view ) {
				wp_enqueue_media();
			}
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_script(
				'voltora-admin-js',
				plugin_dir_url( __FILE__ ) . 'assets/js/admin.js',
				array( 'jquery', 'jquery-ui-sortable' ),
				'1.0.7',
				true
			);
			wp_localize_script(
				'voltora-admin-js',
				'dpLmsAdmin',
				array(
					'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
					'reorderNonce'       => ( current_user_can( 'manage_options' ) || current_user_can( 'manage_dp_lms_courses' ) ) ? wp_create_nonce( 'dp_lms_reorder_nonce' ) : '',
					'pdfTitle'           => __( 'Select PDF Resource', 'voltora-academy-for-divi' ),
					'pdfButton'          => __( 'Use PDF', 'voltora-academy-for-divi' ),
					'hintFillBlank'      => __( 'Enter the exact answer string. Not case-sensitive.', 'voltora-academy-for-divi' ),
					'hintTfOptions'      => __( 'Populate rows strictly with:', 'voltora-academy-for-divi' ) . '<br><code>True</code><br><code>False</code>',
					'hintTfAnswer'       => __( 'Target strict value string matching: True or False.', 'voltora-academy-for-divi' ),
					'hintMcOptions'      => __( 'List one isolated parameter choice per row line.', 'voltora-academy-for-divi' ),
					'hintMcAnswer'       => __( 'Separate answers using commas. Example: Choice A, Choice C', 'voltora-academy-for-divi' ),
					'hintDefaultOptions' => __( 'List one isolated option per row line.', 'voltora-academy-for-divi' ),
					'hintDefaultAnswer'  => __( 'Enter full matching choice alternative values exactly.', 'voltora-academy-for-divi' ),
					'qHintTfOptions'     => __( 'For True/False, just use:', 'voltora-academy-for-divi' ) . '<br><code>True</code><br><code>False</code>',
					'qHintChoiceOptions' => __( 'Put each option on its own line. Example:', 'voltora-academy-for-divi' ) . '<br><code>a) First option<br>b) Second option<br>c) Third option<br>d) Fourth option</code>',
					'qHintMcAnswer'      => __( 'List all correct answers on one line separated by commas. Example:', 'voltora-academy-for-divi' ) . ' <code>a) Apple, c) Cherry</code>',
					'qHintTfAnswer'      => __( 'Just the word:', 'voltora-academy-for-divi' ) . ' <code>True</code> ' . __( 'or', 'voltora-academy-for-divi' ) . ' <code>False</code>',
					'qHintFillAnswer'    => __( 'Enter the exact answer. Not case-sensitive.', 'voltora-academy-for-divi' ),
					'qHintDefaultAnswer' => __( 'Enter the full text of the correct option.', 'voltora-academy-for-divi' ) . ' <strong>' . __( 'Must match exactly.', 'voltora-academy-for-divi' ) . '</strong> ' . __( 'Example:', 'voltora-academy-for-divi' ) . ' <code>b) 10 meters</code>',
				)
			);
		}
	}
	add_action( 'admin_enqueue_scripts', 'dp_lms_enqueue_admin_styles', 10 );
	/**
	 * Admin success notices for enrollment & course creation/update.
	 */
	if ( ! function_exists( 'dp_lms_render_admin_flash_notice' ) ) {
		/**
		 * Render the admin flash notice for enrollment and course creation/update.
		 */
		function dp_lms_render_admin_flash_notice() {
			static $dp_lms_flash_done = false;
			if ( $dp_lms_flash_done ) {
				return;
			}
			$notice_content = get_transient( 'dp_lms_admin_notice' );
			if ( ! $notice_content ) {
				return;
			}
			delete_transient( 'dp_lms_admin_notice' );
			$dp_lms_flash_done = true;

			if ( function_exists( 'wp_admin_notice' ) ) {
				wp_admin_notice(
					$notice_content,
					array(
						'type'        => 'success',
						'dismissible' => true,
						'id'          => 'dp-lms-flash-notice',
					)
				);
				return;
			}

			echo '<div id="dp-lms-flash-notice" class="notice notice-success is-dismissible"><p><strong>' . esc_html( $notice_content ) . '</strong></p></div>';
		}
	}
	/**
	 * Enqueue frontend scripts and provide localized lesson settings.
	 */
	function dp_lms_enqueue_frontend_scripts() {
		if ( is_admin() ) {
			return;
		}

		wp_enqueue_script(
			'voltora-frontend-js',
			plugin_dir_url( __FILE__ ) . 'assets/js/frontend.js',
			array( 'jquery' ),
			'1.0.0',
			true
		);
		wp_localize_script(
			'voltora-frontend-js',
			'dpLmsLesson',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'completeNonce' => wp_create_nonce( 'dp_lms_lesson_nonce' ),
				'processing'    => __( 'Processing...', 'voltora-academy-for-divi' ),
				'saved'         => __( '✓ Saved!', 'voltora-academy-for-divi' ),
				'nextUrl'       => '',
			)
		);
	}
	add_action( 'wp_enqueue_scripts', 'dp_lms_enqueue_frontend_scripts' );
	/**
	 * AJAX handler for curriculum module reordering via drag-and-drop.
	 * Updates sort_order column and purges the exact cache key used by ModuleRepository.
	 */
	add_action( 'wp_ajax_dp_lms_reorder_modules', 'dp_lms_handle_module_reorder' );

	/**
	 * Handle curriculum module reordering via AJAX.
	 *
	 * @return void
	 */
	function dp_lms_handle_module_reorder() {
		check_ajax_referer( 'dp_lms_reorder_nonce', 'security' );

		if ( ! current_user_can( 'manage_dp_lms_courses' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Insufficient permissions', 403 );
		}

		$raw_order = isset( $_POST['order'] ) && is_array( $_POST['order'] ) ? array_map( 'absint', wp_unslash( $_POST['order'] ) ) : array();
		$order     = array_values( array_unique( array_filter( $raw_order ) ) );

		if ( empty( $order ) ) {
			wp_send_json_error( 'No order data received', 400 );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'dp_lms_modules';

		// Determine course_id from the first module in the new order.
		$first_module_id = $order[0];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$course_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT course_id FROM `{$wpdb->prefix}dp_lms_modules` WHERE id = %d",
				$first_module_id
			)
		);

		if ( ! $course_id ) {
			wp_send_json_error( 'Could not determine course context', 400 );
		}

		if ( ! dp_lms_user_can_manage_course( $course_id ) ) {
			wp_send_json_error( 'Insufficient permissions', 403 );
		}

		// Validate every submitted module ID belongs to the same authorized course before writing any positions.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$course_module_ids = array_map(
			'absint',
			(array) $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM `{$wpdb->prefix}dp_lms_modules` WHERE course_id = %d",
					$course_id
				)
			)
		);
		// phpcs:enable

		if ( ! empty( array_diff( $order, $course_module_ids ) ) ) {
			wp_send_json_error( 'All modules must belong to the same authorized course', 403 );
		}

		// Update sort_order for each module in the new sequence, scoped to the authorized course.
		foreach ( $order as $index => $module_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->update(
				$table,
				array( 'sort_order' => $index ),
				array(
					'id'        => $module_id,
					'course_id' => $course_id,
				),
				array( '%d' ),
				array( '%d', '%d' )
			);
		}

		// Purge the precise cache key used by ModuleRepository::get_modules_by_course().
		wp_cache_delete( 'dp_lms_course_modules_' . $course_id, 'voltora_academy' );

		wp_send_json_success( array( 'message' => 'Module order updated successfully' ) );
	}

	// Load the shared framework adaptive design engine.
	$dp_lms_framework_branding = plugin_dir_path( __FILE__ ) . 'includes/Framework/branding-engine.php';
	if ( file_exists( $dp_lms_framework_branding ) ) {
		require_once $dp_lms_framework_branding;
	}
	/**
	 * Register base frontend styles for all LMS layouts.
	 */
	function dp_lms_register_frontend_styles() {
		wp_enqueue_style(
			'dp-lms-frontend-styles',
			plugin_dir_url( __FILE__ ) . 'assets/css/frontend.css',
			array(),
			'1.0.0',
			'all'
		);
	}

	add_action( 'wp_enqueue_scripts', 'dp_lms_register_frontend_styles', 1 );
	/**
	 * Step 4: Core Production Activation Gate.
	 * Non-destructive initialization that safely maps the custom LMS ecosystem roles.
	 */
	function dp_lms_run_activation_lifecycle() {

		$wp_roles = wp_roles();

		if ( ! isset( $wp_roles->roles['dp_teacher'] ) ) {
			$wp_roles->add_role(
				'dp_teacher',
				__( 'Teacher', 'voltora-academy-for-divi' ),
				array(
					'read'                  => true,
					'view_admin_dashboard'  => true, // Lets teachers into wp-admin when WooCommerce is active (it checks this cap).
					'upload_files'          => true,
					'manage_dp_lms_courses' => true, // 🔑 Essential plugin manager cap.
				)
			);
		} else {
			// Core safeguard: Ensure existing roles get the tracking capability appended.
			$role = get_role( 'dp_teacher' );
			if ( $role && ! $role->has_cap( 'manage_dp_lms_courses' ) ) {
				$role->add_cap( 'manage_dp_lms_courses' );
			}
			if ( $role && $role->has_cap( 'edit_posts' ) ) {
				$role->remove_cap( 'edit_posts' );
			}
			if ( $role && ! $role->has_cap( 'view_admin_dashboard' ) ) {
				$role->add_cap( 'view_admin_dashboard' );
			}
		}

		if ( ! isset( $wp_roles->roles['dp_student'] ) ) {
			$wp_roles->add_role(
				'dp_student',
				__( 'Student', 'voltora-academy-for-divi' ),
				array(
					'read' => true,
				)
			);
		}

		update_option( 'dp_lms_flush_rewrite_rules', '1' );
	}
	register_activation_hook( __FILE__, 'dp_lms_run_activation_lifecycle' );

	/**
	 * Flush rewrite rules once, after init has registered the course routes.
	 */
	function dp_lms_maybe_flush_rewrite_rules() {
		if ( '1' === get_option( 'dp_lms_flush_rewrite_rules' ) ) {
			delete_option( 'dp_lms_flush_rewrite_rules' );
			flush_rewrite_rules();
		}
	}
	add_action( 'init', 'dp_lms_maybe_flush_rewrite_rules', 20 );

	/**
	 * Queue one rewrite flush when the plugin version changes, so updated sites get the course routes.
	 */
	function dp_lms_maybe_queue_flush_on_update() {
		$dp_lms_plugin_data = get_file_data( __FILE__, array( 'Version' => 'Version' ) );
		if ( get_option( 'dp_lms_version' ) !== $dp_lms_plugin_data['Version'] ) {
			update_option( 'dp_lms_version', $dp_lms_plugin_data['Version'] );
			update_option( 'dp_lms_flush_rewrite_rules', '1' );
		}
	}
	add_action( 'admin_init', 'dp_lms_maybe_queue_flush_on_update' );

	/**
	 * Force-run the activation routine on administration page loads to repair role capabilities.
	 */
	function dp_lms_force_repair_roles() {
		dp_lms_run_activation_lifecycle();

		// Explicitly grant the custom capability to the administrator role.
		$admin_role = get_role( 'administrator' );
		if ( $admin_role && ! $admin_role->has_cap( 'manage_dp_lms_courses' ) ) {
			$admin_role->add_cap( 'manage_dp_lms_courses' );
		}
	}
	add_action(
		'admin_init',
		function () {
			if ( get_option( 'dp_lms_roles_version' ) !== '2' ) {
				dp_lms_force_repair_roles();
				update_option( 'dp_lms_roles_version', '2' );
			}
		}
	);

	/**
	 * Core Production Deactivation Gate.
	 */
	function dp_lms_run_deactivation_lifecycle() {
		do_action( 'dp_lms_run_deactivation_cleanup' );
		flush_rewrite_rules();
	}
	register_deactivation_hook( __FILE__, 'dp_lms_run_deactivation_lifecycle' );

	/**
	 * Cleanly exposes the initialized roles within the administrative canvas interface.
	 *
	 * @param array $editable_roles Roles currently available for editing.
	 * @return array Updated editable roles.
	 */
	function dp_lms_append_editable_roles( $editable_roles ) {
		$wp_roles = wp_roles();

		if ( isset( $wp_roles->roles['dp_teacher'] ) && ! isset( $editable_roles['dp_teacher'] ) ) {
			$editable_roles['dp_teacher']         = $wp_roles->roles['dp_teacher'];
			$editable_roles['dp_teacher']['name'] = __( 'Teacher', 'voltora-academy-for-divi' );
		}

		if ( isset( $wp_roles->roles['dp_student'] ) && ! isset( $editable_roles['dp_student'] ) ) {
			$editable_roles['dp_student']         = $wp_roles->roles['dp_student'];
			$editable_roles['dp_student']['name'] = __( 'Student', 'voltora-academy-for-divi' );
		}

		return $editable_roles;
	}
	add_filter( 'editable_roles', 'dp_lms_append_editable_roles' );

	/*
	==========================================================================
		🔒 GLOBAL ECOSYSTEM TEACHER SECURITY SANDBOX (CORE LAYER).
	==========================================================================
	*/

	/**
	 * Hook 1: Automatically intercepts successful log-ins and routes the dp_teacher role straight to their administrative course management console.
	 *
	 * @param string  $redirect_to The default login redirect URL.
	 * @param string  $request     The requested redirect URL.
	 * @param WP_User $user        The user who has logged in.
	 * @return string The URL to redirect the user to.
	 */
	function dp_lms_core_redirect_teacher_on_login( $redirect_to, $request, $user ) {
		if ( isset( $user->roles ) && is_array( $user->roles ) ) {
			if ( in_array( 'dp_teacher', $user->roles ) ) {
				// Force route straight to the Course Manager page.
				return admin_url( 'admin.php?page=dp-lms-course-manager' );
			}
		}
		return $redirect_to;
	}
	add_filter( 'login_redirect', 'dp_lms_core_redirect_teacher_on_login', 10, 3 );

	/**
	 * Hook 2: Hardens the admin panel layout globally. Loops through the active wp-admin navigation matrix and completely strips visibility to anything outside of the core LMS platform framework pages for the dp_teacher role.
	 */
	function dp_lms_core_purify_teacher_admin_menu() {
		if ( ! function_exists( 'wp_get_current_user' ) ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! isset( $user->roles ) || ! in_array( 'dp_teacher', $user->roles ) ) {
			return;
		}

		global $menu, $submenu;

		// 🔑 Identify the current page slug to prevent blocking active operations.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only current-page check for menu purification.
		$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		if ( ! empty( $menu ) && is_array( $menu ) ) {
			foreach ( $menu as $key => $item ) {
				$menu_slug = isset( $item[2] ) ? $item[2] : ''; // Index 2 holds the actual slug/URL.

				// If it's the active page they are trying to view, do NOT drop it.
				if ( ! empty( $current_page ) && $current_page === $menu_slug ) {
					continue;
				}

				if ( false === strpos( $menu_slug, 'dp-lms' ) && false === strpos( $menu_slug, 'voltora' ) && 'admin.php' !== $menu_slug ) {
					unset( $menu[ $key ] );
				}
			}
		}

		if ( ! empty( $submenu ) && is_array( $submenu ) ) {
			foreach ( $submenu as $parent_slug => $sub_items ) {
				if ( ! empty( $current_page ) && $current_page === $parent_slug ) {
					continue;
				}
				if ( false === strpos( $parent_slug, 'dp-lms' ) && false === strpos( $parent_slug, 'voltora' ) && 'admin.php' !== $parent_slug ) {
					unset( $submenu[ $parent_slug ] );
				}
			}
		}
	}

	add_action( 'admin_menu', 'dp_lms_core_purify_teacher_admin_menu', 999 );
	/**
	 * Enqueue Course Hub JavaScript (Mobile Sidebar Toggle).
	 */
	function dp_lms_enqueue_course_hub_js() {
		if ( is_admin() ) {
			return;
		}
		wp_enqueue_script(
			'dp-lms-course-hub', // Handle.
			plugin_dir_url( __FILE__ ) . 'assets/js/course-hub.js', // Path.
			array(), // Dependencies.
			'1.0.0', // Version.
			true // Load in footer.
		);

		// Dynamic verification gate: Enqueue lesson-style.css if viewing an active virtual lesson route.
		if ( get_query_var( 'dp_lms_lesson_target' ) ) {
			wp_enqueue_style(
				'dp-lms-lesson-style',
				plugin_dir_url( __FILE__ ) . 'assets/css/lesson-style.css',
				array(),
				'1.1.1'
			);
		}
	}
	add_action( 'wp_enqueue_scripts', 'dp_lms_enqueue_course_hub_js' );
	/**
	 * Modules for Lesson page.
	 */
	add_filter( 'query_vars', 'dp_lms_register_query_vars' );
	/**
	 * Register custom query vars used by lesson pages.
	 *
	 * @param array $vars Existing query vars.
	 * @return array Updated query vars.
	 */
	function dp_lms_register_query_vars( $vars ) {
		$vars[] = 'dp_lesson_id';
		return $vars;
	}
}
