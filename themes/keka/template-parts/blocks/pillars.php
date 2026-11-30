<?php
/**
 * Block: a photograph beside numbered points.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_rows = class_exists( '\Keka\Core\Blocks' ) ? \Keka\Core\Blocks::rows( (string) $args['rows'] ) : array();
$keka_img  = (int) $args['image'];
if ( ! $keka_rows && ! $keka_img ) {
	return;
}
$keka_uid = wp_unique_id( 'pillars-' );
?>
<section class="sec pillars" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="sec-row"><h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) $args['title'] ); ?></h2><span class="t-xs grey rv"><?php echo esc_html( (string) $args['label'] ); ?></span></div>
	<div class="pillars-in">
		<?php if ( $keka_img ) : ?>
			<figure class="pillars-ph rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_img ) ); ?>"><?php keka_the_image( $keka_img, 'large' ); ?></figure>
		<?php endif; ?>
		<ol class="pillars-list" data-stagger>
			<?php foreach ( $keka_rows as $keka_i => $keka_r ) : ?>
				<li class="rv"><span class="n t-xs grey"><?php echo esc_html( sprintf( '%02d', $keka_i + 1 ) ); ?></span><h3 class="t-m"><?php echo esc_html( (string) ( $keka_r[0] ?? '' ) ); ?></h3><p><?php echo esc_html( (string) ( $keka_r[1] ?? '' ) ); ?></p></li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
