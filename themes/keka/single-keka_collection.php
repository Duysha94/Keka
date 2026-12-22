<?php
/**
 * One collection: every look (each opens full screen in the lightbox), the next collection.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$keka_ids    = function_exists( 'keka_collection_photos' ) ? keka_collection_photos( get_the_ID() ) : array();
	$keka_all    = function_exists( 'keka_collection_photos' ) ? \Keka\Core\Content::collections() : array();
	$keka_pos    = (int) array_search( get_the_ID(), wp_list_pluck( $keka_all, 'ID' ), true );
	$keka_next   = $keka_all ? $keka_all[ ( $keka_pos + 1 ) % count( $keka_all ) ] : null;
	$keka_season = (string) get_post_meta( get_the_ID(), 'keka_season', true );
	$keka_place  = (string) get_post_meta( get_the_ID(), 'keka_place', true );
	$keka_tag    = taxonomy_exists( 'product_tag' ) ? get_term_by( 'slug', get_post_field( 'post_name' ), 'product_tag' ) : false;
	?>
	<main id="content" data-page="collection">
		<header class="lb-head">
			<?php
			if ( $keka_all ) :
				?>
				<p class="t-xs grey"><?php echo esc_html( sprintf( keka_t( 'coll_of' ), $keka_pos + 1, count( $keka_all ) ) ); ?></p><?php endif; ?>
			<h1 class="rv-line"><?php the_title(); ?></h1>
			<p class="t-xs grey"><?php echo esc_html( trim( $keka_season . ( $keka_place ? ', ' . $keka_place : '' ), ', ' ) ); ?></p>
			<div class="txt entry"><?php the_content(); ?></div>
			<?php if ( keka_shop_on() && $keka_tag instanceof WP_Term && $keka_tag->count ) : ?>
				<div class="links"><a class="link" href="<?php echo esc_url( (string) get_term_link( $keka_tag ) ); ?>"><?php keka_e( 'shop_coll' ); ?></a></div>
			<?php endif; ?>
		</header>
		<div class="looks">
			<?php
			// Up to three photographs a row on a computer, two on a phone (.looks in the stylesheet).
			$keka_ars   = array_map( 'keka_ar', $keka_ids );
			$keka_wide  = keka_rows( $keka_ars, 2.1, 3 );
			$keka_phone = keka_rows( $keka_ars, 1.25, 2 );
			foreach ( $keka_ids as $keka_k => $keka_id ) :
				$keka_full = wp_get_attachment_image_src( $keka_id, 'full' );
				$keka_attr = array_merge(
					array(
						'alt'     => sprintf( '%s, look %d', get_the_title(), $keka_k + 1 ),
						'loading' => $keka_k < 2 ? 'eager' : 'lazy',
					),
					keka_sizes( ceil( 100 * $keka_wide[ $keka_k ]['part'] ) . 'vw', ceil( 100 * $keka_phone[ $keka_k ]['part'] ) . 'vw' )
				);
				?>
				<figure class="rv" style="<?php echo esc_attr( sprintf( '--w:%s;--wg:%d;--p:%s;--pg:%d', $keka_wide[ $keka_k ]['part'], $keka_wide[ $keka_k ]['gaps'], $keka_phone[ $keka_k ]['part'], $keka_phone[ $keka_k ]['gaps'] ) ); ?>" data-full="<?php echo esc_url( $keka_full ? $keka_full[0] : '' ); ?>">
					<button type="button" class="ph" style="--ar:<?php echo esc_attr( (string) $keka_ars[ $keka_k ] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: look number */ __( 'Open look %d', 'keka' ), $keka_k + 1 ) ); ?>"><?php keka_the_image( $keka_id, 'large', $keka_attr ); ?></button>
					<figcaption class="t-xs grey"><?php echo esc_html( sprintf( keka_t( 'look_n' ), $keka_k + 1 ) ); ?></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php if ( $keka_next && get_the_ID() !== $keka_next->ID ) : ?>
			<a class="lb-next" href="<?php echo esc_url( (string) get_permalink( $keka_next ) ); ?>"><span class="t-xs grey"><?php keka_e( 'next_coll' ); ?></span><span class="t-l"><?php echo esc_html( get_the_title( $keka_next ) ); ?></span></a>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
