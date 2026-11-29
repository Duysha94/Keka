<?php
/**
 * The site setup: collections, pieces, the line-up, news, pages and menus, from data/seed.json.
 *
 * Safe to run again: anything already there is found and kept, nothing is overwritten or deleted.
 * Photographs are first looked up in the site's own media library (keka.design already holds them);
 * only the new cut-outs, packshots and the film are uploaded from the plugin.
 *
 * @package Keka\Core
 */

namespace Keka\Core\Setup;

use Keka\Core\Content;
use Keka\Core\Redirects;
use Keka\Core\Settings;
use function Keka\Core\path;

defined( 'ABSPATH' ) || exit;

/**
 * Importer, run in small steps so no request runs long.
 */
final class Importer {

	public const STEPS = array( 'film', 'collections', 'products', 'looks', 'news', 'pages', 'menus' );

	/**
	 * Seed data.
	 *
	 * @var array<string, mixed>
	 */
	private array $seed;

	/**
	 * Messages for the screen.
	 *
	 * @var string[]
	 */
	private array $log = array();

	/**
	 * Load the seed.
	 */
	public function __construct() {
		$raw        = file_get_contents( path( 'data/seed.json' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$this->seed = is_string( $raw ) ? (array) json_decode( $raw, true ) : array();
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	/**
	 * Run one batch of a step.
	 *
	 * @param string $step   Step name.
	 * @param int    $offset Where to continue.
	 * @return array{done: bool, next: int, total: int, log: string[]}
	 */
	public function run( string $step, int $offset = 0 ): array {
		$total = 1;
		$next  = $offset + 1;
		switch ( $step ) {
			case 'film':
				$this->film();
				break;
			case 'collections':
				$total = count( $this->seed['collections'] ?? array() );
				if ( $offset < $total ) {
					$this->collection( $this->seed['collections'][ $offset ] );
				}
				break;
			case 'products':
				$total = class_exists( 'WooCommerce' ) ? count( $this->seed['products'] ?? array() ) : 0;
				if ( 0 === $total ) {
					$this->log[] = __( 'WooCommerce is not active: the shop is skipped.', 'keka-core' );
				} elseif ( $offset < $total ) {
					$this->product( $this->seed['products'][ $offset ] );
				}
				break;
			case 'looks':
				$this->looks();
				break;
			case 'news':
				$total = count( $this->seed['news'] ?? array() );
				if ( $offset < $total ) {
					$this->news( $this->seed['news'][ $offset ] );
				}
				break;
			case 'pages':
				$this->pages();
				break;
			case 'menus':
				$this->menus();
				break;
			default:
				$this->log[] = 'Unknown step.';
		}
		return array(
			'done'  => $next >= $total,
			'next'  => $next,
			'total' => $total,
			'log'   => $this->log,
		);
	}

	/**
	 * What is already in place, for the setup screen.
	 *
	 * @return array<string, array{0: int, 1: int}> step => [present, expected]
	 */
	public function status(): array {
		$have  = static fn( string $type, string $key ): int => count(
			get_posts(
				array(
					'post_type'      => $type,
					'post_status'    => 'any',
					'meta_key'       => '_keka_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- setup screen only.
					'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- setup screen only.
					'fields'         => 'ids',
					'posts_per_page' => 1,
				)
			)
		);
		$count = static fn( array $items, callable $test ): int => count( array_filter( $items, $test ) );
		$out   = array(
			'film'        => array( Settings::get( 'film_desktop' ) ? 1 : 0, 1 ),
			'collections' => array( $count( $this->seed['collections'] ?? array(), fn( array $c ): bool => (bool) $this->find( Content::COLLECTION, 'collection:' . $c['slug'], $c['postSlug'] ) ), count( $this->seed['collections'] ?? array() ) ),
			'products'    => array( function_exists( 'wc_get_product_id_by_sku' ) ? $count( $this->seed['products'] ?? array(), static fn( array $p ): bool => (bool) wc_get_product_id_by_sku( $p['sku'] ) ) : 0, count( $this->seed['products'] ?? array() ) ),
			'looks'       => array( $count( $this->seed['looks'] ?? array(), static fn( array $l ): bool => (bool) $have( Content::LOOK, 'look:' . $l['key'] ) ), count( $this->seed['looks'] ?? array() ) ),
			'news'        => array( $count( $this->seed['news'] ?? array(), static fn( array $n ): bool => (bool) get_page_by_path( $n['slug'], OBJECT, 'post' ) ), count( $this->seed['news'] ?? array() ) ),
			'pages'       => array( ( $this->page_id( 'home' ) ? 1 : 0 ) + ( $this->page_id( 'about' ) ? 1 : 0 ), 2 ),
			'menus'       => array( has_nav_menu( 'primary' ) ? 1 : 0, 1 ),
		);
		return $out;
	}

	// ------------------------------------------------------------------ media

	/**
	 * A photograph that already lives on keka.design: reuse it from the media library, else bring it in.
	 *
	 * @param array<string, mixed> $m      {file, url}.
	 * @param int                  $parent_id Post to attach to.
	 */
	private function photo( array $m, int $parent_id = 0 ): int {
		$url = (string) ( $m['url'] ?? '' );
		$key = $url ? $url : (string) ( $m['file'] ?? '' );
		$id  = $this->seeded( $key );
		if ( $id ) {
			return $id;
		}
		if ( $url ) {
			$id = attachment_url_to_postid( $url );
			if ( ! $id && preg_match( '#/wp-content/uploads/(.+)$#', $url, $mm ) ) {
				$found = get_posts(
					array(
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'meta_key'       => '_wp_attached_file', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off setup.
						'meta_value'     => $mm[1], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off setup.
						'fields'         => 'ids',
						'posts_per_page' => 1,
					)
				);
				$id    = $found ? (int) $found[0] : 0;
			}
			if ( $id ) {
				return (int) $id;
			}
		}
		$local = defined( 'KEKA_SEED_MEDIA_DIR' ) ? trailingslashit( (string) KEKA_SEED_MEDIA_DIR ) . ( $m['file'] ?? '' ) : '';
		return $this->sideload( $local && is_readable( $local ) ? $local : '', $url, $key, $parent_id );
	}

	/**
	 * A file that ships with the plugin (cut-outs, packshots, the film).
	 *
	 * @param string $rel       Path under data/media.
	 * @param int    $parent_id Post to attach to.
	 */
	private function bundled( string $rel, int $parent_id = 0 ): int {
		$key = 'keka-core/' . $rel;
		$id  = $this->seeded( $key );
		return $id ? $id : $this->sideload( path( 'data/media/' . $rel ), '', $key, $parent_id );
	}

	/**
	 * An attachment brought in by an earlier run.
	 *
	 * @param string $key Seed key.
	 */
	private function seeded( string $key ): int {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'meta_key'       => '_keka_seed', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off setup.
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off setup.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Copy a local file, or download an address, into the media library.
	 *
	 * @param string $local  Local file.
	 * @param string $url    Remote address.
	 * @param string $key    Seed key remembered on the attachment.
	 * @param int    $parent_id Post to attach to.
	 */
	private function sideload( string $local, string $url, string $key, int $parent_id ): int {
		if ( $local ) {
			$tmp = wp_tempnam( basename( $local ) );
			if ( ! $tmp || ! copy( $local, $tmp ) ) {
				$this->log[] = 'Could not copy ' . basename( $local );
				return 0;
			}
			$name = basename( $local );
		} elseif ( $url ) {
			$tmp = download_url( $url, 60 );
			if ( is_wp_error( $tmp ) ) {
				$this->log[] = 'Could not download ' . $url . ': ' . $tmp->get_error_message();
				return 0;
			}
			$name = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		} else {
			$this->log[] = 'No source for ' . $key;
			return 0;
		}
		$id = media_handle_sideload(
			array(
				'name'     => $name,
				'tmp_name' => $tmp,
			),
			$parent_id
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			$this->log[] = 'Could not add ' . $name . ': ' . $id->get_error_message();
			return 0;
		}
		update_post_meta( $id, '_keka_seed', $key );
		return (int) $id;
	}

	// ------------------------------------------------------------------ content

	/**
	 * A post found by its seed key, or by its slug.
	 *
	 * @param string $type Post type.
	 * @param string $key  Seed key.
	 * @param string $slug Slug.
	 */
	private function find( string $type, string $key, string $slug = '' ): int {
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
	 * The film of the home page.
	 */
	private function film(): void {
		$film = $this->seed['film'] ?? array();
		$set  = array();
		foreach ( array(
			'film_desktop'   => 'desktop',
			'film_mobile'    => 'mobile',
			'poster_desktop' => 'posterDesktop',
			'poster_mobile'  => 'posterMobile',
		) as $setting => $key ) {
			if ( ! Settings::get( $setting ) && ! empty( $film[ $key ] ) ) {
				$set[ $setting ] = $this->bundled( $film[ $key ] );
			}
		}
		if ( $set ) {
			Settings::update( $set );
		}
		$this->log[] = $set ? __( 'Film added to the media library.', 'keka-core' ) : __( 'Film already set.', 'keka-core' );
	}

	/**
	 * One collection with its photographs.
	 *
	 * @param array<string, mixed> $c Seed collection.
	 */
	private function collection( array $c ): void {
		$id = $this->find( Content::COLLECTION, 'collection:' . $c['slug'], $c['postSlug'] );
		if ( ! $id ) {
			$id          = (int) wp_insert_post(
				array(
					'post_type'    => Content::COLLECTION,
					'post_status'  => 'publish',
					'post_title'   => $c['title'],
					'post_name'    => $c['postSlug'],
					'post_content' => wp_slash( self::paragraphs( array( $c['text'] ) ) ),
					'menu_order'   => (int) $c['order'],
				)
			);
			$this->log[] = sprintf( 'Collection %s created.', $c['title'] );
		} else {
			$this->log[] = sprintf( 'Collection %s already there.', $c['title'] );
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
		if ( ! Content::gallery( $id ) || ! get_post_meta( $id, 'keka_gallery', true ) ) {
			$ids = array_values( array_filter( array_map( fn( array $m ): int => $this->photo( $m, $id ), $c['photos'] ) ) );
			update_post_meta( $id, 'keka_gallery', $ids );
			if ( $ids && ! has_post_thumbnail( $id ) ) {
				set_post_thumbnail( $id, $ids[0] );
			}
			$this->log[] = sprintf( '  %d photographs.', count( $ids ) );
		}
		if ( ! empty( $c['legacy'] ) ) {
			Redirects::add( $c['legacy'], $id );
		}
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

	/**
	 * One piece: a variable product in sizes XS–XL, its packshot, the look and the runway photograph.
	 *
	 * @param array<string, mixed> $p Seed product.
	 */
	private function product( array $p ): void {
		if ( wc_get_product_id_by_sku( $p['sku'] ) ) {
			$this->log[] = sprintf( 'Piece %s already there.', $p['name'] );
			return;
		}
		$size_ids = $this->sizes();
		$cats     = array_column( $this->seed['cats'] ?? array(), 'name', 'slug' );
		$cat      = $this->term( 'product_cat', $p['cat'], $cats[ $p['cat'] ] ?? ucfirst( $p['cat'] ) );
		update_term_meta( $cat, 'order', (int) array_search( $p['cat'], array_keys( $cats ), true ) );
		$tag = $this->term( 'product_tag', $p['collection'], 'trace' === $p['collection'] ? 'TRACE' : ucfirst( $p['collection'] ) );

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

		$product->set_image_id( $this->bundled( $p['packshot'], $id ) );
		$product->set_gallery_image_ids( array_filter( array( $this->bundled( $p['cut'], $id ), $this->photo( $p['photo'], $id ) ) ) );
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
		$this->log[] = sprintf( 'Piece %s created, sizes XS–XL, sample price %s.', $p['name'], $p['price'] );
	}

	/**
	 * The line-up: each look with its cut-out and its pieces.
	 */
	private function looks(): void {
		foreach ( $this->seed['looks'] ?? array() as $i => $l ) {
			$id = $this->find( Content::LOOK, 'look:' . $l['key'] );
			if ( $id ) {
				$this->log[] = sprintf( 'Look %s already there.', $l['name'] );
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
			set_post_thumbnail( $id, $this->bundled( $l['cut'], $id ) );
			$collection = $this->collection_id( $l['collection'] );
			update_post_meta( $id, 'keka_collection', $collection );
			$products = function_exists( 'wc_get_product_id_by_sku' ) ? array_values( array_filter( array_map( 'wc_get_product_id_by_sku', $l['skus'] ) ) ) : array();
			update_post_meta( $id, 'keka_products', $products );
			$this->log[] = sprintf( 'Look %s created with %d pieces.', $l['name'], count( $products ) );
		}
	}

	/**
	 * A collection's ID from its seed slug.
	 *
	 * @param string $slug Seed slug.
	 */
	private function collection_id( string $slug ): int {
		foreach ( $this->seed['collections'] ?? array() as $c ) {
			if ( $c['slug'] === $slug ) {
				return $this->find( Content::COLLECTION, 'collection:' . $c['slug'], $c['postSlug'] );
			}
		}
		return 0;
	}

	/**
	 * One news story; the stories already on the site are kept as they are.
	 *
	 * @param array<string, mixed> $n Seed story.
	 */
	private function news( array $n ): void {
		if ( get_page_by_path( $n['slug'], OBJECT, 'post' ) ) {
			$this->log[] = sprintf( 'Story "%s" already on the site.', $n['title'] );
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
		$cover = $this->photo( $n['cover'], $id );
		if ( $cover ) {
			set_post_thumbnail( $id, $cover );
		}
		$this->log[] = sprintf( 'Story "%s" created.', $n['title'] );
	}

	/**
	 * A page made by the setup.
	 *
	 * @param string $role home or about.
	 */
	private function page_id( string $role ): int {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'meta_key'       => '_keka_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off setup.
				'meta_value'     => $role, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off setup.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * A block comment.
	 *
	 * @param string               $name  Block name without namespace.
	 * @param array<string, mixed> $attrs Attributes.
	 */
	private static function block( string $name, array $attrs = array() ): string {
		return serialize_block(
			array(
				'blockName'    => 'keka/' . $name,
				'attrs'        => $attrs,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		) . "\n\n";
	}

	/**
	 * Home, About and the news page; the home page becomes the front page.
	 */
	private function pages(): void {
		$trace = $this->collection_id( 'trace' );
		$tudor = $this->collection_id( 'tudor' );
		$home  = $this->page_id( 'home' );
		if ( ! $home ) {
			$content = self::block( 'walk', array( 'linkUrl' => $trace ? (string) get_permalink( $trace ) : '' ) )
				. self::block(
					'campaign',
					array(
						'collection' => $trace,
						'meta'       => 'Collection 2026, London Fashion Day Season 7',
						'text'       => 'Form, clarity of line and the quiet presence of memory. Classic tailoring meets softer volumes, pleating and light layers.',
					)
				)
				. self::block( 'newin' ) . self::block( 'categories' )
				. self::block(
					'duo',
					array(
						'collection' => $tudor,
						'title'      => 'Tudor',
						'meta'       => 'Collection AW25-26, London Fashion Day Season 5',
						'text'       => 'Tudor tailoring and its decorative details, reinterpreted in contemporary silhouettes.',
					)
				)
				. self::block( 'news' ) . self::block( 'newsletter' );
			$home    = (int) wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Home',
					'post_name'    => 'home',
					'post_content' => wp_slash( $content ),
				)
			);
			update_post_meta( $home, '_keka_page', 'home' );
			$this->log[] = __( 'Home page created from KEKA blocks.', 'keka-core' );
		}
		if ( false === get_option( 'keka_previous_reading' ) ) {
			// The front page and the posts page as they were, so KEKA → Setup can put them back.
			add_option(
				'keka_previous_reading',
				array(
					'show_on_front'  => (string) get_option( 'show_on_front' ),
					'page_on_front'  => (int) get_option( 'page_on_front' ),
					'page_for_posts' => (int) get_option( 'page_for_posts' ),
				),
				'',
				false
			);
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );

		if ( ! $this->page_id( 'about' ) ) {
			$news_link = static function ( string $slug ): string {
				$post = get_page_by_path( $slug, OBJECT, 'post' );
				return $post instanceof \WP_Post ? (string) get_permalink( $post ) : '';
			};
			$photos    = $this->seed['photos'] ?? array();
			$content   = self::block(
				'abouthero',
				array( 'image' => isset( $photos['photo-229'] ) ? $this->photo( $photos['photo-229'] ) : 0 )
			)
				. self::block( 'manifesto', array( 'text' => 'KEKA treats clothing as a *visual language.* Precise construction and contemporary tailoring meet softer silhouettes, *masculine* meets *feminine,* history meets the present. Every piece begins as a sketch by Kostiantyn Lieontiev, designer of KEKA and founder of London Fashion Day, and is made with Atelier Novikova in Ukraine, in wool, linen, cotton, knitwear and organza. _Who wears it, of whatever gender or age, is not the question. How it holds the body is._' ) )
				. self::block(
					'zoom',
					array(
						'image' => isset( $photos['DSC02726'] ) ? $this->photo( $photos['DSC02726'] ) : 0,
						'quote' => '“Minimalism is not the absence of detail. It is the decision to leave only what matters.” KEKA',
					)
				)
				. self::block(
					'runs',
					array(
						'rows' => implode(
							"\n",
							array(
								'May 2026 | TRACE | London Fashion Day, Season 7 | ' . $news_link( 'keka-presented-trace-at-london-fashion-day-season-7' ),
								'Jan 2026 | Harbin Fashion Week | The first visit to China | ' . $news_link( 'keka-at-harbin-fashion-week-first-visit-to-china-and-a-new-international-chapter' ),
								'Apr 2025 | Tudor, AW25-26 | London Fashion Day, Season 5 | ' . $news_link( 'keka-brings-tudor-inspired-fashion-to-life-at-london-fashion-day' ),
								'Apr 2024 | The debut men’s collection | London Fashion Day, Season 3 | ' . $news_link( 'keka-brand-unveils-debut-mens-collection-at-london-fashion-day' ),
								'Earlier | Odessa and Lviv Fashion Weeks | |',
							)
						),
					)
				)
				. self::block( 'facts', array( 'rows' => "Designer | Kostiantyn Lieontiev\nMade with | Atelier Novikova, Ukraine\nFabrics | Wool, linen, cotton, knitwear, organza\nSignature | Be like KEKA" ) );
			$about     = get_page_by_path( 'about', OBJECT, 'page' );
			if ( $about instanceof \WP_Post ) {
				// The existing About page keeps its address; its old content is kept to restore.
				update_post_meta( $about->ID, '_keka_old_content', wp_slash( $about->post_content ) );
				foreach ( array( '_elementor_edit_mode', '_elementor_data', '_wp_page_template' ) as $meta ) {
					$old = get_post_meta( $about->ID, $meta, true );
					if ( '' !== $old ) {
						update_post_meta( $about->ID, '_keka_old' . $meta, wp_slash( $old ) );
					}
				}
				delete_post_meta( $about->ID, '_elementor_edit_mode' );
				delete_post_meta( $about->ID, '_wp_page_template' );
				wp_update_post(
					array(
						'ID'           => $about->ID,
						'post_content' => wp_slash( $content ),
					)
				);
				$id          = $about->ID;
				$this->log[] = __( 'About page now uses KEKA blocks; its previous content is kept and can be restored.', 'keka-core' );
			} else {
				$id          = (int) wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => 'About',
						'post_name'    => 'about',
						'post_content' => wp_slash( $content ),
					)
				);
				$this->log[] = __( 'About page created.', 'keka-core' );
			}
			update_post_meta( $id, '_keka_page', 'about' );
		}

		if ( ! (int) get_option( 'page_for_posts' ) ) {
			$news = get_page_by_path( 'news', OBJECT, 'page' );
			$id   = $news instanceof \WP_Post ? $news->ID : (int) wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'News',
					'post_name'   => 'news',
				)
			);
			update_option( 'page_for_posts', $id );
			$this->log[] = __( 'News page set as the page for posts.', 'keka-core' );
		}
	}

	/**
	 * The main menu and the footer menu, if the theme's places are empty.
	 */
	private function menus(): void {
		if ( 'keka' !== get_template() ) {
			$this->log[] = __( 'Menus wait for the KEKA theme: activate it, then run this step again.', 'keka-core' );
			return;
		}
		$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
		$about     = $this->page_id( 'about' );
		$news      = (int) get_option( 'page_for_posts' );
		$items     = array();
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
			$items[] = array( 'Shop', (string) get_permalink( wc_get_page_id( 'shop' ) ), 'shop-only' );
		}
		$items[] = array( 'Collections', (string) get_post_type_archive_link( Content::COLLECTION ), '' );
		if ( $about ) {
			$items[] = array( 'About', (string) get_permalink( $about ), '' );
		}
		if ( $news ) {
			$items[] = array( 'News', (string) get_permalink( $news ), '' );
		}
		foreach ( array(
			'primary' => 'KEKA main',
			'footer'  => 'KEKA footer',
		) as $location => $name ) {
			if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
				$this->log[] = sprintf( 'Menu for "%s" already set.', $location );
				continue;
			}
			$menu = wp_get_nav_menu_object( $name );
			$id   = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $name );
			if ( ! $menu ) {
				foreach ( $items as [ $title, $link, $class ] ) {
					if ( 'footer' === $location && 'shop-only' === $class ) {
						continue;
					}
					wp_update_nav_menu_item(
						$id,
						0,
						array(
							'menu-item-title'   => $title,
							'menu-item-url'     => $link,
							'menu-item-classes' => $class,
							'menu-item-status'  => 'publish',
						)
					);
				}
			}
			$locations[ $location ] = $id;
			$this->log[]            = sprintf( 'Menu "%s" set.', $name );
		}
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}
