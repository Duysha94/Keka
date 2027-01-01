<?php
/**
 * One collection: every look (each opens full screen in the lightbox), the next collection.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$keka_id = (int) get_the_ID();
	// Behind a password: the title and the field for it, no photographs and no way to the pieces.
	$keka_locked = post_password_required();
	$keka_ids    = ! $keka_locked && function_exists( 'keka_collection_photos' ) ? keka_collection_photos( $keka_id ) : array();
	$keka_all    = function_exists( 'keka_collection_photos' ) ? \Keka\Core\Content::collections() : array();
	$keka_pos    = array_search( $keka_id, array_map( static fn( WP_Post $keka_one ): int => $keka_one->ID, array_values( $keka_all ) ), true );
	$keka_next   = $keka_all ? $keka_all[ ( (int) $keka_pos + ( false === $keka_pos ? 0 : 1 ) ) % count( $keka_all ) ] : null;
	$keka_season = (string) get_post_meta( $keka_id, 'keka_season', true );
	$keka_place  = (string) get_post_meta( $keka_id, 'keka_place', true );
	$keka_tag    = ! $keka_locked && function_exists( 'keka_collection_tag' ) ? keka_collection_tag( $keka_id ) : null;
	?>
	<main id="content" data-page="collection">
		<header class="lb-head">
			<?php
			if ( false !== $keka_pos ) :
				?>
				<p class="t-xs grey"><?php echo esc_html( keka_tf( 'coll_of', $keka_pos + 1, count( $keka_all ) ) ); ?></p><?php endif; ?>
			<h1 class="rv-line"><?php the_title(); ?></h1>
			<p class="t-xs grey"><?php echo esc_html( trim( $keka_season . ( $keka_place ? ', ' . $keka_place : '' ), ', ' ) ); ?></p>
			<div class="txt entry"><?php the_content(); ?></div>
			<?php if ( keka_shop_on() && $keka_tag instanceof WP_Term && $keka_tag->count ) : ?>
				<div class="links"><a class="link" href="<?php echo esc_url( keka_term_url( $keka_tag ) ); ?>"><?php keka_e( 'shop_coll' ); ?></a></div>
			<?php endif; ?>
		</header>
		<?php
		if ( count( $keka_ids ) > 6 ) :
			keka_script( 'lookbook' );
			?>
			<div class="looks-bar" hidden>
				<p class="t-xs"><?php echo esc_html( keka_tf( 'looks_all', count( $keka_ids ) ) ); ?></p>
				<div class="looks-view" role="group" aria-label="<?php esc_attr_e( 'How the photographs are shown', 'keka' ); ?>"><button type="button" data-view="full" aria-pressed="true"><?php keka_e( 'view_full' ); ?></button><button type="button" data-view="over" aria-pressed="false"><?php keka_e( 'view_over' ); ?></button></div>
			</div>
		<?php endif; ?>
		<div class="looks">
			<?php
			// Up to three photographs a row on a computer, two on a phone; in the overview small ones, many to a row,
			// every row still full and every photograph whole (.looks in the stylesheet).
			$keka_ars   = array_map( 'keka_ar', $keka_ids );
			$keka_wide  = keka_rows( $keka_ars, 2.1, 3 );
			$keka_phone = keka_rows( $keka_ars, 1.25, 2 );
			$keka_over  = keka_rows( $keka_ars, 7.6, 14 );
			$keka_overp = keka_rows( $keka_ars, 3.4, 7 );
			foreach ( $keka_ids as $keka_k => $keka_photo ) :
				$keka_full = wp_get_attachment_image_src( $keka_photo, 'full' );
				$keka_attr = array_merge(
					array(
						'alt'     => sprintf( '%s, look %d', get_the_title(), $keka_k + 1 ),
						'loading' => $keka_k < 2 ? 'eager' : 'lazy',
					),
					keka_sizes( ceil( 100 * $keka_wide[ $keka_k ]['part'] ) . 'vw', ceil( 100 * $keka_phone[ $keka_k ]['part'] ) . 'vw' )
				);
				?>
				<figure class="rv" style="<?php echo esc_attr( sprintf( '--w:%s;--wg:%d;--p:%s;--pg:%d;--o:%s;--og:%d;--q:%s;--qg:%d', $keka_wide[ $keka_k ]['part'], $keka_wide[ $keka_k ]['gaps'], $keka_phone[ $keka_k ]['part'], $keka_phone[ $keka_k ]['gaps'], $keka_over[ $keka_k ]['part'], $keka_over[ $keka_k ]['gaps'], $keka_overp[ $keka_k ]['part'], $keka_overp[ $keka_k ]['gaps'] ) ); ?>" data-full="<?php echo esc_url( $keka_full ? $keka_full[0] : '' ); ?>">
					<button type="button" class="ph" style="--ar:<?php echo esc_attr( (string) $keka_ars[ $keka_k ] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: look number */ __( 'Open look %d', 'keka' ), $keka_k + 1 ) ); ?>"><?php keka_the_image( $keka_photo, 'large', $keka_attr ); ?></button>
					<figcaption class="t-xs grey"><?php echo esc_html( keka_tf( 'look_n', $keka_k + 1 ) ); ?></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php if ( $keka_next && $keka_id !== $keka_next->ID ) : ?>
			<a class="lb-next" href="<?php echo esc_url( (string) get_permalink( $keka_next ) ); ?>"><span class="t-xs grey"><?php keka_e( 'next_coll' ); ?></span><span class="t-l"><?php echo esc_html( get_the_title( $keka_next ) ); ?></span></a>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
