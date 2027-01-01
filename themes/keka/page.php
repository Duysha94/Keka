<?php
/**
 * A page. Pages built from KEKA blocks draw edge to edge; the bag, checkout and account pages
 * get a wide column for WooCommerce; ordinary text pages (terms, privacy) get a reading column.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
$keka_wc = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
while ( have_posts() ) :
	the_post();
	if ( $keka_wc ) :
		?>
		<main id="content" data-page="<?php echo esc_attr( is_cart() ? 'cart' : ( is_checkout() ? 'checkout' : 'account' ) ); ?>" class="wc-page">
			<header class="lb-head wc-head"><h1><?php the_title(); ?></h1></header>
			<div class="wc-body"><?php the_content(); ?></div>
		</main>
		<?php
	elseif ( keka_is_block_page() ) :
		?>
		<main id="content" data-page="<?php echo esc_attr( get_post_field( 'post_name' ) ); ?>" class="block-page"><?php the_content(); ?></main>
		<?php
	else :
		?>
		<main id="content" data-page="page" class="text-page">
			<article <?php post_class( 'prose' ); ?>>
				<header class="lb-head"><h1><?php the_title(); ?></h1></header>
				<div class="entry"><?php the_content(); ?></div>
			</article>
		</main>
		<?php
	endif;
endwhile;
get_footer();
