<?php
/**
 * Sitemap controller - handles requests and routing
 *
 * @package EasyXMLSitemap
 */

namespace EasyXMLSitemap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Routes sitemap URLs to the XML renderer.
 */
class Sitemap_Controller {

	/**
	 * Singleton instance.
	 *
	 * @var Sitemap_Controller|null
	 */
	private static $instance = null;

	const SITEMAP_SLUG = 'easy-sitemap';
	const OPTION_NAME  = 'easy_xml_sitemap_settings';
	const STATS_NAME   = 'easy_xml_sitemap_stats';

	/**
	 * Legacy fixed endpoints.
	 *
	 * @var string[]
	 */
	private $legacy = array( 'pages', 'tags', 'categories', 'general', 'news' );

	/**
	 * Get singleton.
	 *
	 * @return Sitemap_Controller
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
		add_action( 'init', array( $this, 'register_rewrite_rules' ), 1 );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_sitemap_request' ), 1 );
	}

	/**
	 * Register rewrite rules.
	 */
	public function register_rewrite_rules() {
		$slug = self::SITEMAP_SLUG;

		// Main sitemap index.
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?easy_sitemap_type=sitemap-index', 'top' );

		// Legacy index location.
		add_rewrite_rule( '^' . $slug . '/sitemap\.xml$', 'index.php?easy_sitemap_type=sitemap-index', 'top' );

		add_rewrite_rule( '^' . $slug . '/posts-index\.xml$', 'index.php?easy_sitemap_type=posts-index', 'top' );

		add_rewrite_rule(
			'^' . $slug . '/posts-([0-9]{4})-([0-9]{2})\.xml$',
			'index.php?easy_sitemap_type=posts-date&easy_sitemap_year=$matches[1]&easy_sitemap_month=$matches[2]',
			'top'
		);

		// Numbered pages: /easy-sitemap/{base}/{n}.xml (sitemaps larger than the URL limit are split).
		add_rewrite_rule(
			'^' . $slug . '/posts-([0-9]{4})-([0-9]{2})/([0-9]+)\.xml$',
			'index.php?easy_sitemap_type=posts-date&easy_sitemap_year=$matches[1]&easy_sitemap_month=$matches[2]&easy_sitemap_page=$matches[3]',
			'top'
		);

		add_rewrite_rule(
			'^' . $slug . '/posts-([a-z0-9-]+)/([0-9]+)\.xml$',
			'index.php?easy_sitemap_type=posts-category&easy_sitemap_cat=$matches[1]&easy_sitemap_page=$matches[2]',
			'top'
		);

		add_rewrite_rule(
			'^' . $slug . '/([a-z0-9_-]+)/([0-9]+)\.xml$',
			'index.php?easy_sitemap_type=generic&easy_sitemap_generic=$matches[1]&easy_sitemap_page=$matches[2]',
			'top'
		);

		add_rewrite_rule(
			'^' . $slug . '/posts-([a-z0-9-]+)\.xml$',
			'index.php?easy_sitemap_type=posts-category&easy_sitemap_cat=$matches[1]',
			'top'
		);

		add_rewrite_rule(
			'^' . $slug . '/([a-z0-9_-]+)-index\.xml$',
			'index.php?easy_sitemap_type=posttype-index&easy_sitemap_post_type=$matches[1]',
			'top'
		);

		// Generic rule: keep it last among these rules. It must be 'top' because the core
		// page rule would otherwise capture URLs such as /easy-sitemap/pages.xml first.
		add_rewrite_rule(
			'^' . $slug . '/([a-z0-9_-]+)\.xml$',
			'index.php?easy_sitemap_type=generic&easy_sitemap_generic=$matches[1]',
			'top'
		);
	}

	/**
	 * Register query vars.
	 *
	 * @param string[] $vars Query vars.
	 * @return string[]
	 */
	public function add_query_vars( $vars ) {
		$vars[] = 'easy_sitemap_type';
		$vars[] = 'easy_sitemap_year';
		$vars[] = 'easy_sitemap_month';
		$vars[] = 'easy_sitemap_cat';
		$vars[] = 'easy_sitemap_post_type';
		$vars[] = 'easy_sitemap_generic';
		$vars[] = 'easy_sitemap_page';
		return $vars;
	}

	/**
	 * Serve the requested sitemap.
	 */
	public function handle_sitemap_request() {
		$type = get_query_var( 'easy_sitemap_type', '' );
		if ( empty( $type ) ) {
			return;
		}

		$page = min( 100000, max( 1, (int) get_query_var( 'easy_sitemap_page', 1 ) ) );

		switch ( $type ) {
			case 'sitemap-index':
				$this->serve_sitemap( 'sitemap-index' );
				break;

			case 'posts-index':
				if ( ! $this->is_post_type_enabled( 'post' ) ) {
					$this->send_404();
				}
				$this->serve_sitemap( 'posts-index' );
				break;

			case 'posts-date':
				$year  = get_query_var( 'easy_sitemap_year', '' );
				$month = get_query_var( 'easy_sitemap_month', '' );
				if ( ! $this->is_post_type_enabled( 'post' ) || ! $this->validate_year_month( $year, $month ) ) {
					$this->send_404();
				}
				$this->serve_sitemap(
					'posts-date',
					array(
						'year'  => (int) $year,
						'month' => (int) $month,
						'page'  => $page,
					)
				);
				break;

			case 'posts-category':
				$slug = sanitize_title( (string) get_query_var( 'easy_sitemap_cat', '' ) );
				if ( ! $this->is_post_type_enabled( 'post' ) || empty( $slug ) || ! get_category_by_slug( $slug ) ) {
					$this->send_404();
				}
				$this->serve_sitemap(
					'posts-category',
					array(
						'cat'  => $slug,
						'page' => $page,
					)
				);
				break;

			case 'posttype-index':
				$post_type = sanitize_key( (string) get_query_var( 'easy_sitemap_post_type', '' ) );
				if ( empty( $post_type ) || ! $this->is_valid_public_post_type( $post_type ) || ! $this->is_post_type_enabled( $post_type ) ) {
					$this->send_404();
				}
				$this->serve_sitemap( 'posttype-index', array( 'post_type' => $post_type ) );
				break;

			case 'generic':
				$generic = sanitize_key( (string) get_query_var( 'easy_sitemap_generic', '' ) );
				if ( empty( $generic ) ) {
					$this->send_404();
				}

				if ( in_array( $generic, $this->legacy, true ) ) {
					if ( ! $this->is_sitemap_enabled( $generic ) ) {
						$this->send_404();
					}
					// General and news sitemaps are never split.
					if ( $page > 1 && in_array( $generic, array( 'general', 'news' ), true ) ) {
						$this->send_404();
					}
					$this->serve_sitemap( $generic, array( 'page' => $page ) );
					break;
				}

				if ( $this->is_valid_public_post_type( $generic ) ) {
					if ( ! $this->is_post_type_enabled( $generic ) ) {
						$this->send_404();
					}
					$this->serve_sitemap(
						'posttype',
						array(
							'post_type' => $generic,
							'page'      => $page,
						)
					);
					break;
				}

				$this->send_404();
				break;

			default:
				$this->send_404();
		}
	}

	/**
	 * Validate year and month.
	 *
	 * @param mixed $year  Year.
	 * @param mixed $month Month.
	 * @return bool
	 */
	private function validate_year_month( $year, $month ) {
		$y = (int) $year;
		$m = (int) $month;
		return ( $y >= 1970 && $y <= 2100 && $m >= 1 && $m <= 12 );
	}

	/**
	 * Generate (or fetch from cache) and output a sitemap.
	 *
	 * @param string $type Sitemap type.
	 * @param array  $args Extra arguments.
	 */
	private function serve_sitemap( $type, $args = array() ) {
		$cache_key = $type;

		if ( 'posts-date' === $type && isset( $args['year'], $args['month'] ) ) {
			$cache_key .= '-' . sprintf( '%04d-%02d', (int) $args['year'], (int) $args['month'] );
		} elseif ( 'posts-category' === $type && isset( $args['cat'] ) ) {
			$cache_key .= '-' . sanitize_key( (string) $args['cat'] );
		} elseif ( ( 'posttype-index' === $type || 'posttype' === $type ) && isset( $args['post_type'] ) ) {
			$cache_key .= '-' . sanitize_key( (string) $args['post_type'] );
		}

		$page = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;
		if ( $page > 1 ) {
			$cache_key .= '-p' . $page;
		}

		$xml = Cache::get( $cache_key );

		if ( false === $xml ) {
			XML_Renderer::reset_state();
			$start = microtime( true );

			$xml = $this->generate_sitemap_xml( $type, $args );

			$duration_ms = (int) round( ( microtime( true ) - $start ) * 1000 );

			if ( '' === $xml ) {
				// Unknown category or a page number past the last page.
				$this->send_404();
			}

			Cache::set( $cache_key, $xml );
			self::record_generation_stat( XML_Renderer::get_last_count(), $duration_ms );
		}

		self::record_hit_stat( $type );

		$this->send_xml_headers();
		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XML escaped in XML_Renderer.
		exit;
	}

	/**
	 * Build the XML for a type.
	 *
	 * @param string $type Sitemap type.
	 * @param array  $args Extra arguments.
	 * @return string
	 */
	private function generate_sitemap_xml( $type, $args = array() ) {
		$page = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;

		switch ( $type ) {
			case 'sitemap-index':
				return XML_Renderer::generate_sitemap_index();
			case 'posts-index':
				return XML_Renderer::generate_posts_index();
			case 'posts-date':
				return XML_Renderer::generate_posts_by_date( (int) $args['year'], (int) $args['month'], $page );
			case 'posts-category':
				return XML_Renderer::generate_posts_by_category( (string) $args['cat'], $page );
			case 'pages':
				return XML_Renderer::generate_pages_sitemap( $page );
			case 'tags':
				return XML_Renderer::generate_tags_sitemap( $page );
			case 'categories':
				return XML_Renderer::generate_categories_sitemap( $page );
			case 'general':
				return XML_Renderer::generate_general_sitemap();
			case 'news':
				return XML_Renderer::generate_news_sitemap();
			case 'posttype-index':
				return XML_Renderer::generate_post_type_index( (string) $args['post_type'] );
			case 'posttype':
				return XML_Renderer::generate_post_type_sitemap( (string) $args['post_type'], $page );
			default:
				return '';
		}
	}

	/**
	 * Whether a legacy sitemap type is enabled.
	 *
	 * @param string $sitemap_type Type (pages, tags, categories, general, news).
	 * @return bool
	 */
	private function is_sitemap_enabled( $sitemap_type ) {
		$settings = get_option( self::OPTION_NAME, array() );
		$key      = 'enable_' . $sitemap_type;
		$default  = ( 'news' === $sitemap_type ) ? false : true;
		return isset( $settings[ $key ] ) ? (bool) $settings[ $key ] : $default;
	}

	/**
	 * Whether a post type is public (and not an attachment).
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	private function is_valid_public_post_type( $post_type ) {
		$obj = get_post_type_object( $post_type );
		return ( $obj && ! empty( $obj->public ) && 'attachment' !== $post_type );
	}

	/**
	 * Whether a post type is enabled in the settings.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	private function is_post_type_enabled( $post_type ) {
		$settings = get_option( self::OPTION_NAME, array() );
		if ( isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ) {
			return ! empty( $settings['post_types'][ $post_type ] );
		}
		if ( 'post' === $post_type ) {
			return isset( $settings['enable_posts'] ) ? (bool) $settings['enable_posts'] : true;
		}
		if ( 'page' === $post_type ) {
			return isset( $settings['enable_pages'] ) ? (bool) $settings['enable_pages'] : true;
		}
		return false;
	}

	/**
	 * Send XML headers.
	 */
	private function send_xml_headers() {
		if ( headers_sent() ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );

		$settings       = get_option( self::OPTION_NAME, array() );
		$cache_duration = isset( $settings['cache_duration'] ) ? absint( $settings['cache_duration'] ) : 3600;
		header( 'Cache-Control: max-age=' . $cache_duration );
		header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $cache_duration ) . ' GMT' );
	}

	/**
	 * Render the theme's 404 page and stop.
	 */
	private function send_404() {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		$template = get_query_template( '404' );
		if ( $template ) {
			include $template;
		} else {
			echo '404';
		}
		exit;
	}

	/**
	 * Count a sitemap request.
	 *
	 * @param string $type Sitemap type.
	 */
	public static function record_hit_stat( $type ) {
		$stats = get_option( self::STATS_NAME, array() );
		if ( ! is_array( $stats ) ) {
			$stats = array();
		}
		$type = sanitize_key( (string) $type );

		$stats['hits_total'] = isset( $stats['hits_total'] ) ? (int) $stats['hits_total'] + 1 : 1;

		if ( ! isset( $stats['hits_by_type'] ) || ! is_array( $stats['hits_by_type'] ) ) {
			$stats['hits_by_type'] = array();
		}
		$stats['hits_by_type'][ $type ] = isset( $stats['hits_by_type'][ $type ] ) ? (int) $stats['hits_by_type'][ $type ] + 1 : 1;

		// Not autoloaded: this option is written on every crawler request.
		update_option( self::STATS_NAME, $stats, false );
	}

	/**
	 * Store stats about the last generation.
	 *
	 * @param int  $total_urls  Number of entries.
	 * @param int  $duration_ms Generation time.
	 */
	public static function record_generation_stat( $total_urls, $duration_ms ) {
		$stats = get_option( self::STATS_NAME, array() );
		if ( ! is_array( $stats ) ) {
			$stats = array();
		}
		$stats['last_generated']  = current_time( 'mysql' );
		$stats['last_total_urls'] = (int) $total_urls;
		$stats['last_gen_time']   = (int) $duration_ms;
		update_option( self::STATS_NAME, $stats, false );
	}

	/**
	 * Build a sitemap URL for a given type.
	 *
	 * @param string $type Sitemap type slug.
	 * @return string
	 */
	public static function get_sitemap_url( $type ) {
		$type = sanitize_key( (string) $type );
		return home_url( '/' . self::SITEMAP_SLUG . '/' . $type . '.xml' );
	}
}
