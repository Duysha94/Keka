<?php
/**
 * News: the News page as it is built in the editor (its News block draws the stories of this page),
 * or, without one, every story as a card laid over the last.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
$keka_page   = (int) get_option( 'page_for_posts' );
$keka_blocks = $keka_page && has_block( 'keka/newslist', $keka_page ) ? keka_page_blocks( $keka_page ) : '';
?>
<main id="content" data-page="news" class="news-page">
	<?php
	if ( '' !== $keka_blocks ) {
		echo $keka_blocks; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
	} else {
		keka_block( 'newslist', array( 'title' => $keka_page ? get_the_title( $keka_page ) : 'News' ) );
	}
	?>
</main>
<?php
get_footer();
