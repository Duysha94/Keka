<?php
/**
 * Plugin Name: KEKA dev: a pretended bank
 * Description: Only for stands. A way to pay that works as real payment services do: the buyer goes to a page of the bank, the bank
 * tells the shop by itself (a signed call, sometimes twice, sometimes before the buyer is back), the buyer returns. No money, no
 * address outside the stand. dev/commerce.js puts it in place and takes it away.
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.

defined( 'ABSPATH' ) || exit;

const KEKA_DEV_BANK_KEY = 'a key of the stand, not a secret';

add_action( 'plugins_loaded', static function (): void {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}
	class Keka_Dev_Pay extends WC_Payment_Gateway {
		public function __construct() {
			$this->id                 = 'keka_dev_pay';
			$this->method_title       = 'Pretended bank';
			$this->method_description = 'For stands.';
			$this->title              = 'Card (test)';
			$this->supports           = array( 'products', 'refunds' );
			$this->enabled            = get_option( 'keka_dev_pay' ) ? 'yes' : 'no';
			add_action( 'woocommerce_api_keka_dev_pay', array( $this, 'told' ) );
		}
		/** The buyer leaves for the bank; the order waits. */
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			$order->update_status( 'pending', 'Gone to the bank.' );
			return array( 'result' => 'success', 'redirect' => add_query_arg( array( 'keka-bank' => $order_id, 'key' => $order->get_order_key() ), home_url( '/' ) ) );
		}
		public function process_refund( $order_id, $amount = null, $reason = '' ) {
			wc_get_order( $order_id )->add_order_note( "The bank gave back $amount." );
			return true;
		}
		public static function sign( int $id, string $what ): string {
			return hash_hmac( 'sha256', "$id $what", KEKA_DEV_BANK_KEY );
		}
		/** The bank calls the shop. */
		public function told(): void {
			$id   = absint( $_GET['order'] ?? 0 );
			$what = sanitize_key( $_GET['what'] ?? '' );
			if ( ! hash_equals( self::sign( $id, $what ), (string) ( $_GET['sign'] ?? '' ) ) ) {
				wp_die( 'no', '', array( 'response' => 403 ) );
			}
			$order = wc_get_order( $id );
			if ( 'paid' === $what && $order && ! $order->is_paid() ) {
				$order->payment_complete( "bank-$id" );
			} elseif ( 'failed' === $what && $order && $order->needs_payment() ) {
				$order->update_status( 'failed', 'The bank refused.' );
			}
			wp_die( 'ok', '', array( 'response' => 200 ) );
		}
	}
	add_filter( 'woocommerce_payment_gateways', static fn( array $all ): array => array( ...$all, 'Keka_Dev_Pay' ) );
}, 20 );

// The checkout built of blocks asks each way to pay for a script of its own.
add_action( 'woocommerce_blocks_payment_method_type_registration', static function ( $registry ): void {
	$registry->register( new class() extends Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
		protected $name = 'keka_dev_pay';
		public function initialize() {}
		public function is_active() {
			return (bool) get_option( 'keka_dev_pay' );
		}
		public function get_payment_method_script_handles() {
			wp_register_script( 'keka-dev-pay', false, array( 'wc-blocks-registry', 'wp-element' ), '1', true );
			wp_add_inline_script( 'keka-dev-pay', "(function(e){wc.wcBlocksRegistry.registerPaymentMethod({name:'keka_dev_pay',label:'Card (test)',ariaLabel:'Card (test)',content:e('p',null,'You pay on the page of the bank.'),edit:e('p'),canMakePayment:function(){return true},supports:{features:['products']}})})(wp.element.createElement);" );
			return array( 'keka-dev-pay' );
		}
	} );
} );

// The page of the bank.
add_action( 'template_redirect', static function (): void {
	$id    = absint( $_GET['keka-bank'] ?? 0 );
	$order = $id ? wc_get_order( $id ) : null;
	if ( ! $order || ! hash_equals( $order->get_order_key(), (string) ( $_GET['key'] ?? '' ) ) ) {
		return;
	}
	$call = static fn( string $what ): string => add_query_arg( array( 'wc-api' => 'keka_dev_pay', 'order' => $id, 'what' => $what, 'sign' => Keka_Dev_Pay::sign( $id, $what ) ), home_url( '/' ) );
	nocache_headers();
	printf( '<!doctype html><title>Bank</title><p id="sum">%s</p><a id="paid" href="%s" data-call="%s">Pay</a> <a id="failed" href="%s" data-call="%s">Refuse</a> <a id="back" href="%s">Back to the shop</a>',
		esc_html( $order->get_total() ), esc_url( $order->get_checkout_order_received_url() ), esc_url( $call( 'paid' ) ), esc_url( $order->get_checkout_payment_url() ), esc_url( $call( 'failed' ) ), esc_url( $order->get_cancel_order_url_raw() ) );
	exit;
}, 0 );
