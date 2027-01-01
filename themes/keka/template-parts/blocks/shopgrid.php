<?php
/**
 * Block: the shop, categories and collections as quiet text filters, the pieces in a grid,
 * a collection between them. It draws the pieces WordPress asked for (shop, category, tag).
 *
 * @package Keka
 * @var array{title: string, collection: int, interlude: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
if ( ! function_exists( 'wc_get_page_id' ) ) {
	return;
}
$keka_shop    = (string) get_permalink( wc_get_page_id( 'shop' ) );
$keka_current = get_queried_object();
$keka_cats    = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	)
);
$keka_tags    = get_terms(
	array(
		'taxonomy'   => 'product_tag',
		'hide_empty' => true,
	)
);
$keka_is      = static fn( WP_Term $t ): bool => $keka_current instanceof WP_Term && $keka_current->term_id === $t->term_id;
$keka_title   = is_product_taxonomy() ? (string) single_term_title( '', false ) : ( '' !== $args['title'] ? $args['title'] : get_the_title( wc_get_page_id( 'shop' ) ) );
$keka_still   = ! empty( $args['preview'] );
// In the editor WordPress has asked for no pieces: the newest eight stand for the rest.
$keka_query = $keka_still ? new WP_Query(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 8,
	)
) : $GLOBALS['wp_query'];
$keka_total = (int) $keka_query->found_posts;
$keka_coll  = $args['collection'];
$keka_ph    = $keka_coll ? array_slice( keka_collection_photos( $keka_coll, 6 ), 3, 3 ) : array();
?>
<?php
if ( ! $keka_still ) {
	do_action( 'woocommerce_shop_loop_header' );
}
?>
<header class="shop-head">
	<h1 class="t-m"><?php echo esc_html( $keka_title ); ?></h1>
	<nav class="filters" aria-label="<?php esc_attr_e( 'Category', 'keka' ); ?>">
		<a href="<?php echo esc_url( $keka_shop ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php keka_e( 'all' ); ?></a>
		<?php foreach ( is_array( $keka_cats ) ? $keka_cats : array() as $keka_t ) : ?>
			<a href="<?php echo esc_url( keka_term_url( $keka_t ) ); ?>"<?php echo $keka_is( $keka_t ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $keka_t->name ); ?></a>
		<?php endforeach; ?>
	</nav>
</header>
<div class="shop-bar">
	<p class="t-xs grey"><?php echo esc_html( keka_tf( 'pieces', $keka_total ) ); ?></p>
	<?php if ( is_array( $keka_tags ) && $keka_tags ) : ?>
		<nav class="filters" aria-label="<?php esc_attr_e( 'Collection', 'keka' ); ?>">
			<?php foreach ( $keka_tags as $keka_t ) : ?>
				<a href="<?php echo esc_url( keka_term_url( $keka_t ) ); ?>"<?php echo $keka_is( $keka_t ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $keka_t->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
	<p class="t-xs grey"><?php echo class_exists( '\Keka\Core\Shop' ) && ! \Keka\Core\Shop::open() ? esc_html( keka_t( 'preview' ) ) : '&nbsp;'; ?></p>
</div>
<?php
if ( ! $keka_still ) {
	// WooCommerce's messages are drawn on this hook; with no pieces it does not call it, and they are drawn here.
	$keka_query->have_posts() ? do_action( 'woocommerce_before_shop_loop' ) : woocommerce_output_all_notices();
}
?>
<?php if ( $keka_query->have_posts() ) : ?>
	<div class="shop-grid"><div class="pgrid">
		<?php
		$keka_n = 0;
		foreach ( $keka_query->posts as $keka_post ) :
			$keka_product = wc_get_product( $keka_post instanceof WP_Post ? $keka_post->ID : (int) $keka_post );
			if ( $keka_product ) {
				keka_card_hook( 'woocommerce_shop_loop', $keka_product );
				keka_pcard( $keka_product );
			}
			++$keka_n;
			if ( 8 === $keka_n && ( $keka_still || is_shop() ) && 3 === count( $keka_ph ) ) :
				?>
				<div class="interlude">
					<a class="row" href="<?php echo esc_url( (string) get_permalink( $keka_coll ) ); ?>" tabindex="-1" aria-hidden="true">
						<?php
						$keka_part = keka_shares( array_map( 'keka_ar', $keka_ph ) );
						foreach ( $keka_ph as $keka_k => $keka_id ) :
							?>
							<span class="rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', array_merge( array( 'alt' => '' ), keka_sizes( $keka_part[ $keka_k ] . 'vw', $keka_part[ $keka_k ] . 'vw' ) ) ); ?></span>
						<?php endforeach; ?>
					</a>
					<div class="cap"><p class="t-xs grey"><?php echo esc_html( $args['interlude'] ); ?></p><a class="link" href="<?php echo esc_url( keka_collections_url() ); ?>"><?php keka_e( 'the_colls' ); ?></a></div>
				</div>
				<?php
			endif;
		endforeach;
		?>
	</div></div>
	<?php
	keka_pager( $keka_query );
	if ( ! $keka_still ) {
		do_action( 'woocommerce_after_shop_loop' );
	}
	?>
<?php else : ?>
	<p class="cap grey"><?php keka_e( 'empty' ); ?></p>
	<?php
	if ( ! $keka_still ) {
		do_action( 'woocommerce_no_products_found' );
	}
	?>
<?php endif; ?>
