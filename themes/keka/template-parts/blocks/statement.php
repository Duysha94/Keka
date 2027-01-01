<?php
/**
 * Block: a large statement on a black band, with links.
 *
 * @package Keka
 * @var array{label: string, title: string, text: string, links: string, note: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_links = class_exists( '\Keka\Core\Blocks' ) ? \Keka\Core\Blocks::rows( $args['links'] ) : array();
$keka_uid   = wp_unique_id( 'statement-' );
?>
<section class="statement" data-dark aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="statement-in">
		<?php if ( '' !== $args['label'] ) : ?>
			<p class="t-xs rv"><?php echo esc_html( $args['label'] ); ?></p>
		<?php endif; ?>
		<h2 class="statement-t rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
		<?php if ( '' !== $args['text'] ) : ?>
			<p class="statement-x rv"><?php echo esc_html( $args['text'] ); ?></p>
		<?php endif; ?>
		<?php if ( $keka_links ) : ?>
			<p class="links rv">
				<?php
				foreach ( $keka_links as $keka_l ) :
					$keka_href = (string) ( $keka_l[1] ?? '' );
					if ( '' === $keka_href ) {
						continue;
					}
					$keka_out = ! str_starts_with( $keka_href, '/' ) && ! str_starts_with( $keka_href, home_url() );
					?>
					<a class="link" href="<?php echo esc_url( $keka_href ); ?>"<?php echo $keka_out ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( (string) $keka_l[0] ); ?></a>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>
		<?php if ( '' !== $args['note'] ) : ?>
			<p class="statement-n t-xs rv"><?php echo esc_html( $args['note'] ); ?></p>
		<?php endif; ?>
	</div>
</section>
