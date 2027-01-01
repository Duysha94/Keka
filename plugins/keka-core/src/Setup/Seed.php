<?php
/**
 * What the setup brings to a new site, from data/seed.json.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Setup;

use function Keka\Core\path;

defined( 'ABSPATH' ) || exit;

/**
 * The file ships with the plugin and is written by hand, so its shape is known; a file that cannot be read gives empty lists.
 *
 * @phpstan-type Photo array{file?: string, url?: string}
 * @phpstan-type Collection array{slug: string, postSlug: string, title: string, season: string, place: string, kind: string, text: string, order: int, legacy?: string, photos: list<Photo>}
 * @phpstan-type Piece array{sku: string, name: string, price: int, cat: string, colour: string, desc: string, collection: string, look: string, packshot: string, cut: string, photo: Photo}
 * @phpstan-type Look array{key: string, name: string, collection: string, cut: string, skus: list<string>}
 * @phpstan-type Story array{slug: string, title: string, date: string, body: list<string>, cover: Photo}
 */
final readonly class Seed {

	/**
	 * The lists.
	 *
	 * @param array                 $collections Collections.
	 * @phpstan-param list<Collection> $collections
	 * @param array                 $products    Pieces.
	 * @phpstan-param list<Piece> $products
	 * @param array                 $looks       The line-up.
	 * @phpstan-param list<Look> $looks
	 * @param array                 $news        Stories.
	 * @phpstan-param list<Story> $news
	 * @param array<string, string> $categories  Categories of pieces: slug => name.
	 * @param array<string, string> $film        Files of the home film.
	 */
	private function __construct(
		public array $collections,
		public array $products,
		public array $looks,
		public array $news,
		public array $categories,
		public array $film,
	) {}

	/**
	 * Read the file.
	 */
	public static function load(): self {
		$raw = file_get_contents( path( 'data/seed.json' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		/**
		 * As written in the file.
		 *
		 * @var array{collections?: list<Collection>, products?: list<Piece>, looks?: list<Look>, news?: list<Story>, cats?: list<array{slug: string, name: string}>, film?: array<string, string>} $all
		 */
		$all = is_string( $raw ) ? (array) json_decode( $raw, true ) : array();
		return new self(
			$all['collections'] ?? array(),
			$all['products'] ?? array(),
			$all['looks'] ?? array(),
			$all['news'] ?? array(),
			array_column( $all['cats'] ?? array(), 'name', 'slug' ),
			$all['film'] ?? array(),
		);
	}
}
