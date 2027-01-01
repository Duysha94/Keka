<?php
/**
 * The network in front of the site. It is asked through the official Cloudflare plugin, with the key the owner gave that plugin;
 * KEKA keeps no key of its own.
 *
 * That plugin refreshes pages only when its own switch is on, and single pages only under a Page Rule or APO; it also does so
 * before the site's page cache is cleared. So KEKA asks itself, after the site's own pages are fresh.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Cloudflare.
 */
final class Cloudflare implements Store {

	/**
	 * Addresses in one request (Cloudflare's own limit on every plan).
	 */
	private const AT_ONCE = 100;

	/**
	 * The plugin is on and holds a key and the domain.
	 */
	public function ready(): bool {
		return defined( 'CLOUDFLARE_PLUGIN_DIR' )
			&& class_exists( '\Cloudflare\APO\WordPress\WordPressClientAPI' )
			&& class_exists( '\Cloudflare\APO\WordPress\DataStore' )
			&& '' !== $this->domain()
			&& ( '' !== (string) get_option( 'cloudflare_api_key', '' ) || defined( 'CLOUDFLARE_API_KEY' ) );
	}

	/**
	 * The domain the plugin works for.
	 */
	private function domain(): string {
		return (string) ( defined( 'CLOUDFLARE_DOMAIN_NAME' ) && CLOUDFLARE_DOMAIN_NAME ? CLOUDFLARE_DOMAIN_NAME : get_option( 'cloudflare_cached_domain_name', '' ) );
	}

	/**
	 * Forget pages at the edge.
	 *
	 * @param Scope $scope What to forget.
	 */
	public function forget( Scope $scope ): string {
		if ( ! $this->ready() ) {
			return '';
		}
		$patience = static fn( array $args ): array => array_merge( $args, array( 'timeout' => 10 ) );
		add_filter( 'http_request_args', $patience, 999 );
		try {
			return $this->ask( $scope );
		} catch ( \Throwable $e ) {
			// The plugin is another author's: whatever its next version does, the site goes on and the owner sees a note.
			return 'The Cloudflare plugin did not answer as expected (' . ( new \ReflectionClass( $e ) )->getShortName() . ').';
		} finally {
			remove_filter( 'http_request_args', $patience, 999 );
		}
	}

	/**
	 * The request itself.
	 *
	 * @param Scope $scope What to forget.
	 */
	private function ask( Scope $scope ): string {
		$config  = new \Cloudflare\APO\Integration\DefaultConfig( (string) file_get_contents( CLOUDFLARE_PLUGIN_DIR . 'config.json' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the plugin on this server.
		$logger  = new \Cloudflare\APO\Integration\DefaultLogger( false );
		$store   = new \Cloudflare\APO\WordPress\DataStore( $logger );
		$context = new \Cloudflare\APO\Integration\DefaultIntegration( $config, new \Cloudflare\APO\WordPress\WordPressAPI( $store ), $store, $logger );
		$client  = new \Cloudflare\APO\WordPress\WordPressClientAPI( $context );
		$zone    = $client->getZoneTag( $this->domain() );
		if ( ! $zone ) {
			// The plugin remembers a failed answer too, in Redis for good; without this it would never ask again.
			wp_cache_delete( 'cloudflare/client-api/zone-tag/' . $this->domain() );
			return 'Cloudflare did not name the zone of the domain: the key may be wrong, or the network was down.';
		}
		if ( $scope->is_all() ) {
			return $client->zonePurgeCache( $zone ) ? '' : 'Cloudflare refused to refresh the whole site.';
		}
		foreach ( array_chunk( $scope->urls(), self::AT_ONCE ) as $urls ) {
			if ( ! $client->zonePurgeFiles( $zone, $urls ) ) {
				return 'Cloudflare refused to refresh single pages.';
			}
		}
		return '';
	}
}
