<?php
/**
 * Post meta controls for sitemap exclusion
 *
 * @package EasyXMLSitemap
 */

namespace EasyXMLSitemap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post_Meta class - per-content sitemap exclusion control.
 */
class Post_Meta {

	/**
	 * Single instance.
	 *
	 * @var Post_Meta|null
	 */
	private static $instance = null;

	/**
	 * Meta key for the exclusion flag.
	 */
	const META_KEY = '_easy_xml_sitemap_exclude';

	/**
	 * Get singleton instance.
	 *
	 * @return Post_Meta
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
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_post_meta' ) );
	}

	/**
	 * Post types that get the meta box.
	 *
	 * @return string[]
	 */
	private function get_supported_post_types() {
		$types = array_values( get_post_types( array( 'public' => true ) ) );
		$types = array_diff( $types, array( 'attachment' ) );

		/**
		 * Filter the post types that show the "XML Sitemap Options" meta box.
		 *
		 * @param string[] $types Post type slugs.
		 */
		return (array) apply_filters( 'easy_xml_sitemap_meta_box_post_types', $types );
	}

	/**
	 * Register the meta box (shown in both the classic and the block editor).
	 */
	public function register_meta_box() {
		foreach ( $this->get_supported_post_types() as $post_type ) {
			add_meta_box(
				'easy-xml-sitemap-meta',
				__( 'XML Sitemap Options', 'easy-xml-sitemap' ),
				array( $this, 'render_meta_box' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post object.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'easy_xml_sitemap_meta_box', 'easy_xml_sitemap_meta_box_nonce' );

		$excluded = get_post_meta( $post->ID, self::META_KEY, true );
		?>
		<p>
			<label for="easy-xml-sitemap-exclude">
				<input type="checkbox" name="easy_xml_sitemap_exclude" id="easy-xml-sitemap-exclude" value="1" <?php checked( ! empty( $excluded ) ); ?> />
				<?php esc_html_e( 'Exclude this content from XML sitemaps', 'easy-xml-sitemap' ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Save the exclusion flag.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_post_meta( $post_id ) {
		if ( ! isset( $_POST['easy_xml_sitemap_meta_box_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['easy_xml_sitemap_meta_box_nonce'] ) ), 'easy_xml_sitemap_meta_box' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['easy_xml_sitemap_exclude'] ) ) {
			update_post_meta( $post_id, self::META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	/**
	 * Whether a post is excluded from sitemaps.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_excluded( $post_id ) {
		return (bool) get_post_meta( (int) $post_id, self::META_KEY, true );
	}

	/**
	 * Alias of is_excluded() kept for backward compatibility.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_post_excluded( $post_id ) {
		return self::is_excluded( $post_id );
	}
}
