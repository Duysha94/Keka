<?php
/**
 * What the setup writes: collections, pieces, the line-up and news. Whatever is already on the site is found and left as it is.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Setup;

use Keka\Core\Content;
use Keka\Core\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Content from the seed.
 *
 * @phpstan-import-type Collection from Seed
 * @phpstan-import-type Piece from Seed
 * @phpstan-import-type Story from Seed
 */
final class Catalogue {

	/**
	 * Where each collection lives on the site today: a lookbook of the previous theme (all its photographs
	 * and its words), or a news story (its photographs; the words are written for the collection).
	 */
	private const SOURCES = array(
		'trace'  => array( 'post', 'keka-presented-trace-at-london-fashion-day-season-7' ),
		'tudor'  => array( 'post', 'keka-brings-tudor-inspired-fashion-to-life-at-london-fashion-day' ),
		'ss24'   => array( 'portfolio', 'keka-ss24' ),
		'ss18'   => array( 'portfolio', 'keka-ss18' ),
		'cruise' => array( 'portfolio', '%d0%ba%d0%b5%d0%ba%d0%b0-cruise' ),
		'fw1617' => array( 'portfolio', 'keka-fall-winter-16-17' ),
		'pugs'   => array( 'portfolio', 'pugs-ss16' ),
		'moon'   => array( 'portfolio', 'keka-to-the-moon-fw15-16' ),
		'fw1415' => array( 'portfolio', 'fall-winter-14-15' ),
	);

	/**
	 * What it works with.
	 *
	 * @param Seed    $seed    What to bring.
	 * @param Library $library Photographs.
	 * @param Journal $log     Journal of the run.
	 */
	public function __construct( private readonly Seed $seed, private readonly Library $library, private readonly Journal $log ) {}

	/**
	 * One collection with its photographs: from the site's lookbook when there is one (every photograph,
	 * its own words), else from the seed. A collection already there is left as it is.
	 *
	 * @param array<string, mixed> $c Seed collection.
	 * @phpstan-param Collection $c
	 */
	public function collection( array $c ): void {
		$source = $this->source( (string) $c['slug'] );
		$words  = $source && 'portfolio' === $source->post_type ? self::content_words( $source->post_content ) : '';
		$id     = $this->find( Content::COLLECTION, 'collection:' . $c['slug'], $c['postSlug'] );
		if ( ! $id ) {
			$id = (int) wp_insert_post(
				array(
					'post_type'    => Content::COLLECTION,
					'post_status'  => 'publish',
					'post_title'   => $c['title'],
					'post_name'    => $c['postSlug'],
					'post_content' => wp_slash( '' !== $words ? $words : self::paragraphs( array( $c['text'] ) ) ),
					'post_excerpt' => $c['text'],
					'menu_order'   => (int) $c['order'],
				)
			);
			$this->log->add( sprintf( 'Collection %s created%s.', $c['title'], $source ? ' from "' . $source->post_title . '"' : '' ) );
		} else {
			$this->log->add( sprintf( 'Collection %s already there.', $c['title'] ) );
		}
		update_post_meta( $id, '_keka_seed_key', 'collection:' . $c['slug'] );
		foreach ( array(
			'keka_season' => $c['season'],
			'keka_place'  => $c['place'],
			'keka_kind'   => $c['kind'],
		) as $key => $value ) {
			if ( '' === (string) get_post_meta( $id, $key, true ) ) {
				update_post_meta( $id, $key, $value );
			}
		}
		if ( ! get_post_meta( $id, 'keka_gallery', true ) ) {
			$ids = $source ? self::content_photos( $source->post_content ) : array();
			if ( ! $ids ) {
				$ids = array_values( array_filter( array_map( fn( array $m ): int => $this->library->photo( $m, $id ), $c['photos'] ) ) );
			}
			update_post_meta( $id, 'keka_gallery', $ids );
			if ( $ids && ! has_post_thumbnail( $id ) ) {
				set_post_thumbnail( $id, $ids[0] );
			}
			$this->log->add( sprintf( '  %d photographs.', count( $ids ) ) );
		}
		// The lookbook's search fields (Yoast) go with it, where the collection has none of its own.
		if ( $source && 'portfolio' === $source->post_type ) {
			foreach ( array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', '_yoast_wpseo_focuskeywords', '_yoast_wpseo_keywordsynonyms' ) as $key ) {
				$value = get_post_meta( $source->ID, $key, true );
				if ( '' !== $value && '' === (string) get_post_meta( $id, $key, true ) ) {
					update_post_meta( $id, $key, wp_slash( $value ) );
				}
			}
		}
		// Old addresses of the lookbook lead to the collection.
		$old = array_filter( array( (string) ( $c['legacy'] ?? '' ), $source && 'portfolio' === $source->post_type ? $source->post_name : '' ) );
		foreach ( array_unique( $old ) as $slug ) {
			Redirects::add( $slug, $id );
			Redirects::add( 'lookbook/' . $slug, $id );
			Redirects::add( 'portfolio/' . $slug, $id );
		}
	}

	/**
	 * One piece: a variable product in sizes XS–XL, its packshot, the look and the runway photograph.
	 *
	 * @param array<string, mixed> $p Seed product.
	 * @phpstan-param Piece $p
	 */
	public function product( array $p ): void {
		if ( wc_get_product_id_by_sku( $p['sku'] ) ) {
			$this->log->add( sprintf( 'Piece %s already there.', $p['name'] ) );
			return;
		}
		$size_ids = $this->sizes();
		$cats     = $this->seed->categories;
		$cat      = $this->term( 'product_cat', $p['cat'], $cats[ $p['cat'] ] ?? ucfirst( $p['cat'] ) );
		update_term_meta( $cat, 'order', (int) array_search( $p['cat'], array_keys( $cats ), true ) );
		$tag = $this->term( 'product_tag', $p['collection'], 'trace' === $p['collection'] ? 'TRACE' : ucfirst( $p['collection'] ) );

		$collection = $this->collection_id( (string) $p['collection'] );
		if ( $tag && $collection && ! (int) get_post_meta( $collection, 'keka_tag', true ) ) {
			update_post_meta( $collection, 'keka_tag', $tag );
		}

		$product = new \WC_Product_Variable();
		$product->set_name( $p['name'] );
		$product->set_status( 'publish' );
		$product->set_sku( $p['sku'] );
		$product->set_description( $p['desc'] );
		$product->set_category_ids( array_filter( array( $cat ) ) );
		$product->set_tag_ids( array_filter( array( $tag ) ) );
		$size = new \WC_Product_Attribute();
		$size->set_id( (int) wc_attribute_taxonomy_id_by_name( 'pa_size' ) );
		$size->set_name( 'pa_size' );
		$size->set_options( $size_ids );
		$size->set_visible( true );
		$size->set_variation( true );
		$colour = new \WC_Product_Attribute();
		$colour->set_name( 'Colour' );
		$colour->set_options( array( $p['colour'] ) );
		$colour->set_visible( true );
		$colour->set_variation( false );
		$product->set_attributes( array( $size, $colour ) );
		$product->update_meta_data( '_keka_look', $p['look'] );
		$id = $product->save();

		$product->set_image_id( $this->library->media( $p['packshot'], $id ) );
		$product->set_gallery_image_ids( array_filter( array( $this->library->media( $p['cut'], $id ), $this->library->photo( $p['photo'], $id ) ) ) );
		$product->save();

		foreach ( $size_ids as $i => $tid ) {
			$term      = get_term( $tid, 'pa_size' );
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $id );
			$variation->set_attributes( array( 'pa_size' => $term instanceof \WP_Term ? $term->slug : '' ) );
			$variation->set_regular_price( (string) $p['price'] );
			$variation->set_stock_status( 'instock' );
			$variation->set_menu_order( $i );
			$variation->set_status( 'publish' );
			$variation->save();
		}
		\WC_Product_Variable::sync( $id );
		$this->log->add( sprintf( 'Piece %s created, sizes XS–XL, sample price %s.', $p['name'], $p['price'] ) );
	}

	/**
	 * The line-up: each look with its cut-out and its pieces.
	 */
	public function looks(): void {
		foreach ( $this->seed->looks as $i => $l ) {
			$id = $this->find( Content::LOOK, 'look:' . $l['key'] );
			if ( $id ) {
				$this->log->add( sprintf( 'Look %s already there.', $l['name'] ) );
				continue;
			}
			$id = (int) wp_insert_post(
				array(
					'post_type'   => Content::LOOK,
					'post_status' => 'publish',
					'post_title'  => $l['name'],
					'menu_order'  => $i,
				)
			);
			update_post_meta( $id, '_keka_seed_key', 'look:' . $l['key'] );
			set_post_thumbnail( $id, $this->library->media( $l['cut'], $id ) );
			$collection = $this->collection_id( $l['collection'] );
			update_post_meta( $id, 'keka_collection', $collection );
			$products = function_exists( 'wc_get_product_id_by_sku' ) ? array_values( array_filter( array_map( 'wc_get_product_id_by_sku', $l['skus'] ) ) ) : array();
			update_post_meta( $id, 'keka_products', $products );
			$this->log->add( sprintf( 'Look %s created with %d pieces.', $l['name'], count( $products ) ) );
		}
	}

	/**
	 * One news story; the stories already on the site are kept as they are.
	 *
	 * @param array<string, mixed> $n Seed story.
	 * @phpstan-param Story $n
	 */
	public function news( array $n ): void {
		if ( get_page_by_path( $n['slug'], OBJECT, 'post' ) ) {
			$this->log->add( sprintf( 'Story "%s" already on the site.', $n['title'] ) );
			return;
		}
		$date  = strlen( (string) $n['date'] ) === 7 ? $n['date'] . '-15' : $n['date'];
		$id    = (int) wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $n['title'],
				'post_name'     => $n['slug'],
				'post_date'     => $date . ' 10:00:00',
				'post_content'  => wp_slash( self::paragraphs( $n['body'] ) ),
				'post_category' => array( $this->term( 'category', 'news', 'News' ) ),
			)
		);
		$cover = $this->library->photo( $n['cover'], $id );
		if ( $cover ) {
			set_post_thumbnail( $id, $cover );
		}
		$this->log->add( sprintf( 'Story "%s" created.', $n['title'] ) );
	}

	/**
	 * A post found by its seed key, or by its slug.
	 *
	 * @param string $type Post type.
	 * @param string $key  Seed key.
	 * @param string $slug Slug.
	 */
	public function find( string $type, string $key, string $slug = '' ): int {
		$found = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'any',
				'meta_key'       => '_keka_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off setup.
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off setup.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		if ( $found ) {
			return (int) $found[0];
		}
		if ( $slug ) {
			$post = get_page_by_path( $slug, OBJECT, $type );
			if ( $post instanceof \WP_Post ) {
				return $post->ID;
			}
		}
		return 0;
	}

	/**
	 * A collection's ID from its seed slug.
	 *
	 * @param string $slug Seed slug.
	 */
	public function collection_id( string $slug ): int {
		foreach ( $this->seed->collections as $c ) {
			if ( $c['slug'] === $slug ) {
				return $this->find( Content::COLLECTION, 'collection:' . $c['slug'], $c['postSlug'] );
			}
		}
		return 0;
	}

	/**
	 * The lookbook or story a collection comes from, if the site has it.
	 *
	 * @param string $slug Seed slug.
	 */
	private function source( string $slug ): ?\WP_Post {
		if ( ! isset( self::SOURCES[ $slug ] ) ) {
			return null;
		}
		[ $type, $name ] = self::SOURCES[ $slug ];
		$found           = get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => 'publish',
				'name'             => $name,
				'posts_per_page'   => 1,
				'suppress_filters' => true,
			)
		);
		if ( $found ) {
			return $found[0];
		}
		foreach ( 'portfolio' === $type ? get_posts(
			array(
				'post_type'        => 'portfolio',
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'suppress_filters' => true,
			)
		) : array() as $post ) {
			if ( strtolower( $post->post_name ) === $name ) {
				return $post;
			}
		}
		return null;
	}

	/**
	 * Every photograph in a post, in order: images, galleries, Simply Gallery galleries.
	 *
	 * @param string $content Post content.
	 * @return int[]
	 */
	private static function content_photos( string $content ): array {
		$ids  = array();
		$walk = static function ( array $blocks ) use ( &$walk, &$ids ): void {
			foreach ( $blocks as $block ) {
				$name = (string) $block['blockName'];
				if ( 'core/image' === $name && ! empty( $block['attrs']['id'] ) ) {
					$ids[] = (int) $block['attrs']['id'];
				} elseif ( 'core/gallery' === $name && ! empty( $block['attrs']['ids'] ) ) {
					$ids = array_merge( $ids, array_map( 'intval', (array) $block['attrs']['ids'] ) );
				} elseif ( str_starts_with( $name, 'pgcsimplygalleryblock/' ) ) {
					foreach ( (array) ( $block['attrs']['images'] ?? array() ) as $image ) {
						if ( is_array( $image ) && ! empty( $image['id'] ) ) {
							$ids[] = (int) $image['id'];
						}
					}
				}
				$walk( (array) $block['innerBlocks'] );
			}
		};
		$walk( parse_blocks( $content ) );
		return array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => (bool) wp_attachment_is_image( $id ) ) ) );
	}

	/**
	 * The words of a lookbook: its paragraphs, headings and lists, without its photographs.
	 *
	 * @param string $content Post content.
	 */
	private static function content_words( string $content ): string {
		$keep = array( 'core/paragraph', 'core/heading', 'core/list', 'core/quote' );
		$out  = '';
		foreach ( parse_blocks( $content ) as $block ) {
			if ( in_array( $block['blockName'], $keep, true ) && '' !== trim( wp_strip_all_tags( render_block( $block ) ) ) ) {
				$out .= serialize_block( $block ) . "\n\n";
			}
		}
		return $out;
	}

	/**
	 * Paragraph blocks from plain paragraphs.
	 *
	 * @param string[] $paragraphs Paragraphs.
	 */
	private static function paragraphs( array $paragraphs ): string {
		$out = '';
		foreach ( $paragraphs as $p ) {
			$out .= "<!-- wp:paragraph -->\n<p>" . esc_html( $p ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		return $out;
	}

	/**
	 * The size attribute (XS–XL) and its terms.
	 *
	 * @return int[] Term IDs in order.
	 */
	private function sizes(): array {
		if ( ! taxonomy_exists( 'pa_size' ) ) {
			if ( ! wc_attribute_taxonomy_id_by_name( 'pa_size' ) ) {
				wc_create_attribute(
					array(
						'name'     => 'Size',
						'slug'     => 'size',
						'type'     => 'select',
						'order_by' => 'menu_order',
					)
				);
			}
			register_taxonomy( 'pa_size', array( 'product' ), array( 'hierarchical' => false ) );
		}
		$ids = array();
		foreach ( array( 'XS', 'S', 'M', 'L', 'XL' ) as $i => $name ) {
			$term = get_term_by( 'slug', strtolower( $name ), 'pa_size' );
			if ( ! $term ) {
				$made = wp_insert_term( $name, 'pa_size', array( 'slug' => strtolower( $name ) ) );
				$tid  = is_wp_error( $made ) ? 0 : (int) $made['term_id'];
				if ( $tid ) {
					update_term_meta( $tid, 'order', $i );
				}
			} else {
				$tid = (int) $term->term_id;
			}
			if ( $tid ) {
				$ids[] = $tid;
			}
		}
		return $ids;
	}

	/**
	 * A term by slug, created with a name when missing.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param string $slug     Slug.
	 * @param string $name     Name.
	 */
	private function term( string $taxonomy, string $slug, string $name ): int {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( $term instanceof \WP_Term ) {
			return (int) $term->term_id;
		}
		$made = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
		return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
	}
}
