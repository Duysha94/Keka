<?php
/**
 * Block: new pieces on a rail you can drag. Hidden while the shop is closed to the visitor.
 *
 * @package Keka
 * @var array{title: string, products: string, count: int, allText: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
if ( ! function_exists( 'wc_get_products' ) ) {
	return;
}
$keka_ids      = array_values( array_filter( array_map( 'absint', explode( ',', $args['products'] ) ) ) );
$keka_products = $keka_ids
	? array_filter( array_map( 'wc_get_product', $keka_ids ), static fn( $keka_p ): bool => $keka_p instanceof WC_Product && keka_piece_public( $keka_p ) )
	: keka_pieces(
		array(
			'status'  => 'publish',
			'limit'   => max( 1, $args['count'] ),
			// The number settles pieces of one minute, or their order would change from visit to visit.
			'orderby' => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
		)
	);
if ( ! $keka_products ) {
	return;
}
$keka_uid = wp_unique_id( 'new-' );
keka_script( 'rows' );
?>
<section class="sec" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="sec-row"><h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( $args['title'] ); ?></h2><div class="ctrl rv"><button type="button" class="js-rprev"><?php keka_e( 'prev' ); ?></button><button type="button" class="js-rnext"><?php keka_e( 'next' ); ?></button><a class="link" href="<?php echo esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"><?php echo esc_html( $args['allText'] ); ?></a></div></div>
	<div class="rail"><?php array_map( 'keka_pcard', $keka_products ); ?></div>
	<div class="rail-bar" aria-hidden="true"><span></span></div>
</section>
