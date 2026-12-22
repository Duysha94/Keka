<?php
/**
 * Block: a photograph grows while four words move to the corners.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_img   = (int) $args['image'];
$keka_split = preg_split( '/\s+/', trim( (string) $args['words'] ) );
$keka_words = array_slice( array_pad( is_array( $keka_split ) ? $keka_split : array(), 4, '' ), 0, 4 );
if ( ! $keka_img ) {
	return;
}
?>
<section class="zoom" aria-label="<?php echo esc_attr( (string) ( $args['quote'] ? $args['quote'] : $args['words'] ) ); ?>">
	<div class="zoom-stage">
		<figure class="z-fig" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_img ) ); ?>"><?php keka_the_image( $keka_img, 'large', array_merge( array( 'alt' => '' ), keka_sizes( 'min(90vw, calc(76vh * ' . keka_ar( $keka_img ) . '))', 'min(90vw, calc(50vh * ' . keka_ar( $keka_img ) . '))', 819 ) ) ); ?></figure>
		<?php foreach ( $keka_words as $keka_w ) : ?>
			<p class="z-word" aria-hidden="true"><?php echo esc_html( $keka_w ); ?></p>
		<?php endforeach; ?>
		<?php
		if ( '' !== (string) $args['quote'] ) :
			?>
			<p class="z-quote t-xs"><?php echo esc_html( (string) $args['quote'] ); ?></p><?php endif; ?>
	</div>
</section>
