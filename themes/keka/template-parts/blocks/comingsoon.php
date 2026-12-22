<?php
/**
 * Block: what visitors see on the shop pages while the shop is closed.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_img  = (int) $args['image'];
$keka_link = '' !== (string) $args['linkUrl'] ? (string) $args['linkUrl'] : (string) get_post_type_archive_link( 'keka_collection' );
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
		<?php if ( '' !== (string) $args['label'] ) : ?>
			<p class="t-xs grey rv"><?php echo esc_html( (string) $args['label'] ); ?></p>
		<?php endif; ?>
		<h1 class="soon-t rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) $args['title'] ); ?></h1>
		<?php if ( '' !== (string) $args['text'] ) : ?>
			<div class="body rv"><?php echo wp_kses_post( wpautop( (string) $args['text'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( $args['newsletter'] ) : ?>
			<div class="rv"><?php keka_newsletter_form( $keka_uid ); ?></div>
		<?php endif; ?>
		<?php if ( $keka_link && '' !== (string) $args['linkText'] ) : ?>
			<p class="rv"><a class="link" href="<?php echo esc_url( $keka_link ); ?>"><?php echo esc_html( (string) $args['linkText'] ); ?></a></p>
		<?php endif; ?>
	</div>
</section>
