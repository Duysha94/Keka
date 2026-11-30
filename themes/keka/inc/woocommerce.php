<?php
/**
 * WooCommerce: the product card and small adjustments. The shop templates live in /woocommerce.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

add_filter( 'loop_shop_per_page', static fn(): int => 24 );
add_filter( 'woocommerce_show_page_title', '__return_false' );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

/**
 * Pieces in the bag right now.
 */
function keka_bag_count(): int {
	return function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/**
 * Sizes of a piece that can go to the bag.
 *
 * @param WC_Product $product Product.
 * @return array<int, array<string, mixed>>
 */
function keka_sizes( WC_Product $product ): array {
	if ( ! class_exists( '\Keka\Core\Shop' ) ) {
		return array();
	}
	$piece = \Keka\Core\Shop::piece( $product->get_id() );
	return $piece ? (array) $piece['sizes'] : array();
}

/**
 * A piece in a grid or a rail: packshot, the look on hover, name and price, sizes to add straight to the bag.
 *
 * @param WC_Product $product Product.
 */
function keka_pcard( WC_Product $product ): void {
	$id    = $product->get_id();
	$img   = (int) $product->get_image_id();
	$gal   = $product->get_gallery_image_ids();
	$alt   = $gal ? (int) $gal[0] : 0;
	$link  = (string) get_permalink( $id );
	$piece = keka_shop_on() && $product->is_purchasable() && class_exists( '\Keka\Core\Shop' ) ? \Keka\Core\Shop::piece( $id ) : null;
	$quick = $piece && $piece['quick'];
	$sizes = $quick ? (array) $piece['sizes'] : array();
	?>
	<article class="pcard rv" data-product="<?php echo esc_attr( (string) $id ); ?>">
		<div class="pcard-media">
			<a class="pcard-ph" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
				<?php
				if ( $img ) {
					keka_the_image(
						$img,
						'woocommerce_thumbnail',
						array(
							'class' => 'main',
							'alt'   => '',
						)
					);
				}
				if ( $alt ) {
					keka_the_image(
						$alt,
						'woocommerce_thumbnail',
						array(
							'class' => 'alt',
							'alt'   => '',
						)
					);
				}
				?>
			</a>
			<?php if ( $quick && ! $sizes ) : ?>
				<div class="pcard-quick">
					<button type="button" class="pcard-add" data-simple="<?php echo esc_attr( (string) $id ); ?>"><?php keka_e( 'add' ); ?><span class="vh"> <?php echo esc_html( $product->get_name() ); ?></span></button>
				</div>
			<?php elseif ( $sizes ) : ?>
				<div class="pcard-quick">
					<button type="button" class="pcard-add" aria-expanded="false"><?php keka_e( 'add' ); ?><span class="vh"> <?php echo esc_html( $product->get_name() ); ?></span></button>
					<div class="pcard-sizes" role="group" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: piece name */ __( 'Size of %s', 'keka' ), $product->get_name() ) ); ?>" hidden>
						<?php foreach ( $sizes as $s ) : ?>
							<button type="button" data-id="<?php echo esc_attr( (string) $s['id'] ); ?>" data-attr="<?php echo esc_attr( (string) $s['attr'] ); ?>" data-value="<?php echo esc_attr( (string) $s['value'] ); ?>"<?php disabled( ! $s['stock'] ); ?>><?php echo esc_html( (string) $s['label'] ); ?></button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<a class="pcard-info" href="<?php echo esc_url( $link ); ?>">
			<h3 class="pcard-name"><?php echo esc_html( $product->get_name() ); ?></h3>
			<?php if ( keka_shop_on() ) : ?>
				<p class="pcard-price"><?php echo wp_kses_post( $product->get_price_html() ); ?><?php echo $product->is_in_stock() ? '' : ' <span class="sold">' . esc_html( keka_t( 'sold_out' ) ) . '</span>'; ?></p>
			<?php else : ?>
				<p class="pcard-price pcard-soon"><?php keka_e( 'soon_label' ); ?></p>
			<?php endif; ?>
		</a>
	</article>
	<?php
}

/**
 * The look a piece belongs to, and the other pieces of it.
 *
 * @param int $product_id Product.
 * @return array{look: ?WP_Post, others: int[]}
 */
function keka_look_of( int $product_id ): array {
	if ( ! post_type_exists( 'keka_look' ) ) {
		return array(
			'look'   => null,
			'others' => array(),
		);
	}
	foreach ( get_posts(
		array(
			'post_type'      => 'keka_look',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
		)
	) as $look ) {
		$ids = array_map( 'intval', (array) get_post_meta( $look->ID, 'keka_products', true ) );
		if ( in_array( $product_id, $ids, true ) ) {
			return array(
				'look'   => $look,
				'others' => array_values( array_diff( $ids, array( $product_id ) ) ),
			);
		}
	}
	return array(
		'look'   => null,
		'others' => array(),
	);
}
