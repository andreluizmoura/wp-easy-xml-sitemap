<?php
/**
 * Plugin Name:       Easy XML Sitemap
 * Plugin URI:        https://wordpress.andremoura.com
 * Description:       Lightweight, modular XML sitemap generator with custom post type support, image/video sitemaps, sitemap index, stats, WP-CLI, and robots.txt integration.
 * Version:           2.2.0
 * Author:            André Moura
 * Author URI:        https://www.andremoura.com
 * Text Domain:       easy-xml-sitemap
 * Requires at least: 6.0
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package EasyXMLSitemap
 */

namespace EasyXMLSitemap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class.
 */
final class Easy_XML_Sitemap {

	/**
	 * Singleton instance.
	 *
	 * @var Easy_XML_Sitemap|null
	 */
	private static $instance = null;

	const VERSION        = '2.2.0';
	const OPTION_NAME    = 'easy_xml_sitemap_settings';
	const STATS_NAME     = 'easy_xml_sitemap_stats';
	const VERSION_OPTION = 'easy_xml_sitemap_version';

	const PLUGIN_FILE = __FILE__;

	/**
	 * Get singleton.
	 *
	 * @return Easy_XML_Sitemap
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->define_constants();
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Define plugin constants.
	 */
	private function define_constants() {
		if ( ! defined( 'EASY_XML_SITEMAP_VERSION' ) ) {
			define( 'EASY_XML_SITEMAP_VERSION', self::VERSION );
		}
		if ( ! defined( 'EASY_XML_SITEMAP_FILE' ) ) {
			define( 'EASY_XML_SITEMAP_FILE', self::PLUGIN_FILE );
		}
		if ( ! defined( 'EASY_XML_SITEMAP_PATH' ) ) {
			define( 'EASY_XML_SITEMAP_PATH', plugin_dir_path( self::PLUGIN_FILE ) );
		}
		if ( ! defined( 'EASY_XML_SITEMAP_URL' ) ) {
			define( 'EASY_XML_SITEMAP_URL', plugin_dir_url( self::PLUGIN_FILE ) );
		}
	}

	/**
	 * Load class files.
	 */
	private function load_dependencies() {
		require_once EASY_XML_SITEMAP_PATH . 'inc/class-cache.php';
		require_once EASY_XML_SITEMAP_PATH . 'inc/class-post-meta.php';
		require_once EASY_XML_SITEMAP_PATH . 'inc/class-sitemap-controller.php';
		require_once EASY_XML_SITEMAP_PATH . 'inc/class-xml-renderer.php';
		require_once EASY_XML_SITEMAP_PATH . 'inc/class-admin-settings.php';

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once EASY_XML_SITEMAP_PATH . 'inc/class-cli.php';
		}
	}

	/**
	 * Register hooks.
	 */
	private function init_hooks() {
		// This plugin replaces the WordPress core sitemap.
		add_filter( 'wp_sitemaps_enabled', '__return_false', 9999 );

		// Redirect /wp-sitemap.xml to our sitemap.
		add_action( 'template_redirect', array( $this, 'redirect_native_sitemap' ), 0 );

		// Priority 0: the controller registers its rewrite rules on init priority 1.
		add_action( 'init', array( $this, 'init_components' ), 0 );
		add_action( 'init', array( $this, 'maybe_upgrade' ), 20 );

		register_activation_hook( EASY_XML_SITEMAP_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( EASY_XML_SITEMAP_FILE, array( $this, 'deactivate' ) );

		add_filter( 'robots_txt', array( $this, 'add_robots_sitemap' ), 10, 2 );

		// Internal actions used by WP-CLI.
		add_action( 'easy_xml_sitemap_regenerate', array( $this, 'regenerate' ) );
		add_action( 'easy_xml_sitemap_clear_cache', array( $this, 'clear_cache' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'easy-sitemap', __NAMESPACE__ . '\\CLI' );
		}
	}

	/**
	 * Boot components.
	 */
	public function init_components() {
		Sitemap_Controller::get_instance();
		Post_Meta::get_instance();
		Admin_Settings::get_instance();
	}

	/**
	 * Redirect the core sitemap URL to this plugin's sitemap.
	 */
	public function redirect_native_sitemap() {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );

		if ( false !== strpos( $request_uri, 'wp-sitemap.xml' ) ) {
			wp_safe_redirect( home_url( '/sitemap.xml' ), 301 );
			exit;
		}
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function get_default_settings() {
		return array(
			'enable_posts'       => true,
			'posts_organization' => 'single',
			'enable_pages'       => true,
			'enable_categories'  => true,
			'enable_tags'        => true,
			'enable_news'        => false,
			'enable_general'     => true,
			'add_to_robots'      => true,
			'cache_duration'     => 3600,
			'include_images'     => true,
			'include_videos'     => false,
			'post_types'         => array(
				'post' => true,
				'page' => true,
			),
		);
	}

	/**
	 * Run one-time upgrade tasks when the stored version differs from the code version.
	 */
	public function maybe_upgrade() {
		$stored = get_option( self::VERSION_OPTION, '' );
		if ( self::VERSION === $stored ) {
			return;
		}

		// 2.2.0: the search engine "ping" feature was removed (Google and Bing endpoints no longer work).
		wp_clear_scheduled_hook( 'easy_xml_sitemap_do_ping' );

		$settings = get_option( self::OPTION_NAME, array() );
		if ( is_array( $settings ) ) {
			$old_keys = array( 'auto_ping', 'ping_google', 'ping_bing', 'ping_debounce_min' );
			$changed  = false;
			foreach ( $old_keys as $key ) {
				if ( array_key_exists( $key, $settings ) ) {
					unset( $settings[ $key ] );
					$changed = true;
				}
			}
			if ( $changed ) {
				update_option( self::OPTION_NAME, $settings );
			}
		}

		Cache::clear_all();
		flush_rewrite_rules();

		update_option( self::VERSION_OPTION, self::VERSION );
	}

	/**
	 * Plugin activation.
	 */
	public function activate() {
		Sitemap_Controller::get_instance()->register_rewrite_rules();

		$defaults = self::get_default_settings();
		$existing = get_option( self::OPTION_NAME, array() );
		if ( empty( $existing ) || ! is_array( $existing ) ) {
			update_option( self::OPTION_NAME, $defaults );
		} else {
			// Merge new defaults without overwriting existing values.
			update_option( self::OPTION_NAME, array_merge( $defaults, $existing ) );
		}

		if ( ! get_option( self::STATS_NAME, false ) ) {
			add_option(
				self::STATS_NAME,
				array(
					'hits_total'      => 0,
					'hits_by_type'    => array(),
					'last_generated'  => '',
					'last_gen_time'   => 0,
					'last_total_urls' => 0,
					'last_truncated'  => false,
				),
				'',
				'no'
			);
		}

		Cache::clear_all();
		flush_rewrite_rules();
		update_option( self::VERSION_OPTION, self::VERSION );
	}

	/**
	 * Plugin deactivation.
	 */
	public function deactivate() {
		Cache::clear_all();

		// The sitemap rules are still registered in this request, so a flush would re-save them.
		// Deleting the stored rules makes WordPress rebuild them without this plugin on the next request.
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Add the sitemap URL to the virtual robots.txt.
	 *
	 * @param string $output Robots.txt output.
	 * @param string $is_public Whether the site is public ('0' when discouraging search engines).
	 * @return string
	 */
	public function add_robots_sitemap( $output, $is_public ) {
		if ( '0' === (string) $is_public ) {
			return $output;
		}

		$settings = get_option( self::OPTION_NAME, array() );

		if ( empty( $settings['add_to_robots'] ) ) {
			return $output;
		}

		$sitemap_url = home_url( '/sitemap.xml' );

		if ( false !== strpos( $output, $sitemap_url ) ) {
			return $output;
		}

		$output .= "\nSitemap: " . esc_url_raw( $sitemap_url ) . "\n";
		return $output;
	}

	/**
	 * Clear all sitemap caches.
	 */
	public function regenerate() {
		Cache::clear_all();
	}

	/**
	 * Clear all sitemap caches.
	 */
	public function clear_cache() {
		Cache::clear_all();
	}
}

Easy_XML_Sitemap::get_instance();
