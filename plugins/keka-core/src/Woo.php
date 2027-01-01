<?php
/**
 * WooCommerce and KEKA: which versions go together.
 *
 * KEKA holds no copies of WooCommerce's files. The bag, checkout, account, order pages and letters are WooCommerce's
 * own and change with its updates; the shop and the page of a piece are drawn through its hooks. What is left to know
 * after an update is whether the two have been tried together, and that is said here.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce.
 */
final class Woo {

	/**
	 * Features of WooCommerce KEKA was tried with. One that a version does not know is passed over by WooCommerce.
	 */
	private const FEATURES = array(
		'custom_order_tables',
		'cart_checkout_blocks',
		'hpos_datastore_caching',
		'product_instance_caching',
		'customer_stock_notifications',
		'order_withdrawal',
	);

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'before_woocommerce_init', array( self::class, 'declare_features' ) );
	}

	/**
	 * Tell WooCommerce that KEKA works with its current storage of orders, its bag and checkout blocks and the rest.
	 */
	public static function declare_features(): void {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}
		foreach ( self::FEATURES as $feature ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( $feature, FILE, true );
		}
	}

	/**
	 * How the installed WooCommerce stands to the versions in the plugin's header.
	 *
	 * @return array{now: string, needs: string, tried: string, state: 'old'|'data'|'newer'|'ok'}
	 */
	public static function versions(): array {
		$head  = get_file_data(
			FILE,
			array(
				'needs' => 'WC requires at least',
				'tried' => 'WC tested up to',
			)
		);
		$now   = defined( 'WC_VERSION' ) ? (string) WC_VERSION : '0';
		$state = 'ok';
		if ( version_compare( $now, $head['needs'], '<' ) ) {
			$state = 'old';
		} elseif ( class_exists( 'WC_Install' ) && \WC_Install::needs_db_update() ) {
			$state = 'data';
		} elseif ( version_compare( implode( '.', array_slice( explode( '.', $now ), 0, 2 ) ), $head['tried'], '>' ) ) {
			$state = 'newer';
		}
		return array(
			'now'   => $now,
			'needs' => $head['needs'],
			'tried' => $head['tried'],
			'state' => $state,
		);
	}
}
