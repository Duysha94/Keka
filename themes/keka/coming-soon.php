<?php
/**
 * Coming soon: what visitors see on the shop pages while the store is closed
 * (WooCommerce → Settings → Site visibility). The words and the photograph are the
 * Coming soon page's, edited in the editor like any page.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
$keka_soon   = class_exists( '\Keka\Core\Shop' ) ? \Keka\Core\Shop::page_id() : 0;
$keka_blocks = keka_page_blocks( $keka_soon );
?>
<main id="content" data-page="coming-soon" class="block-page">
	<?php
	if ( '' !== $keka_blocks ) {
		echo $keka_blocks; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
	} else {
		keka_block( 'comingsoon' );
	}
	?>
</main>
<?php
get_footer();
