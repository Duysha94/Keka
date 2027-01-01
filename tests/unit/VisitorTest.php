<?php

declare(strict_types=1);

use Keka\Core\Visitor;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Who is asking: the limit of sign-ups counts by this address, so nobody may choose it. */
#[BackupGlobals( true )]
final class VisitorTest extends TestCase {

	#[DataProvider( 'connections' )]
	public function test_the_address( string $expected, array $server ): void {
		$_SERVER = $server;
		self::assertSame( $expected, Visitor::ip() );
	}

	public static function connections(): array {
		return array(
			'straight'                                => array( '8.8.8.8', array( 'REMOTE_ADDR' => '8.8.8.8' ) ),
			'through Cloudflare'                      => array( '8.8.8.8', array( 'REMOTE_ADDR' => '104.16.1.1', 'HTTP_CF_CONNECTING_IP' => '8.8.8.8' ) ),
			'through Cloudflare, the new addresses'   => array( '2a00:1450::1', array( 'REMOTE_ADDR' => '2606:4700::1111', 'HTTP_CF_CONNECTING_IP' => '2a00:1450::1' ) ),
			'pretending to come through Cloudflare'   => array( '9.9.9.9', array( 'REMOTE_ADDR' => '9.9.9.9', 'HTTP_CF_CONNECTING_IP' => '8.8.8.8' ) ),
			'pretending to come through a proxy'      => array( '9.9.9.9', array( 'REMOTE_ADDR' => '9.9.9.9', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8' ) ),
			'the server’s own proxy'                  => array( '8.8.8.8', array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8' ) ),
			'its proxy, with an invented first step'  => array( '8.8.8.8', array( 'REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => '1.1.1.1, 8.8.8.8' ) ),
			'Cloudflare, then its proxy'              => array( '8.8.8.8', array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '8.8.4.4, 104.16.1.1', 'HTTP_CF_CONNECTING_IP' => '8.8.8.8' ) ),
			'Cloudflare says something strange'       => array( '104.16.1.1', array( 'REMOTE_ADDR' => '104.16.1.1', 'HTTP_CF_CONNECTING_IP' => '<b>x</b>' ) ),
			'just outside one of Cloudflare’s'        => array( '104.32.0.1', array( 'REMOTE_ADDR' => '104.32.0.1', 'HTTP_CF_CONNECTING_IP' => '8.8.8.8' ) ),
			'nothing known'                           => array( '', array() ),
		);
	}
}
