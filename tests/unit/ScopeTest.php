<?php

declare(strict_types=1);

use Keka\Core\Cache\Scope;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The set of pages to be refreshed. */
final class ScopeTest extends TestCase {

	public function test_an_address_is_kept_once_and_without_its_anchor(): void {
		$scope = Scope::of( array( 'https://site.test/a/', 'https://site.test/a/#x', 'https://site.test/b/' ) );
		self::assertSame( array( 'https://site.test/a/', 'https://site.test/b/' ), $scope->urls() );
	}

	#[DataProvider( 'strangers' )]
	public function test_what_no_page_cache_keeps_is_left_out( mixed $url ): void {
		self::assertTrue( Scope::of( array( $url ) )->is_empty() );
	}

	public static function strangers(): array {
		return array(
			'another site'    => array( 'https://other.test/a/' ),
			'another port of speech' => array( 'mailto:someone@site.test' ),
			'with a query'    => array( 'https://site.test/?p=1' ),
			'a relative path' => array( '/a/' ),
			'no permalink'    => array( false ),
			'nothing'         => array( '' ),
			'a list'          => array( array( 'https://site.test/a/' ) ),
		);
	}

	public function test_too_many_addresses_become_every_page(): void {
		$scope = new Scope();
		for ( $i = 0; $i <= Scope::LIMIT; $i++ ) {
			self::assertFalse( $scope->is_all() );
			$scope->add( "https://site.test/$i/" );
		}
		self::assertTrue( $scope->is_all() );
		self::assertSame( array(), $scope->urls() );
	}

	public function test_joining_keeps_both_and_the_strictness_of_either(): void {
		$scope = Scope::of( array( 'https://site.test/a/' ) )->join( Scope::of( array( 'https://site.test/b/' ) )->strictly() );
		self::assertCount( 2, $scope->urls() );
		self::assertTrue( $scope->is_strict() );
		self::assertTrue( $scope->join( Scope::everything() )->is_all() );
		self::assertTrue( $scope->add( 'https://site.test/c/' )->is_all(), 'every page stays every page' );
	}

	public function test_it_survives_being_stored(): void {
		$scope = Scope::of( array( 'https://site.test/a/' ) )->strictly();
		self::assertEquals( $scope, Scope::from_array( $scope->to_array() ) );
		self::assertEquals( Scope::everything(), Scope::from_array( Scope::everything()->to_array() ) );
	}

	#[DataProvider( 'damaged' )]
	public function test_a_damaged_record_is_an_empty_set( mixed $stored ): void {
		self::assertTrue( Scope::from_array( $stored )->is_empty() );
	}

	public static function damaged(): array {
		return array( array( null ), array( '' ), array( false ), array( array( 'urls' => 'x' ) ), array( array( 'urls' => array( 5, null ) ) ) );
	}
}
