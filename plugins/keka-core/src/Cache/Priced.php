<?php
/**
 * Pages with prices are never kept. Once the shop is open, a page that shows a price, a size or stock is drawn for every visitor
 * anew, neither the site's page cache nor the browser may keep it: a copy in a browser cannot be called back.
 *
 * Collections, news and the other pages without prices are kept as before.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

use Keka\Core\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps prices out of every cache.
 */
final class Priced {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'mark' ), 1 );
		// Whatever shows a price that was not foreseen above: the page cache asks at the very end, so it is still in time for it.
		add_filter( 'woocommerce_get_price_html', array( self::class, 'seen' ), 999 );
	}

	/**
	 * Before the page is drawn.
	 */
	public static function mark(): void {
		if ( ! Shop::visible() || is_user_logged_in() || ! self::shows() ) {
			return;
		}
		self::no_page_cache();
		if ( headers_sent() ) {
			return;
		}
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0, private' );
		header( 'CDN-Cache-Control: no-store' );
	}

	/**
	 * A price was drawn for a visitor.
	 *
	 * @param mixed $html Price.
	 * @return mixed
	 */
	public static function seen( $html ) {
		if ( ! is_admin() && Shop::visible() && ! is_user_logged_in() ) {
			self::no_page_cache();
		}
		return $html;
	}

	/**
	 * This page shows pieces. Someone who came through the private preview link of a closed shop sees the shop on every page
	 * (its links, its bag), so none of their pages may be kept for others.
	 */
	private static function shows(): bool {
		if ( ! Shop::open() || Shop::is_store_page() || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
			return true;
		}
		$post = is_singular() || is_home() ? get_queried_object() : null;
		return $post instanceof \WP_Post && (bool) array_intersect( Map::PIECES, Map::names( $post->post_content ) );
	}

	/**
	 * The sign every page cache for WordPress understands.
	 */
	private static function no_page_cache(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- the name page caches look for.
		}
	}
}
