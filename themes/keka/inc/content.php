<?php
/**
 * Content from the editor in the house manner: galleries become rows of whole photographs
 * (core galleries and the galleries of the Simply Gallery plugin, also when that plugin is off).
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
		$out .= '<div class="row" data-stagger>';
		foreach ( $row as $id ) {
			$caption = wp_get_attachment_caption( $id );
			$full    = wp_get_attachment_image_src( $id, 'full' );
			$out    .= '<figure class="rv-up" style="--ar:' . esc_attr( (string) keka_ar( $id ) ) . '" data-full="' . esc_url( $full ? (string) $full[0] : '' ) . '">' . keka_image( $id, 'large' )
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
