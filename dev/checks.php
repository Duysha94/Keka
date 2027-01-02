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

// Photographs: an upload stays one file. The files themselves, in every way a photograph comes in: dev/media.js.
$keka_ok( 'Nothing is made of an upload: no size, no "-scaled", nothing in the browser', array() === \Keka\Core\Images::made(), implode( ', ', \Keka\Core\Images::made() ) );
$sizes = wp_get_registered_image_subsizes();
$set   = array_map( static fn( string $n ): string => (string) get_option( $n ), array( 'thumbnail_size_w', 'thumbnail_size_h', 'thumbnail_crop', 'medium_size_w', 'medium_size_h', 'large_size_w', 'large_size_h' ) );
$keka_ok( 'Settings → Media: thumbnail 0 × 0, not cropped, medium 0 × 0, large 2560 × 2560', array( 0, 0, 0, 0, 0, 2560, 2560 ) === array_map( 'intval', $set ), implode( ' ', $set ) );
$keka_ok( 'No background job makes copies', ! wp_next_scheduled( 'keka_photo_sizes' ) && ! has_action( 'keka_photo_sizes' ) );
$keka_ok( 'The site icon keeps its squares, another plugin gets none', array( 'site_icon-32' ) === array_keys( apply_filters( 'intermediate_image_sizes_advanced', array( 'x' => array( 'width' => 500, 'height' => 500, 'crop' => true ), 'site_icon-32' => array( 'width' => 32, 'height' => 32, 'crop' => true ) ), array(), 0 ) ) );
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
foreach ( array( 'standing' => array( 3000, 4500 ), 'lying' => array( 4500, 3000 ) ) as $way => [ $w, $h ] ) {
	$im = imagecreatetruecolor( $w, $h );
	imagefilledellipse( $im, intdiv( $w, 2 ), intdiv( $h, 2 ), 900, 900, imagecolorallocate( $im, 200, 200, 200 ) );
	$tmp = wp_tempnam( "keka-check-$way.jpg" );
	imagejpeg( $im, $tmp, 85 );
	$own  = hash_file( 'sha256', $tmp );
	$id   = media_handle_sideload( array( 'name' => "keka-check-$way.jpg", 'tmp_name' => $tmp ), 0 );
	$meta = wp_get_attachment_metadata( $id );
	$file = (string) get_attached_file( $id );
	$disk = static fn(): array => array_map( 'basename', (array) glob( dirname( $file ) . "/keka-check-$way*" ) );
	$keka_ok( "One upload, $way: one file, not one byte of it changed", array( basename( $file ) ) === array_values( preg_grep( '/\.webp$/', $disk(), PREG_GREP_INVERT ) ) && empty( $meta['sizes'] ) && ( defined( 'EWWW_IMAGE_OPTIMIZER_VERSION' ) || hash_file( 'sha256', $file ) === $own ), implode( ' ', $disk() ) );
	$bad = array();
	foreach ( array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048', 'full', 'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail', 'mailpoet_newsletter_max', array( 600, 600 ) ) as $other ) {
		$got = wp_get_attachment_image_src( $id, $other );
		if ( ! $got || basename( $got[0] ) !== basename( $file ) || abs( $got[1] / $got[2] / ( $w / $h ) - 1 ) > 0.02 ) {
			$bad[] = wp_json_encode( array( $other, $got ) );
		}
	}
	$keka_ok( '  every size is answered with it, in its proportions', ! $bad, implode( ' ', $bad ) );
	wp_delete_attachment( $id, true );
	$keka_ok( '  and with the photograph its file goes', ! $disk(), implode( ' ', $disk() ) );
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

// Words the owner writes: a per cent sign, a lost mark, never an error.
$page  = static function ( string $url ): string {
	$got = wp_remote_get( $url, array( 'timeout' => 30 ) );
	return is_wp_error( $got ) ? $got->get_error_message() : (string) wp_remote_retrieve_body( $got );
};
$words = get_option( 'keka_texts', array() );
$first = \Keka\Core\Content::collections()[0];
update_option( 'keka_texts', array( 'coll_of' => '100% KEKA, %02d of %02d', 'look_n' => 'Look %d %' ) );
$in = html_entity_decode( $page( (string) get_permalink( $first ) ) );
update_option( 'keka_texts', $words );
$keka_ok( 'A per cent sign in a text breaks nothing', str_contains( $in, '100% KEKA, 01 of ' ) && str_contains( $in, 'Look 1 %' ) && str_contains( $in, '</html>' ) );

// Behind a password: nothing of it in the lists, on its page only the form.
$make  = static function ( array $post, array $meta = array() ): int {
	$id = (int) wp_insert_post( array_merge( array( 'post_status' => 'publish', 'post_title' => 'Keka check secret', 'post_content' => 'Hidden words of the check.' ), $post ) );
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	return $id;
};
$shots = array_slice( array_map( 'intval', get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image/jpeg', 'posts_per_page' => 4, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) ) ), 0, 4 );
$coll  = $make( array( 'post_type' => 'keka_collection', 'post_password' => 'x', 'menu_order' => -5 ), array( 'keka_gallery' => $shots ) );
$story = $make( array( 'post_type' => 'post', 'post_password' => 'x' ), array( '_thumbnail_id' => $shots[0] ) );
$files = array_map( static fn( int $id ): string => pathinfo( (string) get_attached_file( $id ), PATHINFO_FILENAME ), $shots );
$shown = static fn( string $html ): bool => (bool) array_filter( $files, static fn( string $f ): bool => str_contains( $html, $f ) );
$in    = $page( (string) get_permalink( $coll ) );
$keka_ok( 'A collection behind a password shows the form and no photograph', str_contains( $in, 'post-password-form' ) && ! $shown( substr( $in, (int) strpos( $in, '<main' ), (int) strpos( $in, '</main>' ) - (int) strpos( $in, '<main' ) ) ) && ! str_contains( $in, 'Hidden words' ) );
$keka_ok( '  and is not in the list of collections', ! in_array( $coll, wp_list_pluck( \Keka\Core\Content::collections(), 'ID' ), true ) && in_array( $coll, wp_list_pluck( \Keka\Core\Content::collections( true ), 'ID' ), true ) && ! str_contains( $page( home_url( '/collections/' ) ), 'Keka check secret' ) );
$in    = $page( (string) get_permalink( $story ) );
$keka_ok( 'A story behind a password shows the form, no words and no cover', str_contains( $in, 'post-password-form' ) && ! str_contains( $in, 'Hidden words' ) && ! $shown( substr( $in, (int) strpos( $in, '<header class="art"' ), (int) strpos( $in, '</article>' ) - (int) strpos( $in, '<header class="art"' ) ) ) );
$keka_ok( '  and is not in News nor on the home page', ! str_contains( $page( home_url( '/news/' ) ), 'Keka check secret' ) && ! str_contains( $page( home_url( '/' ) ), 'Keka check secret' ) );

// The set of photographs has its history.
wp_update_post( array( 'ID' => $coll, 'post_password' => '', 'post_content' => 'One.' ) );
update_post_meta( $coll, 'keka_gallery', array_reverse( $shots ) );
wp_update_post( array( 'ID' => $coll, 'post_content' => 'Two.' ) );
$old   = array_values( wp_get_post_revisions( $coll, array( 'order' => 'DESC' ) ) );
$was   = array();
foreach ( $old as $rev ) {
	$was[] = array_map( 'intval', (array) get_metadata( 'post', $rev->ID, 'keka_gallery', true ) );
}
$keka_ok( 'The photographs of a collection are kept in its revisions', in_array( $shots, $was, true ) && in_array( array_reverse( $shots ), $was, true ), count( $was ) . ' revisions' );
foreach ( $old as $i => $rev ) {
	if ( $was[ $i ] === $shots ) {
		wp_restore_post_revision( $rev->ID );
		break;
	}
}
$keka_ok( '  and come back with a revision', array_map( 'intval', (array) get_post_meta( $coll, 'keka_gallery', true ) ) === $shots );

// The pieces of a collection stay with it when its address changes.
$tag = get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => true, 'number' => 1 ) );
if ( is_array( $tag ) && $tag ) {
	update_post_meta( $coll, 'keka_tag', $tag[0]->term_id );
	wp_update_post( array( 'ID' => $coll, 'post_name' => 'another-address' ) );
	$to = keka_collection_tag( $coll );
	$keka_ok( 'A collection keeps its pieces when its address changes', $to instanceof WP_Term && $to->term_id === $tag[0]->term_id );
}
wp_delete_post( $coll, true );
wp_delete_post( $story, true );

// Words of a gallery: what is written in the block, else the media library, else the story and the number.
$plain = array_values( array_filter( $shots, static fn( int $id ): bool => '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) );
$one   = $plain[0] ?? $shots[0];
$two   = $plain[1] ?? $shots[1];
$img   = static fn( int $id, string $alt, string $cap ): string => '<!-- wp:image {"id":' . $id . '} --><figure class="wp-block-image"><img src="' . wp_get_attachment_url( $id ) . '" alt="' . $alt . '" class="wp-image-' . $id . '"/>' . ( $cap ? '<figcaption class="wp-element-caption">' . $cap . '</figcaption>' : '' ) . '</figure><!-- /wp:image -->';
$id    = $make( array( 'post_type' => 'post', 'post_title' => 'Keka check “gallery”', 'post_status' => 'draft', 'post_content' => '<!-- wp:gallery --><figure class="wp-block-gallery">' . $img( $one, 'A coat &amp; a hat', 'Look <em>one</em> &amp; two' ) . $img( $two, '', '' ) . '</figure><!-- /wp:gallery -->' ) );
$GLOBALS['post'] = get_post( $id );
setup_postdata( $GLOBALS['post'] );
$html = apply_filters( 'the_content', get_post_field( 'post_content', $id ) );
$keka_ok( 'A caption and a description written in a gallery reach the page', str_contains( $html, 'alt="A coat &amp; a hat"' ) && str_contains( $html, 'Look one &amp; two' ) );
$keka_ok( '  a photograph without words is named after its story', $plain ? 1 === preg_match( '/alt="Keka check “gallery”, photograph 2"/u', html_entity_decode( $html ) ) : true );
wp_reset_postdata();
wp_delete_post( $id, true );

// Photographs without a collection lead nowhere.
foreach ( array( 'campaign', 'duo' ) as $block ) {
	$html = \Keka\Core\Blocks::render( $block, array( 'collection' => 0, 'images' => array_slice( $shots, 0, 3 ), 'title' => 'X' ) );
	$keka_ok( "Block $block without a collection: photographs, no empty link", str_contains( $html, '<img' ) && ! str_contains( $html, 'href="#"' ) && ! str_contains( $html, 'href=""' ) );
}

// Another theme switched on: the words, whole photographs and links of every block stay on the page.
$words  = array( 'title' => 'Plain title', 'name' => 'Plain name', 'text' => "First\n\nSecond", 'image' => $shots[0], 'images' => array_slice( $shots, 0, 2 ), 'rows' => "2026 | A show | London | https://example.com/show\nWrite | To us | Topic | topic:Press", 'links' => 'Read | /about/', 'linkText' => 'On', 'linkUrl' => '/news/', 'shortcode' => '[keka_none]', 'collection' => $first->ID, 'quote' => '<script>1</script>Said' );
$silent = array_filter( array_keys( \Keka\Core\Blocks\Schema::all() ), static fn( string $name ): bool => '' === \Keka\Core\Blocks\Plain::render( $name, \Keka\Core\Blocks::values( $name, $words ) ) );
$keka_ok( 'Every block has a plain form for another theme', ! $silent, implode( ', ', $silent ) );
$html = \Keka\Core\Blocks\Plain::render( 'runs', \Keka\Core\Blocks::values( 'runs', $words ) ) . \Keka\Core\Blocks\Plain::render( 'pillars', \Keka\Core\Blocks::values( 'pillars', $words ) ) . \Keka\Core\Blocks\Plain::render( 'designer', \Keka\Core\Blocks::values( 'designer', $words ) );
$keka_ok( '  with its title, rows as links, whole photographs, nothing unsafe', str_contains( $html, '<h2>Plain title</h2>' ) && str_contains( $html, '<a href="https://example.com/show">2026, A show, London</a>' ) && str_contains( $html, '<li>Write, To us, Topic</li>' ) && str_contains( $html, 'size-large' ) && ! str_contains( $html, '<script' ) );

// Pieces kept as drafts are for the owner's eyes.
if ( class_exists( 'WooCommerce' ) ) {
	foreach ( wc_get_products( array( 'limit' => 20, 'status' => 'publish' ) ) as $piece ) {
		$mates = keka_look_of( $piece->get_id() )['others'];
		if ( $mates ) {
			wp_update_post( array( 'ID' => $mates[0], 'post_status' => 'draft' ) );
			clean_post_cache( $mates[0] );
			$left = keka_look_of( $piece->get_id() )['others'];
			$rail = \Keka\Core\Blocks::render( 'newin', array( 'products' => $piece->get_id() . ',' . $mates[0] ) );
			wp_update_post( array( 'ID' => $mates[0], 'post_status' => 'publish' ) );
			$keka_ok( 'A draft piece is not in Complete the look nor in New in', ! in_array( $mates[0], $left, true ) && 1 === preg_match_all( '/<article class="pcard[" ]/', $rail ) );
			break;
		}
	}
	wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );
	$rows = \Keka\Core\Admin\Ready::rows();
	$keka_ok( 'The list before opening knows every point', 9 === count( $rows ) && ! array_filter( $rows, static fn( array $r ): bool => '' === $r['text'] || ( 'ok' !== $r['state'] && '' === $r['url'] ) ) );
}

// "Enlarge on click" of a WordPress image does not bring a second window over the theme's own.
$shot = $shots[0];
$one  = '<!-- wp:image {"lightbox":{"enabled":true},"id":' . $shot . '} --><figure class="wp-block-image"><img src="' . wp_get_attachment_url( $shot ) . '" alt="" class="wp-image-' . $shot . '"/></figure><!-- /wp:image -->';
$html = do_blocks( $one . '<!-- wp:gallery --><figure class="wp-block-gallery">' . $one . '</figure><!-- /wp:gallery -->' );
$keka_ok( 'One lightbox: a WordPress image, alone and in a gallery, opens in the theme\'s window only', str_contains( $html, '<img' ) && ! str_contains( $html, 'wp-lightbox-container' ) && ! str_contains( $html, 'data-wp-interactive' ) && ! has_filter( 'render_block_core/image', 'block_core_image_render_lightbox' ) );

// The cover of a story is not shown twice in a row.
$image = static fn( int $id, string $caption = '' ): string => '<!-- wp:image {"id":' . $id . '} --><figure class="wp-block-image"><img src="' . wp_get_attachment_url( $id ) . '" alt="" class="wp-image-' . $id . '"/>' . ( $caption ? "<figcaption>$caption</figcaption>" : '' ) . '</figure><!-- /wp:image -->';
$rows  = static fn( string $in ): string => '<!-- wp:gallery --><figure class="wp-block-gallery">' . $in . '</figure><!-- /wp:gallery -->';
$some  = array_values( array_filter( $shots, static fn( int $id ): bool => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) === '' ) );
$some  = count( $some ) > 2 ? $some : $shots;
$name  = static fn( int $id ): string => pathinfo( (string) get_attached_file( $id ), PATHINFO_FILENAME );
$told  = static function ( string $text ) use ( $make, $page, $some ): string {
	$id = $make( array( 'post_type' => 'post', 'post_title' => 'Keka check cover', 'post_content' => '<!-- wp:paragraph --><p>Words first.</p><!-- /wp:paragraph -->' . $text ), array( '_thumbnail_id' => $some[0] ) );
	$in = $page( (string) get_permalink( $id ) );
	wp_delete_post( $id, true );
	return substr( $in, (int) strpos( $in, 'class="art-text' ), (int) strpos( $in, '</article>' ) - (int) strpos( $in, 'class="art-text' ) );
};
$simply = static fn( int ...$ids ): string => '<!-- wp:pgcsimplygalleryblock/masonry ' . wp_json_encode( array( 'images' => array_map( static fn( int $id ): array => array( 'id' => $id ), $ids ) ) ) . ' --><div></div><!-- /wp:pgcsimplygalleryblock/masonry -->';
$has    = static fn( string $in, int $id ): bool => str_contains( $in, $name( $id ) );
$in     = $told( $image( $some[0] ) . $image( $some[1] ) );
$keka_ok( 'A story whose text begins with its cover shows it once, at the head', str_contains( $in, 'Words first.' ) && ! $has( $in, $some[0] ) && $has( $in, $some[1] ) );
$in = $told( $rows( $image( $some[0] ) . $image( $some[1] ) . $image( $some[2] ) ) );
$keka_ok( '  the same in a gallery, and its photographs are counted from one', ! $has( $in, $some[0] ) && $has( $in, $some[1] ) && $has( $in, $some[2] ) && 2 === substr_count( $in, '<figure' ) && 1 === preg_match( '/alt="[^"]*\D1"/', $in ) && 0 === preg_match( '/alt="[^"]*\D[3-9]"/', $in ) );
$of   = static fn( float $ar ): int => (int) current( array_filter( get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'posts_per_page' => 300, 'fields' => 'ids' ) ), static fn( int $id ): bool => abs( keka_ar( $id ) - $ar ) < 0.03 ) );
$tall = $of( 0.667 );
$wide = $of( 1.5 );
$laid = static fn( int ...$ids ): string => implode( '+', array_map( static fn( string $r ): int => substr_count( $r, '<figure' ), array_slice( explode( '<div class="row">', keka_gallery_rows( $ids ) ), 1 ) ) );
$got  = array( $laid( ...array_fill( 0, 7, $tall ) ), $laid( ...array_fill( 0, 4, $tall ) ), $laid( ...array_fill( 0, 8, $tall ) ), $laid( $wide, $wide, $tall ), $laid( $wide, $wide, $wide ), $laid( $tall ) );
$keka_ok( 'Galleries: no standing photograph is left alone beside a hole; a lying one fills its row', $tall && $wide && array( '3+2+2', '2+2', '3+3+2', '3', '2+1', '1' ) === $got, implode( ', ', $got ) );
$in = $told( $simply( $some[0], $some[1] ) );
$keka_ok( '  and in a Simply Gallery', ! $has( $in, $some[0] ) && $has( $in, $some[1] ) );
$in = $told( $rows( $image( $some[0] ) ) );
$keka_ok( '  a gallery of the cover alone leaves no empty frame', str_contains( $in, 'Words first.' ) && ! str_contains( $in, '<figure' ) && ! str_contains( $in, 'keka-gallery' ) );
$keka_ok( '  a cover further on stays in its place', $has( $told( $rows( $image( $some[1] ) . $image( $some[0] ) ) ), $some[0] ) );
$keka_ok( '  and so does one with a caption of its own', str_contains( $told( $image( $some[0], 'Said by the owner' ) ), 'Said by the owner' ) );
$in = $told( $image( $some[1] ) . $image( $some[2] ) );
$keka_ok( '  and the photographs of the text do not compete with it for the line', 2 === substr_count( $in, '<img' ) && 2 === substr_count( $in, 'loading="lazy"' ) && ! str_contains( $in, 'fetchpriority="high"' ) );

// British English says "basket" where American says "cart"; the site says "bag". Another language keeps its own word.
if ( class_exists( 'WooCommerce' ) ) {
	$say = static fn( string $shown, string $text ): string => (string) apply_filters( 'gettext_woocommerce', $shown, $text, 'woocommerce' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	$in  = static function ( string $locale, callable $ask ) {
		$as = static fn(): string => $locale;
		add_filter( 'determine_locale', $as );
		$got = $ask();
		remove_filter( 'determine_locale', $as );
		return $got;
	};
	$keka_ok( 'Bag in British English, and another language left alone', 'Bag totals' === $in( 'en_GB', static fn() => $say( 'Basket totals', 'Cart totals' ) ) && 'Bag totals' === $say( 'Cart totals', 'Cart totals' ) && 'Basket, der Korb' === $in( 'de_DE', static fn() => $say( 'Basket, der Korb', 'Cart' ) ) );
}

echo $keka_bad ? "$keka_bad failed\n" : "all passed\n";
exit( $keka_bad ? 1 : 0 );
