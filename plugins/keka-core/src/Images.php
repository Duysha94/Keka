<?php
/**
 * Photographs: an upload stays the file it is, and nothing is made beside it.
 *
 * The owner's decision of 1 January 2027, in place of the one of 22 December 2026: whatever is done to a photograph is done by
 * the image optimiser (EWWW), by its own settings. WordPress, its editor in the browser, WooCommerce and every other plugin
 * make no copies of a new upload; KEKA never opens the file of a photograph, its settings of the optimiser included: they are
 * neither read nor written. Photographs from before keep the copies they have, and those go on being shown.
 *
 * One file WordPress may still add, and it is not a copy of another size: the photograph the right way up, when the camera
 * was held sideways and the optimiser has not turned it. Without it the optimiser's WebP of it would lie on its side.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * No copies, and the right one of those there are.
 */
final class Images {

	/**
	 * What the names of WordPress's sizes mean here when one of the copies from before is chosen: width and height, 0 for any.
	 * The settings of the site no longer say it (they are zero, so that nothing is made).
	 */
	private const SIZES = array(
		'thumbnail'    => array( 150, 150 ),
		'medium'       => array( 300, 300 ),
		'medium_large' => array( 768, 0 ),
		'large'        => array( 1024, 1024 ),
		'1536x1536'    => array( 1536, 1536 ),
		'2048x2048'    => array( 2048, 2048 ),
	);

	/**
	 * Settings → Media as the owner wants them. Set once; after that the screen is the owner's. "Medium large" is not on the
	 * screen; WordPress would make it all the same.
	 */
	private const SETTINGS = array(
		'thumbnail_size_w'    => 0,
		'thumbnail_size_h'    => 0,
		'thumbnail_crop'      => 0,
		'medium_size_w'       => 0,
		'medium_size_h'       => 0,
		'medium_crop'         => 0,
		'medium_large_size_w' => 0,
		'medium_large_size_h' => 0,
		'medium_large_crop'   => 0,
		'large_size_w'        => 2560,
		'large_size_h'        => 2560,
		'large_crop'          => 0,
	);

	/**
	 * Hooks.
	 */
	public static function register(): void {
		// Nothing is made: not on the server, not by another plugin's sizes, not in the browser before the upload.
		add_filter( 'intermediate_image_sizes_advanced', array( self::class, 'none' ), PHP_INT_MAX );
		add_filter( 'wp_get_missing_image_subsizes', '__return_empty_array', PHP_INT_MAX );
		add_filter( 'big_image_size_threshold', '__return_false', PHP_INT_MAX );
		add_filter( 'wp_client_side_media_processing_enabled', '__return_false', PHP_INT_MAX );
		// WooCommerce makes missing copies as pages are opened, and all of them after a change of theme or by a button.
		add_filter( 'woocommerce_resize_images', '__return_false', PHP_INT_MAX );
		add_filter( 'woocommerce_background_image_regeneration', '__return_false', PHP_INT_MAX );
		add_action( 'wp_ajax_image-editor', array( self::class, 'editing' ), 0 );
		// What is written about a photograph stays true.
		add_filter( 'wp_update_attachment_metadata', array( self::class, 'record' ), 10, 2 );
		// What there is, is used.
		add_filter( 'intermediate_image_sizes', array( self::class, 'standard' ), 99 );
		add_filter( 'image_get_intermediate_size', array( self::class, 'not_cropped' ), 10, 2 );
		add_filter( 'image_downsize', array( self::class, 'at_hand' ), 10, 3 );
		add_filter( 'editor_max_image_size', array( self::class, 'shown' ), 10, 3 );
		add_filter( 'max_srcset_image_width', static fn( int $max ): int => max( $max, 2560 ) );
		add_filter( 'wpseo_image_data', array( self::class, 'measured' ), 10, 2 );
	}

	/**
	 * No size is made of an upload, whoever registered it. The site's own icon is not a photograph: browsers and phones ask
	 * for it in small squares, WordPress makes them when the owner chooses an icon.
	 *
	 * @param array<string, array<string, mixed>> $sizes Sizes to be made.
	 * @return array<string, array<string, mixed>>
	 */
	public static function none( array $sizes ): array {
		return array_filter( $sizes, static fn( string $name ): bool => str_starts_with( $name, 'site_icon-' ), ARRAY_FILTER_USE_KEY );
	}

	/**
	 * The owner crops or turns a photograph in the media library: WordPress writes the new photograph and would make every
	 * size of it again. For this one request the sizes measure nothing, so it makes none. The names are those the photograph has
	 * copies under, so that WordPress puts every one aside and brings every one back with "Restore original image".
	 */
	public static function editing(): void {
		foreach ( array( 'thumbnail', 'medium', 'medium_large', 'large' ) as $size ) {
			add_filter( "pre_option_{$size}_size_w", '__return_zero' );
			add_filter( "pre_option_{$size}_size_h", '__return_zero' );
		}
		foreach ( array_keys( wp_get_additional_image_sizes() ) as $size ) {
			remove_image_size( $size );
		}
		$id = absint( $_REQUEST['postid'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads; WordPress checks the nonce and the right to edit right after.
		add_filter( 'intermediate_image_sizes', static fn(): array => self::names( $id ), PHP_INT_MAX );
	}

	/**
	 * The names a photograph has copies under, those put aside by an edit included.
	 *
	 * @param int $id Attachment.
	 * @return string[]
	 */
	private static function names( int $id ): array {
		$meta  = wp_get_attachment_metadata( $id, true );
		$names = is_array( $meta ) ? array_keys( (array) ( $meta['sizes'] ?? array() ) ) : array();
		foreach ( array_keys( (array) get_post_meta( $id, '_wp_attachment_backup_sizes', true ) ) as $kept ) {
			if ( str_ends_with( (string) $kept, '-orig' ) && 'full-orig' !== $kept ) {
				$names[] = substr( (string) $kept, 0, -5 );
			}
		}
		return array_values( array_unique( array_map( 'strval', $names ) ) );
	}

	/**
	 * The record of a photograph is being written. After an edit it names only what was made of the edited photograph, never
	 * the former picture. And it does not forget copies that are still there: plugins that "regenerate" write an empty list first
	 * and count on new copies, which are no longer made.
	 *
	 * @param mixed $data New record.
	 * @param int   $id   Attachment.
	 * @return mixed
	 */
	public static function record( $data, $id ) {
		if ( ! is_array( $data ) || ! is_string( $data['file'] ?? null ) ) {
			return $data; // A document, a film, sound: not a photograph.
		}
		$copies = (array) ( $data['sizes'] ?? array() );
		if ( preg_match( '/^(.+-e\d{13})\.\w+$/', wp_basename( $data['file'] ), $edited ) ) {
			$data['sizes'] = array_filter( $copies, static fn( $copy ): bool => is_array( $copy ) && str_starts_with( (string) ( $copy['file'] ?? '' ), $edited[1] . '-' ) );
			return $data;
		}
		/**
		 * As the database keeps them: an old or damaged record may hold anything.
		 *
		 * @var array<string, mixed> $was
		 */
		$was = (array) wp_get_attachment_metadata( (int) $id, true );
		if ( ! is_string( $was['file'] ?? null ) ) {
			return $data;
		}
		if ( ! empty( $was['original_image'] ) && wp_basename( $data['file'] ) === $was['original_image'] && get_post_meta( (int) $id, '_wp_attached_file', true ) === $was['file'] ) {
			return $was; // A large photograph from before: the file it is shown by stays the reduced one, its address too.
		}
		if ( $was['file'] !== $data['file'] ) {
			return $data;
		}
		$folder = dirname( (string) get_attached_file( (int) $id, true ) );
		$there  = static fn( $file ): bool => is_string( $file ) && '' !== $file && file_exists( $folder . '/' . $file );
		$lost   = array_filter( array_diff_key( (array) ( $was['sizes'] ?? array() ), $copies ), static fn( $copy ): bool => is_array( $copy ) && $there( $copy['file'] ?? '' ) );
		if ( $lost ) {
			$data['sizes'] = $copies + $lost;
		}
		// Where the untouched upload is (of a photograph that was turned, or of one a browser cannot show): without it, it would
		// stay on the disk when the photograph is deleted.
		foreach ( array( 'original_image', 'source_image' ) as $key ) {
			if ( ! isset( $data[ $key ] ) && $there( $was[ $key ] ?? '' ) ) {
				$data[ $key ] = $was[ $key ];
			}
		}
		return $data;
	}

	/**
	 * What would still be made of an upload, by name: another plugin may have the last word. Nothing, as a rule.
	 *
	 * @return string[]
	 */
	public static function made(): array {
		$size  = array(
			'width'  => 100,
			'height' => 100,
			'crop'   => false,
		);
		$names = array_keys( wp_get_registered_image_subsizes() );
		$out   = array_keys( (array) apply_filters( 'intermediate_image_sizes_advanced', array_fill_keys( $names, $size ), array(), 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own question, asked as it asks it.
		if ( false !== apply_filters( 'big_image_size_threshold', 2560, array( 4000, 4000 ), '', 0 ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the same.
			$out[] = '-scaled';
		}
		if ( function_exists( 'wp_is_client_side_media_processing_enabled' ) && wp_is_client_side_media_processing_enabled() ) {
			$out[] = __( 'copies made by the browser', 'keka-core' );
		}
		return array_map( 'strval', $out );
	}

	/**
	 * The screens that list sizes list WordPress's own.
	 *
	 * @param string[] $names Names of sizes.
	 * @return string[]
	 */
	public static function standard( array $names ): array {
		return array_values( array_intersect( $names, array_keys( self::SIZES ) ) );
	}

	/**
	 * How large a named size is shown. On the site as ever; in the admin as Settings → Media says, and where that says
	 * nothing, as its name does: a photograph without copies is then the file itself, shown small.
	 *
	 * @param int[]        $most    Width and height at most.
	 * @param string|int[] $size    Size asked for.
	 * @param string       $context "display" or "edit".
	 * @return int[]
	 */
	public static function shown( $most, $size, $context ) {
		if ( ! is_string( $size ) || ! isset( self::SIZES[ $size ] ) || ( 'display' !== $context && get_option( $size . '_size_w' ) ) ) {
			return $most;
		}
		return self::SIZES[ $size ];
	}

	/**
	 * A photograph without copies is told to social networks with the size of its file, not with the size it was asked in.
	 *
	 * @param mixed $image What Yoast knows about a picture.
	 * @param int   $id    Attachment.
	 * @return mixed
	 */
	public static function measured( $image, $id ) {
		if ( ! is_array( $image ) || isset( $image['path'] ) || ( $image['url'] ?? '' ) !== wp_get_attachment_url( (int) $id ) ) {
			return $image;
		}
		$meta = wp_get_attachment_metadata( (int) $id );
		if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			$image['width']  = (int) $meta['width'];
			$image['height'] = (int) $meta['height'];
			$image['pixels'] = $image['width'] * $image['height'];
		}
		return $image;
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
		if ( ! isset( self::SIZES[ $size ] ) ) {
			return null;
		}
		return array(
			'width'  => self::SIZES[ $size ][0],
			'height' => self::SIZES[ $size ][1],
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
