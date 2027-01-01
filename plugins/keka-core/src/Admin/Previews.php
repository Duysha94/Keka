<?php
/**
 * The owner's screens with photographs that have no small copies. The whole file in a frame of 150 pixels would be half a
 * megabyte each, forty for one screen of the media library. So a small preview takes the WebP the image optimiser has put
 * beside the photograph, if it has, and the library loads its pictures as they are scrolled to. Nothing is made, and what is
 * inserted into a page or sent in a letter stays the photograph itself.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Small pictures of the admin.
 */
final class Previews {

	/** Up to this many pixels a picture is a preview. */
	private const SMALL = 300;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		// From the head of a screen on: before it letters may be sent and posts saved, and those take no WebP.
		add_action(
			'admin_head',
			static function (): void {
				add_filter( 'wp_get_attachment_image_src', array( self::class, 'light' ), 10, 2 );
			}
		);
		add_filter( 'wp_prepare_attachment_for_js', array( self::class, 'known' ), 10, 2 );
		add_action( 'print_media_templates', array( self::class, 'library' ) );
	}

	/**
	 * The address of the optimiser's WebP of a photograph, '' when there is none.
	 *
	 * @param int $id Attachment.
	 */
	private static function webp( int $id ): string {
		$file = (string) get_attached_file( $id );
		return '' !== $file && file_exists( $file . '.webp' ) ? wp_get_attachment_url( $id ) . '.webp' : '';
	}

	/**
	 * A small preview on a screen that would be the whole file.
	 *
	 * @param mixed $image Address, width, height, whether it is a copy; or false.
	 * @param int   $id    Attachment.
	 * @return mixed
	 */
	public static function light( $image, $id ) {
		if ( is_array( $image ) && $image[1] && max( $image[1], $image[2] ) <= self::SMALL && wp_get_attachment_url( (int) $id ) === $image[0] ) {
			$webp     = self::webp( (int) $id );
			$image[0] = '' !== $webp ? $webp : $image[0];
		}
		return $image;
	}

	/**
	 * The media library learns of the lighter file, under a name of its own: nothing that is inserted looks at it.
	 *
	 * @param mixed    $data  What the library knows of a file.
	 * @param \WP_Post $photo Attachment.
	 * @return mixed
	 */
	public static function known( $data, $photo ) {
		if ( is_array( $data ) && 'image' === ( $data['type'] ?? '' ) && empty( $data['sizes']['medium'] ) ) {
			$data['keka_preview'] = self::webp( $photo->ID );
		}
		return $data;
	}

	/**
	 * The library's picture of a file: the lighter one if known, and loaded when it is scrolled to. Where WordPress has changed
	 * its template the library stays as WordPress draws it.
	 */
	public static function library(): void {
		wp_print_inline_script_tag( '(t=>{if(t)t.textContent=t.textContent.replace(\'<img src="{{ data.size.url }}"\',\'<img loading="lazy" decoding="async" src="{{ data.keka_preview || data.size.url }}"\')})(document.getElementById("tmpl-attachment"))' );
	}
}
