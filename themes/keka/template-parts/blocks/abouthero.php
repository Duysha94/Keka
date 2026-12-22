<?php
/**
 * Block: one photograph, whole, and the statement under it.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_img = (int) $args['image'];
?>
<?php if ( $keka_img ) : ?>
	<div class="about-hero">
	<?php
	keka_the_image(
		$keka_img,
		'full',
		array(
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'sizes'         => 'min(100vw, calc((100vh - 60px) * ' . keka_ar( $keka_img ) . '))',
		)
	);
	?>
							</div>
<?php endif; ?>
<section class="about-text<?php echo $keka_img ? '' : ' no-hero'; ?>">
	<h1 class="t-m"><?php echo esc_html( (string) $args['title'] ); ?></h1>
	<?php
	if ( '' !== (string) $args['statement'] ) :
		?>
		<p class="state"><?php echo esc_html( (string) $args['statement'] ); ?></p><?php endif; ?>
</section>
