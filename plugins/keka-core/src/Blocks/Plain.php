<?php
/**
 * A block without the KEKA theme: its words, whole photographs and links in plain order, so a page is never empty should another
 * theme be switched on. The look is that theme's own.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Blocks;

use Keka\Core\Blocks;
use Keka\Core\Content;
use Keka\Core\Settings;
use Keka\Core\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Plain output.
 */
final class Plain {

	/** Fields that are the block's heading, the first one filled. */
	private const HEADINGS = array( 'title', 'name' );

	/** Fields that only make sense in KEKA's own scenes, or that are the words of a link. */
	private const SILENT = array( 'overlay', 'words', 'hint', 'listTitle', 'interlude', 'linkText', 'linkUrl', 'shopText', 'bookText', 'allText', 'cats', 'products' );

	/**
	 * Draw a block.
	 *
	 * @param string               $name  Block.
	 * @param array<string, mixed> $attrs Its values, already of their types.
	 */
	public static function render( string $name, array $attrs ): string {
		$text = static fn( string $key ): string => trim( is_string( $attrs[ $key ] ?? null ) ? $attrs[ $key ] : '' );
		$out  = '';
		foreach ( Schema::all()[ $name ]['fields'] ?? array() as $key => $field ) {
			$kind = Field::from( $field[0] );
			if ( in_array( $key, self::SILENT, true ) ) {
				continue;
			}
			$out .= match ( true ) {
				'shortcode' === $key => '' !== $text( $key ) ? do_shortcode( $text( $key ) ) : '',
				in_array( $key, self::HEADINGS, true ) => '' !== $text( $key ) ? '<h2>' . esc_html( $text( $key ) ) . '</h2>' : '',
				Field::Rows === $kind => self::rows( $text( $key ) ),
				Field::Image === $kind, Field::Images === $kind => self::photographs( (array) $attrs[ $key ] ),
				Field::Textarea === $kind => wp_kses_post( wpautop( $text( $key ) ) ),
				Field::Text === $kind => '' !== $text( $key ) ? '<p>' . esc_html( $text( $key ) ) . '</p>' : '',
				default => '',
			};
		}
		$collection = is_int( $attrs['collection'] ?? null ) ? $attrs['collection'] : 0;
		if ( $collection > 0 && '' !== $text( 'bookText' ) ) {
			$photos = array() === ( $attrs['images'] ?? array() ) ? self::photographs( array_slice( Content::readable( $collection ) ? Content::gallery( $collection ) : array(), 0, 3 ) ) : '';
			$out   .= $photos . self::link( (string) get_permalink( $collection ), $text( 'bookText' ) );
		}
		$out .= match ( $name ) {
			'walk' => self::photographs( array( Settings::get( 'poster_desktop', 0 ) ) ),
			'collections' => self::entries( Content::collections() ),
			'news', 'newslist' => self::entries( get_posts( array( 'posts_per_page' => 'news' === $name ? max( 1, (int) ( $attrs['count'] ?? 3 ) ) : 20 ) ) ),
			'newin', 'categories' => Shop::visible() && function_exists( 'wc_get_page_permalink' ) ? self::link( (string) wc_get_page_permalink( 'shop' ), $text( 'allText' ) ) : '',
			default => '',
		};
		$out .= self::link( $text( 'linkUrl' ), $text( 'linkText' ) );
		return '' !== $out ? '<section class="keka-plain">' . $out . '</section>' : '';
	}

	/**
	 * Photographs, whole.
	 *
	 * @param array<mixed> $ids Attachment IDs.
	 */
	private static function photographs( array $ids ): string {
		$out = '';
		foreach ( Content::sanitize_ids( $ids ) as $id ) {
			$out .= '<figure>' . wp_get_attachment_image( $id, 'large' ) . '</figure>';
		}
		return $out;
	}

	/**
	 * Lines of a list; a part that is an address becomes the link of the line.
	 *
	 * @param string $text Lines of "a | b | c".
	 */
	private static function rows( string $text ): string {
		$items = '';
		foreach ( Blocks::rows( $text ) as $row ) {
			$url    = array_find( $row, static fn( string $part ): bool => 1 === preg_match( '#^(https?://|/|mailto:|tel:)#', $part ) );
			$words  = array_filter( $row, static fn( string $part ): bool => '' !== $part && $part !== $url && ! str_starts_with( $part, 'topic:' ) );
			$line   = esc_html( implode( ', ', $words ) );
			$items .= '<li>' . ( null !== $url ? '<a href="' . esc_url( $url ) . '">' . $line . '</a>' : $line ) . '</li>';
		}
		return '' !== $items ? '<ul>' . $items . '</ul>' : '';
	}

	/**
	 * A list of links to entries.
	 *
	 * @param \WP_Post[] $posts Entries.
	 */
	private static function entries( array $posts ): string {
		$items = array_map( static fn( \WP_Post $p ): string => '<li><a href="' . esc_url( (string) get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>', $posts );
		return $items ? '<ul>' . implode( '', $items ) . '</ul>' : '';
	}

	/**
	 * A link, if it has both an address and words.
	 *
	 * @param string $url   Address.
	 * @param string $words Words.
	 */
	private static function link( string $url, string $words ): string {
		return '' !== $url && '' !== $words ? '<p><a href="' . esc_url( $url ) . '">' . esc_html( $words ) . '</a></p>' : '';
	}
}
