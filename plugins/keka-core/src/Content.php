<?php
/**
 * Content types: collections (each with its photographs) and the looks of the runway line-up.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Collections and looks.
 */
final class Content {

	public const COLLECTION = 'keka_collection';
	public const LOOK       = 'keka_look';

	/** What the pages show at most: the flight through the collections and the line-up of the home page. */
	public const COLLECTIONS = 100;
	public const LOOKS       = 24;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_types' ) );
		add_action( 'init', array( self::class, 'heal_rewrites' ), 99 );
		add_filter( 'wpseo_metadesc', array( self::class, 'description' ) );
		add_action( 'load-revision.php', array( self::class, 'show_in_revisions' ) );
		add_action( 'wp_ajax_get-revision-diffs', array( self::class, 'show_in_revisions' ), 0 );
	}

	/**
	 * The Revisions screen shows the season, the place and the photographs in their order next to the text.
	 */
	public static function show_in_revisions(): void {
		$labels = array(
			'keka_season'  => __( 'Season', 'keka-core' ),
			'keka_place'   => __( 'Shown at', 'keka-core' ),
			'keka_gallery' => __( 'Photographs, in order', 'keka-core' ),
		);
		add_filter(
			'_wp_post_revision_fields',
			static function ( array $fields, $post = null ) use ( $labels ): array {
				$post   = is_object( $post ) ? get_object_vars( $post ) : (array) $post;
				$parent = 'revision' === ( $post['post_type'] ?? '' ) ? (int) ( $post['post_parent'] ?? 0 ) : (int) ( $post['ID'] ?? 0 );
				return self::COLLECTION === get_post_type( $parent ) ? $fields + $labels : $fields;
			},
			10,
			2
		);
		foreach ( array_keys( $labels ) as $key ) {
			add_filter(
				'_wp_post_revision_field_' . $key,
				static function ( $value, $field, $revision ) use ( $key ): string {
					$stored = $revision instanceof \WP_Post ? get_metadata( 'post', $revision->ID, $key, true ) : $value;
					if ( 'keka_gallery' !== $key ) {
						return (string) $stored;
					}
					$lines = array();
					foreach ( self::sanitize_ids( $stored ) as $n => $id ) {
						$lines[] = sprintf( '%02d  %s', $n + 1, wp_basename( (string) get_attached_file( $id ) ) );
					}
					return implode( "\n", $lines );
				},
				10,
				3
			);
		}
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
					'revisions_enabled' => true,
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
				'revisions_enabled' => true,
			)
		);
		// The product tag that marks the pieces of the collection, so its address may change freely.
		register_post_meta(
			self::COLLECTION,
			'keka_tag',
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
	 * The product tag of a collection's pieces: the one chosen for it, else the tag with the collection's address.
	 *
	 * @param int $collection_id Collection ID.
	 */
	public static function tag( int $collection_id ): ?\WP_Term {
		if ( ! taxonomy_exists( 'product_tag' ) ) {
			return null;
		}
		$chosen = (int) get_post_meta( $collection_id, 'keka_tag', true );
		$term   = $chosen ? get_term( $chosen, 'product_tag' ) : null;
		if ( ! $term instanceof \WP_Term ) {
			$slug = (string) get_post_field( 'post_name', $collection_id );
			$term = '' !== $slug ? get_term_by( 'slug', $slug, 'product_tag' ) : null;
		}
		return $term instanceof \WP_Term ? $term : null;
	}

	/**
	 * This visitor may see what is inside a collection: it is published and its password, if any, was given
	 * (or the visitor edits it).
	 *
	 * @param int $collection_id Collection ID.
	 */
	public static function readable( int $collection_id ): bool {
		if ( post_password_required( $collection_id ) ) {
			return false;
		}
		return 'publish' === get_post_status( $collection_id ) || current_user_can( 'edit_post', $collection_id );
	}

	/**
	 * Photographs of a collection: its gallery, else its featured image.
	 *
	 * @param int $collection_id Collection ID.
	 * @param int $most          Only so many from the start, 0 for all. The others are not read: a show has hundreds.
	 * @return int[]
	 */
	public static function gallery( int $collection_id, int $most = 0 ): array {
		$all = self::sanitize_ids( get_post_meta( $collection_id, 'keka_gallery', true ) );
		$ids = array();
		foreach ( array_chunk( $all, 0 < $most ? $most : max( 1, count( $all ) ) ) as $part ) {
			self::prime( $part );
			array_push( $ids, ...array_filter( $part, static fn( int $id ): bool => 'attachment' === get_post_type( $id ) ) );
			if ( 0 < $most && count( $ids ) >= $most ) {
				return array_slice( $ids, 0, $most );
			}
		}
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
	 * @param bool $locked Those behind a password too (for the lists in the admin).
	 * @param int  $photos So many photographs of each will be asked for next: they are read together.
	 * @param int  $most   How many collections.
	 * @return \WP_Post[]
	 */
	public static function collections( bool $locked = false, int $photos = 0, int $most = self::COLLECTIONS ): array {
		$found = get_posts(
			array(
				'post_type'      => self::COLLECTION,
				'post_status'    => 'publish',
				'has_password'   => $locked ? null : false,
				'posts_per_page' => $most,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
					'ID'         => 'DESC',
				),
			)
		);
		if ( 0 < $photos ) {
			self::prime( array_merge( ...array_map( static fn( \WP_Post $c ): array => array_slice( self::sanitize_ids( get_post_meta( $c->ID, 'keka_gallery', true ) ), 0, $photos ), $found ) ) );
		}
		return $found;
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
				'has_password'   => false,
				'posts_per_page' => self::LOOKS,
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
			$collection = $collection && self::readable( $collection ) ? $collection : 0;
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
