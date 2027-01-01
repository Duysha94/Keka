<?php
/**
 * Fills a stand with made-up content to see how the site behaves when it is large:
 *   dev/wp eval-file dev/scale.php 10000          adds objects until the stand holds about so many
 * Photographs, stories, pieces with their sizes, collections, sign-ups, in the shares of a fashion house. Written straight into
 * the database, for a stand of its own that is thrown away afterwards. Never for a site with content.
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.

global $wpdb;
$want = (int) ( $args[0] ?? 0 );
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || $want < 1000 ) {
	exit( "Only on a stand, and with a number of objects from 1000.\n" );
}
$have  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts" );
$todo  = max( 0, $want - $have );
$share = array( 'attachment' => 0.42, 'post' => 0.21, 'product' => 0.06, 'product_variation' => 0.30, 'keka_collection' => 0.005 );
$words = explode( ' ', 'silk wool linen cotton collar sleeve runway London season atelier cut line form light shadow pleat drape shoulder waist hem trouser coat jacket shirt dress skirt model look show film music walk quiet strict soft black white grey stone paper glass water air night morning street garden archive pattern thread seam button lining volume balance weight proportion movement fabric surface texture colour tone' );
mt_srand( 7 );
$say   = static fn( int $n ): string => implode( ' ', array_map( static fn(): string => $words[ mt_rand( 0, count( $words ) - 1 ) ], range( 1, $n ) ) );
$put   = static function ( string $table, string $cols, array $rows ) use ( $wpdb ): void {
	foreach ( array_chunk( $rows, 400 ) as $part ) {
		if ( false === $wpdb->query( "INSERT INTO $table ($cols) VALUES " . implode( ',', $part ) ) ) {
			exit( $wpdb->last_error . "\n" );
		}
	}
};
$q     = static fn( string $s ): string => "'" . esc_sql( $s ) . "'";
$next  = (int) $wpdb->get_var( "SELECT MAX(ID) FROM $wpdb->posts" ) + 1;
$wpdb->query( 'SET autocommit = 0' );
$photos = array_map( 'intval', $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type = 'attachment' LIMIT 50" ) );
$term   = static fn( string $tax, string $slug ): int => (int) $wpdb->get_var( $wpdb->prepare( "SELECT tt.term_taxonomy_id FROM $wpdb->term_taxonomy tt JOIN $wpdb->terms t ON t.term_id = tt.term_id WHERE tt.taxonomy = %s AND (%s = '' OR t.slug = %s) LIMIT 1", $tax, $slug, $slug ) );
$news   = $term( 'category', '' );
$kind   = $term( 'product_type', 'variable' );
$cats   = array_map( 'intval', $wpdb->get_col( "SELECT term_taxonomy_id FROM $wpdb->term_taxonomy WHERE taxonomy = 'product_cat'" ) );
$pieces = array();
foreach ( $share as $type => $part ) {
	$n     = (int) round( $todo * $part );
	$posts = $meta = $rel = $look = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$id    = $next++;
		$date  = gmdate( 'Y-m-d H:i:s', 1262304000 + mt_rand( 0, 500000000 ) );
		$title = ucfirst( $say( mt_rand( 3, 8 ) ) );
		$text  = match ( $type ) {
			'post' => '<!-- wp:paragraph --><p>' . $say( mt_rand( 150, 500 ) ) . '</p><!-- /wp:paragraph -->',
			'product', 'keka_collection' => '<p>' . $say( 40 ) . '</p>',
			default => '',
		};
		$up    = 'product_variation' === $type && $pieces ? $pieces[ intdiv( $i, 5 ) % count( $pieces ) ] : 0;
		$state = 'attachment' === $type ? 'inherit' : 'publish';
		$posts[] = "($id,1,'$date','$date'," . $q( $text ) . ',' . $q( $title ) . ",'','$state','closed','closed','','" . sanitize_title( $title ) . "-$id','','','$date','$date','',$up,'',0,'$type','" . ( 'attachment' === $type ? 'image/jpeg' : '' ) . "',0)";
		if ( 'attachment' === $type ) {
			$sizes = array();
			foreach ( array( 'medium' => 300, 'large' => 1024, 'medium_large' => 768, '1536x1536' => 1536 ) as $name => $w ) {
				$sizes[ $name ] = array( 'file' => "scale-$id-$w.jpg", 'width' => $w, 'height' => (int) ( $w * 1.5 ), 'mime-type' => 'image/jpeg', 'filesize' => $w * 180 );
			}
			$meta[] = "($id,'_wp_attached_file','2020/01/scale-$id.jpg')";
			$meta[] = "($id,'_wp_attachment_metadata'," . $q( serialize( array( 'width' => 1707, 'height' => 2560, 'file' => "2020/01/scale-$id.jpg", 'filesize' => 900000, 'sizes' => $sizes ) ) ) . ')';
			if ( count( $photos ) < 20000 ) {
				$photos[] = $id;
			}
		} else {
			$meta[] = "($id,'_thumbnail_id','" . $photos[ mt_rand( 0, count( $photos ) - 1 ) ] . "')";
		}
		if ( 'post' === $type ) {
			$rel[] = "($id,$news,0)";
		} elseif ( 'keka_collection' === $type ) {
			$meta[] = "($id,'keka_season','SS" . mt_rand( 10, 30 ) . "')";
			$meta[] = "($id,'keka_gallery'," . $q( serialize( array_map( static fn(): int => $photos[ mt_rand( 0, count( $photos ) - 1 ) ], range( 1, 80 ) ) ) ) . ')';
		} elseif ( 'product' === $type || 'product_variation' === $type ) {
			$price = mt_rand( 90, 1900 );
			$meta[] = "($id,'_price','$price')";
			$meta[] = "($id,'_regular_price','$price')";
			$meta[] = "($id,'_sku','S$id')";
			$meta[] = "($id,'_stock_status','instock')";
			$look[] = "($id,'S$id',0,0,$price,$price,0,NULL,'instock',0,0,0,'taxable','')";
			if ( 'product' === $type ) {
				$pieces[] = $id;
				$rel[]    = "($id,$kind,0)";
				$rel[]    = "($id," . $cats[ mt_rand( 0, count( $cats ) - 1 ) ] . ',0)';
			} else {
				$meta[] = "($id,'attribute_pa_size','" . array( 'xs', 's', 'm', 'l', 'xl' )[ $i % 5 ] . "')";
			}
		}
		if ( count( $posts ) >= 2000 || $i === $n - 1 ) {
			$put( $wpdb->posts, 'ID,post_author,post_date,post_date_gmt,post_content,post_title,post_excerpt,post_status,comment_status,ping_status,post_password,post_name,to_ping,pinged,post_modified,post_modified_gmt,post_content_filtered,post_parent,guid,menu_order,post_type,post_mime_type,comment_count', $posts );
			$put( $wpdb->postmeta, 'post_id,meta_key,meta_value', $meta );
			$put( $wpdb->term_relationships, 'object_id,term_taxonomy_id,term_order', $rel );
			$put( $wpdb->prefix . 'wc_product_meta_lookup', 'product_id,sku,`virtual`,downloadable,min_price,max_price,onsale,stock_quantity,stock_status,rating_count,average_rating,total_sales,tax_status,tax_class', $look );
			$posts = $meta = $rel = $look = array();
			$wpdb->query( 'COMMIT' );
		}
	}
	echo "$type $n\n";
}
$wpdb->query( "UPDATE $wpdb->term_taxonomy t SET count = (SELECT COUNT(*) FROM $wpdb->term_relationships r JOIN $wpdb->posts p ON p.ID = r.object_id AND p.post_status = 'publish' WHERE r.term_taxonomy_id = t.term_taxonomy_id)" );
$wpdb->query( 'COMMIT' );
$wpdb->query( 'SET autocommit = 1' );
$wpdb->query( "ANALYZE TABLE $wpdb->posts, $wpdb->postmeta, $wpdb->term_relationships" );
wp_cache_flush();
echo (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts" ) . " objects\n";
