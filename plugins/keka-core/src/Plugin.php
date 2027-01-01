<?php
/**
 * Wires the plugin together.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	/**
	 * Hook everything up.
	 */
	public static function boot(): void {
		add_action(
			'init',
			static function (): void {
				load_plugin_textdomain( 'keka-core', false, dirname( plugin_basename( FILE ) ) . '/languages' );
			}
		);
		Content::register();
		Settings::register();
		Blocks::register();
		Shop::register();
		Woo::register();
		Redirects::register();
		Images::register();
		Newsletter::register();
		Seo::register();
		Cache\Engine::create()->register();
		Cache\Priced::register();
		Admin\Health::register(); // WordPress also asks once a week, when nobody is in the admin.
		if ( is_admin() ) {
			Admin\Fields::register();
			Admin\Previews::register();
			Admin\Setup::register();
			Admin\Texts::register();
			Setup\Upgrade::register();
		}
		Setup\Rest::register();
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'keka', Cli::class );
		}
	}

	/**
	 * Activation: register the content types so their addresses work at once.
	 */
	public static function activate(): void {
		Content::register_types();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation keeps every piece of content; it only forgets the addresses.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
