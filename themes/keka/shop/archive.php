<?php
/**
 * The shop and its categories. The Shop page is built in the editor: its blocks are drawn here,
 * and its "Shop: pieces and filters" block draws the pieces. Categories and tags use that same block.
 *
 * The theme's own page, not a copy of WooCommerce's archive-product.php: WooCommerce is asked for it through
 * its filter (keka_shop_templates()), and its hooks are called where its extensions expect them.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header( 'shop' );
$keka_page  = wc_get_page_id( 'shop' );
$keka_attrs = keka_block_attrs( $keka_page, 'shopgrid' );
?>
<main id="content" data-page="shop">
	<?php
	do_action( 'woocommerce_before_main_content' );
	if ( is_shop() && null !== $keka_attrs ) {
		echo keka_page_blocks( $keka_page ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
	} else {
		keka_block( 'shopgrid', (array) $keka_attrs );
	}
	do_action( 'woocommerce_after_main_content' );
	?>
</main>
<?php
do_action( 'woocommerce_sidebar' );
get_footer( 'shop' );
