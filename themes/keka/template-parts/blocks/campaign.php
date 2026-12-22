<?php
/**
 * Block: three photographs of a collection with its name laid over them.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_coll = (int) $args['collection'];
$keka_ids  = array_values( array_filter( array_map( 'intval', (array) $args['images'] ) ) );
if ( ! $keka_ids && $keka_coll && function_exists( 'keka_collection_photos' ) ) {
	$keka_ids = array_slice( keka_collection_photos( $keka_coll ), 0, 3 );
}
if ( ! $keka_ids ) {
	return;
}
$keka_link = $keka_coll ? (string) get_permalink( $keka_coll ) : '';
$keka_tag  = $keka_coll && taxonomy_exists( 'product_tag' ) ? get_term_by( 'slug', get_post_field( 'post_name', $keka_coll ), 'product_tag' ) : false;
$keka_word = (string) $args['overlay'];
$keka_uid  = wp_unique_id( 'camp-' );
?>
<section class="sec" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="camp-ph">
		<div class="row">
			<?php
			// On a phone the first two share the row; the third is not shown.
			$keka_ars   = array_map( 'keka_ar', $keka_ids );
			$keka_wide  = keka_shares( $keka_ars );
			$keka_phone = keka_shares( array_slice( $keka_ars, 0, 2 ) );
			foreach ( $keka_ids as $keka_k => $keka_id ) :
				?>
				<a class="rv-up" href="<?php echo esc_url( $keka_link ? $keka_link : '#' ); ?>" aria-label="<?php echo esc_attr( (string) $args['title'] ); ?>" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', keka_sizes( $keka_wide[ $keka_k ] . 'vw', ( $keka_phone[ $keka_k ] ?? 1 ) . 'vw' ) ); ?></a>
			<?php endforeach; ?>
		</div>
		<?php if ( '' !== $keka_word ) : ?>
			<p class="camp-t" aria-hidden="true"><span class="w">
				<?php
				foreach ( mb_str_split( $keka_word ) as $keka_i => $keka_ch ) {
					printf( '<span class="ch" style="--i:%d">%s</span>', (int) $keka_i, esc_html( $keka_ch ) );
				}
				?>
			</span></p>
		<?php endif; ?>
	</div>
	<div class="cap">
		<h2 class="t-l rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) $args['title'] ); ?></h2>
		<?php
		if ( '' !== (string) $args['meta'] ) :
			?>
			<p class="t-xs grey rv"><?php echo esc_html( (string) $args['meta'] ); ?></p><?php endif; ?>
		<?php
		if ( '' !== (string) $args['text'] ) :
			?>
			<p class="rv"><?php echo esc_html( (string) $args['text'] ); ?></p><?php endif; ?>
		<div class="links rv">
			<?php
			if ( keka_shop_on() && $keka_tag instanceof WP_Term && $keka_tag->count ) :
				?>
				<a class="link" href="<?php echo esc_url( (string) get_term_link( $keka_tag ) ); ?>"><?php echo esc_html( (string) $args['shopText'] ); ?></a><?php endif; ?>
			<?php
			if ( $keka_link ) :
				?>
				<a class="link" href="<?php echo esc_url( $keka_link ); ?>"><?php echo esc_html( (string) $args['bookText'] ); ?></a><?php endif; ?>
		</div>
	</div>
</section>
