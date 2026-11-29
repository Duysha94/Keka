<?php
/**
 * Global helpers the theme may call. Each is guarded so the theme can test for it with function_exists().
 *
 * @package Keka\Core
 */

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
	 * Attachment IDs of a collection's photographs, in order.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return int[]
	 */
	function keka_collection_photos( int $collection_id ): array {
		return \Keka\Core\Content::gallery( $collection_id );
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
