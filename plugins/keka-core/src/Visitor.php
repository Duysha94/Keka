<?php
/**
 * The visitor's own address, also behind Cloudflare.
 *
 * Behind Cloudflare every connection comes from a Cloudflare address, so a limit "per address" would be one limit for
 * everybody. Cloudflare names the visitor in CF-Connecting-IP; the header is believed only when the connection
 * really comes from Cloudflare, because anyone else could write anything there.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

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
	 *
	 * The server's own proxy (a private address) proves nothing about who stands behind it: what counts is the
	 * address that proxy saw and wrote down itself, the last public one in X-Forwarded-For.
	 */
	public static function ip(): string {
		$seen = self::header( 'REMOTE_ADDR' );
		if ( '' !== $seen && ! self::is_public( $seen ) ) {
			$passed = array_reverse( array_map( 'trim', explode( ',', self::header( 'HTTP_X_FORWARDED_FOR' ) ) ) );
			$passed = array_filter( array( ...$passed, self::header( 'HTTP_X_REAL_IP' ) ), array( self::class, 'is_public' ) );
			$seen   = $passed ? (string) reset( $passed ) : $seen;
		}
		$named = self::header( 'HTTP_CF_CONNECTING_IP' );
		return false !== filter_var( $named, FILTER_VALIDATE_IP ) && self::is_cloudflare( $seen ) ? $named : $seen;
	}

	/**
	 * One value of the request.
	 *
	 * @param string $key Key in $_SERVER.
	 */
	private static function header( string $key ): string {
		return isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}

	/**
	 * Whether this is a public internet address.
	 *
	 * @param string $ip Address.
	 */
	private static function is_public( string $ip ): bool {
		return false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	/**
	 * Whether the address is Cloudflare's.
	 *
	 * @param string $ip Address.
	 */
	private static function is_cloudflare( string $ip ): bool {
		if ( ! self::is_public( $ip ) ) {
			return false;
		}
		foreach ( self::CLOUDFLARE as $network ) {
			if ( self::within( $ip, $network ) ) {
				return true;
			}
		}
		return false;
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
