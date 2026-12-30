<?php
/**
 * Course Repository – Production Data Access Engine
 *
 *  @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Strict Core Protection Guard.
}

/**
 * Class DP_LMS_CourseRepository
 *
 * Handles database abstraction layers for core LMS course entities using global prefixes.
 */
class DP_LMS_CourseRepository extends DP_LMS_BaseRepository {


	/**
	 * Setup core repository properties and table naming conventions.
	 */
	public function __construct() {
		parent::__construct();
		$this->table_name = $this->wpdb->prefix . 'dp_lms_courses';
	}

	/**
	 * Fetch a single course object securely matching its unique text slug.
	 *
	 * @param string $slug Unsanitized text URL routing slug.
	 * @return object|null Database record row result object or null if absent.
	 */
	public function get_course_by_slug( $slug ) {
		$slug = sanitize_title( $slug );
		if ( empty( $slug ) ) {
			return null;
		}

		$cache_key = 'dp_lms_course_slug_' . md5( $slug );
		$course    = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $course ) {
			// Alias the database engine locally to satisfy token mapping validation criteria.
			$wpdb_engine   = ! empty( $this->wpdb ) ? $this->wpdb : $GLOBALS['wpdb'];
			$enrollments_t = $wpdb_engine->prefix . 'dp_lms_enrollments';
			$categories_t  = $wpdb_engine->prefix . 'dp_lms_categories';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$course = $wpdb_engine->get_row(
				$wpdb_engine->prepare(
					'SELECT c.*, cat.name as cat_name, (SELECT COUNT(*) FROM %i WHERE course_id = c.id) as student_count FROM %i as c LEFT JOIN %i as cat ON c.category = cat.id WHERE c.slug = %s',
					$enrollments_t,
					$this->table_name,
					$categories_t,
					$slug
				)
			);
			// phpcs:enable

			if ( $course ) {
				// Save a backup of the authenticated database row container.
				$backup_raw_course = clone (object) $course;

				$filtered_course = apply_filters( 'dp_lms_get_course_hydration', $course );

				// Use the filtered course only if the filter returned an object.
				if ( ! empty( $filtered_course ) && is_object( $filtered_course ) ) {
					$course = $filtered_course;
				} else {
					$course = $backup_raw_course;
				}

				wp_cache_set( $cache_key, $course, 'voltora_academy', HOUR_IN_SECONDS );
			}
		}
		return ! empty( $course ) ? $course : null;
	}
	/**
	 * Fetch a single course object securely matching its identity primary key.
	 *
	 * @param int $course_id Unsanitized database record primary identification key.
	 * @return object|null Database record row result object or null if absent.
	 */
	public function get_course_by_id( $course_id ) {
		$course_id = absint( $course_id );
		if ( empty( $course_id ) ) {
			return null;
		}

		$cache_key = 'dp_lms_course_row_' . $course_id;
		$course    = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $course ) {
			$wpdb          = $this->wpdb;
			$enrollments_t = $wpdb->prefix . 'dp_lms_enrollments';
			$categories_t  = $wpdb->prefix . 'dp_lms_categories';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$course = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT c.*, cat.name as cat_name,
                    (SELECT COUNT(*) FROM %i WHERE course_id = c.id) as student_count
                    FROM %i as c
                    LEFT JOIN %i as cat ON c.category = cat.id
                    WHERE c.id = %d',
					$enrollments_t,
					$this->table_name,
					$categories_t,
					$course_id
				)
			);
			// phpcs:enable

			if ( $course ) {
				// Filter so extensions can add fields to the course object before it is cached.
				$course = apply_filters( 'dp_lms_get_course_hydration', $course );
				wp_cache_set( $cache_key, $course, 'voltora_academy', HOUR_IN_SECONDS );
			}
		}

		return $course ? $course : null;
	}

	/**
	 * Fetch all courses registered inside the system with relational analytical summaries.
	 *
	 * @return array Array containing fully hydrated course summary records.
	 */
	public function get_all_courses() {
		$cache_key = 'dp_lms_all_courses_list';
		$courses   = wp_cache_get( $cache_key, 'voltora_academy' );

		if ( false === $courses ) {
			$wpdb          = $this->wpdb;
			$enrollments_t = $wpdb->prefix . 'dp_lms_enrollments';
			$categories_t  = $wpdb->prefix . 'dp_lms_categories';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
			$courses = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT c.*, cat.name as cat_name,
                    (SELECT COUNT(*) FROM %i WHERE course_id = c.id) as student_count
                    FROM %i as c
                    LEFT JOIN %i as cat ON c.category = cat.id
                    ORDER BY c.title ASC',
					$enrollments_t,
					$this->table_name,
					$categories_t
				)
			);
			// phpcs:enable

			if ( is_array( $courses ) && ! empty( $courses ) ) {
				foreach ( $courses as &$course ) {
					$course = apply_filters( 'dp_lms_get_course_hydration', $course );
				}
			}

			wp_cache_set( $cache_key, $courses, 'voltora_academy', HOUR_IN_SECONDS );
		}

		return is_array( $courses ) ? $courses : array();
	}

	/**
	 * Inserts a brand new course record safely into the core ecosystem.
	 *
	 * @param array $data Explicitly mapped and structured data matrix parameters.
	 * @return int|false The newly created course identity record ID or false on failure.
	 */
	public function create_course( array $data ) {
		$sanitized = array(
			'title'               => sanitize_text_field( $data['title'] ?? '' ),
			'slug'                => sanitize_title( $data['slug'] ?? '' ),
			'category'            => intval( $data['category'] ?? 0 ),
			'teacher_id'          => intval( $data['teacher_id'] ?? 0 ),
			// Columns are NOT NULL: never write SQL NULL for blank admin dates.
			'available_date'      => ( empty( $data['available_date'] ) )
				? current_time( 'Y-m-d H:i:s' )
				: sanitize_text_field( $data['available_date'] ),
			'enrollment_deadline' => ( empty( $data['enrollment_deadline'] ) )
				? '2099-12-31 00:00:00'
				: sanitize_text_field( $data['enrollment_deadline'] ),
			'duration_days'       => intval( $data['duration_days'] ?? 0 ),
			'course_description'  => wp_kses_post( $data['course_description'] ?? $data['c_description'] ?? '' ),
		);

		$sanitized = apply_filters( 'dp_lms_create_course_sanitize_data', $sanitized, $data );

		if ( '' === $sanitized['slug'] ) {
			$sanitized['slug'] = sanitize_title( $sanitized['title'] );
		}
		$sanitized['slug'] = $this->assert_unique_slug( $sanitized['slug'] );

		$inserted = $this->wpdb->insert( $this->table_name, $sanitized );

		if ( false !== $inserted ) {
			$new_id = intval( $this->wpdb->insert_id );
			do_action( 'dp_lms_after_create_course', $new_id, $data );
			$this->purge_repository_cache();
			return $new_id;
		}

		return false;
	}

	/**
	 * Updates an existing course entry securely using explicit primary criteria boundaries.
	 *
	 * @param int   $course_id Target database record row primary reference validation key.
	 * @param array $data Dynamic update parameter array framework elements list.
	 * @return bool True if data mutation operations were captured successfully, false otherwise.
	 */
	public function update_course( $course_id, array $data ) {
		$course_id = absint( $course_id );
		if ( empty( $course_id ) ) {
			return false;
		}

		$sanitized = array();
		if ( isset( $data['title'] ) ) {
			$sanitized['title'] = sanitize_text_field( $data['title'] );
		}
		if ( isset( $data['slug'] ) && '' !== sanitize_title( $data['slug'] ) ) {
			$sanitized['slug'] = $this->assert_unique_slug( sanitize_title( $data['slug'] ), $course_id );
		}
		if ( isset( $data['category'] ) ) {
			$sanitized['category'] = intval( $data['category'] );
		}
		if ( isset( $data['teacher_id'] ) ) {
			$sanitized['teacher_id'] = intval( $data['teacher_id'] );
		}
		if ( isset( $data['available_date'] ) ) {
			$sanitized['available_date'] = empty( $data['available_date'] ) ? null : sanitize_text_field( $data['available_date'] );
		}
		if ( isset( $data['enrollment_deadline'] ) ) {
			// Column is NOT NULL: blank admin input → open-ended sentinel, not SQL NULL.
			$sanitized['enrollment_deadline'] = ( '' === trim( (string) $data['enrollment_deadline'] ) )
				? '2099-12-31 00:00:00'
				: sanitize_text_field( $data['enrollment_deadline'] );
		}
		if ( isset( $data['duration_days'] ) ) {
			$sanitized['duration_days'] = intval( $data['duration_days'] );
		}
		if ( isset( $data['course_description'] ) || isset( $data['c_description'] ) ) {
			$sanitized['course_description'] = wp_kses_post(
				$data['course_description'] ?? $data['c_description'] ?? ''
			);
		}

		$sanitized = apply_filters( 'dp_lms_update_course_sanitize_data', $sanitized, $data, $course_id );

		if ( empty( $sanitized ) ) {
			return false;
		}

		$updated = $this->wpdb->update(
			$this->table_name,
			$sanitized,
			array( 'id' => $course_id ),
			null,
			array( '%d' )
		);

		if ( false !== $updated ) {
			wp_cache_delete( 'dp_lms_course_row_' . $course_id, 'voltora_academy' );
			do_action( 'dp_lms_after_update_course', $course_id, $data, $sanitized );
			$this->purge_repository_cache();
			return true;
		}

		return false;
	}

	/**
	 * Permanently deletes a course and cascades down to clean all children modules.
	 *
	 * @param int $course_id Target identification parameter reference metric.
	 * @return bool True if deep table clearing actions executed cleanly, false otherwise.
	 */
	public function delete_course( $course_id ) {
		$course_id = absint( $course_id );
		if ( empty( $course_id ) ) {
			return false;
		}

		$wpdb          = $this->wpdb;
		$modules_t     = $wpdb->prefix . 'dp_lms_modules';
		$enrollments_t = $wpdb->prefix . 'dp_lms_enrollments';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- WP 6.2+ identifier placeholder.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE course_id = %d', $modules_t, $course_id ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE course_id = %d', $enrollments_t, $course_id ) );

		// Execution trigger to unload items in external files.
		do_action( 'dp_lms_delete_course_cascade', $course_id );

		$deleted = $wpdb->delete( $this->table_name, array( 'id' => $course_id ), array( '%d' ) );
		// phpcs:enable

		if ( $deleted ) {
			wp_cache_delete( 'dp_lms_course_row_' . $course_id, 'voltora_academy' );
			$this->purge_repository_cache();
			return true;
		}

		return false;
	}

	/**
	 * Clone a course (including all modules and quiz questions).
	 * Enrollments and grades are intentionally NOT copied.
	 *
	 * @param int $course_id Source course ID.
	 * @return int|false New course ID on success, false on failure.
	 */
	public function clone_course( $course_id ) {
		$course_id = absint( $course_id );
		if ( $course_id <= 0 ) {
			return false;
		}

		$original = $this->get_course_by_id( $course_id );
		if ( ! $original ) {
			return false;
		}

		// Build data for the new course.
		$new_data = array(
			'title'               => 'Copy of ' . $original->title,
			'slug'                => sanitize_title( 'copy-of-' . $original->slug ),
			'category'            => intval( $original->category ?? 0 ),
			'teacher_id'          => intval( $original->teacher_id ?? 0 ),
			'course_description'  => $original->course_description ?? '',
			'available_date'      => $original->available_date ?? null,
			'enrollment_deadline' => $original->enrollment_deadline ?? null,
			'duration_days'       => intval( $original->duration_days ?? 0 ),

		);

		$new_course_id = $this->create_course( $new_data );
		if ( ! $new_course_id ) {
			return false;
		}

		// Clone modules + questions.
		if ( class_exists( 'DP_LMS_ModuleRepository' ) ) {
			$module_repo = new DP_LMS_ModuleRepository();
			$modules     = method_exists( $module_repo, 'get_modules_by_course' )
				? $module_repo->get_modules_by_course( $course_id )
				: array();

			if ( is_array( $modules ) ) {
				foreach ( $modules as $mod ) {
					$mod = (object) $mod;

					$module_payload = array(
						'course_id'  => $new_course_id,
						'title'      => $mod->title ?? '',
						'slug'       => sanitize_title( ( $mod->slug ?? 'module' ) . '-copy' ),
						'type'       => $mod->type ?? 'document',
						'content'    => $mod->content ?? '',
						'url'        => $mod->url ?? '',
						'sort_order' => intval( $mod->sort_order ?? 0 ),
					);

					$new_module_id = 0;
					if ( method_exists( $module_repo, 'create_module' ) ) {
						$new_module_id = $module_repo->create_module( $module_payload );
					}

					// Clone questions if this is a quiz module.
					if ( $new_module_id && class_exists( 'DP_LMS_QuestionRepository' ) && in_array( ( $mod->type ?? '' ), array( 'interactive_quiz', 'quiz' ), true ) ) {
						$q_repo    = new DP_LMS_QuestionRepository();
						$questions = array();

						if ( method_exists( $q_repo, 'get_questions_by_quiz' ) ) {
							$questions = $q_repo->get_questions_by_quiz( $mod->id );
						} elseif ( method_exists( $q_repo, 'get_questions_by_module' ) ) {
							$questions = $q_repo->get_questions_by_module( $mod->id );
						}

						if ( is_array( $questions ) && method_exists( $q_repo, 'create_question' ) ) {
							foreach ( $questions as $q ) {
								$q         = (object) $q;
								$q_payload = array(
									'module_id'      => $new_module_id,
									'question_text'  => $q->question_text ?? '',
									'question_type'  => $q->question_type ?? 'single_choice',
									'options'        => $q->options ?? '',
									'correct_answer' => $q->correct_answer ?? '',
								);
								$q_repo->create_question( $q_payload );
							}
						}
					}
				}
			}
		}

		$this->purge_repository_cache();
		return $new_course_id;
	}

	/**
	 * Protects course url routes by forcing strict slug uniqueness configurations.
	 *
	 * @param string $slug       Requested course slug.
	 * @param int    $exclude_id Course ID to exclude from the uniqueness check.
	 * @return string A unique sanitized course slug.
	 */
	public function assert_unique_slug( $slug, $exclude_id = 0 ) {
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

	/**
	 * Clear high-level repository lookup list transients securely upon save changes.
	 */
	public function purge_repository_cache() {
		wp_cache_delete( 'dp_lms_all_courses_list', 'voltora_academy' );
		// Force dynamic execution layers to bust transient references on state changes.
		wp_cache_incr( 'dp_lms_course_cache_version' );
	}
	/**
	 * Whether the course delivery window is still open.
	 * Window = available_date + duration_days. Missing date or non-positive duration => open.
	 *
	 * @param object|array $course Course row or array with optional available_date, duration_days.
	 * @return bool
	 */
	public function is_delivery_window_open( $course ): bool {
		if ( is_array( $course ) ) {
			$course = (object) $course;
		}
		if ( ! is_object( $course ) ) {
			return false;
		}

		$duration  = isset( $course->duration_days ) ? (int) $course->duration_days : 0;
		$available = isset( $course->available_date ) ? trim( (string) $course->available_date ) : '';

		if ( $duration <= 0 || '' === $available || '0000-00-00' === $available ) {
			return true;
		}

		$start = strtotime( $available );
		if ( false === $start ) {
			return true;
		}

		$end = strtotime( '+' . $duration . ' days', $start );
		$now = strtotime( current_time( 'Y-m-d' ) );

		return false !== $end && $end >= $now;
	}
}
