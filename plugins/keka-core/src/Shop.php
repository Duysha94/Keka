<?php
/**
 * The shop switch and the data of a piece for the theme.
 *
 * The switch is WooCommerce's own: WooCommerce → Settings → Site visibility. While the store is
 * "coming soon", visitors see the Coming soon page on every shop page (shop, categories, pieces,
 * bag, checkout) and no prices or bag anywhere; people who manage the shop see everything, so it
 * can be filled and checked before it opens. The private preview link of WooCommerce works too.
 *
 * @package Keka\Core
 */

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Shop.
 */
final class Shop {

	/**
	 * Cookie that takes a visitor of the private link past Cloudflare's copies. See remember_preview_link().
	 */
	private const PAST_NETWORK = 'wordpress_logged_in_keka_preview';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'remember_preview_link' ), 0 );
		add_action( 'template_redirect', array( self::class, 'guard' ), 5 );
		add_filter( 'woocommerce_coming_soon_exclude', array( self::class, 'exclude_wc_screen' ) );
		add_filter( 'woocommerce_is_purchasable', array( self::class, 'purchasable' ), 20 );
		add_filter( 'woocommerce_variation_is_purchasable', array( self::class, 'purchasable' ), 20 );
		add_filter( 'body_class', array( self::class, 'body_class' ) );
		add_filter( 'wp_sitemaps_post_types', array( self::class, 'sitemap_types' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( self::class, 'sitemap_types' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( self::class, 'sitemap_pages' ), 10, 2 );
		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( self::class, 'shop_pages' ) );
		add_filter( 'wpseo_sitemap_exclude_post_type', array( self::class, 'sitemap_exclude' ), 10, 2 );
		add_filter( 'wpseo_sitemap_exclude_taxonomy', array( self::class, 'sitemap_exclude' ), 10, 2 );
		add_action( 'pre_get_posts', array( self::class, 'search' ) );
		add_filter( 'rest_pre_dispatch', array( self::class, 'rest' ), 10, 3 );
		add_filter( 'rest_post_search_query', array( self::class, 'rest_search' ) );
		foreach ( array( 'wc_ajax_get_variation', 'wp_ajax_woocommerce_get_variation', 'wp_ajax_nopriv_woocommerce_get_variation' ) as $address ) {
			add_action( $address, array( self::class, 'ajax' ), 1 );
		}
	}

	/**
	 * Closed store: visitors get no pieces, prices or categories from the site's data addresses either: WordPress's own
	 * lists of products and everything WooCommerce opens to visitors under wc/ (its Store API, its addresses for AI
	 * assistants and those a later version may bring). wc/v1, v2 and v3 stay: they ask for a key themselves, and
	 * payment services call back there. WordPress takes the addresses in any letter case, so does this.
	 *
	 * @param mixed            $result  Answer so far.
	 * @param mixed            $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @phpstan-param \WP_REST_Request<array<string, mixed>> $request
	 * @return mixed
	 */
	public static function rest( $result, $server, \WP_REST_Request $request ) {
		if ( null !== $result || ! preg_match( '#^/(?:wc/(?!v\d+(?:/|$))|wp/v2/product(?:_[a-z_]+|s)?(?:/|$))#i', $request->get_route() ) || self::visible() ) {
			return $result;
		}
		return new \WP_Error( 'keka_shop_closed', __( 'The shop is not open yet.', 'keka-core' ), array( 'status' => 403 ) );
	}

	/**
	 * Closed store: the address that tells the price of a size answers nobody.
	 */
	public static function ajax(): void {
		if ( ! self::visible() ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Closed store: the search of the data address finds no pieces for visitors.
	 *
	 * @param array<string, mixed> $args Query.
	 * @return array<string, mixed>
	 */
	public static function rest_search( array $args ): array {
		if ( ! self::visible() && isset( $args['post_type'] ) ) {
			$left              = array_values( array_diff( (array) $args['post_type'], array( 'product', 'product_variation' ) ) );
			$args['post_type'] = $left ? $left : array( 'keka_none' );
		}
		return $args;
	}

	/**
	 * The size guide page, once it is published and holds measurements (a figure somewhere in it); 0 until then.
	 */
	public static function size_guide(): int {
		static $id = null;
		if ( null === $id ) {
			$page = Setup\Pages::id( 'sizeguide' );
			$id   = $page && 'publish' === get_post_status( $page ) && ! post_password_required( $page ) && preg_match( '/\d/', wp_strip_all_tags( (string) get_post_field( 'post_content', $page ) ) ) ? $page : 0;
		}
		return $id;
	}

	/**
	 * The store is open to everyone: WooCommerce site visibility is "Live".
	 */
	public static function open(): bool {
		return class_exists( 'WooCommerce' ) && 'yes' !== get_option( 'woocommerce_coming_soon' );
	}

	/**
	 * The whole site, not only the store, is "coming soon".
	 */
	public static function site_closed(): bool {
		return ! self::open() && 'yes' !== get_option( 'woocommerce_store_pages_only' );
	}

	/**
	 * Open or close the store (KEKA → Settings writes WooCommerce's own setting).
	 *
	 * @param bool $open Open.
	 */
	public static function set_open( bool $open ): void {
		update_option( 'woocommerce_coming_soon', $open ? 'no' : 'yes' );
		if ( ! $open ) {
			update_option( 'woocommerce_store_pages_only', 'yes' );
		}
	}

	/**
	 * The shop shows for this visitor: it is open, or they manage it, or they hold the private preview link.
	 */
	public static function visible(): bool {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}
		return self::open() || current_user_can( 'manage_woocommerce' ) || self::has_preview_link();
	}

	/**
	 * The visitor came through WooCommerce's private preview link (Site visibility → Share a private link).
	 */
	private static function has_preview_link(): bool {
		if ( 'yes' !== get_option( 'woocommerce_private_link' ) ) {
			return false;
		}
		$key = (string) get_option( 'woocommerce_share_key' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a shared link, compared with the stored key.
		$got = isset( $_GET['woo-share'] ) ? sanitize_text_field( wp_unslash( $_GET['woo-share'] ) ) : ( isset( $_COOKIE['woo-share'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['woo-share'] ) ) : '' );
		// phpcs:enable
		return '' !== $key && hash_equals( $key, $got );
	}

	/**
	 * Whoever came through the private link sees the shop on the next pages too. WooCommerce remembers the link only where it draws
	 * its own Coming soon screen, and with the KEKA theme it does not.
	 *
	 * The second cookie is for Cloudflare: it keeps pages whatever the site says about keeping them, and woo-share means nothing to
	 * it, so a page of the closed shop could be shown to others. Every visitor with a cookie of the wordpress_logged_in family it
	 * lets through to the site. WordPress looks only for its own name with a hash, so this one signs nobody in.
	 */
	public static function remember_preview_link(): void {
		if ( self::open() || headers_sent() || ! self::has_preview_link() ) {
			return;
		}
		$keep = array( self::PAST_NETWORK => '1' );
		if ( isset( $_GET['woo-share'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- compared with the stored key above.
			$keep['woo-share'] = (string) get_option( 'woocommerce_share_key' );
		} elseif ( isset( $_COOKIE[ self::PAST_NETWORK ] ) ) {
			return;
		}
		foreach ( $keep as $name => $value ) {
			setcookie(
				$name,
				$value,
				array(
					'expires'  => time() + 90 * DAY_IN_SECONDS,
					'path'     => '/',
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}
	}

	/**
	 * A page of the store: the shop, categories and tags, a piece, the bag, checkout.
	 */
	public static function is_store_page(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}
		return is_woocommerce() || is_cart() || is_checkout();
	}

	/**
	 * With the KEKA theme the Coming soon page is the theme's, not WooCommerce's default screen.
	 *
	 * @param bool $exclude Excluded.
	 */
	public static function exclude_wc_screen( bool $exclude ): bool {
		return $exclude || current_theme_supports( 'keka-coming-soon' );
	}

	/**
	 * Closed store: visitors on its pages see the Coming soon page (the whole site, if the whole site is closed).
	 */
	public static function guard(): void {
		if ( self::visible() || ! current_theme_supports( 'keka-coming-soon' ) || is_admin() ) {
			return;
		}
		$closed_here = self::is_store_page() || ( self::site_closed() && ! is_page( self::page_id() ) && ! is_404() );
		if ( ! $closed_here ) {
			return;
		}
		// The same short cache WooCommerce asks for, and no indexing of a page that will change.
		header( 'Cache-Control: max-age=60' );
		add_filter(
			'wp_robots',
			static function ( array $robots ): array {
				$robots['noindex'] = true;
				return $robots;
			}
		);
		$template = locate_template( 'coming-soon.php' );
		if ( $template ) {
			include $template;
			exit;
		}
	}

	/**
	 * The Coming soon page (blocks the owner edits), if it has been made.
	 */
	public static function page_id(): int {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'private', 'draft' ),
				'meta_key'       => '_keka_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one small lookup.
				'meta_value'     => 'comingsoon', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Closed store: nothing can be bought by visitors, through any route (pages, Store API, blocks).
	 *
	 * @param bool $purchasable Purchasable.
	 */
	public static function purchasable( bool $purchasable ): bool {
		return self::visible() ? $purchasable : false;
	}

	/**
	 * Body class for the theme.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( array $classes ): array {
		$classes[] = self::visible() ? 'keka-shop-on' : 'keka-shop-off';
		if ( self::visible() && ! self::open() ) {
			$classes[] = 'keka-shop-preview';
		}
		return $classes;
	}

	/**
	 * Closed store: no pieces, categories or tags in the site map (WordPress and Yoast).
	 *
	 * @param array<string, mixed> $types Post types or taxonomies by name.
	 * @return array<string, mixed>
	 */
	public static function sitemap_types( array $types ): array {
		if ( self::open() ) {
			return $types;
		}
		unset( $types['product'], $types['product_cat'], $types['product_tag'] );
		return $types;
	}

	/**
	 * Closed store: the shop, bag, checkout and account pages stay out of the site map.
	 *
	 * @param array<string, mixed> $args      Query arguments.
	 * @param string               $post_type Post type.
	 * @return array<string, mixed>
	 */
	public static function sitemap_pages( array $args, string $post_type ): array {
		if ( 'page' === $post_type ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), self::shop_pages() );
		}
		return $args;
	}

	/**
	 * Pages kept out of the site map: the Coming soon page always, the WooCommerce pages while the store is closed.
	 *
	 * @param int[] $ids Already excluded.
	 * @return int[]
	 */
	public static function shop_pages( array $ids = array() ): array {
		$soon = self::page_id();
		if ( $soon ) {
			$ids[] = $soon;
		}
		if ( self::open() || ! function_exists( 'wc_get_page_id' ) ) {
			return $ids;
		}
		foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
			$id = wc_get_page_id( $page );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/**
	 * Closed store: Yoast leaves the shop out of its site map.
	 *
	 * @param bool   $exclude Excluded.
	 * @param string $name    Post type or taxonomy.
	 */
	public static function sitemap_exclude( bool $exclude, string $name ): bool {
		return $exclude || ( ! self::open() && in_array( $name, array( 'product', 'product_cat', 'product_tag' ), true ) );
	}

	/**
	 * Closed store: site search shows no pieces to visitors.
	 *
	 * @param \WP_Query $query Query.
	 */
	public static function search( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || self::visible() ) {
			return;
		}
		$types = $query->get( 'post_type' );
		$types = $types && 'any' !== $types ? (array) $types : get_post_types( array( 'exclude_from_search' => false ) );
		$query->set( 'post_type', array_values( array_diff( $types, array( 'product', 'product_variation' ) ) ) );
	}

	/**
	 * A piece as the theme shows it: name, price, link, packshot and the sizes that can be added to the bag.
	 * Quick sizes are given only for pieces chosen by one attribute (one size, or one colour); pieces with
	 * several choices use WooCommerce's own form on their page.
	 *
	 * @param int  $product_id Product ID.
	 * @param bool $with_sizes Look the sizes up (a closed shop shows none, so nothing is read for them).
	 * @return array<string, mixed>|null
	 */
	public static function piece( int $product_id, bool $with_sizes = true ): ?array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || ( 'publish' !== $product->get_status() && ! current_user_can( 'edit_products' ) ) ) {
			return null;
		}
		$img   = wp_get_attachment_image_src( (int) $product->get_image_id(), 'large' );
		$sizes = array();
		$one   = false;
		if ( $with_sizes && $product instanceof \WC_Product_Variable ) {
			$one      = 1 === count( $product->get_variation_attributes() );
			$children = $one ? $product->get_children() : array();
			Content::prime( $children );
			foreach ( $children as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation instanceof \WC_Product_Variation || ! $variation->variation_is_visible() ) {
					continue;
				}
				$attrs   = $variation->get_variation_attributes( false );
				$attr    = (string) array_key_first( $attrs );
				$value   = (string) ( $attrs[ $attr ] ?? '' );
				$term    = taxonomy_exists( $attr ) ? get_term_by( 'slug', $value, $attr ) : false;
				$sizes[] = array(
					'id'    => $variation->get_id(),
					'label' => $term instanceof \WP_Term ? $term->name : ( '' === $value ? '—' : strtoupper( $value ) ),
					'attr'  => $attr,
					'value' => $value,
					'stock' => $variation->is_in_stock() && $variation->is_purchasable(),
				);
			}
		}
		return array(
			'id'     => $product->get_id(),
			'name'   => $product->get_name(),
			'url'    => (string) get_permalink( $product->get_id() ),
			'price'  => html_entity_decode( wp_strip_all_tags( (string) $product->get_price_html() ), ENT_QUOTES, 'UTF-8' ),
			'img'    => $img ? array( $img[0], (int) $img[1], (int) $img[2] ) : null,
			'sizes'  => $sizes,
			'simple' => $product->is_type( 'simple' ),
			'quick'  => ( $product->is_type( 'simple' ) || $one ) && $product->is_in_stock(),
		);
	}
}
