<?php
/**
 * Unit tests run without WordPress: the few of its functions the tested code calls are stood in for here, as plainly as they can be.
 * Whatever needs the real WordPress is checked on a stand (dev/checks.php, dev/cache.php, dev/woo.php, dev/e2e.js).
 *
 * @package Keka
 */

define( 'ABSPATH', __DIR__ . '/' );

function home_url( string $path = '' ): string {
	return 'https://site.test' . $path;
}
function wp_parse_url( string $url, int $part = -1 ): mixed {
	return parse_url( $url, $part );
}
function wp_unslash( string $value ): string {
	return stripslashes( $value );
}
function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}
function __( string $text ): string {
	return $text;
}
function add_filter(): void {}
function add_action(): void {}

spl_autoload_register(
	static function ( string $name ): void {
		if ( str_starts_with( $name, 'Keka\\Core\\' ) ) {
			require dirname( __DIR__ ) . '/plugins/keka-core/src/' . str_replace( '\\', '/', substr( $name, 10 ) ) . '.php';
		}
	}
);
require dirname( __DIR__ ) . '/themes/keka/inc/template-tags.php';
