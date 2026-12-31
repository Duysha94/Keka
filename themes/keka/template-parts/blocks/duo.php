<?php
/**
 * Block: two photographs set off-beat, with a caption.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_coll = (int) $args['collection'];
$keka_ids  = array_values( array_filter( array_map( 'intval', (array) $args['images'] ) ) );
if ( ! $keka_ids && $keka_coll && function_exists( 'keka_collection_photos' ) ) {
	$keka_ids = array_slice( keka_collection_photos( $keka_coll ), 0, 2 );
}
if ( ! $keka_ids ) {
	return;
}
$keka_link = $keka_coll ? (string) get_permalink( $keka_coll ) : '';
$keka_tag  = $keka_coll && function_exists( 'keka_collection_tag' ) ? keka_collection_tag( $keka_coll ) : null;
// Without a collection the photographs lead nowhere: they are plain frames, not links.
$keka_open = $keka_link ? 'a href="' . esc_url( $keka_link ) . '" aria-label="' . esc_attr( (string) ( $args['title'] ? $args['title'] : get_the_title( $keka_coll ) ) ) . '"' : 'span';
$keka_end  = $keka_link ? 'a' : 'span';
$keka_uid  = wp_unique_id( 'duo-' );
?>
<section class="sec" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="duo stagger">
		<?php foreach ( array_slice( $keka_ids, 0, 2 ) as $keka_k => $keka_id ) : ?>
			<<?php echo $keka_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> class="drift rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', $keka_k ? keka_sizes( '36vw', '42vw' ) : keka_sizes( '44vw', '50vw' ) ); ?></<?php echo esc_attr( $keka_end ); ?>>
		<?php endforeach; ?>
	</div>
	<div class="cap">
		<h2 class="t-l rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) ( $args['title'] ? $args['title'] : ( $keka_coll ? get_the_title( $keka_coll ) : '' ) ) ); ?></h2>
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
