<?php
/**
 * XML rendering for sitemaps
 *
 * @package EasyXMLSitemap
 */

namespace EasyXMLSitemap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the XML for every sitemap type.
 */
class XML_Renderer {

	/**
	 * Entries in the last generated sitemap.
	 *
	 * @var int
	 */
	private static $last_count = 0;

	/**
	 * Reset per-generation state.
	 */
	public static function reset_state() {
		self::$last_count = 0;
	}

	/**
	 * Entries in the last generated sitemap.
	 *
	 * @return int
	 */
	public static function get_last_count() {
		return (int) self::$last_count;
	}

	/**
	 * Set the entry count.
	 *
	 * @param int $n Count.
	 */
	private static function set_last_count( $n ) {
		self::$last_count = (int) $n;
	}

	/**
	 * URLs per sitemap file (sitemaps.org allows up to 50,000).
	 *
	 * @return int
	 */
	private static function get_max_urls() {
		$settings = self::get_settings();
		$max      = isset( $settings['urls_per_sitemap'] ) ? (int) $settings['urls_per_sitemap'] : 5000;

		/**
		 * Filter the number of URLs per sitemap file. Larger lists are split into several files.
		 *
		 * @param int $max Default 5000. Values are limited to 100-50000.
		 */
		$max = (int) apply_filters( 'easy_xml_sitemap_max_urls', $max );
		return max( 100, min( 50000, $max ) );
	}

	/**
	 * Escape text for use inside an XML element.
	 *
	 * Decodes HTML named entities first (e.g. &nbsp;), which are not valid in XML,
	 * then removes characters XML does not allow and escapes the rest.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function xml_text( $text ) {
		$text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text );
		if ( null === $text ) {
			return '';
		}
		return htmlspecialchars( $text, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Escape a URL for use inside an XML element. Returns '' for invalid URLs.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function xml_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		return htmlspecialchars( $url, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * XML header.
	 *
	 * @param string $type        standard|index|news.
	 * @param bool   $with_images Declare the image namespace.
	 * @param bool   $with_videos Declare the video namespace.
	 * @return string
	 */
	public static function get_xml_header( $type = 'standard', $with_images = false, $with_videos = false ) {
		$xsl_url       = plugins_url( 'sitemap.xsl', EASY_XML_SITEMAP_FILE );
		$generator_url = 'https://wordpress.andremoura.com';
		$version       = EASY_XML_SITEMAP_VERSION;
		$generated_on  = current_time( 'mysql' );

		$header  = "<?xml version='1.0' encoding='UTF-8'?>";
		$header .= "<?xml-stylesheet type='text/xsl' href='" . self::xml_url( $xsl_url ) . "'?>\n";
		$header .= "<!-- sitemap-generator-url='" . self::xml_url( $generator_url ) . "' sitemap-generator-version='" . self::xml_text( $version ) . "' -->\n";
		$header .= "<!-- generated-on='" . self::xml_text( $generated_on ) . "' -->\n";

		if ( 'index' === $type ) {
			$header .= "<sitemapindex xmlns:xsi='http://www.w3.org/2001/XMLSchema-instance' ";
			$header .= "xsi:schemaLocation='http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/siteindex.xsd' ";
			$header .= "xmlns='http://www.sitemaps.org/schemas/sitemap/0.9'>\n";
			return $header;
		}

		if ( 'news' === $type ) {
			$header .= "<urlset xmlns:xsi='http://www.w3.org/2001/XMLSchema-instance' ";
			$header .= "xsi:schemaLocation='http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd' ";
			$header .= "xmlns='http://www.sitemaps.org/schemas/sitemap/0.9' ";
			$header .= "xmlns:news='http://www.google.com/schemas/sitemap-news/0.9'>\n";
			return $header;
		}

		$header .= "<urlset xmlns:xsi='http://www.w3.org/2001/XMLSchema-instance' ";
		$header .= "xsi:schemaLocation='http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd' ";
		$header .= "xmlns='http://www.sitemaps.org/schemas/sitemap/0.9' ";

		if ( $with_images ) {
			$header .= "xmlns:image='http://www.google.com/schemas/sitemap-image/1.1' ";
		}
		if ( $with_videos ) {
			$header .= "xmlns:video='http://www.google.com/schemas/sitemap-video/1.1' ";
		}

		$header .= ">\n";
		return $header;
	}

	/**
	 * XML footer.
	 *
	 * @param string $type standard|index|news.
	 * @return string
	 */
	public static function get_xml_footer( $type = 'standard' ) {
		return ( 'index' === $type ) ? '</sitemapindex>' : '</urlset>';
	}

	/**
	 * Sitemap index entry. Returns '' when the URL is invalid.
	 *
	 * @param string $url     Sitemap URL.
	 * @param string $lastmod Optional W3C date.
	 * @return string
	 */
	public static function render_sitemap_entry( $url, $lastmod = '' ) {
		$loc = self::xml_url( $url );
		if ( '' === $loc ) {
			return '';
		}
		$xml  = "\t<sitemap>\n";
		$xml .= "\t\t<loc>" . $loc . "</loc>\n";
		if ( ! empty( $lastmod ) ) {
			$xml .= "\t\t<lastmod>" . self::xml_text( $lastmod ) . "</lastmod>\n";
		}
		$xml .= "\t</sitemap>\n";
		return $xml;
	}

	/**
	 * URL entry with optional image/video blocks. Returns '' when the URL is invalid.
	 *
	 * @param string $url      Page URL.
	 * @param string $lastmod  Optional W3C date.
	 * @param string $priority Optional priority.
	 * @param array  $images   Image URLs.
	 * @param array  $videos   Video data arrays.
	 * @return string
	 */
	public static function render_url( $url, $lastmod = '', $priority = '0.5', $images = array(), $videos = array() ) {
		$loc = self::xml_url( $url );
		if ( '' === $loc ) {
			return '';
		}

		$xml  = "\t<url>\n";
		$xml .= "\t\t<loc>" . $loc . "</loc>\n";

		if ( ! empty( $lastmod ) ) {
			$xml .= "\t\t<lastmod>" . self::xml_text( $lastmod ) . "</lastmod>\n";
		}

		if ( ! empty( $priority ) ) {
			$xml .= "\t\t<priority>" . self::xml_text( $priority ) . "</priority>\n";
		}

		foreach ( $images as $img_url ) {
			$img = self::xml_url( $img_url );
			if ( '' === $img ) {
				continue;
			}
			$xml .= "\t\t<image:image>\n";
			$xml .= "\t\t\t<image:loc>" . $img . "</image:loc>\n";
			$xml .= "\t\t</image:image>\n";
		}

		foreach ( $videos as $video ) {
			if ( empty( $video['thumbnail_loc'] ) || empty( $video['title'] ) || empty( $video['description'] ) ) {
				continue;
			}
			$thumb = self::xml_url( $video['thumbnail_loc'] );
			if ( '' === $thumb ) {
				continue;
			}

			$content_loc = ! empty( $video['content_loc'] ) ? self::xml_url( $video['content_loc'] ) : '';
			$player_loc  = ! empty( $video['player_loc'] ) ? self::xml_url( $video['player_loc'] ) : '';
			if ( '' === $content_loc && '' === $player_loc ) {
				continue;
			}

			$xml .= "\t\t<video:video>\n";
			$xml .= "\t\t\t<video:thumbnail_loc>" . $thumb . "</video:thumbnail_loc>\n";
			$xml .= "\t\t\t<video:title>" . self::xml_text( mb_substr( $video['title'], 0, 100 ) ) . "</video:title>\n";
			$xml .= "\t\t\t<video:description>" . self::xml_text( mb_substr( $video['description'], 0, 2048 ) ) . "</video:description>\n";

			if ( '' !== $content_loc ) {
				$xml .= "\t\t\t<video:content_loc>" . $content_loc . "</video:content_loc>\n";
			} else {
				$xml .= "\t\t\t<video:player_loc>" . $player_loc . "</video:player_loc>\n";
			}

			if ( ! empty( $video['duration'] ) ) {
				$xml .= "\t\t\t<video:duration>" . (int) $video['duration'] . "</video:duration>\n";
			}

			$xml .= "\t\t</video:video>\n";
		}

		$xml .= "\t</url>\n";
		return $xml;
	}

	/**
	 * Google News entry.
	 *
	 * @param string $url       Article URL.
	 * @param array  $news_data News fields.
	 * @return string
	 */
	public static function render_news_url( $url, $news_data ) {
		$loc = self::xml_url( $url );
		if ( '' === $loc ) {
			return '';
		}

		$xml  = "\t<url>\n";
		$xml .= "\t\t<loc>" . $loc . "</loc>\n";
		$xml .= "\t\t<news:news>\n";
		$xml .= "\t\t\t<news:publication>\n";
		$xml .= "\t\t\t\t<news:name>" . self::xml_text( $news_data['publication_name'] ) . "</news:name>\n";
		$xml .= "\t\t\t\t<news:language>" . self::xml_text( $news_data['language'] ) . "</news:language>\n";
		$xml .= "\t\t\t</news:publication>\n";

		if ( ! empty( $news_data['publication_date'] ) ) {
			$xml .= "\t\t\t<news:publication_date>" . self::xml_text( $news_data['publication_date'] ) . "</news:publication_date>\n";
		}
		if ( ! empty( $news_data['title'] ) ) {
			$xml .= "\t\t\t<news:title>" . self::xml_text( $news_data['title'] ) . "</news:title>\n";
		}
		if ( ! empty( $news_data['genres'] ) ) {
			$xml .= "\t\t\t<news:genres>" . self::xml_text( $news_data['genres'] ) . "</news:genres>\n";
		}
		if ( ! empty( $news_data['keywords'] ) ) {
			$xml .= "\t\t\t<news:keywords>" . self::xml_text( $news_data['keywords'] ) . "</news:keywords>\n";
		}

		$xml .= "\t\t</news:news>\n";
		$xml .= "\t</url>\n";
		return $xml;
	}

	/**
	 * Format a date as W3C datetime.
	 *
	 * @param string $date Date string.
	 * @return string
	 */
	private static function format_lastmod( $date ) {
		if ( empty( $date ) || 0 === strpos( (string) $date, '0000-00-00' ) ) {
			return '';
		}
		$timestamp = strtotime( $date );
		if ( ! $timestamp ) {
			return '';
		}
		return gmdate( 'c', $timestamp );
	}

	/**
	 * Last modified date of a post.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	private static function post_lastmod( $post ) {
		$lastmod = self::format_lastmod( $post->post_modified_gmt );
		if ( '' === $lastmod ) {
			$lastmod = self::format_lastmod( $post->post_modified );
		}
		return $lastmod;
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	private static function get_settings() {
		$settings = get_option( 'easy_xml_sitemap_settings', array() );
		return is_array( $settings ) ? $settings : array();
	}

	/**
	 * Whether images are included.
	 *
	 * @return bool
	 */
	private static function include_images_enabled() {
		$s = self::get_settings();
		return ! empty( $s['include_images'] );
	}

	/**
	 * Whether videos are included.
	 *
	 * @return bool
	 */
	private static function include_videos_enabled() {
		$s = self::get_settings();
		return ! empty( $s['include_videos'] );
	}

	/**
	 * Turn a URL found in content into an absolute http(s) URL, or ''.
	 *
	 * @param string $src URL.
	 * @return string
	 */
	private static function normalize_media_url( $src ) {
		$src = trim( html_entity_decode( (string) $src, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $src || 0 === stripos( $src, 'data:' ) ) {
			return '';
		}
		if ( 0 === strpos( $src, '//' ) ) {
			$src = set_url_scheme( $src, 'https' );
		} elseif ( 0 === strpos( $src, '/' ) ) {
			$src = home_url( $src );
		}
		if ( ! preg_match( '#^https?://#i', $src ) ) {
			return '';
		}
		return $src;
	}

	/**
	 * Featured image plus <img> tags found in the content (max 10).
	 *
	 * @param int    $post_id      Post ID.
	 * @param string $post_content Post content.
	 * @return string[]
	 */
	private static function get_images_for_post( $post_id, $post_content = '' ) {
		$images = array();

		if ( has_post_thumbnail( $post_id ) ) {
			$thumb = wp_get_attachment_url( get_post_thumbnail_id( $post_id ) );
			if ( $thumb ) {
				$images[] = $thumb;
			}
		}

		if ( ! empty( $post_content ) && preg_match_all( '/<img\b[^>]*?\ssrc=["\']([^"\']+)["\']/i', $post_content, $m ) ) {
			foreach ( $m[1] as $src ) {
				$url = self::normalize_media_url( $src );
				if ( '' !== $url ) {
					$images[] = $url;
				}
			}
		}

		$images = array_values( array_unique( array_filter( $images ) ) );
		return array_slice( $images, 0, 10 );
	}

	/**
	 * Conservative video detection (YouTube, Vimeo, self-hosted).
	 *
	 * @param \WP_Post $post Post.
	 * @return array[]
	 */
	private static function get_videos_for_post( $post ) {
		$videos  = array();
		$title   = wp_strip_all_tags( get_the_title( $post ) );
		$desc    = wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : wp_trim_words( $post->post_content, 30 ) );
		$content = (string) $post->post_content;

		$fallback_thumb = '';
		if ( has_post_thumbnail( $post->ID ) ) {
			$fallback_thumb = (string) wp_get_attachment_url( get_post_thumbnail_id( $post->ID ) );
		}

		// YouTube: watch?v=, youtu.be/ and /embed/.
		if ( preg_match_all( '#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{6,})#', $content, $m ) ) {
			foreach ( array_unique( $m[1] ) as $id ) {
				$videos[] = array(
					'thumbnail_loc' => 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg',
					'title'         => $title,
					'description'   => $desc,
					'player_loc'    => 'https://www.youtube.com/embed/' . $id,
				);
			}
		}

		// Vimeo: needs a reliable thumbnail, so only with a featured image.
		if ( $fallback_thumb && preg_match_all( '#vimeo\.com/(?:video/)?([0-9]{6,})#', $content, $m2 ) ) {
			foreach ( array_unique( $m2[1] ) as $id ) {
				$videos[] = array(
					'thumbnail_loc' => $fallback_thumb,
					'title'         => $title,
					'description'   => $desc,
					'player_loc'    => 'https://player.vimeo.com/video/' . $id,
				);
			}
		}

		// Self-hosted <video src="...">.
		if ( $fallback_thumb && preg_match_all( '#<video\b[^>]*?\ssrc=["\']([^"\']+)["\']#i', $content, $m3 ) ) {
			foreach ( $m3[1] as $src ) {
				$url = self::normalize_media_url( $src );
				if ( '' === $url ) {
					continue;
				}
				$videos[] = array(
					'thumbnail_loc' => $fallback_thumb,
					'title'         => $title,
					'description'   => $desc,
					'content_loc'   => $url,
				);
			}
		}

		return array_slice( $videos, 0, 3 );
	}

	/**
	 * Run a post query and render one page of a <urlset>.
	 *
	 * Posts are read in small batches so memory stays flat on very large sites, and
	 * ordered by ID so a given page keeps the same URLs when older posts are edited.
	 *
	 * @param array  $query_args WP_Query arguments.
	 * @param string $priority   Priority for every entry.
	 * @param int    $page       Page number (1-based).
	 * @return string XML, or '' when a page after the first has no posts.
	 */
	private static function render_posts_urlset( array $query_args, $priority, $page = 1 ) {
		$with_images = self::include_images_enabled();
		$with_videos = self::include_videos_enabled();
		$max         = self::get_max_urls();
		$page        = max( 1, (int) $page );
		$start       = ( $page - 1 ) * $max;
		$batch       = min( 500, $max );

		$body  = '';
		$count = 0;
		$seen  = 0;

		$defaults = array(
			'post_status'            => 'publish',
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			// The meta cache is primed in one query; Post_Meta::is_excluded() then costs no extra queries.
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);

		while ( $seen < $max ) {
			$limit = min( $batch, $max - $seen );
			$q     = new \WP_Query(
				array_merge(
					$defaults,
					$query_args,
					array(
						'posts_per_page' => $limit,
						'offset'         => $start + $seen,
					)
				)
			);

			if ( empty( $q->posts ) ) {
				break;
			}

			if ( $with_images ) {
				update_post_thumbnail_cache( $q );
			}

			foreach ( $q->posts as $post ) {
				if ( Post_Meta::is_excluded( $post->ID ) ) {
					continue;
				}

				$images = $with_images ? self::get_images_for_post( $post->ID, $post->post_content ) : array();
				$videos = $with_videos ? self::get_videos_for_post( $post ) : array();

				$entry = self::render_url( get_permalink( $post ), self::post_lastmod( $post ), $priority, $images, $videos );
				if ( '' === $entry ) {
					continue;
				}
				$body .= $entry;
				++$count;
			}

			$fetched = count( $q->posts );
			$seen   += $fetched;

			if ( $fetched < $limit ) {
				break;
			}

			// Release the posts loaded by this batch.
			if ( function_exists( 'wp_cache_flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}
		}

		if ( $page > 1 && 0 === $seen ) {
			return '';
		}

		self::set_last_count( $count );
		return self::get_xml_header( 'standard', $with_images, $with_videos ) . $body . self::get_xml_footer( 'standard' );
	}

	/**
	 * Number of published posts matching a query (excluded posts included).
	 *
	 * @param array $query_args WP_Query arguments.
	 * @return int
	 */
	private static function count_posts( array $query_args ) {
		$q = new \WP_Query(
			array_merge(
				array(
					'post_status'            => 'publish',
					'fields'                 => 'ids',
					'posts_per_page'         => 1,
					'no_found_rows'          => false,
					'ignore_sticky_posts'    => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				),
				$query_args
			)
		);
		return (int) $q->found_posts;
	}

	/**
	 * Published posts of a post type.
	 *
	 * @param string $post_type Post type.
	 * @return int
	 */
	private static function count_post_type( $post_type ) {
		$counts = wp_count_posts( $post_type );
		return ( $counts && isset( $counts->publish ) ) ? (int) $counts->publish : 0;
	}

	/**
	 * Terms of a taxonomy that have posts.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return int
	 */
	private static function count_terms( $taxonomy ) {
		$total = wp_count_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		return is_wp_error( $total ) ? 0 : (int) $total;
	}

	/**
	 * URLs of the sitemap files that cover $total items.
	 *
	 * One file when everything fits in a single sitemap, otherwise one URL per page
	 * in the form /easy-sitemap/{base}/{n}.xml.
	 *
	 * @param string $single_slug Slug used when there is only one file.
	 * @param string $paged_base  Base used for numbered pages.
	 * @param int    $total       Number of items.
	 * @return string[]
	 */
	private static function paged_sitemap_urls( $single_slug, $paged_base, $total ) {
		$pages = max( 1, (int) ceil( $total / self::get_max_urls() ) );

		if ( 1 === $pages ) {
			return array( Sitemap_Controller::get_sitemap_url( $single_slug ) );
		}

		$urls = array();
		for ( $n = 1; $n <= $pages; $n++ ) {
			$urls[] = home_url( '/' . Sitemap_Controller::SITEMAP_SLUG . '/' . $paged_base . '/' . $n . '.xml' );
		}
		return $urls;
	}

	/**
	 * Final (non-index) sitemap URLs that cover all posts, following the posts organization setting.
	 *
	 * @return string[]
	 */
	private static function get_post_sitemap_urls() {
		$settings     = self::get_settings();
		$organization = isset( $settings['posts_organization'] ) ? $settings['posts_organization'] : 'single';
		$urls         = array();

		if ( 'date' === $organization ) {
			global $wpdb;

			// Grouped aggregate over wp_posts; the result is cached as part of the generated XML.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$months = $wpdb->get_results(
				"SELECT YEAR(post_date) AS year, MONTH(post_date) AS month, COUNT(*) AS total
				FROM {$wpdb->posts}
				WHERE post_type = 'post' AND post_status = 'publish'
				GROUP BY YEAR(post_date), MONTH(post_date)
				ORDER BY year DESC, month DESC"
			);
			// phpcs:enable

			foreach ( (array) $months as $m ) {
				$base = 'posts-' . sprintf( '%04d-%02d', (int) $m->year, (int) $m->month );
				$urls = array_merge( $urls, self::paged_sitemap_urls( $base, $base, (int) $m->total ) );
			}
		} elseif ( 'category' === $organization ) {
			$categories = get_categories(
				array(
					'hide_empty' => true,
					'orderby'    => 'name',
					'order'      => 'ASC',
				)
			);

			foreach ( $categories as $category ) {
				// Only plain slugs can be routed.
				if ( ! preg_match( '/^[a-z0-9-]+$/', $category->slug ) ) {
					continue;
				}
				$base = 'posts-' . $category->slug;
				$urls = array_merge( $urls, self::paged_sitemap_urls( $base, $base, (int) $category->count ) );
			}
		} else {
			$urls = self::paged_sitemap_urls( 'posts-index', 'post', self::count_post_type( 'post' ) );
		}

		return $urls;
	}

	/**
	 * Main sitemap index.
	 *
	 * It lists only final sitemaps. A sitemap index cannot reference another index,
	 * so posts split by month or category are listed here directly.
	 *
	 * @return string
	 */
	public static function generate_sitemap_index() {
		$settings = self::get_settings();
		$urls     = array();

		$is_on = static function ( $key, $fallback = true ) use ( $settings ) {
			return isset( $settings[ $key ] ) ? (bool) $settings[ $key ] : $fallback;
		};

		if ( $is_on( 'enable_posts' ) ) {
			$urls = array_merge( $urls, self::get_post_sitemap_urls() );
		}
		if ( $is_on( 'enable_pages' ) ) {
			$urls = array_merge( $urls, self::paged_sitemap_urls( 'pages', 'page', self::count_post_type( 'page' ) ) );
		}
		if ( $is_on( 'enable_tags' ) ) {
			$urls = array_merge( $urls, self::paged_sitemap_urls( 'tags', 'tags', self::count_terms( 'post_tag' ) ) );
		}
		if ( $is_on( 'enable_categories' ) ) {
			$urls = array_merge( $urls, self::paged_sitemap_urls( 'categories', 'categories', self::count_terms( 'category' ) ) );
		}
		if ( $is_on( 'enable_general' ) ) {
			$urls[] = Sitemap_Controller::get_sitemap_url( 'general' );
		}
		if ( $is_on( 'enable_news', false ) ) {
			$urls[] = Sitemap_Controller::get_sitemap_url( 'news' );
		}

		foreach ( self::get_enabled_post_types() as $pt ) {
			if ( in_array( $pt, array( 'post', 'page' ), true ) ) {
				continue;
			}
			$urls = array_merge( $urls, self::paged_sitemap_urls( $pt, $pt, self::count_post_type( $pt ) ) );
		}

		$xml = self::get_xml_header( 'index' );
		foreach ( $urls as $url ) {
			$xml .= self::render_sitemap_entry( $url );
		}
		$xml .= self::get_xml_footer( 'index' );

		self::set_last_count( count( $urls ) );
		return $xml;
	}

	/**
	 * Enabled public post types.
	 *
	 * @return string[]
	 */
	private static function get_enabled_post_types() {
		$settings = self::get_settings();

		if ( isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ) {
			$enabled = array();
			foreach ( $settings['post_types'] as $pt => $on ) {
				$pt = sanitize_key( (string) $pt );
				if ( $on && $pt && 'attachment' !== $pt ) {
					$obj = get_post_type_object( $pt );
					if ( $obj && ! empty( $obj->public ) ) {
						$enabled[] = $pt;
					}
				}
			}
			return $enabled;
		}

		return array( 'post', 'page' );
	}

	/**
	 * Legacy posts URL (/easy-sitemap/posts-index.xml).
	 *
	 * With a single posts sitemap this serves its first page. When posts are split by
	 * month or category it serves an index of those sitemaps (it is not referenced
	 * from the main index, which would be a nested index).
	 *
	 * @return string
	 */
	public static function generate_posts_index() {
		$settings     = self::get_settings();
		$organization = isset( $settings['posts_organization'] ) ? $settings['posts_organization'] : 'single';

		if ( 'date' !== $organization && 'category' !== $organization ) {
			return self::generate_post_type_sitemap( 'post', 1 );
		}

		$urls = self::get_post_sitemap_urls();
		$xml  = self::get_xml_header( 'index' );
		foreach ( $urls as $url ) {
			$xml .= self::render_sitemap_entry( $url );
		}
		$xml .= self::get_xml_footer( 'index' );

		self::set_last_count( count( $urls ) );
		return $xml;
	}

	/**
	 * Single sitemap with all posts (first page).
	 *
	 * @return string
	 */
	public static function generate_posts_sitemap() {
		return self::generate_post_type_sitemap( 'post', 1 );
	}

	/**
	 * Posts of one month.
	 *
	 * @param int $year  Year.
	 * @param int $month Month.
	 * @param int $page  Page number.
	 * @return string
	 */
	public static function generate_posts_by_date( $year, $month, $page = 1 ) {
		return self::render_posts_urlset(
			array(
				'post_type'  => 'post',
				'date_query' => array(
					array(
						'year'  => absint( $year ),
						'month' => absint( $month ),
					),
				),
			),
			'0.6',
			$page
		);
	}

	/**
	 * Posts of one category.
	 *
	 * @param string $cat_slug Category slug.
	 * @param int    $page     Page number.
	 * @return string
	 */
	public static function generate_posts_by_category( $cat_slug, $page = 1 ) {
		$cat = get_category_by_slug( sanitize_title( $cat_slug ) );
		if ( ! $cat ) {
			return '';
		}

		return self::render_posts_urlset(
			array(
				'post_type' => 'post',
				'cat'       => (int) $cat->term_id,
			),
			'0.6',
			$page
		);
	}

	/**
	 * Index wrapper for one post type.
	 *
	 * @param string $post_type Post type.
	 * @return string
	 */
	public static function generate_post_type_index( $post_type ) {
		$post_type = sanitize_key( $post_type );
		$urls      = self::paged_sitemap_urls( $post_type, $post_type, self::count_post_type( $post_type ) );

		$xml = self::get_xml_header( 'index' );
		foreach ( $urls as $url ) {
			$xml .= self::render_sitemap_entry( $url );
		}
		$xml .= self::get_xml_footer( 'index' );

		self::set_last_count( count( $urls ) );
		return $xml;
	}

	/**
	 * Sitemap for one post type.
	 *
	 * @param string $post_type Post type.
	 * @param int    $page      Page number.
	 * @return string
	 */
	public static function generate_post_type_sitemap( $post_type, $page = 1 ) {
		return self::render_posts_urlset(
			array( 'post_type' => sanitize_key( $post_type ) ),
			'post' === $post_type ? '0.6' : '0.5',
			$page
		);
	}

	/**
	 * Pages sitemap.
	 *
	 * @param int $page Page number.
	 * @return string
	 */
	public static function generate_pages_sitemap( $page = 1 ) {
		return self::generate_post_type_sitemap( 'page', $page );
	}

	/**
	 * Render a term archive sitemap.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param int    $page     Page number.
	 * @return string
	 */
	private static function generate_terms_sitemap( $taxonomy, $page = 1 ) {
		$xml   = self::get_xml_header( 'standard', false, false );
		$count = 0;
		$max   = self::get_max_urls();

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'number'     => $max,
				'offset'     => ( max( 1, (int) $page ) - 1 ) * $max,
			)
		);

		if ( ! is_wp_error( $terms ) ) {
			if ( $page > 1 && empty( $terms ) ) {
				return '';
			}
			foreach ( $terms as $term ) {
				$link = get_term_link( $term );
				if ( is_wp_error( $link ) ) {
					continue;
				}
				$entry = self::render_url( $link, '', '0.3' );
				if ( '' === $entry ) {
					continue;
				}
				$xml .= $entry;
				++$count;
			}
		}

		$xml .= self::get_xml_footer( 'standard' );
		self::set_last_count( $count );
		return $xml;
	}

	/**
	 * Tags sitemap.
	 *
	 * @param int $page Page number.
	 * @return string
	 */
	public static function generate_tags_sitemap( $page = 1 ) {
		return self::generate_terms_sitemap( 'post_tag', $page );
	}

	/**
	 * Categories sitemap.
	 *
	 * @param int $page Page number.
	 * @return string
	 */
	public static function generate_categories_sitemap( $page = 1 ) {
		return self::generate_terms_sitemap( 'category', $page );
	}

	/**
	 * General sitemap (home and blog archive).
	 *
	 * @return string
	 */
	public static function generate_general_sitemap() {
		$xml   = self::get_xml_header( 'standard', false, false );
		$count = 0;

		$xml .= self::render_url( home_url( '/' ), '', '1.0' );
		++$count;

		$archive = get_post_type_archive_link( 'post' );
		if ( $archive && untrailingslashit( $archive ) !== untrailingslashit( home_url( '/' ) ) ) {
			$xml .= self::render_url( $archive, '', '0.6' );
			++$count;
		}

		$xml .= self::get_xml_footer( 'standard' );
		self::set_last_count( $count );
		return $xml;
	}

	/**
	 * Google News sitemap (posts from the last 2 days).
	 *
	 * @return string
	 */
	public static function generate_news_sitemap() {
		$xml   = self::get_xml_header( 'news' );
		$count = 0;

		$q = new \WP_Query(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'posts_per_page'         => self::get_max_urls() > 1000 ? 1000 : self::get_max_urls(), // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Google News allows up to 1000 URLs.
				'date_query'             => array(
					array(
						'after'     => gmdate( 'Y-m-d H:i:s', time() - ( 2 * DAY_IN_SECONDS ) ),
						'inclusive' => true,
						'column'    => 'post_date_gmt',
					),
				),
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => true,
			)
		);

		$publication_name = get_bloginfo( 'name' );
		$locale           = strtolower( (string) get_bloginfo( 'language' ) );
		$language         = 0 === strpos( $locale, 'zh' ) ? $locale : substr( $locale, 0, 2 );
		if ( '' === $language ) {
			$language = 'en';
		}

		foreach ( $q->posts as $post ) {
			if ( Post_Meta::is_excluded( $post->ID ) ) {
				continue;
			}

			$keywords = array();
			$tags     = get_the_tags( $post->ID );
			if ( $tags ) {
				foreach ( $tags as $t ) {
					$keywords[] = $t->name;
					if ( count( $keywords ) >= 10 ) {
						break;
					}
				}
			}

			$date = $post->post_date_gmt && 0 !== strpos( $post->post_date_gmt, '0000-00-00' ) ? $post->post_date_gmt : $post->post_date;

			$entry = self::render_news_url(
				get_permalink( $post ),
				array(
					'publication_name' => $publication_name,
					'language'         => $language,
					'publication_date' => gmdate( 'c', strtotime( $date ) ),
					'title'            => wp_strip_all_tags( get_the_title( $post ) ),
					'genres'           => 'Blog',
					'keywords'         => implode( ', ', $keywords ),
				)
			);
			if ( '' === $entry ) {
				continue;
			}
			$xml .= $entry;
			++$count;
		}

		$xml .= self::get_xml_footer( 'news' );
		self::set_last_count( $count );
		return $xml;
	}
}
