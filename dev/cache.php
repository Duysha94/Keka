<?php
/**
 * What is refreshed when something changes, on a filled stand: dev/wp eval-file dev/cache.php
 * Each check really changes the site (and puts it back), then asks which pages KEKA Core would refresh.
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.

use Keka\Core\Cache\Engine;
use Keka\Core\Cache\Map;
use Keka\Core\Cache\PageCache;
use Keka\Core\Cache\Scope;
use Keka\Core\Cache\Store;
use Keka\Core\Cache\Watch;
use Keka\Core\Content;
use Keka\Core\Settings;
use Keka\Core\Shop;

$keka_bad = 0;
$keka_ok  = static function ( string $name, bool $ok, string $note = '' ) use ( &$keka_bad ): void {
	$keka_bad += $ok ? 0 : 1;
	echo ( $ok ? 'PASS  ' : 'FAIL  ' ) . $name . ( $note ? "  ($note)" : '' ) . "\n";
};
$was_open = Shop::open();
Shop::set_open( false );
delete_option( Map::OPTION );
$map   = new Map();
$watch = new Watch( $map );
$watch->register();
$path  = static fn( $url ): string => (string) wp_parse_url( (string) $url, PHP_URL_PATH );
$after = static function ( callable $change ) use ( $watch, $path ): array {
	$watch->take();
	$change();
	$scope = $watch->take();
	return $scope->is_all() ? array( '*' ) : array_map( $path, $scope->urls() );
};
/** One check: after the change these pages are refreshed and those are not. */
$test = static function ( string $name, callable $change, array $yes, array $no = array() ) use ( $after, $keka_ok ): array {
	$t   = microtime( true );
	$got = $after( $change );
	$ms  = (int) ( 1000 * ( microtime( true ) - $t ) );
	$all = array( '*' ) === $got;
	$bad = array_merge( array_map( static fn( $u ) => "missing $u", $all && array( '*' ) !== $yes ? array( 'the list: everything is refreshed' ) : array_diff( $yes, $got ) ), array_map( static fn( $u ) => "needless $u", array_intersect( $no, $got ) ) );
	if ( array() === $yes && $got ) {
		$bad[] = 'expected nothing, got ' . implode( ' ', array_slice( $got, 0, 5 ) );
	}
	$keka_ok( $name, ! $bad, $bad ? implode( '; ', $bad ) : ( $all ? 'everything' : count( $got ) . ' pages' ) . ", $ms ms" );
	return $got;
};

$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admin[0] );
$colls = Content::collections();
$one   = $colls[0];
$two   = $colls[1];
$home  = '/';
$list  = $path( get_permalink( (int) get_option( 'keka_collections_page' ) ) );
$news  = $path( get_permalink( (int) get_option( 'page_for_posts' ) ) );
$c1    = $path( get_permalink( $one ) );
$c2    = $path( get_permalink( $two ) );
$about = $path( get_permalink( Keka\Core\Setup\Pages::id( 'about' ) ) );
$posts = get_posts( array( 'post_type' => 'post', 'posts_per_page' => -1 ) );
$size  = (int) get_option( 'posts_per_page' );
$late  = $path( get_permalink( $posts[0] ) );
$old   = $posts[ count( $posts ) - 1 ];
$oldu  = $path( get_permalink( $old ) );
$touch = static fn( int $id, array $set ) => wp_update_post( wp_slash( array( 'ID' => $id ) + $set ) );

echo "Which page holds what: " . count( $map->blocks() ) . " pages with blocks\n";
$keka_ok( 'The home page is known by its line-up and its news', in_array( '/', array_map( $path, $map->pages_with( 'walk' ) ), true ) && in_array( '/', array_map( $path, $map->pages_with( 'news' ) ), true ) );

// Collections.
$new = 0;
$test( 'New collection', static function () use ( &$new ): void { $new = wp_insert_post( array( 'post_type' => 'keka_collection', 'post_status' => 'publish', 'post_title' => 'Cache check' ) ); }, array( $list, '/collections/cache-check/', $c1, $c2 ), array( $news, $late, $about ) );
$test( '  its photographs', static fn() => update_post_meta( $new, 'keka_gallery', array( (int) get_post_thumbnail_id( $posts[0] ) ) ), array( $list, '/collections/cache-check/' ), array( $c1, $c2, $news, $about ) );
$test( '  its words only', static fn() => $touch( $new, array( 'post_content' => 'Words' ) ), array( '/collections/cache-check/' ), array( $c1, $c2, $news, $about ) );
$test( '  another address: the old one too', static fn() => $touch( $new, array( 'post_name' => 'cache-check-two' ) ), array( '/collections/cache-check/', '/collections/cache-check-two/', $list, $c1 ), array( $news ) );
$test( '  a draft again', static fn() => $touch( $new, array( 'post_status' => 'draft' ) ), array( '/collections/cache-check-two/', $list, $c1 ), array( $news ) );
$test( '  a change nobody sees', static fn() => $touch( $new, array( 'post_content' => 'More words' ) ), array() );
$touch( $new, array( 'post_status' => 'publish' ) );
$test( '  into the bin', static fn() => wp_trash_post( $new ), array( '/collections/cache-check-two/', $list, $c1 ), array( $news ) );
wp_untrash_post( $new );
$touch( $new, array( 'post_status' => 'publish', 'post_name' => 'cache-check' ) );
$test( '  deleted for good', static fn() => wp_delete_post( $new, true ), array( '/collections/cache-check/', $list, $c1 ), array( $news ) );
$test( 'Season of a collection', static function () use ( $one ): void { $s = get_post_meta( $one->ID, 'keka_season', true ); update_post_meta( $one->ID, 'keka_season', $s . ' x' ); update_post_meta( $one->ID, 'keka_season', $s ); }, array( $c1, $list ), array( $news, $about ) );

// The line-up.
$looks = get_posts( array( 'post_type' => 'keka_look', 'posts_per_page' => 24, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
$look  = $looks[0];
$test( 'A look', static fn() => $touch( $look->ID, array( 'menu_order' => $look->menu_order + 1 ) ), array( $home ), array( $news, $list, $about ) );
$touch( $look->ID, array( 'menu_order' => $look->menu_order ) );
$cut = get_post_thumbnail_id( $look );
$test( '  its cut-out', static function () use ( $look, $cut ): void { delete_post_thumbnail( $look->ID ); set_post_thumbnail( $look->ID, $cut ); }, array( $home ), array( $news, $list ) );

// News.
$test( 'New story', static function () use ( &$new ): void { $new = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Cache check story' ) ); }, array( $home, $news, $news . 'page/2/', '/cache-check-story/', $late, $oldu ), array( $list, $c1, $about ) );
$test( '  into the bin', static fn() => wp_trash_post( $new ), array( $home, $news, '/cache-check-story/', $late ), array( $list, $c1 ) );
wp_delete_post( $new, true );
$last = intdiv( count( $posts ) - 1, $size ) + 1;
$test( 'Words of the oldest story', static fn() => $touch( $old->ID, array( 'post_content' => $old->post_content . ' ' ) ) && $touch( $old->ID, array( 'post_content' => $old->post_content ) ), array( $oldu, $last > 1 ? $news . "page/$last/" : $news ), array_merge( array( $late, $list, $about ), $last > 1 ? array( $news ) : array() ) );
$test( 'Title of the oldest story for Google (Yoast)', static fn() => update_post_meta( $old->ID, '_yoast_wpseo_title', 'x' ) && delete_post_meta( $old->ID, '_yoast_wpseo_title' ), array( $oldu ), array( $late, $about ) );
$test( 'Someone opens a story for editing', static fn() => update_post_meta( $old->ID, '_edit_lock', time() . ':1' ), array() );

// Pages, menus, settings.
$page = get_post( Keka\Core\Setup\Pages::id( 'about' ) );
$test( 'Words of a page', static fn() => $touch( $page->ID, array( 'post_content' => $page->post_content . "\n" ) ) && $touch( $page->ID, array( 'post_content' => $page->post_content ) ), array( $about ), array( $home, $news, $list ) );
$test( 'Name of a page (it is in the menus)', static fn() => $touch( $page->ID, array( 'post_title' => $page->post_title . ' x' ) ) && $touch( $page->ID, array( 'post_title' => $page->post_title ) ), array( '*' ) );
$menu = get_nav_menu_locations()['primary'] ?? 0;
$test( 'Menu saved', static fn() => wp_update_nav_menu_object( $menu, array( 'menu-name' => wp_get_nav_menu_object( $menu )->name ) ), array( '*' ) );
$set = (array) get_option( Settings::OPTION );
$test( 'KEKA Settings: another film', static fn() => Settings::update( array( 'film_mobile' => 0 ) ), array( $home ), array( $news, $list ) );
update_option( Settings::OPTION, $set );
$test( 'KEKA Settings: Instagram', static fn() => Settings::update( array( 'instagram' => 'https://www.instagram.com/x/' ) ), array( '*' ) );
update_option( Settings::OPTION, $set );
$words = get_option( 'keka_texts' );
$test( 'KEKA Texts', static fn() => update_option( 'keka_texts', array( 'soon_label' => 'x' ) ), array( '*' ) );
false === $words ? delete_option( 'keka_texts' ) : update_option( 'keka_texts', $words );
$empty = '{"version": 3, "isGlobalStylesUserThemeJSON": true }';
$style = 0;
$test( 'The editor is opened for the first time: an empty record of styles', static function () use ( &$style, $empty ): void { $style = wp_insert_post( array( 'post_type' => 'wp_global_styles', 'post_status' => 'publish', 'post_name' => 'keka-check', 'post_title' => 'Custom Styles', 'post_date' => '2026-01-01 00:00:00', 'post_content' => $empty ) ); }, array() );
$test( '  a style in it', static fn() => $touch( $style, array( 'post_content' => '{"version": 3, "isGlobalStylesUserThemeJSON": true, "styles": {"color": {"text": "#000"}}}' ) ), array( '*' ) );
$test( '  and taken out again', static fn() => $touch( $style, array( 'post_content' => $empty ) ), array( '*' ) );
wp_delete_post( $style, true );
$test( 'A new page with the collections block', static function () use ( &$new ): void { $new = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Cache page', 'post_content' => '<!-- wp:keka/collections /-->' ) ); }, array( '/cache-page/' ), array( $home ) );
$test( '  is refreshed with a collection from now on', static fn() => update_post_meta( $one->ID, 'keka_kind', 'x' ), array( '/cache-page/', $list, $c1 ) );
delete_post_meta( $one->ID, 'keka_kind' );
$pattern = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Pattern', 'post_content' => '<!-- wp:keka/news /-->' ) );
$touch( $new, array( 'post_content' => '<!-- wp:block {"ref":' . $pattern . '} /-->' ) );
$test( '  a synced pattern with news in it', static fn() => $touch( $posts[0]->ID, array( 'post_excerpt' => 'x' ) ), array( '/cache-page/', $news, $home ), array( $list ) );
$touch( $posts[0]->ID, array( 'post_excerpt' => $posts[0]->post_excerpt ) );
$test( '  the pattern itself', static fn() => $touch( $pattern, array( 'post_content' => '<!-- wp:keka/news {"count":2} /-->' ) ), array( '/cache-page/' ), array( $home, $news ) );
wp_delete_post( $pattern, true );
wp_delete_post( $new, true );

// Photographs.
// One that no story shows as well: for such a one the news would rightly be refreshed too.
$told  = implode( ' ', array_map( static fn( WP_Post $p ): string => get_post_thumbnail_id( $p ) . ' ' . $p->post_content, get_posts( array( 'post_type' => array( 'post', 'page' ), 'posts_per_page' => -1 ) ) ) );
$photo = current( array_filter( Content::gallery( $one->ID ), static fn( int $id ): bool => ! preg_match( '/(?<!\d)' . $id . '(?!\d)/', $told ) ) );
$alt   = get_post_meta( $photo, '_wp_attachment_image_alt', true );
$test( 'Words of a photograph in a collection', static fn() => update_post_meta( $photo, '_wp_attachment_image_alt', $alt . ' x' ), array( $c1, $list ), array( $about, $news ) );
update_post_meta( $photo, '_wp_attachment_image_alt', $alt );
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$up = 0;
$test( 'A photograph uploaded, used nowhere yet', static function () use ( &$up ): void { $tmp = wp_tempnam( 'keka-cache.png' ); imagepng( imagecreatetruecolor( 40, 60 ), $tmp ); $up = media_handle_sideload( array( 'name' => 'keka-cache.png', 'tmp_name' => $tmp ), 0 ); }, array() );
update_post_meta( $two->ID, 'keka_kind', $up );
$cover = (int) get_post_thumbnail_id( $posts[0] );
set_post_thumbnail( $posts[0]->ID, $up );
$test( '  put on a story, then deleted', static fn() => wp_delete_attachment( $up, true ), array( $late, $home, $news ), array( $list ) );
delete_post_meta( $two->ID, 'keka_kind' );
$cover ? set_post_thumbnail( $posts[0]->ID, $cover ) : delete_post_thumbnail( $posts[0]->ID );

// The shop.
if ( class_exists( 'WooCommerce' ) ) {
	$in    = array_values( array_filter( Content::sanitize_ids( get_post_meta( $look->ID, 'keka_products', true ) ), static fn( $id ) => 'publish' === get_post_status( $id ) ) );
	$piece = wc_get_product( $in[0] );
	$pu    = $path( get_permalink( $piece->get_id() ) );
	$shop  = $path( wc_get_page_permalink( 'shop' ) );
	$cat   = $path( get_term_link( (int) $piece->get_category_ids()[0], 'product_cat' ) );
	$tags  = $piece->get_tag_ids();
	$tag   = $tags ? $path( get_term_link( (int) $tags[0], 'product_tag' ) ) : $shop;
	$size1 = $piece->is_type( 'variable' ) ? wc_get_product( $piece->get_children()[0] ) : $piece;
	$price = $size1->get_regular_price( 'edit' );
	$name  = $piece->get_name( 'edit' );
	$test( 'Closed shop: name of a piece in the line-up', static function () use ( $piece, $name ): void { $piece->set_name( $name . ' x' ); $piece->save(); }, array( $home ), array( $shop, $cat, $list, $news ) );
	$piece->set_name( $name );
	$piece->save();
	$test( 'The shop opens', static fn() => Shop::set_open( true ), array( '*' ) );
	$sell = array( $pu, $shop, $cat, $tag, $home );
	$rest = array( $news, $about, $late );
	$save = static function ( string $set, $value ) use ( $size1 ): void { $p = wc_get_product( $size1->get_id() ); $p->$set( $value ); $p->save(); };
	$test( 'Open shop: price of one size', static fn() => $save( 'set_regular_price', '999' ), $sell, $rest );
	$save( 'set_regular_price', $price );
	$test( '  one size sold out', static fn() => $save( 'set_stock_status', 'outofstock' ), $sell, $rest );
	$save( 'set_stock_status', 'instock' );
	$had = array( $size1->get_manage_stock( 'edit' ), $size1->get_stock_quantity( 'edit' ) );
	$p   = wc_get_product( $size1->get_id() );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( 1 );
	$p->save();
	$test( '  the last one sold', static fn() => wc_update_product_stock( $size1->get_id(), 1, 'decrease' ), $sell, $rest );
	$p = wc_get_product( $size1->get_id() );
	$p->set_manage_stock( $had[0] );
	$p->set_stock_quantity( $had[1] );
	$p->set_stock_status( 'instock' );
	$p->save();
	$test( '  price written past WooCommerce (another plugin)', static fn() => update_post_meta( $size1->get_id(), '_price', '998' ), $sell, $rest );
	update_post_meta( $size1->get_id(), '_price', $price );
	$cats = $piece->get_category_ids( 'edit' );
	$more = wp_insert_term( 'Cache check', 'product_cat' );
	$test( '  moved to another category: both', static fn() => wp_set_object_terms( $piece->get_id(), array( (int) $more['term_id'] ), 'product_cat' ), array( $pu, $cat, $path( get_term_link( (int) $more['term_id'], 'product_cat' ) ) ), $rest );
	wp_set_object_terms( $piece->get_id(), $cats, 'product_cat' );
	$test( '  a category goes', static fn() => wp_delete_term( (int) $more['term_id'], 'product_cat' ), array( $shop, '/product-category/cache-check/' ), $rest );
	$test( '  a draft: gone from everywhere', static function () use ( $piece ): void { $piece->set_status( 'draft' ); $piece->save(); }, array_merge( $sell, array( $c1 ) ), $rest );
	$piece->set_status( 'publish' );
	$piece->save();
	$test( '  another currency', static function (): void { $c = get_option( 'woocommerce_currency' ); update_option( 'woocommerce_currency', 'USD' === $c ? 'EUR' : 'USD' ); update_option( 'woocommerce_currency', $c ); }, $sell, $rest );
	$test( '  a look of it: the pieces beside it', static function () use ( $look, $in ): void { update_post_meta( $look->ID, 'keka_products', array_slice( $in, 1 ) ); update_post_meta( $look->ID, 'keka_products', $in ); }, array( $home, $pu ), $rest );
	$test( 'The shop closes', static fn() => Shop::set_open( false ), array( '*' ) );
}

// The engine: the network fails, is asked again, and prices are asked twice.
$edge   = new class() implements Store {
	public bool $down = true;
	/** @var list<Scope> */
	public array $asked = array();
	public function ready(): bool { return true; }
	public function forget( Scope $scope ): string { $this->asked[] = $scope; return $this->down ? 'down' : ''; }
};
wp_clear_scheduled_hook( Engine::AGAIN );
delete_option( 'keka_cache_wait' );
$quiet  = new Watch( $map );
$engine = new Engine( $quiet, new PageCache(), $edge );
$quiet->post( $one->ID );
$engine->network();
$wait = get_option( 'keka_cache_wait' );
$keka_ok( 'The network does not answer: kept and planned again', 1 === count( $edge->asked ) && in_array( get_permalink( $one ), $wait['scope']['urls'] ?? array(), true ) && abs( (int) wp_next_scheduled( Engine::AGAIN ) - time() - 60 ) < 5 );
$quiet->post( $two->ID );
$engine->network();
$engine->again();
$sent = end( $edge->asked );
$keka_ok( '  the next change joins what waits', in_array( get_permalink( $one ), $sent->urls(), true ) && in_array( get_permalink( $two ), $sent->urls(), true ) );
$edge->down = false;
$engine->again();
$keka_ok( '  it answers: nothing waits', false === get_option( 'keka_cache_wait' ) && '' === get_option( Engine::STATE )['error'] );
wp_clear_scheduled_hook( Engine::AGAIN );
$n = count( $edge->asked );
Shop::set_open( true );
$quiet->option( 'woocommerce_coming_soon' );
$engine->network();
$keka_ok( 'Prices and the shop switch: once more in half a minute', $n + 1 === count( $edge->asked ) && abs( (int) wp_next_scheduled( Engine::AGAIN ) - time() - 30 ) < 5 );
$engine->again();
$keka_ok( '  and then no more', $n + 2 === count( $edge->asked ) && false === get_option( 'keka_cache_wait' ) );
wp_clear_scheduled_hook( Engine::AGAIN );

$keeps = new PageCache();
$keeps->register();
$keka_ok( 'A page drawn in one go is kept', true === $keeps->still_true( true ) );
$keeps->forget( Scope::of( array( home_url( '/' ) ) ) );
$keka_ok( '  but not one drawn across a refresh', false === $keeps->still_true( true ) );

$many = new Scope();
for ( $i = 0; $i <= Scope::LIMIT; $i++ ) {
	$many->add( home_url( "/$i/" ) );
}
$keka_ok( 'Too many pages to name: all of them', $many->is_all() );
$keka_ok( 'Addresses of other sites and with a query are left out', Scope::of( array( 'https://example.com/', home_url( '/?s=x' ), '', false ) )->is_empty() );

Shop::set_open( $was_open );
echo $keka_bad ? "$keka_bad failed\n" : "all passed\n";
exit( $keka_bad ? 1 : 0 );
