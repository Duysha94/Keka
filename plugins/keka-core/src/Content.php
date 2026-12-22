<?php
/**
 * Content types: collections (each with its photographs) and the looks of the runway line-up.
 *
 * @package Keka\Core
 */

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Collections and looks.
 */
final class Content {

	public const COLLECTION = 'keka_collection';
	public const LOOK       = 'keka_look';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_types' ) );
		add_action( 'init', array( self::class, 'heal_rewrites' ), 99 );
		add_filter( 'wpseo_metadesc', array( self::class, 'description' ) );
	}

	/**
	 * A collection without its own search description is described by its opening words.
	 *
	 * @param mixed $description Description from Yoast.
	 * @return mixed
	 */
	public static function description( $description ) {
		if ( '' !== trim( (string) $description ) || ! is_singular( self::COLLECTION ) ) {
			return $description;
		}
		$post = get_queried_object();
		// Only public words: nothing from a collection behind a password or not yet published.
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return $description;
		}
		$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : wp_strip_all_tags( $post->post_content );
		return wp_html_excerpt( trim( (string) preg_replace( '/\s+/', ' ', $text ) ), 155, '…' );
	}

	/**
	 * Register the types again (the Collections page decides whether the archive owns /collections/)
	 * and rebuild the addresses, in the same request.
	 */
	public static function refresh_rewrites(): void {
		self::register_types();
		flush_rewrite_rules( false );
	}

	/**
	 * Addresses saved while the Collections page and the archive disagreed are rebuilt once.
	 */
	public static function heal_rewrites(): void {
		$rules   = get_option( 'rewrite_rules' );
		$archive = is_array( $rules ) && isset( $rules['collections/?$'] );
		$page    = (int) get_option( 'keka_collections_page' ) > 0;
		if ( is_array( $rules ) && $archive === $page ) {
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Post types and their fields.
	 */
	public static function register_types(): void {
		register_post_type(
			self::COLLECTION,
			array(
				'labels'        => array(
					'name'          => __( 'Collections', 'keka-core' ),
					'singular_name' => __( 'Collection', 'keka-core' ),
					'add_new_item'  => __( 'Add collection', 'keka-core' ),
					'edit_item'     => __( 'Edit collection', 'keka-core' ),
					'all_items'     => __( 'All collections', 'keka-core' ),
				),
				'public'        => true,
				// A Collections page built in the editor takes the address; without one the archive shows them.
				'has_archive'   => (int) get_option( 'keka_collections_page' ) ? false : 'collections',
				'rewrite'       => array(
					'slug'       => 'collections',
					'with_front' => false,
				),
				'menu_icon'     => 'dashicons-format-gallery',
				'menu_position' => 21,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
				'show_in_rest'  => true,
			)
		);
		register_post_type(
			self::LOOK,
			array(
				'labels'              => array(
					'name'               => __( 'Line-up', 'keka-core' ),
					'singular_name'      => __( 'Look', 'keka-core' ),
					'add_new_item'       => __( 'Add look', 'keka-core' ),
					'edit_item'          => __( 'Edit look', 'keka-core' ),
					'all_items'          => __( 'All looks', 'keka-core' ),
					'featured_image'     => __( 'Cut-out of the look (transparent PNG or WebP)', 'keka-core' ),
					'set_featured_image' => __( 'Set the cut-out', 'keka-core' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'menu_icon'           => 'dashicons-groups',
				'menu_position'       => 22,
				'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
			)
		);

		$auth = static fn(): bool => current_user_can( 'edit_posts' );
		foreach ( array( 'keka_season', 'keka_place', 'keka_kind' ) as $key ) {
			register_post_meta(
				self::COLLECTION,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => $auth,
				)
			);
		}
		register_post_meta(
			self::COLLECTION,
			'keka_gallery',
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array( 'schema' => array( 'items' => array( 'type' => 'integer' ) ) ),
				'sanitize_callback' => array( self::class, 'sanitize_ids' ),
				'auth_callback'     => $auth,
			)
		);
		register_post_meta(
			self::LOOK,
			'keka_collection',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $auth,
			)
		);
		register_post_meta(
			self::LOOK,
			'keka_products',
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array( 'schema' => array( 'items' => array( 'type' => 'integer' ) ) ),
				'sanitize_callback' => array( self::class, 'sanitize_ids' ),
				'auth_callback'     => $auth,
			)
		);
	}

	/**
	 * A list of positive integers, from an array or a comma-separated string.
	 *
	 * @param mixed $value Raw value.
	 * @return int[]
	 */
	public static function sanitize_ids( mixed $value ): array {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		return array_values( array_filter( array_map( 'absint', (array) $value ) ) );
	}

	/**
	 * Photographs of a collection: its gallery, else its featured image.
	 *
	 * @param int $collection_id Collection ID.
	 * @return int[]
	 */
	public static function gallery( int $collection_id ): array {
		$ids = self::sanitize_ids( get_post_meta( $collection_id, 'keka_gallery', true ) );
		self::prime( $ids );
		$ids = array_values( array_filter( $ids, static fn( int $id ): bool => 'attachment' === get_post_type( $id ) ) );
		if ( ! $ids && has_post_thumbnail( $collection_id ) ) {
			$ids = array( (int) get_post_thumbnail_id( $collection_id ) );
		}
		return $ids;
	}

	/**
	 * Read many posts and their fields in one go instead of one by one.
	 *
	 * @param int[] $ids   Post IDs.
	 * @param bool  $terms Their terms too.
	 */
	public static function prime( array $ids, bool $terms = false ): void {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		if ( count( $ids ) > 1 ) {
			_prime_post_caches( $ids, $terms, true );
		}
	}

	/**
	 * Collections in their set order (menu order, then newest first).
	 *
	 * @return \WP_Post[]
	 */
	public static function collections(): array {
		return get_posts(
			array(
				'post_type'      => self::COLLECTION,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
					'ID'         => 'DESC',
				),
			)
		);
	}

	/**
	 * The line-up, ready for the theme: each look with its cut-out and its pieces.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function looks(): array {
		$posts = get_posts(
			array(
				'post_type'      => self::LOOK,
				'post_status'    => 'publish',
				'posts_per_page' => 24,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'ASC',
					'ID'         => 'ASC',
				),
			)
		);
		$out   = array();
		$need  = array();
		$items = array();
		foreach ( $posts as $post ) {
			$need[]             = (int) get_post_thumbnail_id( $post );
			$need[]             = (int) get_post_meta( $post->ID, 'keka_collection', true );
			$items[ $post->ID ] = self::sanitize_ids( get_post_meta( $post->ID, 'keka_products', true ) );
		}
		$all = array_merge( array(), ...array_values( $items ) );
		self::prime( array_merge( $need, $all ), true );
		self::prime( array_map( static fn( int $id ): int => (int) get_post_thumbnail_id( $id ), $all ) );
		$sizes = Shop::visible();
		foreach ( $posts as $post ) {
			$img = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $post ), 'full' );
			if ( ! $img ) {
				continue;
			}
			$collection = (int) get_post_meta( $post->ID, 'keka_collection', true );
			$pieces     = array();
			foreach ( $items[ $post->ID ] as $product_id ) {
				$piece = Shop::piece( $product_id, $sizes );
				if ( $piece ) {
					$pieces[] = $piece;
				}
			}
			$out[] = array(
				'id'         => $post->ID,
				'name'       => get_the_title( $post ),
				'collection' => $collection ? get_the_title( $collection ) : '',
				'season'     => $collection ? (string) get_post_meta( $collection, 'keka_season', true ) : '',
				'link'       => $collection ? get_permalink( $collection ) : '',
				'cut'        => array( $img[0], (int) $img[1], (int) $img[2] ),
				'pieces'     => $pieces,
			);
		}
		return $out;
	}
}
