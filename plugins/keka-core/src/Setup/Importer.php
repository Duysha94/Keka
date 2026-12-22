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
use Keka\Core\Images;
use Keka\Core\Redirects;
use Keka\Core\Settings;
use function Keka\Core\path;

defined( 'ABSPATH' ) || exit;

/**
 * Importer, run in small steps so no request runs long.
 */
final class Importer {

	public const STEPS = array( 'film', 'collections', 'products', 'looks', 'news', 'pages', 'forms', 'theme', 'menus', 'plugins', 'photos', 'finish' );

	/**
	 * Plugins of the previous theme (Konte) that the KEKA theme does not use. They are switched off,
	 * never deleted, and KEKA → Setup can switch them on again.
	 */
	public const OLD_PLUGINS = array(
		'konte-addons/konte-addons.php',
		'kirki/kirki.php',
		'revslider/revslider.php',
		'meta-box/meta-box.php',
		'elementor/elementor.php',
		'elementor-pro/elementor-pro.php',
		'wcboost-products-compare/wcboost-products-compare.php',
		'wcboost-wishlist/wcboost-wishlist.php',
		'wcboost-variation-swatches/wcboost-variation-swatches.php',
	);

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
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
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
			case 'photos':
				Images::settings();
				$done             = Images::backfill( 12 );
				[ $next, $total ] = Images::progress();
				if ( $done ) {
					$this->log[] = __( 'Every photograph has its small copy; new ones get it on upload.', 'keka-core' );
				}
				return array(
					'done'  => $done,
					'next'  => $next,
					'total' => $total,
					'log'   => $this->log,
				);
			case 'pages':
				$pages = new Pages(
					fn( string $url ): int => $this->photo(
						array(
							'url'  => $url,
							'file' => basename( $url ),
						)
					),
					fn( string $slug ): int => $this->collection_id( $slug )
				);
				$pages->run();
				$this->log = array_merge( $this->log, $pages->log );
				break;
			case 'forms':
				$this->forms();
				break;
			case 'theme':
				$this->theme();
				break;
			case 'menus':
				$this->menus();
				break;
			case 'plugins':
				$this->old_plugins();
				break;
			case 'finish':
				$this->finish();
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
	 * Write one page's blocks again from the setup (for a stand; the page's edits are lost).
	 *
	 * @param string $role Page role.
	 */
	public function rebuild_page( string $role ): bool {
		$pages = new Pages(
			fn( string $url ): int => $this->photo(
				array(
					'url'  => $url,
					'file' => basename( $url ),
				)
			),
			fn( string $slug ): int => $this->collection_id( $slug )
		);
		return $pages->rebuild( $role );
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
			'photos'      => Images::progress(),
			'pages'       => array( count( array_filter( array_map( array( Pages::class, 'id' ), array_keys( Pages::ROLES ) ) ) ), count( Pages::ROLES ) ),
			'forms'       => array( get_option( 'keka_forms_done' ) ? 1 : 0, 1 ),
			'theme'       => array( 'keka' === get_template() ? 1 : 0, 1 ),
			'menus'       => array( 'keka' === get_template() && has_nav_menu( 'primary' ) ? 1 : 0, 1 ),
			'plugins'     => array( count( array_filter( self::OLD_PLUGINS, static fn( string $p ): bool => ! is_plugin_active( $p ) ) ), count( self::OLD_PLUGINS ) ),
			'finish'      => array( get_option( 'keka_setup_finished' ) ? 1 : 0, 1 ),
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
				// The file as it is, as WordPress stores large originals (-scaled), and without a size suffix.
				$file  = (string) preg_replace( '#\.webp$#', '', $mm[1] );
				$plain = (string) preg_replace( '#-\d+x\d+(\.\w+)$#', '$1', $file );
				$found = get_posts(
					array(
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off setup.
							array(
								'key'     => '_wp_attached_file',
								'value'   => array_values( array_unique( array( $file, $plain, (string) preg_replace( '#(\.\w+)$#', '-scaled$1', $plain ) ) ) ),
								'compare' => 'IN',
							),
						),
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
		return $this->media( $rel, $parent_id );
	}

	/**
	 * A file shipped with the plugin, in the media library (added once, found again after).
	 *
	 * @param string $rel       Path under data/media.
	 * @param int    $parent_id Post to attach to.
	 */
	public function media( string $rel, int $parent_id = 0 ): int {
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
	 * One collection with its photographs: from the site's lookbook when there is one (every photograph,
	 * its own words), else from the seed. A collection already there is left as it is.
	 *
	 * @param array<string, mixed> $c Seed collection.
	 */
	private function collection( array $c ): void {
		$source = $this->source( (string) $c['slug'] );
		$words  = $source && 'portfolio' === $source->post_type ? self::content_words( $source->post_content ) : '';
		$id     = $this->find( Content::COLLECTION, 'collection:' . $c['slug'], $c['postSlug'] );
		if ( ! $id ) {
			$id          = (int) wp_insert_post(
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
			$this->log[] = sprintf( 'Collection %s created%s.', $c['title'], $source ? ' from "' . $source->post_title . '"' : '' );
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
		if ( ! get_post_meta( $id, 'keka_gallery', true ) ) {
			$ids = $source ? self::content_photos( $source->post_content ) : array();
			if ( ! $ids ) {
				$ids = array_values( array_filter( array_map( fn( array $m ): int => $this->photo( $m, $id ), $c['photos'] ) ) );
			}
			update_post_meta( $id, 'keka_gallery', $ids );
			if ( $ids && ! has_post_thumbnail( $id ) ) {
				set_post_thumbnail( $id, $ids[0] );
			}
			$this->log[] = sprintf( '  %d photographs.', count( $ids ) );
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
	 * Forms and letters: the contact form's reply drawn in the KEKA letter, the newsletter list,
	 * WooCommerce's letters in black and white. Everything changed is kept to put back.
	 */
	private function forms(): void {
		// The contact form's reply to the visitor: the words only, the KEKA letter draws the rest.
		$form = $this->contact_form_id();
		if ( $form ) {
			$mail = get_post_meta( $form, '_mail_2', true );
			if ( is_array( $mail ) && ! get_post_meta( $form, '_keka_old_mail_2', true ) ) {
				update_post_meta( $form, '_keka_old_mail_2', wp_slash( $mail ) );
				$mail['active']   = true;
				$mail['use_html'] = true;
				$mail['body']     = implode(
					"\n",
					array(
						'<p class="label">KEKA / Message received</p>',
						'<h1>Thank you, [your-name].</h1>',
						'<p>We’ve received your message and a member of the KEKA team will review your enquiry.</p>',
						'<p>If a response is required, we’ll get back to you using the email address provided in your message.</p>',
						'<table class="summary"><tr><th>Your enquiry</th></tr><tr><td><strong>Subject:</strong> [your-topic]</td></tr><tr><td>[your-message]</td></tr></table>',
						'<p class="note">This is an automated message from KEKA. Please do not reply to this email, as this inbox is not monitored.</p>',
					)
				);
				update_post_meta( $form, '_mail_2', wp_slash( $mail ) );
				$this->log[] = __( 'Contact form: the reply to the visitor now uses the KEKA letter (the previous one is kept).', 'keka-core' );
			} else {
				$this->log[] = __( 'Contact form already set.', 'keka-core' );
			}
		}
		// The newsletter: sign-ups from the site go to MailPoet's newsletter list, when MailPoet is there.
		if ( ! \Keka\Core\Settings::get( 'mailpoet_list' ) ) {
			$list = \Keka\Core\Newsletter::default_list();
			if ( $list ) {
				\Keka\Core\Settings::update( array( 'mailpoet_list' => $list ) );
				$this->log[] = __( 'Newsletter: sign-ups go to the MailPoet newsletter list.', 'keka-core' );
			} else {
				$this->log[] = __( 'Newsletter: sign-ups are kept in KEKA → Setup (no MailPoet list found).', 'keka-core' );
			}
		}
		// WooCommerce letters in black and white (the KEKA theme draws them; these are its settings).
		if ( class_exists( 'WooCommerce' ) && false === get_option( 'keka_old_wc_email' ) ) {
			$colours = array(
				'woocommerce_email_base_color'            => '#111111',
				'woocommerce_email_background_color'      => '#f3f3f2',
				'woocommerce_email_body_background_color' => '#ffffff',
				'woocommerce_email_text_color'            => '#111111',
				'woocommerce_email_footer_text_color'     => '#7a7a7a',
				'woocommerce_email_header_alignment'      => 'center',
			);
			$old     = array();
			foreach ( $colours as $option => $value ) {
				$old[ $option ] = get_option( $option );
				update_option( $option, $value );
			}
			add_option( 'keka_old_wc_email', $old, '', false );
			$this->log[] = __( 'WooCommerce letters: black and white, as the KEKA letters.', 'keka-core' );
		}
		update_option( 'keka_forms_done', 1, false );
	}

	/**
	 * The site's contact form (Contact Form 7).
	 */
	private function contact_form_id(): int {
		if ( ! post_type_exists( 'wpcf7_contact_form' ) ) {
			return 0;
		}
		foreach ( get_posts(
			array(
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		) as $form ) {
			if ( str_contains( strtolower( $form->post_title ), 'contact' ) ) {
				return $form->ID;
			}
		}
		return 0;
	}

	/**
	 * Switch to the KEKA theme (the previous one stays installed and can be switched back).
	 */
	private function theme(): void {
		if ( 'keka' === get_template() ) {
			$this->log[] = __( 'The KEKA theme is active.', 'keka-core' );
			return;
		}
		$theme = wp_get_theme( 'keka' );
		if ( ! $theme->exists() ) {
			$this->log[] = __( 'Install the KEKA theme first (Appearance → Themes → Add → Upload), then run this step again.', 'keka-core' );
			return;
		}
		if ( false === get_option( 'keka_previous_theme' ) ) {
			add_option( 'keka_previous_theme', get_stylesheet(), '', false );
		}
		switch_theme( 'keka' );
		// Let WordPress finish the switch now (it carries the previous theme's menus over), so the menus step comes after it.
		check_theme_switched();
		/* translators: %s: previous theme */
		$this->log[] = sprintf( __( 'The KEKA theme is now active (the previous theme, %s, stays installed).', 'keka-core' ), (string) get_option( 'keka_previous_theme' ) );
	}

	/**
	 * Switch off the previous theme's plugins (never deleted).
	 */
	private function old_plugins(): void {
		if ( 'keka' !== get_template() ) {
			$this->log[] = __( 'This step waits for the KEKA theme: run the Theme step first.', 'keka-core' );
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$off  = array_values( array_filter( self::OLD_PLUGINS, 'is_plugin_active' ) );
		$done = (array) get_option( 'keka_deactivated_plugins', array() );
		if ( $off ) {
			deactivate_plugins( $off );
			update_option( 'keka_deactivated_plugins', array_values( array_unique( array_merge( $done, $off ) ) ), false );
			foreach ( $off as $plugin ) {
				$data        = file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ? get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin, false, false ) : array( 'Name' => '' );
				$this->log[] = sprintf( 'Switched off: %s.', $data['Name'] ? $data['Name'] : dirname( $plugin ) );
			}
		} else {
			$this->log[] = __( 'The previous theme\'s plugins are already off.', 'keka-core' );
		}
	}

	/**
	 * Fresh addresses and empty caches, so visitors see the new site at once.
	 */
	private function finish(): void {
		Content::refresh_rewrites();
		wp_cache_flush();
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
			$this->log[] = __( 'W3 Total Cache emptied.', 'keka-core' );
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
		}
		update_option( 'keka_setup_finished', time(), false );
		$this->log[] = __( 'Addresses refreshed and caches emptied. If the site sits behind Cloudflare, purge its cache too.', 'keka-core' );
	}

	/**
	 * The main menu and the footer menu, if the theme's places are empty.
	 */
	private function menus(): void {
		if ( 'keka' !== get_template() ) {
			$this->log[] = __( 'Menus wait for the KEKA theme: run the Theme step first.', 'keka-core' );
			return;
		}
		$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
		$page      = static fn( string $role ): int => Pages::id( $role );
		$main      = array();
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
			$main[] = wc_get_page_id( 'shop' );
		}
		foreach ( array( 'collections', 'about', 'news', 'contact' ) as $role ) {
			$main[] = $page( $role );
		}
		$foot = array();
		foreach ( array( 'collections', 'about', 'news', 'contact', 'privacy', 'cookies', 'terms', 'disclaimer' ) as $role ) {
			$foot[] = $page( $role );
		}
		foreach ( array(
			'primary' => array( 'KEKA main', $main ),
			'footer'  => array( 'KEKA footer', $foot ),
		) as $location => [ $name, $ids ] ) {
			// The first time, the KEKA menus take their places (the previous theme's menus stay in Appearance → Menus);
			// after that, whatever the owner chose is kept.
			if ( get_option( 'keka_menus_done' ) && ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
				$this->log[] = sprintf( 'Menu for "%s" already set.', $location );
				continue;
			}
			$menu = wp_get_nav_menu_object( $name );
			$id   = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $name );
			if ( ! $menu ) {
				foreach ( array_filter( $ids ) as $object ) {
					wp_update_nav_menu_item(
						$id,
						0,
						array(
							'menu-item-object-id' => $object,
							'menu-item-object'    => 'page',
							'menu-item-type'      => 'post_type',
							'menu-item-status'    => 'publish',
						)
					);
				}
			}
			$locations[ $location ] = $id;
			$this->log[]            = sprintf( 'Menu "%s" set.', $name );
		}
		set_theme_mod( 'nav_menu_locations', $locations );
		update_option( 'keka_menus_done', 1, false );
	}

	/**
	 * Put the previous site back: pages, front page, theme, plugins, the contact form's reply, letter colours.
	 * Nothing the setup made is deleted (collections, pieces, the Coming soon page stay, unpublished or unused).
	 */
	public static function restore(): void {
		Pages::restore();
		foreach ( get_posts(
			array(
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => 'any',
				'meta_key'       => '_keka_old_mail_2', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- restore only.
				'fields'         => 'ids',
				'posts_per_page' => -1,
			)
		) as $form ) {
			update_post_meta( (int) $form, '_mail_2', wp_slash( get_post_meta( (int) $form, '_keka_old_mail_2', true ) ) );
			delete_post_meta( (int) $form, '_keka_old_mail_2' );
		}
		$old = get_option( 'keka_old_wc_email' );
		if ( is_array( $old ) ) {
			foreach ( $old as $option => $value ) {
				false === $value ? delete_option( (string) $option ) : update_option( (string) $option, $value );
			}
		}
		delete_option( 'keka_old_wc_email' );
		Images::restore();
		delete_option( 'keka_forms_done' );
		delete_option( 'keka_menus_done' );
		delete_option( 'keka_setup_finished' );
		$theme = (string) get_option( 'keka_previous_theme' );
		if ( '' !== $theme && wp_get_theme( $theme )->exists() ) {
			switch_theme( $theme );
			delete_option( 'keka_previous_theme' );
		}
		// Last, and silently: a plugin's own welcome redirect on activation must not cut the restore short.
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		foreach ( (array) get_option( 'keka_deactivated_plugins', array() ) as $plugin ) {
			if ( is_string( $plugin ) && file_exists( WP_PLUGIN_DIR . '/' . $plugin ) && ! is_plugin_active( $plugin ) ) {
				activate_plugin( $plugin, '', false, true );
			}
		}
		delete_option( 'keka_deactivated_plugins' );
		wp_cache_flush();
	}
}
