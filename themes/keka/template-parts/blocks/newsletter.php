<?php
/**
 * Block: black band, a line that runs with the scroll, the sign-up.
 *
 * @package Keka
 * @var array{title: string, text: string, words: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_words = array_filter( array_map( 'trim', explode( '/', $args['words'] ) ) );
$keka_uid   = wp_unique_id( 'band-' );
?>
<section class="band" data-dark aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<?php if ( $keka_words ) : ?>
		<div class="marq" aria-hidden="true"><div class="marq-in">
			<?php
			for ( $keka_r = 0; $keka_r < 4; $keka_r++ ) {
				foreach ( $keka_words as $keka_w ) {
					echo '<span>' . esc_html( $keka_w ) . '</span><i>/</i>';
				}
			}
			?>
		</div></div>
	<?php endif; ?>
	<div class="band-in">
		<h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
		<?php
		if ( '' !== $args['text'] ) :
			?>
			<p class="rv"><?php echo esc_html( $args['text'] ); ?></p><?php endif; ?>
		<div class="rv"><?php keka_newsletter_form( $keka_uid ); ?></div>
	</div>
</section>
