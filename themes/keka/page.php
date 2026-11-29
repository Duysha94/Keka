<?php
/**
 * A page: KEKA block pages draw edge to edge, ordinary pages get a reading column.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	if ( keka_is_block_page() ) :
		?>
		<main id="content" data-page="<?php echo esc_attr( get_post_field( 'post_name' ) ); ?>" class="block-page"><?php the_content(); ?></main>
		<?php
	else :
		?>
		<main id="content" data-page="page" class="text-page">
			<article <?php post_class( 'prose' ); ?>>
				<header class="coll-head"><h1 class="t-m"><?php the_title(); ?></h1></header>
				<div class="entry"><?php the_content(); ?></div>
			</article>
		</main>
		<?php
	endif;
endwhile;
get_footer();
