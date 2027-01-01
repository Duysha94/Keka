<?php
/**
 * Global helpers the theme may call. Each is guarded so the theme can test for it with function_exists().
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'keka_setting' ) ) {
	/**
	 * One value from the KEKA settings.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Value when unset.
	 * @return mixed
	 */
	function keka_setting( string $key, mixed $fallback = null ): mixed {
		return \Keka\Core\Settings::get( $key, $fallback );
	}
}

if ( ! function_exists( 'keka_shop_active' ) ) {
	/**
	 * WooCommerce is running.
	 */
	function keka_shop_active(): bool {
		return class_exists( 'WooCommerce' );
	}
}

if ( ! function_exists( 'keka_shop_visible' ) ) {
	/**
	 * The shop shows for this visitor: it is open, or the visitor manages the shop (a preview while it is closed).
	 */
	function keka_shop_visible(): bool {
		return \Keka\Core\Shop::visible();
	}
}

if ( ! function_exists( 'keka_collection_photos' ) ) {
	/**
	 * Attachment IDs of a collection's photographs, in order. None from a collection the visitor may not read.
	 *
	 * @param int $collection_id Collection post ID.
	 * @param int $most          Only so many from the start, 0 for all.
	 * @return int[]
	 */
	function keka_collection_photos( int $collection_id, int $most = 0 ): array {
		return \Keka\Core\Content::readable( $collection_id ) ? \Keka\Core\Content::gallery( $collection_id, $most ) : array();
	}
}

if ( ! function_exists( 'keka_collection_tag' ) ) {
	/**
	 * The product tag that marks the pieces of a collection.
	 *
	 * @param int $collection_id Collection post ID.
	 */
	function keka_collection_tag( int $collection_id ): ?\WP_Term {
		return \Keka\Core\Content::tag( $collection_id );
	}
}

if ( ! function_exists( 'keka_size_guide' ) ) {
	/**
	 * The size guide page, once it is published and holds measurements; 0 until then.
	 */
	function keka_size_guide(): int {
		return \Keka\Core\Shop::size_guide();
	}
}

if ( ! function_exists( 'keka_looks' ) ) {
	/**
	 * The runway line-up: published looks in their set order.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function keka_looks(): array {
		return \Keka\Core\Content::looks();
	}
}
