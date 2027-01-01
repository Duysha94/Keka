<?php
/**
 * Fallback for lists (categories, search, dates): the stories as cards.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="content" data-page="list" class="list-page">
	<header class="coll-head">
		<h1 class="t-m"><?php echo esc_html( wp_strip_all_tags( is_search() ? keka_tf( 'search', get_search_query( false ) ) : get_the_archive_title() ) ); ?></h1>
		<?php
		if ( is_search() ) {
			keka_search_form();
		}
		?>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="news-grid">
			<?php
			$keka_first = true;
			while ( have_posts() ) :
				the_post();
				$keka_post = get_post();
				if ( $keka_post ) {
					keka_news_card( $keka_post, '50vw', $keka_first );
					$keka_first = false;
				}
			endwhile;
			?>
		</div>
		<?php keka_pager(); ?>
	<?php else : ?>
		<div class="cap">
			<p><?php keka_e( is_search() ? 'not_found' : 'nothing' ); ?></p>
			<?php keka_ways_on(); ?>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
