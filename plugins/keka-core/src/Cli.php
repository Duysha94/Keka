<?php
/**
 * WP-CLI: wp keka setup [--only=<steps>]
 *
 * @package Keka\Core
 */

namespace Keka\Core;

use Keka\Core\Setup\Importer;

defined( 'ABSPATH' ) || exit;

/**
 * KEKA commands.
 */
final class Cli {

	/**
	 * Run the site setup (the same steps as KEKA → Setup).
	 *
	 * ## OPTIONS
	 *
	 * [--only=<steps>]
	 * : Comma-separated steps: film, collections, products, looks, news, pages, menus.
	 *
	 * @param string[]              $args  Positional arguments.
	 * @param array<string, string> $assoc Options.
	 */
	public function setup( array $args, array $assoc ): void {
		$steps = isset( $assoc['only'] ) ? array_map( 'trim', explode( ',', $assoc['only'] ) ) : Importer::STEPS;
		foreach ( $steps as $step ) {
			if ( ! in_array( $step, Importer::STEPS, true ) ) {
				\WP_CLI::warning( "Unknown step: $step" );
				continue;
			}
			\WP_CLI::log( "— $step" );
			$offset = 0;
			do {
				$res = ( new Importer() )->run( $step, $offset );
				foreach ( $res['log'] as $line ) {
					\WP_CLI::log( '  ' . $line );
				}
				$offset = $res['next'];
			} while ( ! $res['done'] );
		}
		\WP_CLI::success( 'KEKA setup done.' );
	}

	/**
	 * What is in place.
	 */
	public function status(): void {
		foreach ( ( new Importer() )->status() as $step => [ $have, $want ] ) {
			\WP_CLI::log( sprintf( '%-12s %d / %d', $step, $have, $want ) );
		}
	}
}
