<?php
/**
 * Block: shop by category, the piece follows the cursor. Hidden while the shop is closed to the visitor.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
if ( ! taxonomy_exists( 'product_cat' ) ) {
	return;
}
$keka_slugs = array_filter( array_map( 'trim', explode( ',', (string) $args['cats'] ) ) );
$keka_terms = get_terms(
	array_filter(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'slug'       => $keka_slugs ? $keka_slugs : null,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => $keka_slugs ? 'slug__in' : 'menu_order',
		)
	)
);
if ( ! is_array( $keka_terms ) || ! $keka_terms ) {
	return;
}
$keka_uid = wp_unique_id( 'cats-' );
$keka_src = '';
?>
<section class="sec" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="sec-row"><h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) $args['title'] ); ?></h2><span class="t-xs grey rv"><?php echo esc_html( (string) $args['meta'] ); ?></span></div>
	<ul class="cats">
		<?php
		foreach ( $keka_terms as $keka_t ) :
			$keka_img = (int) get_term_meta( $keka_t->term_id, 'thumbnail_id', true );
			if ( ! $keka_img && function_exists( 'wc_get_products' ) ) {
				$keka_first = wc_get_products(
					array(
						'status'   => 'publish',
						'limit'    => 1,
						'category' => array( $keka_t->slug ),
						'orderby'  => array(
							'date' => 'DESC',
							'ID'   => 'DESC',
						),
					)
				);
				$keka_img   = $keka_first ? (int) $keka_first[0]->get_image_id() : 0;
			}
			$keka_src = $keka_img ? (string) wp_get_attachment_image_url( $keka_img, 'woocommerce_thumbnail' ) : '';
			?>
			<li class="rv"><a href="<?php echo esc_url( (string) get_term_link( $keka_t ) ); ?>" data-peek="<?php echo esc_url( $keka_src ); ?>"><span class="ct"><?php echo esc_html( $keka_t->name ); ?></span><span class="cr"><span class="t-xs grey"><?php echo esc_html( sprintf( /* translators: %02d: number of pieces */ _n( '%02d piece', '%02d pieces', (int) $keka_t->count, 'keka' ), (int) $keka_t->count ) ); ?></span>
			<?php
			if ( $keka_src ) :
				?>
				<span class="cthumb" aria-hidden="true"><img src="<?php echo esc_url( $keka_src ); ?>" alt="" loading="lazy" decoding="async"></span><?php endif; ?></span></a></li>
		<?php endforeach; ?>
	</ul>
	<div class="peek" aria-hidden="true"><img alt="" decoding="async" src="<?php echo esc_url( $keka_src ); ?>"></div>
</section>
