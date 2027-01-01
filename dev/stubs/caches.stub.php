<?php
/**
 * What KEKA Core calls in W3 Total Cache and in the official Cloudflare plugin, for static analysis only.
 *
 * @package Keka
 */

// phpcs:disable -- signatures of other plugins.

namespace {
	const CLOUDFLARE_PLUGIN_DIR = '';
	/** @param string $url */
	function w3tc_flush_url( $url, $extras = null ): void {}
	function w3tc_flush_posts( $extras = null ): void {}
	function w3tc_flush_all( $extras = null ): void {}
}

namespace Cloudflare\APO\Integration {
	class DefaultConfig {
		public function __construct( string $config = '[]' ) {}
	}
	class DefaultLogger {
		/** @param bool $debug */
		public function __construct( $debug = false ) {}
	}
	class DefaultIntegration {
		public function __construct( DefaultConfig $config, \Cloudflare\APO\WordPress\WordPressAPI $api, \Cloudflare\APO\WordPress\DataStore $store, DefaultLogger $logger ) {}
	}
}

namespace Cloudflare\APO\WordPress {
	class DataStore {
		public function __construct( \Cloudflare\APO\Integration\DefaultLogger $logger ) {}
	}
	class WordPressAPI {
		public function __construct( DataStore $store ) {}
	}
	class WordPressClientAPI {
		public function __construct( \Cloudflare\APO\Integration\DefaultIntegration $integration ) {}
		/**
		 * @param string $zone_name
		 * @return string|null
		 */
		public function getZoneTag( $zone_name ) {}
		/** @param string $zone */
		public function zonePurgeCache( $zone ): bool {}
		/**
		 * @param string   $zone
		 * @param string[] $files
		 */
		public function zonePurgeFiles( $zone, $files ): bool {}
	}
}
