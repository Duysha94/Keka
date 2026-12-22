<?php
/**
 * Stand only (KEKA_DEV_PICTURE): wrap photographs in <picture> with a WebP <source>, as EWWW Image
 * Optimizer does on keka.design, so the theme is checked against the same markup.
 *
 * @package Keka
 */

if ( ! defined( 'KEKA_DEV_PICTURE' ) || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
	return;
}
add_action(
	'template_redirect',
	static function (): void {
		ob_start(
			static function ( string $html ): string {
				return (string) preg_replace_callback(
					'#<img\b[^>]*\bsrcset="([^"]+)"[^>]*>#i',
					// EWWW copies the sizes to its source; without them a browser takes files for the full width.
					static fn( array $m ): string => '<picture><source srcset="' . $m[1] . '"' . ( preg_match( '#\bsizes="([^"]+)"#', $m[0], $z ) ? " sizes='" . $z[1] . "'" : '' ) . ' type="image/webp">' . $m[0] . '</picture>',
					$html
				);
			}
		);
	}
);
