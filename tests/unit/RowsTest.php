<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Rows of photographs: each keeps its own proportions, none is cropped, none is lost. */
final class RowsTest extends TestCase {

	#[DataProvider( 'sets' )]
	public function test_every_photograph_has_its_place_and_all_in_a_row_are_one_height( array $ars, float $target, int $most ): void {
		$rows = keka_rows( $ars, $target, $most );
		self::assertCount( count( $ars ), $rows );
		for ( $k = 0; $k < count( $ars ); $k += $n ) {
			$n      = $rows[ $k ]['gaps'] + 1;
			$row    = array_slice( $rows, $k, $n );
			$widths = array_column( $row, 'part' );
			self::assertLessThanOrEqual( $most, $n );
			self::assertLessThanOrEqual( 1.0001, array_sum( $widths ), 'a row is never wider than the page' );
			$heights = array_map( static fn( array $one, float $ar ): float => $one['part'] / $ar, $row, array_slice( $ars, $k, $n ) );
			self::assertEqualsWithDelta( max( $heights ), min( $heights ), 0.0001, 'one height, so nothing has to be cropped' );
			if ( $k + $n < count( $ars ) ) {
				self::assertEqualsWithDelta( 1, array_sum( $widths ), 0.0001, 'a row that is not the last one is full' );
			}
		}
	}

	public static function sets(): array {
		return array(
			'standing'           => array( array_fill( 0, 10, 0.667 ), 2.6, 4 ),
			'lying'              => array( array_fill( 0, 5, 1.5 ), 2.6, 4 ),
			'mixed'              => array( array( 0.667, 1.5, 0.75, 1.0, 0.5625, 1.778, 0.667 ), 2.6, 4 ),
			'a panorama'         => array( array( 4.2, 0.667, 0.667 ), 2.6, 4 ),
			'one'                => array( array( 0.667 ), 2.6, 4 ),
			'none'               => array( array(), 2.6, 4 ),
			'two hundred of one' => array( array_fill( 0, 234, 0.6663 ), 2.6, 4 ),
		);
	}

	public function test_shares_of_a_row_fill_it(): void {
		self::assertSame( array( 50, 50 ), keka_shares( array( 0.75, 0.75 ) ) );
		self::assertSame( array( 67 ), keka_shares( array( 0.667 ) ), 'one standing photograph takes no more than its proportions' );
		self::assertGreaterThanOrEqual( 100, array_sum( keka_shares( array( 0.667, 1.5, 0.7 ) ) ) );
	}

	public function test_the_width_told_to_the_browser(): void {
		self::assertSame( '(max-width: 599px) and (min-resolution: 2.5dppx) calc(90vw * .74), (max-width: 599px) 90vw, 30vw', keka_sizes( '30vw', '90vw', 599 )['sizes'] );
	}
}
