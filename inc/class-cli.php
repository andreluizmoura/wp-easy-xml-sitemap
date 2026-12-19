<?php
/**
 * WP-CLI commands.
 *
 * @package EasyXMLSitemap
 */

namespace EasyXMLSitemap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage Easy XML Sitemap.
 */
class CLI {

	/**
	 * Show sitemap statistics.
	 *
	 * ## EXAMPLES
	 *
	 *     wp easy-sitemap status
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function status( $args, $assoc_args ) {
		$stats = get_option( Easy_XML_Sitemap::STATS_NAME, array() );

		\WP_CLI::line( 'Easy XML Sitemap' );
		\WP_CLI::line( 'Version: ' . Easy_XML_Sitemap::VERSION );
		\WP_CLI::line( 'Last generation: ' . ( ! empty( $stats['last_generated'] ) ? $stats['last_generated'] : 'N/A' ) );
		\WP_CLI::line( 'Total URLs (last gen): ' . ( isset( $stats['last_total_urls'] ) ? (int) $stats['last_total_urls'] : 0 ) );
		\WP_CLI::line( 'Hits total: ' . ( isset( $stats['hits_total'] ) ? (int) $stats['hits_total'] : 0 ) );
	}

	/**
	 * Clear the cache so sitemaps are rebuilt on the next request.
	 *
	 * ## EXAMPLES
	 *
	 *     wp easy-sitemap regenerate
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function regenerate( $args, $assoc_args ) {
		do_action( 'easy_xml_sitemap_regenerate' );
		\WP_CLI::success( 'Sitemap cache cleared (regeneration will happen on next request).' );
	}

	/**
	 * Clear the sitemap cache.
	 *
	 * ## EXAMPLES
	 *
	 *     wp easy-sitemap clear-cache
	 *
	 * @subcommand clear-cache
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function clear_cache( $args, $assoc_args ) {
		do_action( 'easy_xml_sitemap_clear_cache' );
		\WP_CLI::success( 'Sitemap cache cleared.' );
	}
}
