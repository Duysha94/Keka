<?php
/**
 * Content from the editor in the house manner: galleries become rows of whole photographs
 * (core galleries and the galleries of the Simply Gallery plugin, also when that plugin is off),
 * and the page's title is its only first-level heading.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * What a photograph of a story shows, for those who do not see it: the words written where it stands, else those of
 * the media library, else the story's title and the number of the photograph in it. Nothing is stored.
 *
 * @param int    $id      Attachment ID.
 * @param string $written Words written in the block.
 * @param bool   $restart Count from the first photograph again.
 */
function keka_photo_alt( int $id, string $written = '', bool $restart = false ): string {
	static $n = 0;
	if ( $restart ) {
		$n = 0;
		return '';
	}
	++$n;
	$post = get_post();
	return keka_alt( $id, $post instanceof WP_Post ? keka_tf( 'photo_n', get_the_title( $post ), $n ) : '', $written );
}
add_filter(
	'the_content',
	static function ( mixed $html ): string {
		keka_photo_alt( 0, '', true );
		return (string) $html;
	},
	1
);

/**
 * Photographs in rows of equal height, each at its own proportions: nothing is cropped.
 *
 * @param int[]                                             $ids   Attachment IDs.
 * @param array<int, array{alt?: string, caption?: string}> $words What the block says of a photograph, by its ID.
 */
function keka_gallery_rows( array $ids, array $words = array() ): string {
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
	// A standing photograph alone in the last row would leave a hole beside it: one comes to it from the row above, or,
	// where that row has only two, it joins them. A lying one fills the row by itself.
	$last = count( $rows ) - 1;
	if ( $last > 0 && 1 === count( $rows[ $last ] ) && keka_ar( $rows[ $last ][0] ) < 1 ) {
		$alone = $rows[ $last ][0];
		if ( count( $rows[ $last - 1 ] ) > 2 ) {
			$rows[ $last ] = array( (int) array_pop( $rows[ $last - 1 ] ), $alone );
		} else {
			unset( $rows[ $last ] );
			$rows[ $last - 1 ][] = $alone;
		}
	}
	$out = '<div class="keka-gallery">';
	foreach ( $rows as $row ) {
		$out   .= '<div class="row">';
		$shares = keka_shares( array_map( 'keka_ar', $row ) );
		foreach ( $row as $k => $id ) {
			$caption = wp_strip_all_tags( (string) ( $words[ $id ]['caption'] ?? '' ) );
			$caption = '' !== $caption ? $caption : (string) wp_get_attachment_caption( $id );
			$full    = wp_get_attachment_image_src( $id, 'full' );
			$out    .= '<figure class="rv-up" style="--ar:' . esc_attr( (string) keka_ar( $id ) ) . '" data-full="' . esc_url( $full ? (string) $full[0] : '' ) . '">' . keka_image( $id, 'large', array_merge( array( 'alt' => keka_photo_alt( $id, (string) ( $words[ $id ]['alt'] ?? '' ) ) ), keka_sizes( sprintf( 'min(%.1Fvw, %dpx)', 0.94 * $shares[ $k ], 11 * $shares[ $k ] ), '92.5vw', 599 ) ) )
				. ( $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>';
		}
		$out .= '</div>';
	}
	return $out . '</div>';
}

/**
 * The caption and the description written in an image block.
 *
 * @param string $html The block's own markup.
 * @return array{alt: string, caption: string}
 */
function keka_block_words( string $html ): array {
	$tags = new WP_HTML_Tag_Processor( $html );
	$alt  = $tags->next_tag( array( 'tag_name' => 'img' ) ) ? $tags->get_attribute( 'alt' ) : '';
	return array(
		'alt'     => is_string( $alt ) ? $alt : '',
		'caption' => preg_match( '#<figcaption[^>]*>(.*?)</figcaption>#is', $html, $m ) ? html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) : '',
	);
}

/**
 * Galleries drawn by the theme.
 *
 * @param mixed                $html  Block output.
 * @param array<string, mixed> $block Parsed block.
 */
function keka_render_gallery( mixed $html, array $block ): string {
	$html = (string) $html;
	$name = (string) ( $block['blockName'] ?? '' );
	$ids  = array();
	$say  = array();
	if ( 'core/gallery' === $name ) {
		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
			if ( ! empty( $inner['attrs']['id'] ) ) {
				$ids[]                              = (int) $inner['attrs']['id'];
				$say[ (int) $inner['attrs']['id'] ] = keka_block_words( (string) ( $inner['innerHTML'] ?? '' ) );
			}
		}
		if ( ! $ids && ! empty( $block['attrs']['ids'] ) ) {
			$ids = (array) $block['attrs']['ids'];
		}
	} elseif ( str_starts_with( $name, 'pgcsimplygalleryblock/' ) ) {
		foreach ( (array) ( $block['attrs']['images'] ?? array() ) as $image ) {
			if ( is_array( $image ) && ! empty( $image['id'] ) ) {
				$ids[]                     = (int) $image['id'];
				$say[ (int) $image['id'] ] = array(
					'alt'     => is_string( $image['alt'] ?? null ) ? $image['alt'] : '',
					'caption' => is_string( $image['caption'] ?? null ) ? $image['caption'] : '',
				);
			}
		}
	} elseif ( 'core/image' === $name && is_singular( 'post' ) && ! empty( $block['attrs']['id'] ) && empty( $block['attrs']['kekaInGallery'] ) ) {
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( array( 'tag_name' => 'img' ) ) ) {
			$tags->set_attribute( 'alt', keka_photo_alt( (int) $block['attrs']['id'], (string) $tags->get_attribute( 'alt' ) ) );
		}
		return $tags->get_updated_html();
	} else {
		return $html;
	}
	$rows = keka_gallery_rows( $ids, $say );
	return '' !== $rows ? $rows : $html;
}
add_filter( 'render_block', 'keka_render_gallery', 10, 2 );

/**
 * The cover the open story shows at its head, until its first photograph is met.
 *
 * @param int|null $set A new value; without it, only asks.
 */
function keka_cover( ?int $set = null ): int {
	static $cover = 0;
	$cover        = $set ?? $cover;
	return $cover;
}
add_filter(
	'the_content',
	static function ( mixed $html ): string {
		keka_cover( is_singular( 'post' ) && in_the_loop() && is_main_query() && ! post_password_required() ? (int) get_post_thumbnail_id() : 0 );
		return (string) $html;
	},
	1
);

/*
 * The photographs in the text of a story stand below its cover, never on the first screen. WordPress would ask for the first three
 * of them together with the cover; on a slow line the cover would wait for them. They still start long before they are reached.
 */
add_filter(
	'wp_omit_loading_attr_threshold',
	static fn( mixed $at_once ): mixed => did_action( 'wp' ) && is_singular( 'post' ) && has_post_thumbnail() && ! post_password_required() ? 0 : $at_once
);

// A film inside a story stands below the cover: its player is not asked for before the cover is. WordPress holds back only
// what comes after the third picture of the text.
add_filter( 'wp_iframe_tag_add_loading_attr', static fn( mixed $value, mixed $iframe, mixed $context ): mixed => 'the_content' === $context && is_singular( 'post' ) && has_post_thumbnail() ? 'lazy' : $value, 10, 3 );

/**
 * The photographs a block holds, in order; none if it is not a block of photographs.
 *
 * @param array<string, mixed> $block Parsed block.
 * @return array<int, array{id: int, caption: string}>
 */
function keka_block_photos( array $block ): array {
	$name = (string) ( $block['blockName'] ?? '' );
	$html = (string) ( $block['innerHTML'] ?? '' );
	if ( 'core/image' === $name ) {
		return array(
			array(
				'id'      => (int) ( $block['attrs']['id'] ?? 0 ),
				'caption' => keka_block_words( $html )['caption'],
			),
		);
	}
	if ( 'core/gallery' === $name && ! empty( $block['innerBlocks'] ) ) {
		return array_merge( ...array_map( 'keka_block_photos', array_values( $block['innerBlocks'] ) ) );
	}
	if ( str_starts_with( $name, 'pgcsimplygalleryblock/' ) ) {
		return array_map(
			static fn( $image ): array => array(
				'id'      => is_array( $image ) ? (int) ( $image['id'] ?? 0 ) : 0,
				'caption' => is_array( $image ) && is_string( $image['caption'] ?? null ) ? trim( $image['caption'] ) : '',
			),
			array_values( (array) ( $block['attrs']['images'] ?? array() ) )
		);
	}
	return str_contains( $html, '<img' ) ? array(
		array(
			'id'      => 0,
			'caption' => '',
		),
	) : array();
}

/**
 * A story does not show its cover twice in a row: when the first photograph of the text is the cover, it is left to
 * the head of the page. Asked for by the owner on 1 January 2027. The story itself is not changed; a photograph with
 * a caption stays, and so does the cover further on, among the others.
 *
 * @param string|null          $pre   Output given instead of the block.
 * @param array<string, mixed> $block Parsed block.
 * @return string|null
 */
function keka_cover_alone( $pre, array $block ) {
	if ( null !== $pre || ! keka_cover() ) {
		return $pre;
	}
	$photos = keka_block_photos( $block );
	if ( 1 !== count( $photos ) || keka_cover() !== $photos[0]['id'] || '' !== $photos[0]['caption'] ) {
		return $pre;
	}
	keka_cover( 0 );
	return '';
}
add_filter( 'pre_render_block', 'keka_cover_alone', 10, 2 );

/**
 * The same when the cover opens a gallery: the gallery begins with its second photograph.
 *
 * @param array<string, mixed> $block Parsed block.
 * @return array<string, mixed>
 */
function keka_cover_in_gallery( array $block ): array {
	$photos = keka_cover() ? keka_block_photos( $block ) : array();
	if ( ! $photos ) {
		return $block;
	}
	$again = keka_cover() === $photos[0]['id'] && '' === $photos[0]['caption'] && count( $photos ) > 1;
	keka_cover( 0 );
	if ( ! $again ) {
		return $block;
	}
	if ( 'core/gallery' === $block['blockName'] ) {
		array_shift( $block['innerBlocks'] );
		$place = array_search( null, $block['innerContent'], true );
		if ( false !== $place ) {
			array_splice( $block['innerContent'], (int) $place, 1 );
		}
	} else {
		array_shift( $block['attrs']['images'] );
	}
	return $block;
}
add_filter( 'render_block_data', 'keka_cover_in_gallery' );

/**
 * The photographs of a gallery are counted once, by the gallery, not by each image block inside it as well.
 *
 * @param array<string, mixed> $block Parsed block.
 * @return array<string, mixed>
 */
function keka_count_once( array $block ): array {
	if ( 'core/gallery' === ( $block['blockName'] ?? '' ) ) {
		foreach ( array_keys( (array) ( $block['innerBlocks'] ?? array() ) ) as $k ) {
			$block['innerBlocks'][ $k ]['attrs']['kekaInGallery'] = true;
		}
	}
	return $block;
}
add_filter( 'render_block_data', 'keka_count_once' );

/**
 * One window for a photograph: the theme's own opens every one of them, with the next and the previous. "Enlarge on
 * click" of a WordPress image would open a second window over it.
 *
 * @param array<string, mixed> $block Parsed block.
 * @return array<string, mixed>
 */
function keka_one_lightbox( array $block ): array {
	if ( 'core/image' === ( $block['blockName'] ?? '' ) ) {
		$block['attrs']['lightbox'] = array( 'enabled' => false );
	}
	return $block;
}
add_filter( 'render_block_data', 'keka_one_lightbox' );

/**
 * One title a page. Texts written with first-level headings (the legal pages) repeat the page's title and rival
 * it: the repeat goes, every other heading steps one level down. The stored text is not changed.
 *
 * @param mixed $html Content.
 */
function keka_headings( mixed $html ): string {
	$html = (string) $html;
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
