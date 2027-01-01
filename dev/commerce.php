<?php
/**
 * The stand's side of dev/commerce.js: opens the shop for the checks, answers what became of an order, and puts everything back.
 *   dev/wp eval-file dev/commerce.php up|down|stock|price|orders|order|cancel-unpaid|refund|close|open|privacy …
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.

if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	exit( "Only on a stand.\n" );
}
global $wpdb;
wp_set_current_user( (int) current( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) ) ) );
[ $do, $a, $b, $c ] = array_pad( $args, 4, '' );
$say  = static function ( $what ): void { echo wp_json_encode( $what ), "\n"; };
$was  = 'keka_commerce_was';
$sets = array(
	'woocommerce_coming_soon'                                     => 'no',
	'woocommerce_cod_settings'                                    => array( 'enabled' => 'yes', 'title' => 'Cash on delivery' ),
	'keka_dev_pay'                                                => '1',
	'woocommerce_enable_guest_checkout'                           => 'yes',
	'woocommerce_enable_myaccount_registration'                   => 'yes',
	'woocommerce_registration_generate_password'                  => 'no',
	'woocommerce_manage_stock'                                    => 'yes',
	'woocommerce_hold_stock_minutes'                              => '60',
	'woocommerce_erasure_request_removes_order_data'              => 'yes',
	'woocommerce_default_country'                                 => 'GB',
	'woocommerce_allowed_countries'                               => 'all',
	'woocommerce_ship_to_countries'                               => '',
	'woocommerce_currency'                                        => 'USD',
	'woocommerce_currency_pos'                                    => 'left',
	'woocommerce_price_num_decimals'                              => '2',
	'woocommerce_calc_taxes'                                      => 'no',
);
$read = static function ( $order ): ?array {
	if ( ! $order instanceof WC_Order ) {
		return null;
	}
	global $wpdb;
	return array(
		'id'     => $order->get_id(),
		'status' => $order->get_status(),
		'total'  => $order->get_total(),
		'email'  => $order->get_billing_email(),
		'name'   => $order->get_billing_first_name(),
		'city'   => $order->get_shipping_city(),
		'pay'    => $order->get_payment_method(),
		'user'   => $order->get_customer_id(),
		'key'    => $order->get_order_key(),
		'items'  => array_values( array_map( static fn( $i ): array => array( $i->get_variation_id() ?: $i->get_product_id(), $i->get_quantity(), $i->get_total() ), $order->get_items() ) ),
		'table'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_orders WHERE id = %d", $order->get_id() ) ),
	);
};
switch ( $do ) {
	case 'up':
		if ( false !== get_option( $was ) ) {
			exit( "An earlier run was not put back: dev/wp eval-file dev/commerce.php down\n" );
		}
		$keep = array( 'options' => array(), 'made' => array(), 'from' => gmdate( 'Y-m-d H:i:s' ) );
		foreach ( $sets as $name => $value ) {
			$keep['options'][ $name ] = get_option( $name, null );
		}
		update_option( $was, $keep, false );
		foreach ( $sets as $name => $value ) {
			update_option( $name, $value );
		}
		$zone = new WC_Shipping_Zone( 0 );
		$rate = $zone->add_shipping_method( 'flat_rate' );
		update_option( "woocommerce_flat_rate_{$rate}_settings", array( 'title' => 'Courier', 'tax_status' => 'none', 'cost' => '15.50' ) );
		$keep['rate'] = $rate;
		$size = new WC_Product_Attribute();
		$size->set_id( wc_attribute_taxonomy_id_by_name( 'pa_size' ) );
		$size->set_name( 'pa_size' );
		$size->set_options( array_map( static fn( string $s ): int => (int) get_term_by( 'slug', $s, 'pa_size' )->term_id, array( 's', 'm', 'l' ) ) );
		$size->set_visible( true );
		$size->set_variation( true );
		$coat = new WC_Product_Variable();
		$coat->set_name( 'Commerce check coat' );
		$coat->set_status( 'publish' );
		$coat->set_attributes( array( $size ) );
		$coat->save();
		$ids = array( 'coat' => $coat->get_id(), 'url' => (string) wp_parse_url( get_permalink( $coat->get_id() ), PHP_URL_PATH ) );
		foreach ( array( 's' => array( '100.10', 5 ), 'm' => array( '120.25', 1 ), 'l' => array( '80', 0 ) ) as $s => $v ) {
			$one = new WC_Product_Variation();
			$one->set_parent_id( $coat->get_id() );
			$one->set_attributes( array( 'pa_size' => $s ) );
			$one->set_regular_price( $v[0] );
			$one->set_manage_stock( true );
			$one->set_stock_quantity( $v[1] );
			$one->save();
			$ids[ $s ] = $one->get_id();
		}
		WC_Product_Variable::sync( $coat->get_id() );
		$belt = new WC_Product_Simple();
		$belt->set_name( 'Commerce check belt' );
		$belt->set_regular_price( '40' );
		$belt->set_manage_stock( true );
		$belt->set_stock_quantity( 100 );
		$belt->save();
		$ids['belt']  = $belt->get_id();
		$keep['made'] = array( $ids['coat'], $ids['s'], $ids['m'], $ids['l'], $ids['belt'] );
		update_option( $was, $keep, false );
		$ids['pages'] = array_map( static fn( string $p ): string => (string) wp_parse_url( wc_get_page_permalink( $p ), PHP_URL_PATH ), array( 'cart' => 'cart', 'checkout' => 'checkout', 'account' => 'myaccount' ) );
		$ids['mail']  = defined( 'KEKA_MAIL_DIR' ) ? KEKA_MAIL_DIR : '';
		$say( $ids );
		break;
	case 'down':
		$keep = get_option( $was );
		if ( ! is_array( $keep ) ) {
			exit( "Nothing to put back.\n" );
		}
		foreach ( wc_get_orders( array( 'limit' => -1, 'type' => 'shop_order', 'date_created' => '>=' . strtotime( $keep['from'] . ' UTC' ) ) ) as $order ) {
			$order->delete( true );
		}
		foreach ( array_reverse( $keep['made'] ) as $id ) {
			$one = wc_get_product( $id );
			$one && $one->delete( true );
		}
		if ( ! empty( $keep['rate'] ) ) {
			( new WC_Shipping_Zone( 0 ) )->delete_shipping_method( $keep['rate'] );
		}
		foreach ( get_users( array( 'search' => '*@keka-check.example', 'search_columns' => array( 'user_email' ) ) ) as $user ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $user->ID );
		}
		foreach ( $keep['options'] as $name => $value ) {
			null === $value ? delete_option( $name ) : update_option( $name, $value );
		}
		delete_option( $was );
		$say( 'put back' );
		break;
	case 'stock':
		if ( '' !== $b ) {
			wc_update_product_stock( (int) $a, (int) $b );
		}
		$one = wc_get_product( (int) $a );
		$say( array( 'stock' => $one->get_stock_quantity(), 'held' => wc_get_held_stock_quantity( $one ) ) );
		break;
	case 'price':
		$one = wc_get_product( (int) $a );
		$one->set_regular_price( $b );
		$one->save();
		$say( $one->get_price() );
		break;
	case 'orders':
		$say( array_map( $read, wc_get_orders( array( 'limit' => 50, 'type' => 'shop_order', 'billing_email' => $a ) ) ) );
		break;
	case 'order':
		$say( $read( wc_get_order( (int) $a ) ) );
		break;
	case 'cancel-unpaid':
		// The order has waited longer than the shop holds pieces for.
		$wpdb->update( $wpdb->prefix . 'wc_orders', array( 'date_created_gmt' => gmdate( 'Y-m-d H:i:s', time() - 7200 ), 'date_updated_gmt' => gmdate( 'Y-m-d H:i:s', time() - 7200 ) ), array( 'id' => (int) $a ) );
		wp_cache_flush();
		wc_cancel_unpaid_orders();
		$say( $read( wc_get_order( (int) $a ) ) );
		break;
	case 'refund':
		$order = wc_get_order( (int) $a );
		$lines = array();
		foreach ( $order->get_items() as $id => $item ) {
			$lines[ $id ] = array( 'qty' => $item->get_quantity(), 'refund_total' => $item->get_total() );
		}
		$back = wc_create_refund( array( 'order_id' => $order->get_id(), 'amount' => $order->get_total(), 'line_items' => $lines, 'refund_payment' => true, 'restock_items' => true ) );
		$say( is_wp_error( $back ) ? $back->get_error_message() : $read( wc_get_order( $order->get_id() ) ) );
		break;
	case 'open':
	case 'close':
		Keka\Core\Shop::set_open( 'open' === $do );
		$say( Keka\Core\Shop::open() );
		break;
	case 'privacy':
		$all = array( 'told' => array() );
		foreach ( apply_filters( 'wp_privacy_personal_data_exporters', array() ) as $one ) {
			foreach ( call_user_func( $one['callback'], $a, 1 )['data'] ?? array() as $group ) {
				$all['told'][] = $group['group_id'];
			}
		}
		foreach ( apply_filters( 'wp_privacy_personal_data_erasers', array() ) as $one ) {
			call_user_func( $one['callback'], $a, 1 );
		}
		$all['order'] = $read( wc_get_order( (int) $b ) );
		$say( $all );
		break;
	default:
		exit( "up, down, stock, price, orders, order, cancel-unpaid, refund, open, close or privacy\n" );
}
