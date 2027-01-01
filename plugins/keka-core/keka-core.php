<?php
/**
 * Plugin Name:       KEKA Core
 * Description:       Collections, the runway line-up, page blocks, the shop switch and the site setup for the KEKA theme.
 * Version:           1.5.0
 * Requires at least: 7.1
 * Requires PHP:      8.4
 * Author:            KEKA
 * Author URI:        https://keka.design/
 * Update URI:        https://keka.design/keka-core
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       keka-core
 * Domain Path:       /languages
 * WC requires at least: 11.3
 * WC tested up to:   11.4
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.5.0';
const FILE    = __FILE__;

/**
 * Absolute path inside the plugin.
 *
 * @param string $rel Relative path.
 */
function path( string $rel = '' ): string {
	return plugin_dir_path( FILE ) . ltrim( $rel, '/' );
}

/**
 * URL inside the plugin.
 *
 * @param string $rel Relative path.
 * @return non-empty-string
 */
function url( string $rel = '' ): string {
	return rtrim( plugin_dir_url( FILE ), '/' ) . '/' . ltrim( $rel, '/' );
}

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$file = path( 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php' );
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);

require path( 'src/functions.php' );

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
register_activation_hook( FILE, array( Plugin::class, 'activate' ) );
register_deactivation_hook( FILE, array( Plugin::class, 'deactivate' ) );
