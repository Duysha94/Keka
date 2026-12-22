<?php
/**
 * Content from the editor in the house manner: galleries become rows of whole photographs
 * (core galleries and the galleries of the Simply Gallery plugin, also when that plugin is off),
 * and the page's title is its only first-level heading.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;

/**
 * Photographs in rows of equal height, each at its own proportions: nothing is cropped.
 *
 * @param int[] $ids Attachment IDs.
 */
function keka_gallery_rows( array $ids ): string {
	$ids = array_values( array_filter( array_map( 'intval', $ids ), static fn( int $id ): bool => (bool) wp_attachment_is_image( $id ) ) );
	if ( ! $ids ) {
		return '';
	}
	keka_prime( $ids );
	$rows = array();
	$row  = array();
	$sum  = 0.0;
	foreach ( $ids as $id ) {
		$row[] = $id;
		$sum  += keka_ar( $id );
		if ( $sum >= 2.1 || count( $row ) >= 3 ) {
			$rows[] = $row;
			$row    = array();
			$sum    = 0.0;
		}
	}
	if ( $row ) {
		$rows[] = $row;
	}
	$out = '<div class="keka-gallery">';
	foreach ( $rows as $row ) {
		$out   .= '<div class="row">';
		$shares = keka_shares( array_map( 'keka_ar', $row ) );
		foreach ( $row as $k => $id ) {
			$caption = wp_get_attachment_caption( $id );
			$full    = wp_get_attachment_image_src( $id, 'full' );
			$out    .= '<figure class="rv-up" style="--ar:' . esc_attr( (string) keka_ar( $id ) ) . '" data-full="' . esc_url( $full ? (string) $full[0] : '' ) . '">' . keka_image( $id, 'large', keka_sizes( sprintf( 'min(%dvw, %dpx)', $shares[ $k ], (int) ceil( 11.8 * $shares[ $k ] ) ), '100vw', 599 ) )
				. ( $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>';
		}
		$out .= '</div>';
	}
	return $out . '</div>';
}

/**
 * Galleries drawn by the theme.
 *
 * @param string               $html  Block output.
 * @param array<string, mixed> $block Parsed block.
 */
function keka_render_gallery( string $html, array $block ): string {
	$name = (string) ( $block['blockName'] ?? '' );
	$ids  = array();
	if ( 'core/gallery' === $name ) {
		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			if ( ! empty( $inner['attrs']['id'] ) ) {
				$ids[] = (int) $inner['attrs']['id'];
			}
		}
		if ( ! $ids && ! empty( $block['attrs']['ids'] ) ) {
			$ids = (array) $block['attrs']['ids'];
		}
	} elseif ( str_starts_with( $name, 'pgcsimplygalleryblock/' ) ) {
		foreach ( (array) ( $block['attrs']['images'] ?? array() ) as $image ) {
			if ( is_array( $image ) && ! empty( $image['id'] ) ) {
				$ids[] = (int) $image['id'];
			}
		}
	} else {
		return $html;
	}
	$rows = keka_gallery_rows( $ids );
	return '' !== $rows ? $rows : $html;
}
add_filter( 'render_block', 'keka_render_gallery', 10, 2 );

/**
 * One title a page. Texts written with first-level headings (the legal pages) repeat the page's title and rival
 * it: the repeat goes, every other heading steps one level down. The stored text is not changed.
 *
 * @param string $html Content.
 */
function keka_headings( string $html ): string {
	if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || keka_is_block_page() || ! preg_match( '#<h1[\s>]#i', $html ) ) {
		return $html;
	}
	$plain = static fn( string $t ): string => mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) ) ) );
	if ( preg_match( '#^\s*<h1[^>]*>(.*?)</h1>#is', $html, $m ) && $plain( $m[1] ) === $plain( get_the_title() ) ) {
		$html = substr( $html, strlen( $m[0] ) );
	}
	return (string) preg_replace_callback( '#<(/?)h([1-5])(?=[\s>])#i', static fn( array $h ): string => '<' . $h[1] . 'h' . ( (int) $h[2] + 1 ), $html );
}
add_filter( 'the_content', 'keka_headings', 20 );
