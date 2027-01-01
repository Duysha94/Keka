<?php
/**
 * Photographs a phone has to take too large a file of, because they have no whole copy between 600 and 1300 px.
 * Only reads. What a standard copy would weigh is measured on the photographs that are on this disk (drawn in memory,
 * nothing is saved) and reckoned for the others:
 *   dev/wp eval-file dev/photos.php [list.csv]
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
global $wpdb;
$keka_base = wp_get_upload_dir()['basedir'];
$keka_used = array();
foreach ( get_posts(
	array(
		'post_type'   => array( 'post', 'page', 'keka_collection', 'keka_look', 'product' ),
		'post_status' => 'publish',
		'numberposts' => -1,
	)
) as $keka_p ) {
	$keka_ids = 'keka_collection' === $keka_p->post_type ? keka_collection_photos( $keka_p->ID ) : array();
	if ( preg_match_all( '/wp-image-(\d+)|"id":(\d+)/', $keka_p->post_content, $keka_m ) ) {
		$keka_ids = array_merge( $keka_ids, $keka_m[1], $keka_m[2] );
	}
	foreach ( array_filter( array_unique( array_map( 'intval', $keka_ids ) ) ) as $keka_id ) {
		$keka_used[ $keka_id ][] = $keka_p->post_name;
	}
	$keka_id = (int) get_post_thumbnail_id( $keka_p );
	if ( $keka_id ) {
		$keka_used[ $keka_id ] = array_merge( array( $keka_p->post_name . ' (cover)' ), $keka_used[ $keka_id ] ?? array() );
	}
}
// The weight the live site's optimiser wrote down: [the file, its WebP].
$keka_known = array();
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}ewwwio_images'" ) ) {
	foreach ( $wpdb->get_results( "SELECT path, image_size, webp_size FROM {$wpdb->prefix}ewwwio_images" ) as $keka_r ) {
		$keka_known[ substr( strstr( $keka_r->path, 'uploads/' ) ?: '', 8 ) ] = array( (int) $keka_r->image_size, (int) $keka_r->webp_size );
	}
}
$keka_rows = array();
$keka_rate = array();
foreach ( $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type='attachment' AND post_mime_type IN ('image/jpeg','image/png','image/webp') ORDER BY ID" ) as $keka_id ) {
	$keka_m = wp_get_attachment_metadata( (int) $keka_id );
	if ( ! is_array( $keka_m ) || empty( $keka_m['width'] ) || empty( $keka_m['height'] ) || $keka_m['width'] <= 1300 ) {
		continue;
	}
	$keka_ar  = $keka_m['width'] / $keka_m['height'];
	$keka_all = array( (int) $keka_m['width'] => (string) $keka_m['file'] );
	foreach ( $keka_m['sizes'] ?? array() as $keka_s ) {
		if ( ! empty( $keka_s['height'] ) && abs( $keka_s['width'] / $keka_s['height'] / $keka_ar - 1 ) <= 0.02 ) {
			$keka_all[ (int) $keka_s['width'] ] = dirname( $keka_m['file'] ) . '/' . $keka_s['file'];
		}
	}
	ksort( $keka_all );
	if ( array_filter( array_keys( $keka_all ), static fn( int $w ): bool => $w >= 600 && $w <= 1300 ) ) {
		continue;
	}
	$keka_w        = min( array_filter( array_keys( $keka_all ), static fn( int $w ): bool => $w > 1300 ) );
	$keka_file     = $keka_all[ $keka_w ];
	$keka_to       = wp_constrain_dimensions( $keka_m['width'], $keka_m['height'], 1024, 1024 );
	[ $jpg, $wbp ] = $keka_known[ $keka_file ] ?? array( 0, 0 );
	$keka_row      = array(
		'id'        => (int) $keka_id,
		'file'      => $keka_file,
		'width'     => $keka_w,
		'jpeg'      => $jpg,
		'webp'      => $wbp,
		'copy'      => $keka_to[0] . 'x' . $keka_to[1],
		'copy_jpeg' => 0,
		'copy_webp' => 0,
		'used'      => implode( ' ', array_unique( $keka_used[ $keka_id ] ?? array() ) ),
	);
	if ( is_file( "$keka_base/$keka_file" ) && preg_match( '/jpe?g$/i', $keka_file ) ) {
		$keka_i = imagescale( imagecreatefromjpeg( "$keka_base/$keka_file" ), $keka_to[0], $keka_to[1], IMG_BICUBIC );
		foreach ( array(
			'copy_jpeg' => static fn() => imagejpeg( $keka_i, null, 82 ),
			'copy_webp' => static fn() => imagewebp( $keka_i, null, 80 ),
		) as $keka_k => $keka_draw ) {
			ob_start();
			$keka_draw();
			$keka_row[ $keka_k ] = strlen( (string) ob_get_clean() );
		}
		if ( $jpg && $wbp ) {
			$keka_rate['jpeg'][] = $keka_row['copy_jpeg'] / $jpg;
			$keka_rate['webp'][] = $keka_row['copy_webp'] / $wbp;
		}
	}
	$keka_rows[] = $keka_row;
}
$keka_mean = static fn( string $k ): float => empty( $keka_rate[ $k ] ) ? 0.45 : array_sum( $keka_rate[ $k ] ) / count( $keka_rate[ $k ] );
$keka_sum  = array(
	'webp'      => 0,
	'copy_webp' => 0,
	'copy_jpeg' => 0,
	'used'      => 0,
	'measured'  => 0,
);
foreach ( $keka_rows as &$keka_row ) {
	$keka_row['how']       = $keka_row['copy_webp'] ? 'measured' : 'reckoned';
	$keka_row['copy_webp'] = $keka_row['copy_webp'] ?: (int) ( $keka_row['webp'] * $keka_mean( 'webp' ) );
	$keka_row['copy_jpeg'] = $keka_row['copy_jpeg'] ?: (int) ( $keka_row['jpeg'] * $keka_mean( 'jpeg' ) );
	foreach ( array( 'webp', 'copy_webp', 'copy_jpeg' ) as $keka_k ) {
		$keka_sum[ $keka_k ] += $keka_row[ $keka_k ];
	}
	$keka_sum['used']     += '' === $keka_row['used'] ? 0 : 1;
	$keka_sum['measured'] += 'measured' === $keka_row['how'] ? 1 : 0;
	foreach ( array( 'jpeg', 'webp', 'copy_jpeg', 'copy_webp' ) as $keka_k ) {
		$keka_row[ $keka_k ] = (int) round( $keka_row[ $keka_k ] / 1024 );
	}
}
unset( $keka_row );
usort( $keka_rows, static fn( array $a, array $b ): int => ( $b['webp'] - $b['copy_webp'] ) <=> ( $a['webp'] - $a['copy_webp'] ) );
if ( ! empty( $args[0] ) && $keka_rows ) {
	$keka_f = fopen( $args[0], 'w' );
	fputcsv( $keka_f, array_keys( $keka_rows[0] ), ',', '"', '' );
	foreach ( $keka_rows as $keka_row ) {
		fputcsv( $keka_f, $keka_row, ',', '"', '' );
	}
	fclose( $keka_f );
}
printf( "%d photographs, %d of them on published pages, %d measured\n", count( $keka_rows ), $keka_sum['used'], $keka_sum['measured'] );
printf( "a phone takes %d KB each on average, with a copy of 1024 px %d KB; the disk grows by %.1f MB (JPEG and WebP)\n", $keka_sum['webp'] / 1024 / max( 1, count( $keka_rows ) ), $keka_sum['copy_webp'] / 1024 / max( 1, count( $keka_rows ) ), ( $keka_sum['copy_jpeg'] + $keka_sum['copy_webp'] ) / 1048576 );
