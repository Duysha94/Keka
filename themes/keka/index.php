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
		<h1 class="t-m"><?php echo esc_html( wp_strip_all_tags( is_search() ? sprintf( keka_t( 'search' ), get_search_query() ) : get_the_archive_title() ) ); ?></h1>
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
		<?php keka_pager(); ?>
	<?php else : ?>
		<p class="cap grey"><?php keka_e( 'nothing' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
