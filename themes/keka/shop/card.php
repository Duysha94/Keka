<?php
/**
 * A piece in a list WooCommerce draws itself (its shortcodes, cross-sells): the theme's card in the list's item.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
global $product;
if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
	return;
}
?>
<li><?php keka_pcard( $product ); ?></li>
