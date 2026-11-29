<?php
/**
 * News: every story a full-screen card laid over the last.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
$keka_page = (int) get_option( 'page_for_posts' );
?>
<main id="content" data-page="news" class="news-page">
	<header class="coll-head">
		<h1 class="t-m"><?php echo esc_html( $keka_page ? get_the_title( $keka_page ) : __( 'News', 'keka' ) ); ?></h1>
		<p class="t-xs grey"><?php esc_html_e( 'From the runway', 'keka' ); ?></p>
	</header>
	<?php if ( have_posts() ) : ?>
		<ol class="stack"><?php keka_news_cards( $GLOBALS['wp_query']->posts ); ?></ol>
		<?php get_template_part( 'template-parts/pagination' ); ?>
	<?php else : ?>
		<p class="cap grey"><?php esc_html_e( 'No news yet.', 'keka' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
