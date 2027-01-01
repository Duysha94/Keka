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

declare( strict_types=1 );

namespace Keka\Core\Setup;

use Keka\Core\Content;
use Keka\Core\Images;
use Keka\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Importer, run in small steps so no request runs long.
 */
final class Importer {

	public const STEPS = array( 'film', 'collections', 'products', 'looks', 'news', 'pages', 'forms', 'theme', 'menus', 'plugins', 'finish' );

	/**
	 * What to bring.
	 *
	 * @var Seed
	 */
	private readonly Seed $seed;

	/**
	 * Messages for the screen.
	 *
	 * @var Journal
	 */
	private readonly Journal $log;

	/**
	 * Photographs.
	 *
	 * @var Library
	 */
	private readonly Library $library;

	/**
	 * Collections, pieces, the line-up, news.
	 *
	 * @var Catalogue
	 */
	private readonly Catalogue $catalogue;

	/**
	 * Letters, the theme, menus, plugins.
	 *
	 * @var Site
	 */
	private readonly Site $site;

	/**
	 * Load the seed.
	 */
	public function __construct() {
		$this->seed      = Seed::load();
		$this->log       = new Journal();
		$this->library   = new Library( $this->log );
		$this->catalogue = new Catalogue( $this->seed, $this->library, $this->log );
		$this->site      = new Site( $this->log );
	}

	/**
	 * Run one batch of a step.
	 *
	 * @param string $step   Step name.
	 * @param int    $offset Where to continue.
	 * @return array{done: bool, next: int, total: int, log: list<string>}
	 */
	public function run( string $step, int $offset = 0 ): array {
		if ( false === get_option( 'keka_old_media' ) ) {
			Images::settings(); // Before the first photograph comes in.
		}
		$total = 1;
		$next  = $offset + 1;
		switch ( $step ) {
			case 'film':
				$this->film();
				break;
			case 'collections':
				$total = count( $this->seed->collections );
				if ( $offset < $total ) {
					$this->catalogue->collection( $this->seed->collections[ $offset ] );
				}
				break;
			case 'products':
				$total = class_exists( 'WooCommerce' ) ? count( $this->seed->products ) : 0;
				if ( 0 === $total ) {
					$this->log->add( __( 'WooCommerce is not active: the shop is skipped.', 'keka-core' ) );
				} elseif ( $offset < $total ) {
					$this->catalogue->product( $this->seed->products[ $offset ] );
				}
				break;
			case 'looks':
				$this->catalogue->looks();
				break;
			case 'news':
				$total = count( $this->seed->news );
				if ( $offset < $total ) {
					$this->catalogue->news( $this->seed->news[ $offset ] );
				}
				break;
			case 'pages':
				$this->pages()->run();
				break;
			case 'forms':
				$this->site->forms();
				break;
			case 'theme':
				$this->site->theme();
				break;
			case 'menus':
				$this->site->menus();
				break;
			case 'plugins':
				$this->site->old_plugins();
				break;
			case 'finish':
				$this->site->finish();
				break;
			default:
				$this->log->add( 'Unknown step.' );
		}
		return array(
			'done'  => $next >= $total,
			'next'  => $next,
			'total' => $total,
			'log'   => $this->log->lines(),
		);
	}

	/**
	 * Write one page's blocks again from the setup (for a stand; the page's edits are lost).
	 *
	 * @param string $role Page role.
	 */
	public function rebuild_page( string $role ): bool {
		return $this->pages()->rebuild( $role );
	}

	/**
	 * A file shipped with the plugin, in the media library (added once, found again after).
	 *
	 * @param string $rel Path under data/media.
	 */
	public function media( string $rel ): int {
		return $this->library->media( $rel );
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
			'collections' => array( $count( $this->seed->collections, fn( array $c ): bool => (bool) $this->catalogue->find( Content::COLLECTION, 'collection:' . $c['slug'], $c['postSlug'] ) ), count( $this->seed->collections ) ),
			'products'    => array( function_exists( 'wc_get_product_id_by_sku' ) ? $count( $this->seed->products, static fn( array $p ): bool => (bool) wc_get_product_id_by_sku( $p['sku'] ) ) : 0, count( $this->seed->products ) ),
			'looks'       => array( $count( $this->seed->looks, static fn( array $l ): bool => (bool) $have( Content::LOOK, 'look:' . $l['key'] ) ), count( $this->seed->looks ) ),
			'news'        => array( $count( $this->seed->news, static fn( array $n ): bool => (bool) get_page_by_path( $n['slug'], OBJECT, 'post' ) ), count( $this->seed->news ) ),
			'pages'       => array( count( array_filter( array_map( array( Pages::class, 'id' ), array_keys( Pages::ROLES ) ) ) ), count( Pages::ROLES ) ),
			'forms'       => array( get_option( 'keka_forms_done' ) ? 1 : 0, 1 ),
			'theme'       => array( 'keka' === get_template() ? 1 : 0, 1 ),
			'menus'       => array( 'keka' === get_template() && has_nav_menu( 'primary' ) ? 1 : 0, 1 ),
			'plugins'     => array( count( array_filter( Site::OLD_PLUGINS, static fn( string $p ): bool => ! is_plugin_active( $p ) ) ), count( Site::OLD_PLUGINS ) ),
			'finish'      => array( get_option( 'keka_setup_finished' ) ? 1 : 0, 1 ),
		);
		return $out;
	}

	/**
	 * The pages, with what they need from the setup.
	 */
	private function pages(): Pages {
		return new Pages(
			fn( string $url ): int => $this->library->photo(
				array(
					'url'  => $url,
					'file' => basename( $url ),
				)
			),
			fn( string $slug ): int => $this->catalogue->collection_id( $slug ),
			$this->log
		);
	}

	/**
	 * The film of the home page.
	 */
	private function film(): void {
		$film = $this->seed->film;
		$set  = array();
		foreach ( array(
			'film_desktop'   => 'desktop',
			'film_mobile'    => 'mobile',
			'poster_desktop' => 'posterDesktop',
			'poster_mobile'  => 'posterMobile',
		) as $setting => $key ) {
			if ( ! Settings::get( $setting ) && ! empty( $film[ $key ] ) ) {
				$set[ $setting ] = $this->library->media( $film[ $key ] );
			}
		}
		if ( $set ) {
			Settings::update( $set );
		}
		$this->log->add( $set ? __( 'Film added to the media library.', 'keka-core' ) : __( 'Film already set.', 'keka-core' ) );
	}
}
