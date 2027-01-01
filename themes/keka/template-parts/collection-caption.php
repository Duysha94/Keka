<?php
/**
 * Words under the photographs of a collection: its name, season, a few lines, the way to its pieces and to its lookbook.
 * Shared by the blocks "Collection campaign" and "Two photographs".
 *
 * @package Keka
 * @var array{uid: string, title: string, meta: string, text: string, shopText: string, bookText: string, collection: int, link: string} $args What the block gives.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_tag = $args['collection'] && function_exists( 'keka_collection_tag' ) ? keka_collection_tag( $args['collection'] ) : null;
?>
<div class="cap">
	<h2 class="t-l rv-line" id="<?php echo esc_attr( $args['uid'] ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
	<?php if ( '' !== $args['meta'] ) : ?>
		<p class="t-xs grey rv"><?php echo esc_html( $args['meta'] ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $args['text'] ) : ?>
		<p class="rv"><?php echo esc_html( $args['text'] ); ?></p>
	<?php endif; ?>
	<div class="links rv">
		<?php if ( $keka_tag instanceof WP_Term && $keka_tag->count && keka_shop_on() ) : ?>
			<a class="link" href="<?php echo esc_url( keka_term_url( $keka_tag ) ); ?>"><?php echo esc_html( $args['shopText'] ); ?></a>
		<?php endif; ?>
		<?php if ( $args['link'] ) : ?>
			<a class="link" href="<?php echo esc_url( $args['link'] ); ?>"><?php echo esc_html( $args['bookText'] ); ?></a>
		<?php endif; ?>
	</div>
</div>
