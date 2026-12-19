<?php
/**
 * Uninstall script for Easy XML Sitemap
 *
 * Removes all plugin data from the database when the plugin is deleted.
 *
 * @package EasyXMLSitemap
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove plugin data for the current site.
 */
function easy_xml_sitemap_uninstall_single_site() {
	global $wpdb;

	delete_option( 'easy_xml_sitemap_settings' );
	delete_option( 'easy_xml_sitemap_stats' );
	delete_option( 'easy_xml_sitemap_version' );
	delete_option( 'easy_xml_sitemap_cache_ver' );

	delete_post_meta_by_key( '_easy_xml_sitemap_exclude' );

	wp_clear_scheduled_hook( 'easy_xml_sitemap_do_ping' );

	// Cached sitemaps (transients) and their timeouts.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_easy_xml_sitemap_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_easy_xml_sitemap_' ) . '%'
		)
	);
	// phpcs:enable

	// Rebuild rewrite rules without the sitemap endpoints.
	delete_option( 'rewrite_rules' );
}

if ( is_multisite() ) {
	$easy_xml_sitemap_sites = get_sites( array( 'fields' => 'ids' ) );

	foreach ( $easy_xml_sitemap_sites as $easy_xml_sitemap_site_id ) {
		switch_to_blog( $easy_xml_sitemap_site_id );
		easy_xml_sitemap_uninstall_single_site();
		restore_current_blog();
	}
} else {
	easy_xml_sitemap_uninstall_single_site();
}
