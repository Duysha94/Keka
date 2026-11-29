<?php
/**
 * Block: black band, a line that runs with the scroll, the sign-up.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_words = array_filter( array_map( 'trim', explode( '/', (string) $args['words'] ) ) );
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
	<div class="band-in" data-stagger>
		<h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) $args['title'] ); ?></h2>
		<?php
		if ( '' !== (string) $args['text'] ) :
			?>
			<p class="rv"><?php echo esc_html( (string) $args['text'] ); ?></p><?php endif; ?>
		<div class="rv"><?php keka_newsletter_form( $keka_uid ); ?></div>
	</div>
</section>
