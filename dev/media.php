<?php
/**
 * The photographs of dev/media.js and what WordPress knows about them, on a stand:
 *   dev/wp eval-file dev/media.php make DIR        draws the test photographs, answers with their list
 *   dev/wp eval-file dev/media.php rules           Settings → Media, the sizes that would be made, the plugins that matter
 *   dev/wp eval-file dev/media.php record ID…      the record of an upload and every size of it that can be asked for
 *   dev/wp eval-file dev/media.php place ID…       a story, a collection, a look and a piece made of them; their addresses
 *   dev/wp eval-file dev/media.php old             a photograph with copies, as the library has from before
 *   dev/wp eval-file dev/media.php idle            how many photographs wait for EWWW's background work
 *   dev/wp eval-file dev/media.php work ID…        what runs in the background and by the buttons of WooCommerce and WordPress
 *   dev/wp eval-file dev/media.php icon ID         the site's icon cut out of a photograph, as Settings → General does it
 *   dev/wp eval-file dev/media.php papers          a document and a film
 *   dev/wp eval-file dev/media.php one NAME        one photograph, 2400 × 1600, under the version that is on
 *   dev/wp eval-file dev/media.php away ID…        all of it removed
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.
ini_set( 'memory_limit', '1024M' );
global $wpdb;
require_once ABSPATH . 'wp-admin/includes/admin.php';
[ $verb, $rest ] = array( $args[0] ?? '', array_slice( $args, 1 ) );
$say = static function ( $x ): void { echo "\n" . wp_json_encode( $x, JSON_UNESCAPED_SLASHES ) . "\n"; };

/** A picture as it is to be seen: a dark band along its top, the rest lighter and grained like a photograph. */
$draw = static function ( int $w, int $h, bool $clear = false ): GdImage {
	mt_srand( $w * 7 + $h );
	$small = imagecreatetruecolor( 48, max( 2, intdiv( 48 * $h, $w ) ) );
	for ( $x = 0; $x < imagesx( $small ); $x++ ) { for ( $y = 0; $y < imagesy( $small ); $y++ ) { imagesetpixel( $small, $x, $y, imagecolorallocate( $small, mt_rand( 130, 230 ), mt_rand( 130, 220 ), mt_rand( 130, 210 ) ) ); } }
	$im    = imagescale( $small, $w, $h, IMG_BICUBIC );
	$grain = imagecreatetruecolor( 256, 256 );
	for ( $x = 0; $x < 256; $x++ ) { for ( $y = 0; $y < 256; $y++ ) { $g = mt_rand( 100, 156 ); imagesetpixel( $grain, $x, $y, ( $g << 16 ) | ( $g << 8 ) | $g ); } }
	for ( $x = 0; $x < $w; $x += 256 ) { for ( $y = 0; $y < $h; $y += 256 ) { imagecopymerge( $im, $grain, $x, $y, 0, 0, min( 256, $w - $x ), min( 256, $h - $y ), 14 ); } }
	imagefilledrectangle( $im, 0, 0, $w, intdiv( $h, 8 ), 0x1E1E1E );
	if ( $clear ) { imagealphablending( $im, false ); imagesavealpha( $im, true ); imagefilledrectangle( $im, 0, intdiv( $h, 2 ), intdiv( $w, 2 ), $h, imagecolorallocatealpha( $im, 0, 0, 0, 127 ) ); }
	return $im;
};
/** The camera's own notes: how it was held, who took the picture, whose it is. */
$exif = static function ( string $jpeg, int $held ): string {
	$words = array( 0x013B => "KEKA check author\0", 0x8298 => "(c) KEKA check\0" );
	$at    = 8 + 2 + 3 * 12 + 4;
	$dir   = pack( 'v', 3 ) . pack( 'vvVvv', 0x0112, 3, 1, $held, 0 );
	$data  = '';
	foreach ( $words as $tag => $text ) { $dir .= pack( 'vvVV', $tag, 2, strlen( $text ), $at + strlen( $data ) ); $data .= $text . ( strlen( $text ) % 2 ? "\0" : '' ); }
	$app = "Exif\0\0II*\0" . pack( 'V', 8 ) . $dir . pack( 'V', 0 ) . $data;
	return "\xFF\xD8\xFF\xE1" . pack( 'n', strlen( $app ) + 2 ) . $app . substr( $jpeg, 2 );
};
$all_sizes = array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048', 'full', 'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail' );

if ( 'make' === $verb ) {
	$dir  = rtrim( $rest[0], '/' ) . '/';
	$list = array();
	wp_mkdir_p( $dir );
	foreach ( array(
		// name, width and height as seen, kind, how the camera was held
		array( 'lying-large', 4200, 2800, 'jpg', 1 ),
		array( 'standing-large', 2800, 4200, 'jpg', 1 ),
		array( 'square', 1600, 1600, 'jpg', 1 ),
		array( 'small', 1200, 800, 'jpg', 1 ),
		array( 'exactly', 2560, 1707, 'jpg', 1 ),
		array( 'turned', 1400, 2100, 'jpg', 6 ),
		array( 'turned-large', 2800, 4200, 'jpg', 8 ),
		array( 'upside-down', 2100, 1400, 'jpg', 3 ),
		array( 'clear', 1500, 1000, 'png', 1 ),
		array( 'clear-large', 3000, 2000, 'png', 1 ),
		array( 'webp', 2000, 1300, 'webp', 1 ),
		array( 'avif', 1600, 1067, 'avif', 1 ),
		array( 'gif', 900, 600, 'gif', 1 ),
	) as [ $name, $w, $h, $kind, $held ] ) {
		$file = "{$dir}keka-check-$name.$kind";
		if ( ! file_exists( $file ) ) {
			$im = $draw( $w, $h, str_starts_with( $name, 'clear' ) );
			$im = 1 === $held ? $im : imagerotate( $im, array( 3 => 180, 6 => 90, 8 => 270 )[ $held ], 0 );
			match ( $kind ) { 'png' => imagepng( $im, $file, 3 ), 'webp' => imagewebp( $im, $file, 88 ), 'avif' => imageavif( $im, $file, 70, 9 ), 'gif' => imagegif( $im, $file ), default => imagejpeg( $im, $file, 92 ) };
			if ( 'jpg' === $kind ) { file_put_contents( $file, $exif( (string) file_get_contents( $file ), $held ) ); }
		}
		clearstatcache();
		if ( ! filesize( $file ) ) { unlink( $file ); continue; } // This PHP cannot write the kind.
		$list[] = array( 'name' => $name, 'file' => $file, 'w' => $w, 'h' => $h, 'kind' => $kind, 'held' => $held );
	}
	$say( $list );
}

if ( 'rules' === $verb ) {
	$made = apply_filters( 'intermediate_image_sizes_advanced', wp_get_registered_image_subsizes(), array(), 0 );
	$set  = array();
	foreach ( array( 'thumbnail_size_w', 'thumbnail_size_h', 'thumbnail_crop', 'medium_size_w', 'medium_size_h', 'medium_large_size_w', 'medium_large_size_h', 'large_size_w', 'large_size_h' ) as $o ) { $set[ $o ] = (int) get_option( $o ); }
	$ewww = array();
	foreach ( (array) $wpdb->get_results( "SELECT option_name, option_value FROM $wpdb->options WHERE option_name LIKE 'ewww%' AND option_name NOT REGEXP 'key|secret|token|license|resume|time|version|tracking|review|cache|queue|status|async|aux_'", ARRAY_N ) as [ $k, $v ] ) { $ewww[ $k ] = $v; }
	$say( array( 'made' => array_keys( $made ), 'large' => apply_filters( 'big_image_size_threshold', 2560, array( 9000, 6000 ), '', 0 ), 'browser' => function_exists( 'wp_is_client_side_media_processing_enabled' ) && ( $_SERVER['HTTP_HOST'] = 'localhost' ) && wp_is_client_side_media_processing_enabled(), 'set' => $set, 'optimiser' => is_plugin_active( 'ewww-image-optimizer/ewww-image-optimizer.php' ), 'ewww' => $ewww, 'yoast' => defined( 'WPSEO_VERSION' ) ? WPSEO_VERSION : '', 'php' => PHP_VERSION, 'editor' => _wp_image_editor_choose() ) );
}

if ( 'record' === $verb ) {
	$base = wp_get_upload_dir();
	$on   = static fn( string $url ): bool => is_file( $base['basedir'] . substr( strtok( $url, '?' ), strlen( $base['baseurl'] ) ) );
	$out  = array();
	foreach ( $rest as $id ) {
		$id   = (int) $id;
		$meta = (array) wp_get_attachment_metadata( $id );
		$one  = array( 'id' => $id, 'url' => wp_get_attachment_url( $id ), 'path' => get_attached_file( $id ), 'w' => $meta['width'] ?? 0, 'h' => $meta['height'] ?? 0, 'copies' => array_column( $meta['sizes'] ?? array(), 'file' ), 'original' => $meta['original_image'] ?? '', 'by' => $meta['image_meta']['credit'] ?? '', 'missing' => array(), 'bent' => array(), 'answers' => array() );
		foreach ( $all_sizes as $size ) {
			$got = wp_get_attachment_image_src( $id, $size );
			if ( ! $got ) { $one['missing'][] = "$size: no answer"; continue; }
			$one['answers'][ $size ] = wp_basename( $got[0] ) . " $got[1]x$got[2]";
			if ( ! $on( $got[0] ) ) { $one['missing'][] = "$size: $got[0]"; }
			if ( $one['h'] && $got[2] && abs( $got[1] / $got[2] / ( $one['w'] / $one['h'] ) - 1 ) > 0.02 ) { $one['bent'][] = "$size $got[1]x$got[2]"; }
			preg_match_all( '#(http\S+) \d+w#', (string) wp_get_attachment_image_srcset( $id, $size ), $m );
			foreach ( $m[1] as $url ) { if ( ! $on( $url ) ) { $one['missing'][] = "srcset of $size: $url"; } }
		}
		$js             = wp_prepare_attachment_for_js( $id );
		$one['library'] = array_map( static fn( $s ) => wp_basename( $s['url'] ), $js['sizes'] ?? array() );
		$out[]          = $one;
	}
	$say( $out );
}

if ( 'place' === $verb ) {
	$ids     = array_map( 'intval', $rest );
	$figures = implode( '', array_map( static fn( int $id ): string => '<!-- wp:image {"id":' . $id . ',"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . wp_get_attachment_url( $id ) . '" class="wp-image-' . $id . '"/></figure><!-- /wp:image -->', $ids ) );
	$post    = static function ( array $p ) use ( $ids ): int { $id = wp_insert_post( $p + array( 'post_status' => 'publish' ) ); set_post_thumbnail( $id, $ids[0] ); return $id; };
	$story   = $post( array( 'post_type' => 'post', 'post_name' => 'keka-check-photographs', 'post_title' => 'Check of photographs', 'post_excerpt' => 'New photographs without copies.', 'post_content' => '<!-- wp:paragraph --><p>Words.</p><!-- /wp:paragraph --><!-- wp:gallery {"linkTo":"none"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped">' . $figures . '</figure><!-- /wp:gallery -->' . $figures ) );
	$set     = $post( array( 'post_type' => 'keka_collection', 'post_name' => 'keka-check-collection', 'post_title' => 'Check', 'post_content' => '<!-- wp:gallery {"linkTo":"none"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped">' . $figures . '</figure><!-- /wp:gallery -->' ) );
	$look    = $post( array( 'post_type' => 'keka_look', 'post_name' => 'keka-check-look', 'post_title' => 'Check look', 'menu_order' => 99 ) );
	$size    = new WC_Product_Attribute();
	$size->set_name( 'Size' ); $size->set_options( array( 'S', 'M' ) ); $size->set_visible( true ); $size->set_variation( true );
	$piece = new WC_Product_Variable();
	$piece->set_props( array( 'name' => 'Check piece', 'slug' => 'keka-check-piece', 'status' => 'publish', 'image_id' => $ids[1] ?? $ids[0], 'gallery_image_ids' => $ids, 'attributes' => array( $size ) ) );
	$piece->save();
	foreach ( array( 'S', 'M' ) as $k => $s ) { $v = new WC_Product_Variation(); $v->set_props( array( 'parent_id' => $piece->get_id(), 'attributes' => array( 'size' => $s ), 'regular_price' => '100', 'image_id' => $ids[ $k ] ?? $ids[0] ) ); $v->save(); }
	WC_Product_Variable::sync( $piece->get_id() );
	$say( array( 'ids' => array( $story, $set, $look, $piece->get_id() ), 'story' => get_permalink( $story ), 'collection' => get_permalink( $set ), 'piece' => get_permalink( $piece->get_id() ), 'news' => get_permalink( get_option( 'page_for_posts' ) ), 'home' => home_url( '/' ) ) );
}

if ( 'idle' === $verb ) { $say( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ewwwio_queue" ) ); }

if ( 'old' === $verb ) {
	// The rules of today step aside for one upload: WordPress as it came made these copies.
	foreach ( array( 'intermediate_image_sizes', 'intermediate_image_sizes_advanced', 'big_image_size_threshold', 'image_downsize' ) as $f ) { remove_all_filters( $f ); }
	foreach ( array( 'thumbnail_size_w' => 150, 'thumbnail_size_h' => 150, 'thumbnail_crop' => 0, 'medium_size_w' => 300, 'medium_size_h' => 300, 'medium_large_size_w' => 768, 'medium_large_size_h' => 0, 'large_size_w' => 1024, 'large_size_h' => 1024 ) as $o => $v ) { add_filter( "pre_option_$o", static fn() => $v ); }
	$tmp = wp_tempnam( 'keka-check-old.jpg' );
	imagejpeg( $draw( 2400, 1600 ), $tmp, 88 );
	$id = media_handle_sideload( array( 'name' => 'keka-check-old.jpg', 'tmp_name' => $tmp ), 0 );
	$say( is_wp_error( $id ) ? $id->get_error_message() : $id );
}

if ( 'work' === $verb ) {
	$done = array();
	wp_set_current_user( 1 );
	foreach ( $rest as $id ) {
		$id = (int) $id;
		// "Regenerate shop thumbnails" and the same for one photograph, as the plugins of that kind do it.
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, get_attached_file( $id ) ) );
		wp_update_image_subsizes( $id );
		// The editor asks for what is missing after an upload.
		$r = new WP_REST_Request( 'POST', "/wp/v2/media/$id/post-process" );
		$r->set_param( 'action', 'create-image-subsizes' );
		$done[ $id ] = rest_do_request( $r )->get_status();
		wp_update_post( array( 'ID' => $id, 'post_excerpt' => 'Touched' ) );
	}
	if ( class_exists( 'WC_Regenerate_Images' ) ) {
		include_once WC_ABSPATH . 'includes/class-wc-regenerate-images-request.php';
		$task = new ReflectionMethod( 'WC_Regenerate_Images_Request', 'task' );
		foreach ( $rest as $id ) { $task->invoke( new WC_Regenerate_Images_Request(), array( 'attachment_id' => (int) $id ) ); }
	}
	// EWWW's own jobs end the process they run in: they run where they belong, in the site's wp-cron.php, and the script waits for them.
	foreach ( _get_cron_array() as $hooks ) { foreach ( $hooks as $hook => $runs ) { if ( preg_match( '/^(keka|wp_(version|update|site|https|ewwwio)|woocommerce_(tracker|cleanup))/', $hook ) ) { continue; } foreach ( $runs as $run ) { do_action_ref_array( $hook, $run['args'] ); } } }
	$say( $done );
}

if ( 'icon' === $verb ) {
	// Settings → General → Site Icon, as the screen does it: the owner chooses a part of a picture, WordPress cuts it and makes the squares.
	require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
	$icon = new WP_Site_Icon();
	$cut  = apply_filters( 'wp_create_file_in_uploads', wp_crop_image( (int) $rest[0], 0, 0, 512, 512, 512, 512 ), (int) $rest[0] );
	add_filter( 'intermediate_image_sizes_advanced', array( $icon, 'additional_sizes' ) );
	$as = $icon->create_attachment_object( $cut, (int) $rest[0] );
	unset( $as['ID'] ); // A new attachment, not the photograph itself: as wp_ajax_crop_image() has it.
	$id  = $icon->insert_attachment( $as, $cut );
	$was = get_option( 'site_icon' );
	update_option( 'site_icon', $id );
	$urls = array_map( static fn( int $size ): string => get_site_icon_url( $size ), array( 32, 180, 192, 270, 512 ) );
	$was ? update_option( 'site_icon', $was ) : delete_option( 'site_icon' );
	$say( array( 'id' => $id, 'urls' => array_map( 'wp_basename', $urls ) ) );
}

if ( 'one' === $verb ) {
	// One photograph under the version that is on, for dev/update.js.
	$im  = $draw( 2400, 1600 );
	$tmp = wp_tempnam( 'keka.jpg' );
	imagejpeg( $im, $tmp, 88 );
	$say( media_handle_sideload( array( 'name' => "keka-check-{$rest[0]}.jpg", 'tmp_name' => $tmp ), 0 ) );
}

if ( 'papers' === $verb ) {
	// What is not a photograph: a document, a film and an SVG are taken and left as they are.
	$out = array();
	foreach ( array( 'pdf' => "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 400]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF", 'mp4' => "\0\0\0\x18ftypmp42\0\0\0\0mp42isom" . str_repeat( "\0", 512 ) ) as $kind => $bytes ) {
		$tmp = wp_tempnam( "keka.$kind" );
		file_put_contents( $tmp, $bytes );
		$id    = media_handle_sideload( array( 'name' => "keka-check-paper.$kind", 'tmp_name' => $tmp ), 0 );
		$out[] = is_wp_error( $id ) ? array( 'kind' => $kind, 'error' => $id->get_error_message() ) : array( 'kind' => $kind, 'id' => $id, 'same' => $bytes === file_get_contents( get_attached_file( $id ) ) );
	}
	$say( $out );
}

if ( 'away' === $verb ) {
	foreach ( $rest as $id ) { $t = get_post_type( (int) $id ); if ( 'product' === $t ) { foreach ( wc_get_product( (int) $id )->get_children() as $v ) { wp_delete_post( $v, true ); } } 'attachment' === $t ? wp_delete_attachment( (int) $id, true ) : wp_delete_post( (int) $id, true ); }
	$say( count( $rest ) );
}
