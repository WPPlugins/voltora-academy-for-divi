<?php
/**
 * Module Repository – Handles all module-specific database tracking operations.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

require_once plugin_dir_path( __FILE__ ) . 'BaseRepository.php';

/**
 * Repository for module-specific database tracking operations.
 */
class DP_LMS_ModuleRepository extends DP_LMS_BaseRepository {


	/**
	 * Setup core module repository properties and table naming conventions.
	 */
	public function __construct() {
		parent::__construct();
		$this->table_name = $this->wpdb->prefix . 'dp_lms_modules';
	}

	/**
	 * Fetch all modules linked to a specific parent course.
	 *
	 * @param int $course_id The primary identification key of the parent course.
	 * @return array Mapped multi-dimensional collection array of curriculum objects.
	 */
	public function get_modules_by_course( $course_id ) {
		$course_id = intval( $course_id );
		if ( empty( $course_id ) ) {
			return array();
		}

		$cache_key = 'dp_lms_course_modules_' . $course_id;
		$modules   = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $modules ) {
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$modules = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE course_id = %d ORDER BY sort_order ASC, id ASC',
					$this->table_name,
					$course_id
				)
			);
            // phpcs:enable

			wp_cache_set( $cache_key, $modules, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $modules ) ? $modules : array();
	}
	/**
	 * Create a brand new lesson module or interactive quiz record safely.
	 *
	 * @param array $data Sanitized input matrix array items received from controllers.
	 * @return int|false The newly assigned primary key row ID, or false on operation error.
	 */
	public function create_module( array $data ) {
		$course_id = isset( $data['course_id'] ) ? intval( $data['course_id'] ) : 0;
		if ( empty( $course_id ) ) {
			return false;
		}

		$type = sanitize_key( $data['type'] ?? 'document' );
		$slug = sanitize_title( $data['slug'] ?? '' );

		// Failsafe generation: Hydrate slug from title if left completely blank.
		if ( empty( $slug ) ) {
			$slug = sanitize_title( $data['title'] ?? '' );
		}

		// Programmatic Guard: Force quiz/test namespace matching pattern criteria.
		if ( 'interactive_quiz' === $type ) {
			if ( false === strpos( $slug, 'quiz' ) && false === strpos( $slug, 'test' ) ) {
				$slug .= '-quiz';
			}
		}

		// Run relational uniqueness evaluation loop across the module table namespace.
		$slug = $this->assert_unique_module_slug( $slug );

		$sanitized = array(
			'course_id'  => $course_id,
			'title'      => sanitize_text_field( $data['title'] ?? '' ),
			'slug'       => $slug,
			'type'       => $type,
			'url'        => isset( $data['url'] ) ? esc_url_raw( $data['url'] ) : null,
			'content'    => isset( $data['content'] ) ? wp_kses_post( $data['content'] ) : null,
			'sort_order' => isset( $data['sort_order'] ) ? intval( $data['sort_order'] ) : 0,
		);

		$wpdb = $this->wpdb;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert( $this->table_name, $sanitized );

		if ( false !== $inserted ) {
			$new_id = intval( $wpdb->insert_id );
            // phpcs:enable
			$this->purge_module_cache( $course_id, $sanitized['slug'] );
			return $new_id;
		}

		// phpcs:enable
		return false;
	}
	/**
	 * Delete a single module and cascade cache purges down to invalidate dependent listing summaries.
	 *
	 * @param int $module_id The target primary identifier key matching the module row.
	 * @return bool True if row extraction and deletion processes execute cleanly, false otherwise.
	 */
	public function delete_module( $module_id ) {
		$module_id = intval( $module_id );
		if ( empty( $module_id ) ) {
			return false;
		}

		$wpdb = $this->wpdb;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		// Pull parent contextual information first to avoid leaving orphan front-end transients.
		$module = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT course_id, slug FROM %i WHERE id = %d LIMIT 1',
				$this->table_name,
				$module_id
			)
		);

		if ( ! $module ) {
            // phpcs:enable
			return false;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( $this->table_name, array( 'id' => $module_id ), array( '%d' ) );
        // phpcs:enable

		if ( $deleted ) {
			$this->purge_module_cache( intval( $module->course_id ), $module->slug );
			return true;
		}

		return false;
	}
	/**
	 * Retrieve a single module or lesson record safely by its slug identifier for front-facing portal layouts.
	 *
	 * @param string $slug Unique URL route item identifier token string.
	 * @return object|null database result row module entity mapping object, or null if missing.
	 */
	public function get_module_by_slug( $slug ) {
		$slug = sanitize_title( $slug );
		if ( empty( $slug ) ) {
			return null;
		}

		$cache_key = 'dp_lms_mod_slug_' . $slug;
		$module    = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $module ) {
			$wpdb          = $this->wpdb;
			$courses_table = $wpdb->prefix . 'dp_lms_courses';

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$module = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT m.*, c.title as course_title, c.slug as course_slug
                    FROM %i m
                    INNER JOIN %i c ON m.course_id = c.id
                    WHERE m.slug = %s LIMIT 1',
					$this->table_name,
					$courses_table,
					$slug
				)
			);
            // phpcs:enable

			if ( $module ) {
				wp_cache_set( $cache_key, $module, 'voltora_academy', HOUR_IN_SECONDS );
			}
		}

		return $module ? $module : null;
	}
	/**
	 * Retrieve a single module record securely by its numeric primary key row ID.
	 *
	 * @param int $module_id The numeric database primary identifier key.
	 * @return object|null Database result row module entity mapping object, or null if missing.
	 */
	public function get_module_by_id( $module_id ) {
		$module_id = absint( $module_id );
		if ( empty( $module_id ) ) {
			return null;
		}

		$cache_key = 'dp_lms_mod_id_' . $module_id;
		$module    = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $module ) {
			$wpdb          = $this->wpdb;
			$courses_table = $wpdb->prefix . 'dp_lms_courses';

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$module = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT m.*, c.title as course_title, c.slug as course_slug
                    FROM %i m
                    INNER JOIN %i c ON m.course_id = c.id
                    WHERE m.id = %d LIMIT 1',
					$this->table_name,
					$courses_table,
					$module_id
				)
			);
            // phpcs:enable

			if ( $module ) {
				wp_cache_set( $cache_key, $module, 'voltora_academy', HOUR_IN_SECONDS );
			}
		}

		return $module ? $module : null;
	}
	/**
	 * Evict operational transients and layout cache fragments seamlessly upon data mutation.
	 *
	 * @param int    $course_id Parent course link key tracking pointer.
	 * @param string $slug      Module matching route configuration string marker.
	 */
	private function purge_module_cache( $course_id, $slug = '' ) {
		wp_cache_delete(
			'dp_lms_course_modules_' . intval( $course_id ),
			'voltora_academy'
		);
		if ( ! empty( $slug ) ) {
			wp_cache_delete(
				'dp_lms_mod_slug_' . sanitize_title( $slug ),
				'voltora_academy'
			);
		}
	}

	/**
	 * Prevents module routing collisions by forcing strict table-level slug uniqueness.
	 *
	 * @param string $slug Unique URL route item identifier token string.
	 * @param int    $exclude_id Optional row identification key to bypass during updates.
	 * @return string Checked and incremented clean unique module slug string.
	 */
	private function assert_unique_module_slug( $slug, $exclude_id = 0 ) {
		$slug       = sanitize_title( $slug );
		$exclude_id = absint( $exclude_id );
		$original   = $slug;
		$suffix     = 1;

		$wpdb = $this->wpdb;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		while ( true ) {
			if ( $exclude_id > 0 ) {
				$check = $wpdb->get_var(
					$wpdb->prepare(
						'SELECT COUNT(*) FROM %i WHERE slug = %s AND id != %d',
						$this->table_name,
						$slug,
						$exclude_id
					)
				);
			} else {
				$check = $wpdb->get_var(
					$wpdb->prepare(
						'SELECT COUNT(*) FROM %i WHERE slug = %s',
						$this->table_name,
						$slug
					)
				);
			}

			if ( 0 === (int) $check ) {
				break;
			}

			$slug = $original . '-' . $suffix;
			++$suffix;
		}
		// phpcs:enable
		return $slug;
	}
}
