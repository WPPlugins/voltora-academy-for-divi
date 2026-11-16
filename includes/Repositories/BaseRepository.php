<?php
/**
 * Base repository – Core abstraction for all database operations.
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core abstraction for database repositories.
 */
abstract class DP_LMS_BaseRepository {
	/**
	 * WordPress database abstraction object.
	 *
	 * @var wpdb
	 */
	protected $wpdb;

	/**
	 * Database table name.
	 *
	 * @var string
	 */
	protected $table_name;

	/**
	 * Object cache group name.
	 *
	 * @var string
	 */
	protected $cache_group = 'dp_lms_academy';

	/**
	 * Constructor sets up global database access.
	 */
	public function __construct() {
		global $wpdb;
		$this->wpdb = $wpdb;
	}

	/**
	 * Fetch data safely from the WordPress Object Cache.
	 *
	 * @param string $key Cache key.
	 * @return mixed|false
	 */
	protected function get_cache( $key ) {
		return wp_cache_get( $key, $this->cache_group );
	}

	/**
	 * Save data safely to the WordPress Object Cache.
	 *
	 * @param string $key    Cache key.
	 * @param mixed  $data   Data to cache.
	 * @param int    $expire Default is 0 (no expiration).
	 * @return bool
	 */
	protected function set_cache( $key, $data, $expire = 0 ) {
		return wp_cache_set( $key, $data, $this->cache_group, $expire );
	}

	/**
	 * Delete cached data from the WordPress Object Cache.
	 *
	 * @param string $key Cache key.
	 * @return bool
	 */
	protected function delete_cache( $key ) {
		return wp_cache_delete( $key, $this->cache_group );
	}
}
