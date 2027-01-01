<?php
/**
 * Plugin Name: KEKA dev: Cloudflare that stays on this machine
 * Description: Stands only. Lets KEKA Core talk to the real classes of the official Cloudflare plugin (its folder in KEKA_DEV_CLOUDFLARE), but every request to api.cloudflare.com is answered here and passed to dev/edge.mjs. Nothing leaves the machine and no real key is used.
 *
 * @package Keka
 */

// phpcs:disable -- for the stand.

defined( 'ABSPATH' ) || exit;
$keka_cf = defined( 'KEKA_DEV_CLOUDFLARE' ) ? KEKA_DEV_CLOUDFLARE : '';
if ( '' === $keka_cf || ! is_file( $keka_cf . '/vendor/autoload.php' ) || defined( 'CLOUDFLARE_PLUGIN_DIR' ) ) {
	return;
}
define( 'CLOUDFLARE_PLUGIN_DIR', trailingslashit( $keka_cf ) );
define( 'CLOUDFLARE_API_KEY', str_repeat( '0', 40 ) );
define( 'CLOUDFLARE_EMAIL', 'nobody@example.com' );
define( 'CLOUDFLARE_DOMAIN_NAME', 'example.com' );
require_once CLOUDFLARE_PLUGIN_DIR . 'vendor/autoload.php';

add_filter(
	'pre_http_request',
	static function ( $answer, array $args, string $url ) {
		$edge = 'http://localhost:' . ( defined( 'KEKA_DEV_EDGE' ) ? KEKA_DEV_EDGE : 8095 );
		if ( str_starts_with( $url, home_url( '/' ) ) && 'GET' === $args['method'] && ! str_contains( $url, '?' ) && ! str_contains( $url, '/wp-' ) ) {
			// The server asks for its own pages through the network, as the live one does.
			return wp_remote_get( $edge . substr( $url, strlen( home_url() ) ), $args );
		}
		if ( ! str_contains( $url, 'api.cloudflare.com' ) ) {
			return $answer;
		}
		$reply = static fn( int $code, array $data ): array => array(
			'headers'  => array(),
			'body'     => (string) wp_json_encode( $data ),
			'response' => array( 'code' => $code, 'message' => 200 === $code ? 'OK' : 'Error' ),
			'cookies'  => array(),
			'filename' => null,
		);
		if ( 'GET' === $args['method'] ) {
			return $reply( 200, array( 'success' => true, 'result' => array( array( 'id' => 'zone-of-the-stand', 'name' => 'example.com' ) ) ) );
		}
		$curl = curl_init( $edge . '/__edge/purge' );
		curl_setopt_array( $curl, array( CURLOPT_POST => true, CURLOPT_POSTFIELDS => (string) $args['body'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_PROXY => '' ) );
		$body = (string) curl_exec( $curl );
		$code = (int) curl_getinfo( $curl, CURLINFO_RESPONSE_CODE );
		return $reply( $code ?: 500, (array) json_decode( $body, true ) );
	},
	1,
	3
);
