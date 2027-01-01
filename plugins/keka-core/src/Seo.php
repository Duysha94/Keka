<?php
/**
 * What only KEKA knows, told to Yoast SEO and WooCommerce through their own filters: the photographs of a collection for the
 * sitemap, the page a collection belongs to, the brand of a piece. Titles, descriptions and everything else stay theirs.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Additions for search engines. Nothing of it is seen on the page.
 */
final class Seo {

	/** A sitemap takes so many images for one address. */
	private const IMAGES = 1000;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'wpseo_sitemap_urlimages', array( self::class, 'photographs' ), 10, 2 );
		add_filter( 'wpseo_breadcrumb_links', array( self::class, 'way' ) );
		add_filter( 'woocommerce_structured_data_product', array( self::class, 'brand' ), 30 );
	}

	/**
	 * The sitemap knows every photograph of a collection, not its cover alone: they are in fields, where Yoast does not look.
	 *
	 * @param mixed $images  Images found by Yoast.
	 * @param mixed $post_id Post.
	 * @return mixed
	 */
	public static function photographs( $images, $post_id = 0 ) {
		$id = is_numeric( $post_id ) ? (int) $post_id : 0;
		if ( ! is_array( $images ) || Content::COLLECTION !== get_post_type( $id ) || ! Content::readable( $id ) ) {
			return $images;
		}
		$known = array_column( $images, 'src' );
		foreach ( Content::gallery( $id, self::IMAGES ) as $photo ) {
			$src = wp_get_attachment_url( $photo );
			if ( $src && ! in_array( $src, $known, true ) && count( $images ) < self::IMAGES ) {
				$images[] = array( 'src' => $src );
				$known[]  = $src;
			}
		}
		return $images;
	}

	/**
	 * A collection belongs to the Collections page, as a story belongs to News.
	 *
	 * @param mixed $links The way to this page: url, text, id.
	 * @return mixed
	 */
	public static function way( $links ) {
		$page = (int) get_option( 'keka_collections_page' );
		if ( ! is_array( $links ) || ! is_singular( Content::COLLECTION ) || ! $page || 'publish' !== get_post_status( $page ) || in_array( $page, array_map( 'intval', array_column( $links, 'id' ) ), true ) ) {
			return $links;
		}
		array_splice(
			$links,
			-1,
			0,
			array(
				array(
					'url'  => (string) get_permalink( $page ),
					'text' => get_the_title( $page ),
					'id'   => $page,
				),
			)
		);
		return $links;
	}

	/**
	 * A piece is of this house, unless the shop names its brand itself (Products → Brands).
	 *
	 * @param mixed $markup Structured data of a product.
	 * @return mixed
	 */
	public static function brand( $markup ) {
		if ( is_array( $markup ) && $markup && empty( $markup['brand'] ) ) {
			$markup['brand'] = array(
				'@type' => 'Brand',
				'name'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			);
		}
		return $markup;
	}
}
