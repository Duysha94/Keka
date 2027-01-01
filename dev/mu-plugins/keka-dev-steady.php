<?php
/**
 * Plugin Name: KEKA dev: the same page each time
 * Description: Only for stands compared with dev/visual.js. WooCommerce shows related pieces in a random order; here the order stands still.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_product_related_posts_shuffle', '__return_false' );
add_filter(
	'woocommerce_output_related_products_args',
	static function ( array $args ): array {
		$args['orderby'] = 'id';
		return $args;
	},
	99
);
