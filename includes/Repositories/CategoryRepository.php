<?php
/**
 * Category Repository – Handles nested category infrastructure and dropdown rendering matrices.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'BaseRepository.php';

/**
 * Repository for hierarchical LMS categories.
 */
class DP_LMS_CategoryRepository extends DP_LMS_BaseRepository {


	/**
	 * Constructor setup matching table definitions.
	 */
	public function __construct() {
		parent::__construct();
		$this->table_name = $this->wpdb->prefix . 'dp_lms_categories';
	}

	/**
	 * Fetch a completely flattened array tree of hierarchical elements.
	 *
	 * @param int $parent_id Root level evaluation point default 0.
	 * @param int $depth Structural indentation generation index track.
	 * @return array Multi-dimensional layout mapped row options array.
	 */
	public function get_category_tree( $parent_id = 0, $depth = 0 ) {
		// Prevent recursion stack overflow out of bounds protection.
		if ( $depth > 10 ) {
			return array();
		}

		$cache_key = 'category_tree_parent_' . intval( $parent_id );
		$tree      = $this->get_cache( $cache_key );

		if ( false === $tree ) {
			// Alias the database engine locally to satisfy token mapping validation criteria.
			$wpdb = $this->wpdb;

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE parent_id = %d ORDER BY name ASC',
					$this->table_name,
					$parent_id
				)
			);
            // phpcs:enable

			$tree = array();
			if ( ! empty( $results ) ) {
				foreach ( $results as $row ) {
					$row->depth = $depth;
					$tree[]     = $row;

					// Recursively compile nested children.
					$children = $this->get_category_tree( $row->id, $depth + 1 );
					if ( ! empty( $children ) ) {
						$tree = array_merge( $tree, $children );
					}
				}
			}
			$this->set_cache( $cache_key, $tree, HOUR_IN_SECONDS );
		}

		return $tree;
	}
	/**
	 * Render clear option tags matching nested alignment depth indents.
	 *
	 * @param int $selected_id Currently configured option criteria key.
	 * @return string Safe, pre-escaped administrative select markup options string.
	 */
	public function render_category_options_markup( $selected_id = 0 ) {
		$categories = $this->get_category_tree( 0, 0 );
		$output     = '';

		if ( empty( $categories ) ) {
			return '<option value="0">' . esc_html__( 'No Categories Configured', 'voltora-academy-for-divi' ) . '</option>';
		}

		foreach ( $categories as $cat ) {
			// Generate standard text indentation character rows mapping hierarchical visual elements.
			$indent   = str_repeat( '&nbsp;&nbsp;', intval( $cat->depth ) );
			$prefix   = ( intval( $cat->depth ) > 0 ) ? '— ' : '';
			$is_match = ( intval( $selected_id ) === intval( $cat->id ) );

			$output .= sprintf(
				'<option value="%1$d" %2$s>%3$s%4$s%5$s</option>',
				intval( $cat->id ),
				selected( $is_match, true, false ),
				$indent,
				esc_html( $prefix ),
				esc_html( $cat->name )
			);
		}

		return $output;
	}

	/**
	 * Flush structural categories caching parameters smoothly upon write alterations.
	 */
	public function purge_category_cache() {
		$wpdb = $this->wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "DELETE FROM {$wpdb->prefix}options WHERE option_name LIKE '_transient_dp_lms_category_tree_parent_%'" );
		$wpdb->query( "DELETE FROM {$wpdb->prefix}options WHERE option_name LIKE '_transient_timeout_dp_lms_category_tree_parent_%'" );
		// phpcs:enable
	}
	/**
	 * Fetch all categories registered inside the database framework.
	 *
	 * @return array Array containing category record rows.
	 */
	public function get_all_categories(): array {
		$wpdb  = $this->wpdb;
		$table = $wpdb->prefix . 'dp_lms_categories';
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i ORDER BY name ASC',
				$table
			)
		);
        // phpcs:enable
		return is_array( $results ) ? $results : array();
	}
	/**
	 * Inserts a brand new course category safely into the framework tracking tables.
	 * Explicitly forces string and structural fallbacks to satisfy strict MySQL production environments.
	 *
	 * @param array $data Explicitly mapped data payload matrix from the validation router.
	 * @return int|false The newly written row identifier key or false on failure.
	 */
	public function create_category( array $data ) {

		// Secure and isolate the incoming string entries defensively.
		$name = isset( $data['name'] ) ? sanitize_text_field( trim( $data['name'] ) ) : '';

		// If name is entirely unpopulated or drops out, abort immediately with zero raw DB failure.
		if ( empty( $name ) ) {
			return false;
		}

		$parent_id = isset( $data['parent_id'] ) ? absint( $data['parent_id'] ) : 0;
		$base_slug = isset( $data['slug'] ) ? sanitize_title( $data['slug'] ) : '';

		if ( empty( $base_slug ) ) {
			$base_slug = sanitize_title( $name );
		}

		// Fallback emergency boundary token if titles generate absolute blank characters.
		if ( empty( $base_slug ) ) {
			$base_slug = 'category';
		}

		$slug   = $base_slug;
		$suffix = 1;
		$wpdb   = $this->wpdb;
		$table  = $wpdb->prefix . 'dp_lms_categories';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		// Anti-Collision Loop: Enforces strict unique slug requirements natively.
		while ( true ) {
			$collision_count = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE slug = %s',
					$table,
					$slug
				)
			);

			if ( 0 === intval( $collision_count ) ) {
				break;
			}

			$slug = $base_slug . '-' . $suffix;
			++$suffix;
		}

		// Execute strict data insertion format maps.
		$inserted = $wpdb->insert(
			$table,
			array(
				'name'      => $name,
				'slug'      => $slug,
				'parent_id' => $parent_id,
			),
			array(
				'%s', // Format string boundary token map for name.
				'%s', // Format string boundary token map for slug.
				'%d', // Format integer boundary token map for parent_id.
			)
		);

		if ( false !== $inserted ) {
			wp_cache_delete( 'dp_lms_all_categories_list', 'voltora_academy' );
			$insert_id = intval( $wpdb->insert_id );
			// phpcs:enable
			return $insert_id;
		}

		// phpcs:enable
		return false;
	}
	/**
	 * Modifies an existing category record securely inside the tracking framework.
	 *
	 * @param int   $cat_id  The unique category row database identifier.
	 * @param array $payload Sanitized data payload tracking name and parent alignments.
	 * @return bool True if rows were successfully altered, false otherwise.
	 */
	public function update_category( int $cat_id, array $payload ): bool {
		$name = isset( $payload['name'] ) ? sanitize_text_field( trim( $payload['name'] ) ) : '';
		if ( empty( $name ) || ! $cat_id ) {
			return false;
		}

		$parent_id = isset( $payload['parent_id'] ) ? absint( $payload['parent_id'] ) : 0;
		$slug      = sanitize_title( $name );
		$wpdb      = $this->wpdb;
		$table     = $wpdb->prefix . 'dp_lms_categories';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		// Defensive Check: Ensure we don't cause duplicate keys on self-updates.
		$check_collision = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE slug = %s AND id != %d',
				$table,
				$slug,
				$cat_id
			)
		);

		if ( intval( $check_collision ) > 0 ) {
			$slug = $slug . '-' . $cat_id;
		}

		$updated = $wpdb->update(
			$table,
			array(
				'name'      => $name,
				'slug'      => $slug,
				'parent_id' => $parent_id,
			),
			array( 'id' => $cat_id ),
			array( '%s', '%s', '%d' ),
			array( '%d' )
		);

		// phpcs:enable
		if ( false !== $updated ) {
			wp_cache_delete( 'dp_lms_all_categories_list', 'voltora_academy' );
			return true;
		}

		return false;
	}
	/**
	 * Purges a category record row from the system database.
	 * Automatically handles dynamic fallbacks for children items.
	 *
	 * @param int $cat_id The target category identifier key to delete.
	 * @return bool True on execution success, false on database drops.
	 */
	public function delete_category( int $cat_id ): bool {
		if ( ! $cat_id || 1 === $cat_id ) {
			return false; // Safety: Never delete row 1 (General Default Fallback context).
		}

		$wpdb  = $this->wpdb;
		$table = $wpdb->prefix . 'dp_lms_categories';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// Dynamic Mitigation Pass: Reassign sub-children layout items to General (1).
		$wpdb->update(
			$table,
			array( 'parent_id' => 1 ),
			array( 'parent_id' => $cat_id ),
			array( '%d' ),
			array( '%d' )
		);

		// Also shift orphan courses seamlessly back into General category matrix space.
		$wpdb->update(
			$wpdb->prefix . 'dp_lms_courses',
			array( 'category' => 1 ),
			array( 'category' => $cat_id ),
			array( '%d' ),
			array( '%d' )
		);

		// Perform row deletion pass.
		$deleted = $wpdb->delete(
			$table,
			array( 'id' => $cat_id ),
			array( '%d' )
		);

		// phpcs:enable
		if ( false !== $deleted ) {
			wp_cache_delete( 'dp_lms_all_categories_list', 'voltora_academy' );
			return true;
		}

		return false;
	}
}
