<?php
/**
 * Old lookbook addresses lead to their new collection pages once the old pages are gone.
 * Nothing is redirected while an old page still answers at its address.
 *
 * @package Keka\Core
 */

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Redirects for addresses that no longer answer.
 */
final class Redirects {

	public const OPTION = 'keka_redirects';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'maybe_redirect' ), 1 );
	}

	/**
	 * Remember a redirect: old path → post ID (the address follows the post if its slug changes).
	 *
	 * @param string $path    Old path, e.g. "keka-ss24".
	 * @param int    $post_id Target post.
	 */
	public static function add( string $path, int $post_id ): void {
		$map                                     = (array) get_option( self::OPTION, array() );
		$map[ trim( strtolower( $path ), '/' ) ] = $post_id;
		update_option( self::OPTION, $map, false );
	}

	/**
	 * On a 404, look the path up.
	 */
	public static function maybe_redirect(): void {
		if ( ! is_404() ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = trim( strtolower( (string) wp_parse_url( $uri, PHP_URL_PATH ) ), '/' );
		$map  = (array) get_option( self::OPTION, array() );
		if ( isset( $map[ $path ] ) && 'publish' === get_post_status( (int) $map[ $path ] ) ) {
			wp_safe_redirect( (string) get_permalink( (int) $map[ $path ] ), 301 );
			exit;
		}
	}
}
