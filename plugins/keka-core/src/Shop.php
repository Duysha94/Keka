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
