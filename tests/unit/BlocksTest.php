<?php

declare(strict_types=1);

use Keka\Core\Blocks;
use Keka\Core\Blocks\Field;
use Keka\Core\Blocks\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Blocks: a template gets every field, each of its own type, whatever was written in the page. */
final class BlocksTest extends TestCase {

	private const TEMPLATES = __DIR__ . '/../../themes/keka/template-parts/blocks/';

	public static function blocks(): array {
		return array_map( static fn( string $name ): array => array( $name ), array_combine( array_keys( Schema::all() ), array_keys( Schema::all() ) ) );
	}

	/** The types in the heading of a template are what the analyser checks the template against, so they must be the real ones. */
	#[DataProvider( 'blocks' )]
	public function test_the_heading_of_every_template_names_its_fields( string $name ): void {
		$fields = array_map( static fn( string $key, array $field ): string => $key . ': ' . Field::from( $field[0] )->type(), array_keys( Schema::all()[ $name ]['fields'] ), Schema::all()[ $name ]['fields'] );
		$line   = ' * @var array{' . implode( ', ', array( ...$fields, 'preview: bool' ) ) . '} $args Block attributes.';
		if ( getenv( 'WRITE' ) ) {
			file_put_contents( self::TEMPLATES . $name . '.php', preg_replace( '/^ \* @var .*\$args .*$/m', str_replace( '$', '\$', $line ), (string) file_get_contents( self::TEMPLATES . $name . '.php' ), 1 ) );
		}
		self::assertStringContainsString( $line . "\n", (string) file_get_contents( self::TEMPLATES . $name . '.php' ), 'run WRITE=1 vendor/bin/phpunit --filter heading' );
	}

	public function test_every_template_has_a_block(): void {
		$files = array_map( static fn( string $file ): string => basename( $file, '.php' ), (array) glob( self::TEMPLATES . '*.php' ) );
		self::assertEqualsCanonicalizing( array_keys( Schema::all() ), $files );
	}

	#[DataProvider( 'blocks' )]
	public function test_defaults_are_of_their_own_type( string $name ): void {
		foreach ( Schema::all()[ $name ]['fields'] as $key => $field ) {
			self::assertSame( $field[2], Field::from( $field[0] )->clean( $field[2], $field[2] ), $key );
		}
		self::assertSame( array_keys( Schema::all()[ $name ]['fields'] ), array_keys( Blocks::values( $name, array() ) ) );
	}

	public static function oddities(): array {
		return array(
			'a number written as text'      => array( Field::Number, '8', 3, 8 ),
			'not a number'                  => array( Field::Number, 'eight', 3, 3 ),
			'a list where a number belongs' => array( Field::Image, array( 5 ), 0, 0 ),
			'photographs'                   => array( Field::Images, array( '12', 7, 0, -3, 'x', null, array() ), array(), array( 12, 7 ) ),
			'text where photographs belong' => array( Field::Images, '12,7', array(), array() ),
			'yes'                           => array( Field::Toggle, 'true', false, true ),
			'no'                            => array( Field::Toggle, '0', true, false ),
			'nothing where yes or no'       => array( Field::Toggle, null, true, true ),
			'a number where text belongs'   => array( Field::Text, 2026, '', '2026' ),
			'a list where text belongs'     => array( Field::Textarea, array( 'a' ), 'b', 'b' ),
			'an empty text stays empty'     => array( Field::Text, '', 'News', '' ),
		);
	}

	#[DataProvider( 'oddities' )]
	public function test_bad_values_do_no_harm( Field $field, mixed $value, mixed $fallback, mixed $expected ): void {
		self::assertSame( $expected, $field->clean( $value, $fallback ) );
	}

	public function test_an_unknown_block_has_no_values(): void {
		self::assertSame( array(), Blocks::values( 'nobody', array( 'title' => 'x' ) ) );
	}

	public function test_lines_become_rows(): void {
		self::assertSame( array( array( 'a', 'b' ), array( 'c' ) ), Blocks::rows( " a | b \r\n\n c " ) );
	}
}
