<?php
/**
 * Block: the designer, a portrait and a quote.
 *
 * @package Keka
 * @var array{image: int, label: string, name: string, text: string, moreLabel: string, more: string, linkText: string, linkUrl: string, quoteLabel: string, quote: string, author: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_img = $args['image'];
$keka_uid = wp_unique_id( 'designer-' );
$keka_q   = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "\n", $args['quote'] ) ) ) );
?>
<section class="sec designer" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="designer-in">
		<?php if ( $keka_img ) : ?>
			<figure class="designer-ph rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_img ) ); ?>"><?php keka_the_image( $keka_img, 'large', keka_sizes( 'min(46vw, calc(84vh * ' . keka_ar( $keka_img ) . '))', 'min(92.5vw, calc(84vh * ' . keka_ar( $keka_img ) . '))', 899 ) ); ?></figure>
		<?php endif; ?>
		<div class="designer-txt">
			<?php if ( '' !== $args['label'] ) : ?>
				<p class="t-xs grey rv"><?php echo esc_html( $args['label'] ); ?></p>
			<?php endif; ?>
			<h2 class="t-l rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( $args['name'] ); ?></h2>
			<?php if ( '' !== $args['text'] ) : ?>
				<div class="body rv"><?php echo wp_kses_post( wpautop( $args['text'] ) ); ?></div>
			<?php endif; ?>
			<?php if ( '' !== $args['more'] ) : ?>
				<div class="more rv">
					<?php if ( '' !== $args['moreLabel'] ) : ?>
						<p class="t-xs"><?php echo esc_html( $args['moreLabel'] ); ?></p>
					<?php endif; ?>
					<?php echo wp_kses_post( wpautop( $args['more'] ) ); ?>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $args['linkUrl'] && '' !== $args['linkText'] ) : ?>
				<p class="rv"><a class="link" href="<?php echo esc_url( $args['linkUrl'] ); ?>"<?php echo str_starts_with( $args['linkUrl'], home_url() ) || str_starts_with( $args['linkUrl'], '/' ) ? '' : ' target="_blank" rel="noopener"'; ?>><?php echo esc_html( $args['linkText'] ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( $keka_q ) : ?>
		<figure class="designer-q">
			<?php if ( '' !== $args['quoteLabel'] ) : ?>
				<p class="t-xs grey rv"><?php echo esc_html( $args['quoteLabel'] ); ?></p>
			<?php endif; ?>
			<blockquote class="rv">
				<?php foreach ( $keka_q as $keka_p ) : ?>
					<p><?php echo esc_html( $keka_p ); ?></p>
				<?php endforeach; ?>
			</blockquote>
			<?php if ( '' !== $args['author'] ) : ?>
				<figcaption class="t-xs rv"><?php echo esc_html( $args['author'] ); ?></figcaption>
			<?php endif; ?>
		</figure>
	<?php endif; ?>
</section>
