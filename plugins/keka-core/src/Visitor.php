<?php
/**
 * The visitor's own address, also behind Cloudflare.
 *
 * Behind Cloudflare every connection comes from a Cloudflare address, so a limit "per address" would be one limit for
 * everybody. Cloudflare names the visitor in CF-Connecting-IP; the header is believed only when the connection
 * really comes from Cloudflare (or from the server's own proxy), because anyone else could write anything there.
 *
 * @package Keka\Core
 */

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Visitor address.
 */
final class Visitor {

	/**
	 * Cloudflare's networks (cloudflare.com/ips).
	 */
	private const CLOUDFLARE = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);

	/**
	 * The visitor's address.
	 */
	public static function ip(): string {
		$peer  = sanitize_text_field( wp_unslash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
		$named = sanitize_text_field( wp_unslash( (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '' ) ) );
		if ( false === filter_var( $named, FILTER_VALIDATE_IP ) ) {
			return $peer;
		}
		$inside = false === filter_var( $peer, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		if ( $inside ) {
			return $named;
		}
		foreach ( self::CLOUDFLARE as $network ) {
			if ( self::within( $peer, $network ) ) {
				return $named;
			}
		}
		return $peer;
	}

	/**
	 * Whether an address belongs to a network.
	 *
	 * @param string $ip      Address.
	 * @param string $network Network, "address/bits".
	 */
	private static function within( string $ip, string $network ): bool {
		[ $base, $bits ] = explode( '/', $network );
		$a               = inet_pton( $ip );
		$b               = inet_pton( $base );
		if ( false === $a || false === $b || strlen( $a ) !== strlen( $b ) ) {
			return false;
		}
		$whole = intdiv( (int) $bits, 8 );
		$rest  = (int) $bits % 8;
		if ( substr( $a, 0, $whole ) !== substr( $b, 0, $whole ) ) {
			return false;
		}
		$mask = 0xFF << ( 8 - $rest ) & 0xFF;
		return 0 === $rest || ( ord( $a[ $whole ] ) & $mask ) === ( ord( $b[ $whole ] ) & $mask );
	}
}
