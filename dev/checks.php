<?php
/**
 * Checks of single functions, on a stand: dev/wp eval-file dev/checks.php
 * The browser checks (dev/e2e.js) see the pages; these see what a page does not show: letters, photo sizes,
 * the visitor's address behind Cloudflare, headings of the legal pages.
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.

$keka_bad = 0;
$keka_ok  = static function ( string $name, bool $ok, string $note = '' ) use ( &$keka_bad ): void {
	$keka_bad += $ok ? 0 : 1;
	echo ( $ok ? 'PASS  ' : 'FAIL  ' ) . $name . ( $note ? "  ($note)" : '' ) . "\n";
};

// Letters.
$words = "<p class=\"label\">KEKA / Message received\n</p>\n<h1>Thank you, Ann.\n</h1>\n<table class=\"summary\">\n<tr>\n<th>\n<p>Your enquiry\n</p>\n</th>\n</tr>\n<tr>\n<td>\n<p>Hello\n</p>\n</td>\n</tr>\n</table>";
$cf7   = keka_mail( array( 'to' => 'a@example.com', 'subject' => 'Received', 'message' => "<!doctype html>\n<html xmlns=\"http://www.w3.org/1999/xhtml\" lang=\"en-GB\">\n<head>\n<title>Received</title>\n</head>\n<body>\n$words</body>\n</html>", 'headers' => "From: KEKA <no-reply@example.com>\nContent-Type: text/html\nX-WPCF7-Content-Type: text/html\n" ) );
$keka_ok( 'The reply of the contact form is drawn in the KEKA letter', str_contains( $cf7['message'], '<!-- keka-letter -->' ) && str_contains( $cf7['message'], 'logo-mail.png' ) && str_contains( $cf7['message'], 'Thank you, Ann.' ) );
$keka_ok( '  one document, styled words, no paragraphs in its table', 1 === substr_count( strtolower( $cf7['message'] ), '<html' ) && str_contains( $cf7['message'], '<h1 style=' ) && ! preg_match( '#<t[hd][^>]*>\s*<p style="margin:0 0 18px#', $cf7['message'] ) );
$keka_ok( '  its text part keeps the words', str_contains( keka_mail_alt(), 'Thank you, Ann.' ) && ! str_contains( keka_mail_alt(), '<' ) );
$plain = keka_mail( array( 'to' => 'a@example.com', 'subject' => 'Plain', 'message' => "Hello\n\nhttps://example.com/x", 'headers' => '' ) );
$keka_ok( 'A plain letter is drawn in the KEKA letter', str_contains( $plain['message'], '<!-- keka-letter -->' ) && str_contains( $plain['message'], 'href="https://example.com/x"' ) );
$typed = keka_mail( array( 'to' => 'a@example.com', 'subject' => 'Form', 'message' => "From: Eve\n<html><body><h1>Invoice</h1></body></html>\nBye", 'headers' => "Content-Type: text/plain\nX-WPCF7-Content-Type: text/plain\n" ) );
$keka_ok( 'Tags typed into a form stay text in a plain letter', str_contains( $typed['message'], '<!-- keka-letter -->' ) && str_contains( $typed['message'], '&lt;h1&gt;Invoice' ) && str_contains( $typed['message'], 'From: Eve' ) && str_contains( $typed['message'], 'Bye' ) );
$whole = '<!DOCTYPE html><html><body>WooCommerce</body></html>';
$keka_ok( 'A finished letter of another plugin is left alone', $whole === keka_mail( array( 'to' => 'a@example.com', 'subject' => 'W', 'message' => $whole, 'headers' => array( 'Content-Type: text/html' ) ) )['message'] );

// Photographs.
$sizes = wp_get_registered_image_subsizes();
$crop  = array_keys( array_filter( $sizes, static fn( array $s ): bool => (bool) $s['crop'] ) );
$keka_ok( 'No size that is made crops', ! $crop, implode( ', ', $crop ) );
$std = array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048' );
$keka_ok( 'Only the sizes of WordPress itself are made', ! array_diff( array_keys( $sizes ), $std ) && 150 === $sizes['thumbnail']['width'] && 300 === $sizes['medium']['width'] && 768 === $sizes['medium_large']['width'] && 1024 === $sizes['large']['width'], implode( ', ', array_keys( $sizes ) ) );
$keka_ok( 'No background job makes copies', ! wp_next_scheduled( 'keka_photo_sizes' ) && ! has_action( 'keka_photo_sizes' ) );
$keka_ok( 'No size crops, whatever asks for it', false === apply_filters( 'intermediate_image_sizes_advanced', array( 'x' => array( 'width' => 500, 'height' => 500, 'crop' => true ) ), array(), 0 )['x']['crop'] );
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
foreach ( array( 'standing' => array( 3000, 4500 ), 'lying' => array( 4500, 3000 ) ) as $way => [ $w, $h ] ) {
	$im = imagecreatetruecolor( $w, $h );
	imagefilledellipse( $im, intdiv( $w, 2 ), intdiv( $h, 2 ), 900, 900, imagecolorallocate( $im, 200, 200, 200 ) );
	$tmp = wp_tempnam( "keka-check-$way.jpg" );
	imagejpeg( $im, $tmp, 85 );
	$id    = media_handle_sideload( array( 'name' => "keka-check-$way.jpg", 'tmp_name' => $tmp ), 0 );
	$meta  = wp_get_attachment_metadata( $id );
	$files = array_unique( array_merge( array( basename( $meta['file'] ), $meta['original_image'] ?? '' ), array_column( $meta['sizes'], 'file' ) ) );
	$bent  = array_filter( $meta['sizes'], static fn( array $s ): bool => abs( ( $s['width'] / $s['height'] ) / ( $w / $h ) - 1 ) > 0.02 );
	$disk  = glob( dirname( (string) get_attached_file( $id ) ) . "/keka-check-$way*" );
	$keka_ok( "One upload, $way: WordPress's standard copies only, none cropped", ! array_diff( array_keys( $meta['sizes'] ), $std ) && count( $files ) === count( $disk ) && count( $files ) <= 8 && ! $bent, count( $files ) . ': ' . implode( ' ', $files ) );
	foreach ( array( 'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail', 'mailpoet_newsletter_max' ) as $other ) {
		if ( has_image_size( $other ) ) {
			$got = wp_get_attachment_image_src( $id, $other );
			$keka_ok( "  $other is answered with one of them", in_array( basename( $got[0] ), $files, true ) && abs( $got[1] / $got[2] / ( $w / $h ) - 1 ) < 0.02 && $got[1] < 2000, basename( $got[0] ) );
		}
	}
	$keka_ok( '  and nothing was made for it', glob( dirname( (string) get_attached_file( $id ) ) . "/keka-check-$way*" ) === $disk );
	wp_delete_attachment( $id, true );
}
$cut = \Keka\Core\Images::not_cropped( array( 'file' => 'x.jpg', 'width' => 1920, 'height' => 1707 ), ( static function (): int {
	foreach ( get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image/jpeg', 'posts_per_page' => 50, 'fields' => 'ids' ) ) as $id ) {
		$m = wp_get_attachment_metadata( $id );
		if ( ! empty( $m['height'] ) && $m['width'] / $m['height'] < 0.9 ) {
			return $id;
		}
	}
	return 0;
} )() );
$keka_ok( 'An old cropped copy is not used', false === $cut );
// A photograph from before: no small size of today, but a whole 200 px and a 700 px copy, and a cropped 768.
$old = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'keka-check', 'post_status' => 'inherit' ), '2020/01/keka-check-old.jpg' );
wp_update_attachment_metadata(
	$old,
	array(
		'width'  => 1707,
		'height' => 2560,
		'file'   => '2020/01/keka-check-old.jpg',
		'sizes'  => array(
			'medium_large' => array( 'file' => 'keka-check-old-768x768.jpg', 'width' => 768, 'height' => 768, 'mime-type' => 'image/jpeg' ),
			'was-small'    => array( 'file' => 'keka-check-old-200x300.jpg', 'width' => 200, 'height' => 300, 'mime-type' => 'image/jpeg' ),
			'was-shop'     => array( 'file' => 'keka-check-old-700x1050.jpg', 'width' => 700, 'height' => 1050, 'mime-type' => 'image/jpeg' ),
		),
	)
);
$name = static fn( string $size ): string => basename( (string) wp_get_attachment_image_url( $old, $size ) );
$keka_ok( 'An old photograph uses the whole copies it has', 'keka-check-old-200x300.jpg' === $name( 'medium' ) && 'keka-check-old-700x1050.jpg' === $name( 'medium_large' ) && 'keka-check-old.jpg' === $name( 'full' ), $name( 'medium' ) . ' ' . $name( 'medium_large' ) );
wp_delete_post( $old, true );

// The visitor behind Cloudflare.
$ask = static function ( string $peer, string $named, string $passed = '' ): string {
	$_SERVER['REMOTE_ADDR']           = $peer;
	$_SERVER['HTTP_X_FORWARDED_FOR']  = $passed;
	$_SERVER['HTTP_CF_CONNECTING_IP'] = $named;
	return \Keka\Core\Visitor::ip();
};
$keka_ok( 'Through Cloudflare: the visitor', '203.0.113.7' === $ask( '172.70.12.9', '203.0.113.7' ) && '2001:db8::7' === $ask( '2a06:98c1::3', '2001:db8::7' ) );
$keka_ok( 'Cloudflare, then the server\'s own proxy: the visitor', '203.0.113.7' === $ask( '127.0.0.1', '203.0.113.7', '192.0.2.9, 172.70.12.9' ) );
$keka_ok( 'The server\'s own proxy without Cloudflare: the address it saw, not the header', '198.51.100.4' === $ask( '10.0.0.2', '203.0.113.7', '172.70.12.9, 198.51.100.4' ) && '127.0.0.1' === $ask( '127.0.0.1', '203.0.113.7' ) );
$keka_ok( 'From anywhere else the header is not believed', '198.51.100.4' === $ask( '198.51.100.4', '203.0.113.7' ) && '198.51.100.4' === $ask( '198.51.100.4', 'nonsense' ) );
unset( $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_FORWARDED_FOR'] );

echo $keka_bad ? "$keka_bad failed\n" : "all passed\n";
exit( $keka_bad ? 1 : 0 );
