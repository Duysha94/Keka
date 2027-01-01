<?php
/**
 * Block: what visitors see on the shop pages while the shop is closed.
 *
 * @package Keka
 * @var array{image: int, label: string, title: string, text: string, newsletter: bool, linkText: string, linkUrl: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_img  = $args['image'];
$keka_link = '' !== $args['linkUrl'] ? $args['linkUrl'] : (string) get_post_type_archive_link( 'keka_collection' );
$keka_uid  = wp_unique_id( 'soon-' );
?>
<section class="soon<?php echo $keka_img ? '' : ' no-ph'; ?>" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<?php if ( $keka_img ) : ?>
		<figure class="soon-ph rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_img ) ); ?>">
			<?php
			keka_the_image(
				$keka_img,
				'large',
				array_merge(
					array(
						'loading'       => 'eager',
						'fetchpriority' => 'high',
					),
					keka_sizes( 'min(50vw, calc((100vh - 170px) * ' . keka_ar( $keka_img ) . '))', 'min(100vw, calc(52vh * ' . keka_ar( $keka_img ) . '))', 899 )
				)
			);
			?>
		</figure>
	<?php endif; ?>
	<div class="soon-txt">
		<?php if ( '' !== $args['label'] ) : ?>
			<p class="t-xs grey rv"><?php echo esc_html( $args['label'] ); ?></p>
		<?php endif; ?>
		<h1 class="soon-t rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( '' !== $args['text'] ) : ?>
			<div class="body rv"><?php echo wp_kses_post( wpautop( $args['text'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( $args['newsletter'] ) : ?>
			<div class="rv"><?php keka_newsletter_form( $keka_uid ); ?></div>
		<?php endif; ?>
		<?php if ( $keka_link && '' !== $args['linkText'] ) : ?>
			<p class="rv"><a class="link" href="<?php echo esc_url( $keka_link ); ?>"><?php echo esc_html( $args['linkText'] ); ?></a></p>
		<?php endif; ?>
	</div>
</section>
