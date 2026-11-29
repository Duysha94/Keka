<?php
/**
 * The shop switch and the data of a piece for the theme.
 *
 * While the shop is closed, visitors see no shop at all; people who manage the shop see everything,
 * so it can be filled and checked before it opens.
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
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'guard' ) );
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
	}

	/**
	 * Closed shop: no pieces, categories or tags in the site map (WordPress and Yoast).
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
	 * Closed shop: the shop, bag, checkout and account pages stay out of the site map.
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
	 * The WooCommerce pages while the shop is closed (none while it is open).
	 *
	 * @param int[] $ids Already excluded.
	 * @return int[]
	 */
	public static function shop_pages( array $ids = array() ): array {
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
	 * Closed shop: Yoast leaves the shop out of its site map.
	 *
	 * @param bool   $exclude Excluded.
	 * @param string $name    Post type or taxonomy.
	 */
	public static function sitemap_exclude( bool $exclude, string $name ): bool {
		return $exclude || ( ! self::open() && in_array( $name, array( 'product', 'product_cat', 'product_tag' ), true ) );
	}

	/**
	 * Closed shop: site search shows no pieces to visitors.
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
	 * The shop is open to everyone (not only to the people who manage it).
	 */
	public static function open(): bool {
		return class_exists( 'WooCommerce' ) && (bool) Settings::get( 'shop_open' );
	}

	/**
	 * The shop shows for this visitor.
	 */
	public static function visible(): bool {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}
		return (bool) Settings::get( 'shop_open' ) || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Closed shop: its pages lead to the home page.
	 */
	public static function guard(): void {
		if ( self::visible() || ! function_exists( 'is_woocommerce' ) ) {
			return;
		}
		if ( is_woocommerce() || is_cart() || is_checkout() ) {
			wp_safe_redirect( home_url( '/' ), 302 );
			exit;
		}
	}

	/**
	 * Closed shop: nothing can be bought, through any route (pages, Store API, blocks).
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
		return $classes;
	}

	/**
	 * A piece as the theme shows it: name, price, link, packshot and the sizes that can be added to the bag.
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, mixed>|null
	 */
	public static function piece( int $product_id ): ?array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || ( 'publish' !== $product->get_status() && ! current_user_can( 'edit_products' ) ) ) {
			return null;
		}
		$img   = wp_get_attachment_image_src( (int) $product->get_image_id(), 'large' );
		$sizes = array();
		if ( $product instanceof \WC_Product_Variable ) {
			foreach ( $product->get_children() as $child_id ) {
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
					'label' => $term instanceof \WP_Term ? $term->name : strtoupper( $value ),
					'attr'  => $attr,
					'value' => $value,
					'stock' => $variation->is_in_stock(),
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
			'simple' => ! $product instanceof \WC_Product_Variable,
		);
	}
}
