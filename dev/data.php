<?php
/**
 * Checks of what is kept and how it is asked for, on a stand: dev/wp eval-file dev/data.php
 * The newsletter's table and the move from the old list, the choices of a look, what the pages read, search engines, the
 * diagnostics. Everything it makes it takes away again.
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.

use Keka\Core\Content;
use Keka\Core\Newsletter;
use Keka\Core\Subscribers;

$keka_bad = 0;
$keka_ok  = static function ( string $name, bool $ok, string $note = '' ) use ( &$keka_bad ): void {
	$keka_bad += $ok ? 0 : 1;
	echo ( $ok ? 'PASS  ' : 'FAIL  ' ) . $name . ( $note ? "  ($note)" : '' ) . "\n";
};
global $wpdb;
$letters = array();
add_filter( 'pre_wp_mail', static function ( $x, array $mail ) use ( &$letters ): bool { $letters[] = $mail; return true; }, 10, 2 );
$table = Subscribers::table();
$ours  = static fn(): int => (int) $wpdb->query( "DELETE FROM $table WHERE email LIKE '%@keka-check.example'" );
$all   = static fn(): array => $wpdb->get_col( "SELECT email FROM $table WHERE email LIKE '%@keka-check.example' ORDER BY id" );
$keep  = get_option( Subscribers::OLD );

// The newsletter.
$keka_ok( 'The newsletter has its table', Subscribers::ready() && $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) );
$ours();
delete_option( Subscribers::OLD );
wp_cache_delete( 'keka_sub_letters', 'keka' );
delete_transient( 'keka_sub_letters' );
$was = Subscribers::count();
$keka_ok( '  an address is taken once, whatever its letters', true === Subscribers::add( 'Ann@keka-check.example' ) && false === Subscribers::add( 'ann@KEKA-check.example' ) && array( 'ann@keka-check.example' ) === $all() && Subscribers::count() === $was + 1 );
$keka_ok( '  one letter to the owner about it, none about a repeat', Newsletter::subscribe( 'bea@keka-check.example' ) && Newsletter::subscribe( 'bea@keka-check.example' ) && 1 === count( array_filter( $letters, static fn( array $m ): bool => str_contains( $m['subject'], 'bea@' ) ) ) );
for ( $i = 0; $i < 40; $i++ ) {
	Newsletter::subscribe( "many$i@keka-check.example" );
}
$keka_ok( '  a flood of sign-ups is all on the list, but not all in the mailbox', 42 === count( $all() ) && 30 === count( $letters ) && str_contains( end( $letters )['message'], 'without a letter' ), count( $letters ) . ' letters' );
wp_cache_delete( 'keka_sub_letters', 'keka' );
delete_transient( 'keka_sub_letters' );

// The list of versions up to 1.4.1.
$ours();
$old = array();
for ( $i = 0; $i < 1203; $i++ ) {
	$old[ "old$i@keka-check.example" ] = gmdate( 'c', 1700000000 + $i );
}
$old['Old7@keka-check.example'] = gmdate( 'c', 1600000000 );
Subscribers::add( 'old5@keka-check.example' );
update_option( Subscribers::OLD, $old, false );
Subscribers::ready();
$keka_ok( 'The list of an earlier version is taken over whole', 1203 === count( $all() ) && false === get_option( Subscribers::OLD ) );
$keka_ok( '  with its dates, the earlier of two', gmdate( 'c', 1700000900 ) === Subscribers::since( 'old900@keka-check.example' ) && gmdate( 'c', 1700000005 ) === Subscribers::since( 'old5@keka-check.example' ) && gmdate( 'c', 1600000000 ) === Subscribers::since( 'old7@keka-check.example' ) );
// A step back to the earlier version, people sign up there, and forward again.
update_option( Subscribers::OLD, array( 'back@keka-check.example' => gmdate( 'c', 1710000000 ), 'old3@keka-check.example' => gmdate( 'c' ) ), false );
update_option( 'keka_core_version', '1.4.0', false );
wp_set_current_user( (int) current( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) ) ) );
Keka\Core\Setup\Upgrade::run();
$keka_ok( '  and again after a step back to it', 1204 === count( $all() ) && false === get_option( Subscribers::OLD ) && gmdate( 'c', 1700000003 ) === Subscribers::since( 'old3@keka-check.example' ) && gmdate( 'c', 1710000000 ) === Subscribers::since( 'back@keka-check.example' ) );
// What does not fit into the table is never thrown away.
update_option( Subscribers::OLD, array( 'fits@keka-check.example' => gmdate( 'c' ), 'й@keka-check.example' => gmdate( 'c' ) ), false );
$wpdb->suppress_errors( true );
Subscribers::ready();
$wpdb->suppress_errors( false );
$keka_ok( '  what the table cannot hold stays where it was', '' !== Subscribers::since( 'fits@keka-check.example' ) && array( 'й@keka-check.example' ) === array_keys( (array) get_option( Subscribers::OLD ) ) );
delete_option( Subscribers::OLD );
$first = Subscribers::part( 0, 700 );
$rest  = Subscribers::part( (int) array_key_last( $first ), 100000 );
$keka_ok( '  the list is read in parts without a gap or a repeat', 700 === count( $first ) && Subscribers::count() === count( array_unique( array_merge( $first, $rest ) ) ) );

// Personal data.
$export = Newsletter::exporter( array() )['keka-newsletter']['callback'];
$erase  = Newsletter::eraser( array() )['keka-newsletter']['callback'];
$told   = $export( 'Old9@keka-check.example' )['data'][0]['data'] ?? array();
$keka_ok( 'Personal data: an address is exported with its date', gmdate( 'c', 1700000009 ) === ( $told[1]['value'] ?? '' ) );
$keka_ok( '  and erased', true === $erase( 'old9@keka-check.example' )['items_removed'] && false === $erase( 'old9@keka-check.example' )['items_removed'] && array() === $export( 'old9@keka-check.example' )['data'] );
$ours();
if ( false !== $keep ) {
	update_option( Subscribers::OLD, $keep, false );
}

// Collections: only what is shown is read.
$big  = 0;
$most = 0;
foreach ( Content::collections() as $c ) {
	$n = count( Content::sanitize_ids( get_post_meta( $c->ID, 'keka_gallery', true ) ) );
	if ( $n > $most ) {
		$big  = $c->ID;
		$most = $n;
	}
}
$whole = Content::gallery( $big );
$keka_ok( 'The first photographs of a collection are the same whether all are read or not', $most > 3 && array_slice( $whole, 0, 3 ) === Content::gallery( $big, 3 ) && $whole === Content::gallery( $big, 5000 ), "$most photographs" );
$gone = wp_insert_post( array( 'post_type' => 'keka_collection', 'post_status' => 'publish', 'post_title' => 'Check' ) );
update_post_meta( $gone, 'keka_gallery', array( 99999991, $whole[0], 99999992, 99999993, $whole[1], $whole[2] ) );
$keka_ok( '  photographs deleted from the library are passed over', array( $whole[0], $whole[1] ) === Content::gallery( $gone, 2 ) && array_slice( $whole, 0, 3 ) === Content::gallery( $gone ) );

// Search engines.
$sm = apply_filters( 'wpseo_sitemap_urlimages', array( array( 'src' => wp_get_attachment_url( $whole[1] ) ) ), $big );
$keka_ok( 'Sitemap: every photograph of a collection, each once', count( $whole ) === count( $sm ) && count( $sm ) === count( array_unique( array_column( $sm, 'src' ) ) ) );
wp_update_post( array( 'ID' => $gone, 'post_password' => 'x' ) );
$keka_ok( '  none of a collection behind a password, other pages left alone', array() === apply_filters( 'wpseo_sitemap_urlimages', array(), $gone ) && array() === apply_filters( 'wpseo_sitemap_urlimages', array(), (int) get_option( 'page_on_front' ) ) );
wp_delete_post( $gone, true );
$page  = (int) get_option( 'keka_collections_page' );
$asked = $GLOBALS['wp_query'];
$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $big, 'post_type' => 'keka_collection' ) );
$way   = apply_filters( 'wpseo_breadcrumb_links', array( array( 'url' => get_permalink( $big ), 'text' => 'T', 'id' => $big ) ) );
$keka_ok( 'Structured data: a collection belongs to the Collections page, named once', 2 === count( $way ) && $page === $way[0]['id'] && $big === $way[1]['id'] && $way === apply_filters( 'wpseo_breadcrumb_links', $way ) );
$GLOBALS['wp_query'] = $asked;
$keka_ok( '  a piece is of this house unless the shop says otherwise', get_bloginfo( 'name' ) === ( apply_filters( 'woocommerce_structured_data_product', array( '@type' => 'Product' ), null )['brand']['name'] ?? '' ) && 'Other' === apply_filters( 'woocommerce_structured_data_product', array( '@type' => 'Product', 'brand' => array( 'name' => 'Other' ) ), null )['brand']['name'] );

// A look keeps what it has, whatever the lists offer.
if ( class_exists( 'WooCommerce' ) ) {
	require_once ABSPATH . 'wp-admin/includes/template.php';
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$look = wp_insert_post( array( 'post_type' => 'keka_look', 'post_status' => 'draft', 'post_title' => 'Check' ) );
	$hid  = wp_insert_post( array( 'post_type' => 'keka_collection', 'post_status' => 'draft', 'post_title' => 'Hidden collection' ) );
	$late = new WC_Product_Simple();
	$late->set_name( 'Check, not yet reviewed' );
	$late->set_status( 'pending' );
	$late->save();
	update_post_meta( $look, 'keka_collection', $hid );
	update_post_meta( $look, 'keka_products', array( $late->get_id() ) );
	$drawn = static function () use ( $look ): string {
		ob_start();
		Keka\Core\Admin\Fields::look_box( get_post( $look ) );
		return (string) ob_get_clean();
	};
	$has = static fn( string $html, int $id ): bool => 1 === preg_match( '/<option value="' . $id . '"\s+selected/', $html );
	$box = $drawn();
	$keka_ok( 'A look: its piece and its collection stay chosen, a draft too', $has( $box, $late->get_id() ) && $has( $box, $hid ) && ! str_contains( $box, 'wc-product-search' ) );
	$boss  = get_current_user_id();
	$hand  = wp_insert_user( array( 'user_login' => 'keka-check-author', 'user_pass' => wp_generate_password(), 'role' => 'author' ) );
	wp_set_current_user( $hand );
	$box = $drawn();
	$keka_ok( '  whoever may not read a draft sees its number, and the choice is kept', $has( $box, $late->get_id() ) && $has( $box, $hid ) && ! str_contains( $box, 'not yet reviewed' ) && ! str_contains( $box, 'Hidden collection' ) && str_contains( $box, '#' . $late->get_id() . '<' ) );
	wp_set_current_user( $boss );
	wp_delete_user( $hand );
	$crowd = static fn( object $n, string $type ): object => 'product' === $type ? (object) array( 'publish' => 5000, 'draft' => 0, 'private' => 0 ) : $n;
	add_filter( 'wp_count_posts', $crowd, 10, 2 );
	$box = $drawn();
	$keka_ok( '  in a large shop pieces are searched for, and the chosen stay', str_contains( $box, 'class="wc-product-search" data-action="keka_pieces"' ) && $has( $box, $late->get_id() ) && 3 > substr_count( substr( $box, (int) strpos( $box, 'keka_products' ) ), '<option' ) );
	remove_filter( 'wp_count_posts', $crowd, 10 );
	$late->delete( true );
	wp_delete_post( $hid, true );
	wp_delete_post( $look, true );
}

// Site Health.
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$info = Keka\Core\Admin\Health::information( array() )['keka']['fields'];
$text = implode( "\n", array_column( $info, 'value' ) );
$blank = array_keys( array_filter( $info, static fn( array $f ): bool => '' === $f['value'] ) );
$keka_ok( 'Site Health: KEKA tells its versions, its caches and its content', Keka\Core\VERSION === $info['core']['value'] && str_contains( $info['content']['value'], 'collections' ) && ! $blank, implode( ', ', $blank ) );
$keka_ok( '  and no address of a person', ! preg_match( '/[\w.]+@[\w.]+/', $text ) );
$found = array();
foreach ( Keka\Core\Admin\Health::tests( array() )['direct'] as $name => $test ) {
	$got = ( $test['test'] )();
	if ( ! in_array( $got['status'], array( 'good', 'recommended' ), true ) || $name !== $got['test'] || '' === $got['label'] ) {
		$found[] = $name;
	}
}
$keka_ok( '  every test answers', ! $found, implode( ', ', $found ) );
$state = get_option( Keka\Core\Cache\Engine::STATE );
update_option( Keka\Core\Cache\Engine::STATE, array( 'time' => time(), 'all' => false, 'count' => 3, 'edge' => true, 'error' => 'HTTP 403', 'tries' => 1 ), false );
$keka_ok( '  a clearing Cloudflare refused is reported', 'recommended' === Keka\Core\Admin\Health::cache()['status'] );
false === $state ? delete_option( Keka\Core\Cache\Engine::STATE ) : update_option( Keka\Core\Cache\Engine::STATE, $state, false );

// What visitors get: the site's own pages, or a page of the guard in front of it, kept by the network.
$front = 'ours';
$guard = static function ( $x, array $args, string $url ) use ( &$front ) {
	$own = '<html><link href="/wp-content/themes/' . get_template() . '/assets/css/site.css"></html>';
	$bad = 'ours' !== $front && str_contains( $url, (string) wp_parse_url( get_permalink( (int) get_option( 'page_for_posts' ) ), PHP_URL_PATH ) );
	if ( 'deaf' === $front ) {
		return new WP_Error( 'http_request_failed', 'timed out' );
	}
	return array( 'headers' => new WpOrg\Requests\Utility\CaseInsensitiveDictionary( $bad ? array( 'CF-Cache-Status' => 'HIT', 'Age' => '6515' ) : array() ), 'body' => $bad ? '<title>One moment, please...</title>' : $own, 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
};
add_filter( 'pre_http_request', $guard, 10, 3 );
$keka_ok( 'Site Health: visitors get the site\'s pages', 'good' === Keka\Core\Admin\Health::visitors()['status'] );
$front = 'guard';
$told  = Keka\Core\Admin\Health::visitors();
$keka_ok( '  a page of the guard, kept by Cloudflare for everybody, is noticed', 'critical' === $told['status'] && str_contains( $told['label'], '/news/' ) && str_contains( $told['description'], '109 minutes' ) && str_contains( $told['description'], 'Purge Everything' ), $told['label'] );
$front = 'deaf';
$keka_ok( '  a server that cannot ask itself is no alarm', 'good' === Keka\Core\Admin\Health::visitors()['status'] );
remove_filter( 'pre_http_request', $guard, 10 );
wp_set_current_user( 0 );
$keka_ok( '  the answer is not for strangers', in_array( rest_do_request( new WP_REST_Request( 'GET', '/keka/v1/health/visitors' ) )->get_status(), array( 401, 403 ), true ) );

echo $keka_bad ? "$keka_bad failed\n" : "all passed\n";
exit( $keka_bad ? 1 : 0 );
