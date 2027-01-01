<?php
/**
 * Block: one photograph, whole, and the statement under it.
 *
 * @package Keka
 * @var array{image: int, title: string, statement: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_img = $args['image'];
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
	<h1 class="t-m"><?php echo esc_html( $args['title'] ); ?></h1>
	<?php
	if ( '' !== $args['statement'] ) :
		?>
		<p class="state"><?php echo esc_html( $args['statement'] ); ?></p><?php endif; ?>
</section>
