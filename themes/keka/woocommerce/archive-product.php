<?php
/**
 * The shop and its categories. The Shop page is built in the editor: its blocks are drawn here,
 * and its "Shop: pieces and filters" block draws the pieces. Categories and tags use that same block.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
$keka_page  = wc_get_page_id( 'shop' );
$keka_attrs = keka_block_attrs( $keka_page, 'shopgrid' );
?>
<main id="content" data-page="shop">
	<?php
	if ( is_shop() && null !== $keka_attrs ) {
		echo keka_page_blocks( $keka_page ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
	} else {
		keka_block( 'shopgrid', (array) $keka_attrs );
	}
	?>
</main>
<?php
get_footer();
