<?php
/**
 * One collection: every look, a full-screen viewer, the next collection.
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
				<p class="t-xs grey"><?php echo esc_html( sprintf( /* translators: 1: position, 2: total */ __( 'Collection %1$02d / %2$02d', 'keka' ), $keka_pos + 1, count( $keka_all ) ) ); ?></p><?php endif; ?>
			<h1 class="rv-line"><?php the_title(); ?></h1>
			<p class="t-xs grey"><?php echo esc_html( trim( $keka_season . ( $keka_place ? ', ' . $keka_place : '' ), ', ' ) ); ?></p>
			<div class="txt entry"><?php the_content(); ?></div>
			<?php if ( keka_shop_on() && $keka_tag instanceof WP_Term && $keka_tag->count ) : ?>
				<div class="links"><a class="link" href="<?php echo esc_url( (string) get_term_link( $keka_tag ) ); ?>"><?php esc_html_e( 'Shop the collection', 'keka' ); ?></a></div>
			<?php endif; ?>
		</header>
		<div class="looks">
			<?php foreach ( $keka_ids as $keka_k => $keka_id ) : ?>
				<?php $keka_full = wp_get_attachment_image_src( $keka_id, 'full' ); ?>
				<figure class="rv" style="--d:<?php echo esc_attr( (string) ( ( $keka_k % 3 ) * 0.09 ) ); ?>s" data-k="<?php echo esc_attr( (string) $keka_k ); ?>" data-full="<?php echo esc_url( $keka_full ? $keka_full[0] : '' ); ?>">
					<button type="button" class="ph" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: look number */ __( 'Open look %d', 'keka' ), $keka_k + 1 ) ); ?>"><?php keka_the_image( $keka_id, 'large', array( 'alt' => sprintf( '%s, look %d', get_the_title(), $keka_k + 1 ) ) ); ?></button>
					<figcaption class="t-xs grey"><?php echo esc_html( sprintf( /* translators: %02d: look number */ __( 'Look %02d', 'keka' ), $keka_k + 1 ) ); ?></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php if ( $keka_next && get_the_ID() !== $keka_next->ID ) : ?>
			<a class="lb-next" href="<?php echo esc_url( (string) get_permalink( $keka_next ) ); ?>"><span class="t-xs grey"><?php esc_html_e( 'Next collection', 'keka' ); ?></span><span class="t-l"><?php echo esc_html( get_the_title( $keka_next ) ); ?></span></a>
		<?php endif; ?>
	</main>
	<dialog id="viewer" aria-label="<?php esc_attr_e( 'Look', 'keka' ); ?>">
		<button type="button" class="dlg-close" data-close><?php esc_html_e( 'Close', 'keka' ); ?></button>
		<div class="dlg-body"><figure><img class="js-vimg" src="<?php echo esc_url( $keka_ids ? (string) wp_get_attachment_image_url( $keka_ids[0], 'full' ) : '' ); ?>" alt=""></figure><div class="v-bar"><button type="button" class="js-vprev"><?php esc_html_e( 'Previous', 'keka' ); ?></button><p class="t-xs js-vat"></p><button type="button" class="js-vnext"><?php esc_html_e( 'Next', 'keka' ); ?></button></div></div>
	</dialog>
	<?php
endwhile;
get_footer();
