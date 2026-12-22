<?php
/**
 * Photographs: never cropped, no copies nobody shows, and a small one for the admin.
 *
 * WordPress keeps one ladder of sizes: 480 and 768 wide, 1536 and 2048 on the long side, and the photograph itself
 * (2560 at most): six files with the original, where there were ten. Every other registered size (WooCommerce's, MailPoet's) takes the measures of one of them, so it
 * is the same file and not one more. Compression and WebP stay with the image optimiser (EWWW): nothing of that
 * is done here.
 *
 * @package Keka\Core
 */

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Image sizes.
 */
final class Images {

	public const CRON  = 'keka_photo_sizes';
	private const LEFT = 'keka_photo_sizes_after';

	/**
	 * Settings → Media as the site needs it. The previous theme left "large" as a 2560 × 2560 crop, "medium large"
	 * as a 768 × 768 crop and no small size at all, so the admin showed originals.
	 */
	private const SETTINGS = array(
		'medium_size_w'       => 480,
		'medium_size_h'       => 0,
		'medium_crop'         => 0,
		'medium_large_size_w' => 768,
		'medium_large_size_h' => 0,
		'medium_large_crop'   => 0,
		'large_size_w'        => 1536,
		'large_size_h'        => 1536,
		'large_crop'          => 0,
	);

	/**
	 * Sizes of other plugins, on the steps of the ladder.
	 */
	private const SAME_AS = array(
		'mailpoet_newsletter_max' => array( 1536, 1536 ),
	);

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'intermediate_image_sizes_advanced', array( self::class, 'whole' ), 99 );
		add_filter( 'image_get_intermediate_size', array( self::class, 'not_cropped' ), 10, 2 );
		add_filter( 'max_srcset_image_width', static fn( int $max ): int => max( $max, 2560 ) );
		add_action( 'init', array( self::class, 'ladder' ), 99 );
		add_action( self::CRON, array( self::class, 'cron' ) );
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
	 * Other plugins' sizes share the files of the ladder.
	 */
	public static function ladder(): void {
		foreach ( self::SAME_AS as $name => [ $width, $height ] ) {
			if ( has_image_size( $name ) ) {
				add_image_size( $name, $width, $height, false );
			}
		}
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
		if ( $old && false === get_option( 'keka_old_media' ) ) {
			add_option( 'keka_old_media', $old, '', false );
		}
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
		wp_clear_scheduled_hook( self::CRON );
		delete_option( self::LEFT );
	}

	/**
	 * How many photographs have the small copy, and how many there are.
	 *
	 * @return array{0: int, 1: int}
	 */
	public static function progress(): array {
		global $wpdb;
		$all  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png','image/webp')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a count on the setup screen.
		$left = get_option( self::LEFT );
		if ( 'done' === $left ) {
			return array( $all, $all );
		}
		$done = $left ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png','image/webp') AND ID <= %d", (int) $left ) ) : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- as above.
		return array( $done, $all );
	}

	/**
	 * Make the small copy of the photographs that came before this version, a few at a time.
	 *
	 * @param int $seconds Time to work.
	 * @return bool Whether all of them are done.
	 */
	public static function backfill( int $seconds = 15 ): bool {
		global $wpdb;
		$after = get_option( self::LEFT );
		if ( 'done' === $after ) {
			return true;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$end = microtime( true ) + $seconds;
		$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png','image/webp') AND ID > %d ORDER BY ID LIMIT 200", (int) $after ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one pass over the library.
		if ( ! $ids ) {
			update_option( self::LEFT, 'done', false );
			return true;
		}
		update_meta_cache( 'post', $ids );
		foreach ( $ids as $id ) {
			self::small( $id );
			update_option( self::LEFT, $id, false );
			if ( microtime( true ) > $end ) {
				break;
			}
		}
		return false;
	}

	/**
	 * The small copy of one photograph, if it has none.
	 *
	 * @param int $id Attachment.
	 */
	private static function small( int $id ): void {
		$meta = wp_get_attachment_metadata( $id );
		$file = (string) get_attached_file( $id );
		if ( ! is_array( $meta ) || ! empty( $meta['sizes']['medium'] ) || (int) ( $meta['width'] ?? 0 ) <= self::SETTINGS['medium_size_w'] || ! is_file( $file ) ) {
			return;
		}
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) || ! method_exists( $editor, 'make_subsize' ) ) {
			return;
		}
		$made = $editor->make_subsize(
			array(
				'width'  => self::SETTINGS['medium_size_w'],
				'height' => null,
				'crop'   => false,
			)
		);
		if ( ! is_wp_error( $made ) && $made ) {
			$meta['sizes']           = (array) ( $meta['sizes'] ?? array() );
			$meta['sizes']['medium'] = $made;
			wp_update_attachment_metadata( $id, $meta );
		}
	}

	/**
	 * The background pass: a little work, then again in a minute until all is done.
	 */
	public static function cron(): void {
		if ( ! self::backfill( 15 ) ) {
			self::schedule();
		}
	}

	/**
	 * Ask for the next piece of the background pass.
	 */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON );
		}
	}
}
