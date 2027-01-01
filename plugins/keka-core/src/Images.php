<?php
/**
 * Photographs: WordPress's own copies and no others, never cropped.
 *
 * The owner's decision of 22 December 2026: neither the theme nor the plugin makes copies of photographs or adds
 * sizes. WordPress makes its standard set; the sizes other plugins ask for (WooCommerce, MailPoet) are answered with
 * a copy that is already there. Compression and WebP stay with the image optimiser (EWWW).
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Image sizes.
 */
final class Images {

	/**
	 * The sizes WordPress itself makes.
	 */
	private const STANDARD = array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048' );

	/**
	 * Settings → Media as WordPress ships them, without the crop. The previous theme left "large" as a 2560 × 2560
	 * crop, "medium large" as a 768 × 768 crop and no small sizes at all. Set once; after that the screen is the owner's.
	 */
	private const SETTINGS = array(
		'thumbnail_size_w'    => 150,
		'thumbnail_size_h'    => 150,
		'thumbnail_crop'      => 0,
		'medium_size_w'       => 300,
		'medium_size_h'       => 300,
		'medium_crop'         => 0,
		'medium_large_size_w' => 768,
		'medium_large_size_h' => 0,
		'medium_large_crop'   => 0,
		'large_size_w'        => 1024,
		'large_size_h'        => 1024,
		'large_crop'          => 0,
	);

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'intermediate_image_sizes', array( self::class, 'standard' ), 99 );
		add_filter( 'intermediate_image_sizes_advanced', array( self::class, 'whole' ), 99 );
		add_filter( 'image_get_intermediate_size', array( self::class, 'not_cropped' ), 10, 2 );
		add_filter( 'image_downsize', array( self::class, 'at_hand' ), 10, 3 );
		add_filter( 'max_srcset_image_width', static fn( int $max ): int => max( $max, 2560 ) );
		// WooCommerce makes missing copies as pages are opened, and all of them after a change of theme.
		add_filter( 'woocommerce_resize_images', '__return_false' );
		add_filter( 'woocommerce_background_image_regeneration', '__return_false' );
	}

	/**
	 * Only WordPress's own sizes are made from an upload.
	 *
	 * @param string[] $names Names of sizes.
	 * @return string[]
	 */
	public static function standard( array $names ): array {
		return array_values( array_intersect( $names, self::STANDARD ) );
	}

	/**
	 * Whatever a size asks for, the photograph is fitted, not cut.
	 *
	 * @param array<string, array<string, mixed>> $sizes Sizes to be made.
	 * @return array<string, array<string, mixed>>
	 */
	public static function whole( array $sizes ): array {
		foreach ( $sizes as $name => $size ) {
			$sizes[ $name ]['crop'] = false;
		}
		return $sizes;
	}

	/**
	 * A copy that was cropped before is not used: the photograph itself is shown in its place.
	 *
	 * @param mixed $data Size data (file, width, height) or false.
	 * @param int   $id   Attachment.
	 * @return mixed
	 */
	public static function not_cropped( $data, $id ) {
		if ( ! is_array( $data ) || empty( $data['height'] ) || (int) ( $data['width'] ?? 0 ) < 320 ) {
			return $data;
		}
		$meta = wp_get_attachment_metadata( (int) $id );
		return is_array( $meta ) && self::cropped( $data, $meta ) ? false : $data;
	}

	/**
	 * A size the photograph has no whole copy of: the smallest copy already there that is large enough, not the
	 * original. Nothing is made.
	 *
	 * @param mixed        $out  Answer of another filter, or false.
	 * @param int          $id   Attachment.
	 * @param string|int[] $size Size asked for.
	 * @return mixed
	 */
	public static function at_hand( $out, $id, $size ) {
		if ( $out || ! is_string( $size ) || 'full' === $size ) {
			return $out;
		}
		$meta = wp_get_attachment_metadata( (int) $id );
		$ask  = self::measures( $size );
		if ( ! $ask || ! is_array( $meta ) || empty( $meta['sizes'] ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
			return $out;
		}
		/**
		 * As the database keeps them: an old or damaged record may hold anything.
		 *
		 * @var array<string, mixed> $kept
		 */
		$kept   = (array) $meta['sizes'];
		$copies = array_filter( $kept, static fn( $copy ): bool => is_array( $copy ) && ! self::cropped( $copy, $meta ) );
		if ( isset( $copies[ $size ] ) ) {
			return $out;
		}
		[ $width, $height ] = $ask['crop'] ? array( $ask['width'], $ask['height'] ) : wp_constrain_dimensions( (int) $meta['width'], (int) $meta['height'], $ask['width'], $ask['height'] );
		$best               = null;
		foreach ( $copies as $copy ) {
			// A copy up to a tenth smaller serves as well.
			if ( empty( $copy['file'] ) || $copy['width'] < 0.9 * $width || $copy['height'] < 0.9 * $height ) {
				continue;
			}
			if ( null === $best || $copy['width'] < $best['width'] ) {
				$best = $copy;
			}
		}
		$url = (string) wp_get_attachment_url( (int) $id );
		if ( null === $best || '' === $url ) {
			return $out;
		}
		return array( str_replace( wp_basename( $url ), $best['file'], $url ), (int) $best['width'], (int) $best['height'], true );
	}

	/**
	 * What a named size asks for.
	 *
	 * @param string $size Name.
	 * @return array{width: int, height: int, crop: bool}|null
	 */
	private static function measures( string $size ): ?array {
		$more = wp_get_additional_image_sizes();
		if ( isset( $more[ $size ] ) ) {
			return array(
				'width'  => (int) $more[ $size ]['width'],
				'height' => (int) $more[ $size ]['height'],
				'crop'   => (bool) $more[ $size ]['crop'],
			);
		}
		if ( ! in_array( $size, self::STANDARD, true ) ) {
			return null;
		}
		return array(
			'width'  => (int) get_option( $size . '_size_w' ),
			'height' => (int) get_option( $size . '_size_h' ),
			'crop'   => false,
		);
	}

	/**
	 * Whether a copy has other proportions than its photograph.
	 *
	 * @param array<string, mixed> $size Copy.
	 * @param array<string, mixed> $meta Attachment metadata.
	 */
	private static function cropped( array $size, array $meta ): bool {
		if ( empty( $meta['width'] ) || empty( $meta['height'] ) || empty( $size['width'] ) || empty( $size['height'] ) ) {
			return false;
		}
		return abs( ( $size['width'] / $size['height'] ) / ( $meta['width'] / $meta['height'] ) - 1 ) > 0.02;
	}

	/**
	 * Put the media settings right, once, and keep the previous ones to put back.
	 *
	 * @return bool Whether anything had to change.
	 */
	public static function settings(): bool {
		$old = array();
		foreach ( self::SETTINGS as $option => $value ) {
			$was = get_option( $option );
			if ( (int) $was !== $value ) {
				$old[ $option ] = $was;
				update_option( $option, $value );
			}
		}
		$kept = get_option( 'keka_old_media' );
		update_option( 'keka_old_media', ( is_array( $kept ) ? $kept : array() ) + $old, false );
		return (bool) $old;
	}

	/**
	 * Media settings as they were (used when the previous site is put back).
	 */
	public static function restore(): void {
		$old = get_option( 'keka_old_media' );
		foreach ( is_array( $old ) ? $old : array() as $option => $value ) {
			false === $value ? delete_option( (string) $option ) : update_option( (string) $option, $value );
		}
		delete_option( 'keka_old_media' );
	}
}
