<?php
/**
 * One piece: photographs on the left, the choice on the right.
 *
 * The theme's own page, not a copy of WooCommerce's single-product.php: WooCommerce is asked for it through its
 * filter (keka_shop_templates()). What is drawn is hooked to WooCommerce's own hooks in inc/piece.php, at the
 * places WooCommerce gives its parts, so whatever WooCommerce or an extension adds finds its place among them.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header( 'shop' );
?>
<main id="content" data-page="product">
	<?php
	do_action( 'woocommerce_before_main_content' );
	while ( have_posts() ) :
		the_post();
		$keka_p = wc_get_product( get_the_ID() );
		if ( ! $keka_p ) {
			continue;
		}
		$GLOBALS['product'] = $keka_p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's templates and hooks read the global product.
		do_action( 'woocommerce_before_single_product' );
		if ( post_password_required() ) :
			?>
			<div class="prose"><header class="lb-head"><h1><?php the_title(); ?></h1></header><div class="entry"><?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress's own form. ?></div></div>
			<?php
			continue;
		endif;
		?>
		<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'pdp', $keka_p ); ?>>
			<div class="gal"><?php do_action( 'woocommerce_before_single_product_summary' ); ?></div>
			<div class="panel"><div class="panel-in summary entry-summary"><?php do_action( 'woocommerce_single_product_summary' ); ?></div></div>
		</div>
		<?php
		do_action( 'woocommerce_after_single_product_summary' );
		do_action( 'woocommerce_after_single_product' );
	endwhile;
	do_action( 'woocommerce_after_main_content' );
	?>
</main>
<?php
do_action( 'woocommerce_sidebar' );
get_footer( 'shop' );
