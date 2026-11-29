<?php
/**
 * Autoloader for the WordPress PHPStan extension (loaded with --autoload-file, before PHPStan builds its container).
 *
 * @package Keka
 */

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'SzepeViktor\\PHPStan\\WordPress\\';
		if ( str_starts_with( $class_name, $prefix ) ) {
			$file = dirname( __DIR__ ) . '/.tools/vendor/szepeviktor/phpstan-wordpress/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
			if ( is_file( $file ) ) {
				require $file;
			}
		}
	}
);
