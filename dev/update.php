<?php
/**
 * The data side of dev/update.js: what an owner and buyers leave on a site, and a picture of everything that is kept there.
 *
 *   dev/wp eval-file dev/update.php edit <word>   the owner's hand on texts, settings, a collection, a look, a story, a piece, SEO; an order
 *   dev/wp eval-file dev/update.php picture       every post, field, setting, term, order, person, address and file, as JSON
 *
 * Only for a stand.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
global $wpdb;
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	WP_CLI::error( 'Not a stand.' );
}
$keka_mode = $args[0] ?? 'picture';

if ( 'edit' === $keka_mode ) {
	wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'fields' => 'ID', 'number' => 1 ) )[0] );
	$keka_w = $args[1] ?? 'first';
	$keka_t = array_merge( (array) get_option( 'keka_texts', array() ), array( 'foot_news' => "Letters, $keka_w hand" ) );
	update_option( 'keka_texts', $keka_t );
	$keka_s = array_merge( (array) get_option( 'keka_settings', array() ), array( 'instagram' => "https://www.instagram.com/keka-$keka_w/" ) );
	update_option( 'keka_settings', $keka_s );
	$keka_made = array();
	foreach ( array( 'keka_collection', 'keka_look', 'post', 'page' ) as $keka_type ) {
		$keka_p = get_posts( array( 'post_type' => $keka_type, 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'post__not_in' => array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ), ...( function_exists( 'wc_get_page_id' ) ? array_map( 'wc_get_page_id', array( 'shop', 'cart', 'checkout', 'myaccount' ) ) : array() ) ) ) )[0];
		wp_update_post( wp_slash( array( 'ID' => $keka_p->ID, 'post_title' => $keka_p->post_title . " ($keka_w)", 'post_content' => $keka_p->post_content . "\n\n<!-- wp:paragraph -->\n<p>Written by the $keka_w hand.</p>\n<!-- /wp:paragraph -->" ) ) );
		update_post_meta( $keka_p->ID, '_yoast_wpseo_title', "A title of the $keka_w hand" );
		$keka_made[] = $keka_p->ID;
	}
	// The order of the photographs of a collection.
	$keka_c = $keka_made[0];
	foreach ( array( 'keka_gallery', '_keka_gallery' ) as $keka_k ) {
		$keka_g = get_post_meta( $keka_c, $keka_k, true );
		if ( $keka_g ) {
			update_post_meta( $keka_c, $keka_k, is_array( $keka_g ) ? array_reverse( $keka_g ) : implode( ',', array_reverse( explode( ',', $keka_g ) ) ) );
		}
	}
	$keka_one = wc_get_products( array( 'limit' => 1, 'type' => 'simple', 'status' => 'publish' ) )[0] ?? null;
	if ( ! $keka_one ) {
		$keka_one = new WC_Product_Simple();
		$keka_one->set_name( 'Update check scarf' );
		$keka_one->set_status( 'publish' );
	}
	$keka_one->set_regular_price( 'first' === $keka_w ? '321.50' : '654.25' );
	$keka_one->set_manage_stock( true );
	$keka_one->set_stock_quantity( 'first' === $keka_w ? 7 : 70 );
	$keka_one->save();
	$keka_o = wc_create_order( array( 'status' => 'processing' ) );
	$keka_o->add_product( $keka_one, 2 );
	$keka_o->set_address( array( 'first_name' => 'Ann', 'last_name' => $keka_w, 'email' => "$keka_w@keka-update.example", 'city' => 'London', 'country' => 'GB' ), 'billing' );
	$keka_o->calculate_totals();
	$keka_o->save();
	// Before 1.3.0 of the plugin the class is another one; the list is asked through the form, as a visitor does.
	echo wp_json_encode( array( 'order' => $keka_o->get_id(), 'total' => $keka_o->get_total(), 'piece' => $keka_one->get_id(), 'posts' => $keka_made ) ), "\n";
	return;
}

$wpdb->query( 'SET SESSION group_concat_max_len = 100000000' );
$keka_all = array();
foreach ( $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE post_status <> 'auto-draft' AND post_type NOT IN ('scheduled-action','oembed_cache')", ARRAY_A ) as $keka_p ) {
	$keka_at = "post:{$keka_p['ID']}:{$keka_p['post_type']}";
	foreach ( array( 'post_title', 'post_name', 'post_status', 'post_content', 'post_excerpt', 'post_date', 'post_parent', 'menu_order', 'post_author' ) as $keka_f ) {
		$keka_all[ "$keka_at:$keka_f" ] = strlen( $keka_p[ $keka_f ] ) > 90 ? md5( $keka_p[ $keka_f ] ) : $keka_p[ $keka_f ];
	}
	if ( in_array( $keka_p['post_status'], array( 'publish', 'private' ), true ) && is_post_type_viewable( $keka_p['post_type'] ) ) {
		$keka_all[ "$keka_at:address" ] = (string) wp_parse_url( get_permalink( (int) $keka_p['ID'] ), PHP_URL_PATH );
	}
}
foreach ( array( 'post' => $wpdb->postmeta, 'term' => $wpdb->termmeta, 'user' => $wpdb->usermeta ) as $keka_k => $keka_table ) {
	foreach ( $wpdb->get_results( "SELECT {$keka_k}_id AS id, meta_key AS k, MD5(GROUP_CONCAT(meta_value ORDER BY meta_value SEPARATOR '|')) AS v FROM $keka_table WHERE meta_key NOT IN ('_edit_lock','session_tokens','_edit_last','wc_last_active','_woocommerce_tracks_anon_id') GROUP BY {$keka_k}_id, meta_key" ) as $keka_r ) {
		$keka_all[ "{$keka_k}meta:{$keka_r->id}:{$keka_r->k}" ] = $keka_r->v;
	}
}
foreach ( $wpdb->get_results( "SELECT option_name AS k, option_value AS v, autoload AS a FROM {$wpdb->options} WHERE option_name NOT LIKE '%transient%' AND option_name NOT IN ('cron','rewrite_rules','recently_edited','recently_activated','auto_updater.lock','keka_dev_quiet')" ) as $keka_r ) {
	$keka_all[ "option:{$keka_r->k}" ] = strlen( $keka_r->v ) > 90 ? md5( $keka_r->v ) : $keka_r->v;
}
foreach ( $wpdb->get_results( "SELECT t.term_id, t.name, t.slug, x.taxonomy, x.description, x.parent, x.count FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} x USING (term_id)", ARRAY_A ) as $keka_r ) {
	$keka_all[ "term:{$keka_r['term_id']}:{$keka_r['taxonomy']}" ] = md5( wp_json_encode( $keka_r ) );
}
foreach ( $wpdb->get_results( "SELECT object_id, MD5(GROUP_CONCAT(term_taxonomy_id ORDER BY term_taxonomy_id)) AS v FROM {$wpdb->term_relationships} GROUP BY object_id" ) as $keka_r ) {
	$keka_all[ "relation:{$keka_r->object_id}" ] = $keka_r->v;
}
foreach ( $wpdb->get_results( "SELECT ID, MD5(CONCAT_WS('|',user_login,user_pass,user_email,display_name)) AS v FROM {$wpdb->users}" ) as $keka_r ) {
	$keka_all[ "user:{$keka_r->ID}" ] = $keka_r->v;
}
// Orders, in tables of WooCommerce's own: every row.
foreach ( array( 'wc_orders' => 'id', 'wc_orders_meta' => 'id', 'wc_order_addresses' => 'id', 'wc_order_operational_data' => 'id', 'woocommerce_order_items' => 'order_item_id', 'woocommerce_order_itemmeta' => 'meta_id', 'comments' => 'comment_ID', 'woocommerce_shipping_zones' => 'zone_id', 'woocommerce_attribute_taxonomies' => 'attribute_id', 'wc_product_meta_lookup' => 'product_id' ) as $keka_t => $keka_id ) {
	foreach ( $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}$keka_t", ARRAY_A ) as $keka_r ) {
		$keka_all[ "$keka_t:{$keka_r[ $keka_id ]}" ] = md5( wp_json_encode( $keka_r ) );
	}
}
// The people of the newsletter, wherever this version keeps them (never printed, only compared).
$keka_people = array_keys( (array) get_option( 'keka_subscribers', array() ) );
$keka_kept   = array();
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}keka_subscribers'" ) ) {
	$keka_kept = $wpdb->get_col( "SELECT email FROM {$wpdb->prefix}keka_subscribers" );
}
foreach ( array_unique( array_map( 'strtolower', array_filter( array_map( 'strval', array_merge( $keka_people, $keka_kept ) ) ) ) ) as $keka_e ) {
	$keka_all[ 'person:' . md5( $keka_e ) ] = '1';
}
foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s', DB_NAME ) ) as $keka_t ) {
	$keka_all[ "table:$keka_t" ] = '1';
}
// Photographs on the disk: names and sizes.
$keka_up = wp_get_upload_dir()['basedir'];
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $keka_up, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS ) ) as $keka_file ) {
	$keka_n = substr( $keka_file->getPathname(), strlen( $keka_up ) + 1 );
	if ( preg_match( '/\.(jpe?g|png|webp|avif|gif|mp4|webm|svg)$/i', $keka_n ) ) {
		$keka_all[ "file:$keka_n" ] = (string) $keka_file->getSize();
	}
}
echo wp_json_encode( $keka_all, JSON_INVALID_UTF8_SUBSTITUTE ), "\n";
