<?php
/**
 * Cache management for XML sitemaps
 *
 * @package EasyXMLSitemap
 */

namespace EasyXMLSitemap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache class - stores generated sitemap XML in transients.
 *
 * Invalidation uses a version number that is part of every cache key. Bumping the
 * version makes all previous entries unreachable (they expire on their own), which
 * works with and without a persistent object cache and needs no direct SQL.
 */
class Cache {

	const CACHE_PREFIX   = 'easy_xml_sitemap_';
	const VERSION_OPTION = 'easy_xml_sitemap_cache_ver';

	/**
	 * Whether the version was already bumped in this request.
	 *
	 * @var bool
	 */
	private static $bumped = false;

	/**
	 * Get cached sitemap XML.
	 *
	 * @param string $sitemap_type Cache identifier.
	 * @return string|false
	 */
	public static function get( $sitemap_type ) {
		return get_transient( self::get_cache_key( $sitemap_type ) );
	}

	/**
	 * Store sitemap XML in cache.
	 *
	 * @param string $sitemap_type Cache identifier.
	 * @param string $xml_content  XML content.
	 * @return bool
	 */
	public static function set( $sitemap_type, $xml_content ) {
		return set_transient( self::get_cache_key( $sitemap_type ), $xml_content, self::get_cache_duration() );
	}

	/**
	 * Clear cache for one identifier.
	 *
	 * @param string $sitemap_type Cache identifier.
	 * @return bool
	 */
	public static function clear( $sitemap_type ) {
		return delete_transient( self::get_cache_key( $sitemap_type ) );
	}

	/**
	 * Invalidate every cached sitemap.
	 *
	 * @return void
	 */
	public static function clear_all() {
		if ( self::$bumped ) {
			return;
		}
		self::$bumped = true;

		update_option( self::VERSION_OPTION, (string) microtime( true ), false );
	}

	/**
	 * Current cache version.
	 *
	 * @return string
	 */
	private static function get_version() {
		$version = get_option( self::VERSION_OPTION, '' );
		if ( '' === $version ) {
			$version = '1';
		}
		return substr( md5( (string) $version ), 0, 8 );
	}

	/**
	 * Cache duration in seconds.
	 *
	 * @return int
	 */
	private static function get_cache_duration() {
		$settings = get_option( 'easy_xml_sitemap_settings', array() );
		$duration = isset( $settings['cache_duration'] ) ? absint( $settings['cache_duration'] ) : 3600;
		$duration = max( 60, min( $duration, 604800 ) );

		/**
		 * Filter cache duration.
		 *
		 * @param int $duration Cache duration in seconds.
		 */
		return (int) apply_filters( 'easy_xml_sitemap_cache_duration', $duration );
	}

	/**
	 * Build the transient key.
	 *
	 * @param string $sitemap_type Cache identifier.
	 * @return string
	 */
	private static function get_cache_key( $sitemap_type ) {
		$type = sanitize_key( $sitemap_type );
		if ( strlen( $type ) > 80 ) {
			$type = md5( $type );
		}
		return self::CACHE_PREFIX . self::get_version() . '_' . $type;
	}

	/**
	 * Register invalidation hooks.
	 */
	public static function init_invalidation_hooks() {
		add_action( 'save_post', array( __CLASS__, 'invalidate_on_post_change' ), 10, 1 );
		add_action( 'delete_post', array( __CLASS__, 'invalidate_on_post_change' ), 10, 1 );
		add_action( 'wp_trash_post', array( __CLASS__, 'invalidate_on_post_change' ), 10, 1 );
		add_action( 'untrash_post', array( __CLASS__, 'invalidate_on_post_change' ), 10, 1 );

		add_action( 'created_term', array( __CLASS__, 'invalidate_on_term_change' ), 10, 0 );
		add_action( 'edited_term', array( __CLASS__, 'invalidate_on_term_change' ), 10, 0 );
		add_action( 'delete_term', array( __CLASS__, 'invalidate_on_term_change' ), 10, 0 );

		add_action( 'added_post_meta', array( __CLASS__, 'invalidate_on_meta_change' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'invalidate_on_meta_change' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'invalidate_on_meta_change' ), 10, 3 );
	}

	/**
	 * Invalidate when a public post changes.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function invalidate_on_post_change( $post_id ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		$post_type = get_post_type( $post_id );
		if ( ! $post_type || ! is_post_type_viewable( $post_type ) ) {
			return;
		}

		self::clear_all();
	}

	/**
	 * Invalidate when a term changes.
	 */
	public static function invalidate_on_term_change() {
		self::clear_all();
	}

	/**
	 * Invalidate when the exclusion flag changes.
	 *
	 * @param int    $meta_id  Meta ID.
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Meta key.
	 */
	public static function invalidate_on_meta_change( $meta_id, $post_id, $meta_key ) {
		if ( Post_Meta::META_KEY === $meta_key ) {
			self::clear_all();
		}
	}
}

Cache::init_invalidation_hooks();
