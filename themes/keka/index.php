<?php
/**
 * Fallback for lists (categories, search, dates): the stories as cards.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="content" data-page="list" class="list-page">
	<header class="coll-head">
		<h1 class="t-m"><?php echo esc_html( wp_strip_all_tags( is_search() ? sprintf( /* translators: %s: search terms */ __( 'Search: %s', 'keka' ), get_search_query() ) : get_the_archive_title() ) ); ?></h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="news-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				keka_news_card( get_post() );
			endwhile;
			?>
		</div>
		<?php get_template_part( 'template-parts/pagination' ); ?>
	<?php else : ?>
		<p class="cap grey"><?php esc_html_e( 'Nothing here yet.', 'keka' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
