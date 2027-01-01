<?php
/**
 * WooCommerce: where the theme meets it, the product card and small adjustments.
 *
 * The theme holds no copies of WooCommerce's templates. The bag, checkout, account, order pages and letters are
 * WooCommerce's own and change with it; the theme only dresses them. The shop and the page of a piece are the
 * theme's own (/shop), drawn through WooCommerce's hooks, so nothing here goes out of date when it is updated.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

add_filter( 'loop_shop_per_page', static fn(): int => 24 );
add_filter( 'woocommerce_show_page_title', '__return_false' );

/**
 * The theme's pages for a piece and for the shop. A child theme's own WooCommerce template goes first.
 *
 * @param string[] $files   Files WooCommerce looks for in the theme before its own.
 * @param string   $name  WooCommerce's name of the page.
 * @return string[]
 */
function keka_shop_templates( $files, $name ): array {
	$files = (array) $files;
	if ( is_child_theme() && is_file( get_stylesheet_directory() . '/' . WC()->template_path() . $name ) ) {
		return $files;
	}
	$files[] = 'single-product.php' === $name ? 'shop/piece.php' : 'shop/archive.php';
	return $files;
}
add_filter( 'woocommerce_template_loader_files', 'keka_shop_templates', 10, 2 );

/**
 * A piece in a list WooCommerce draws itself is the theme's card too.
 *
 * @param mixed  $template File.
 * @param string $slug     Template.
 * @param string $name     Its variant.
 */
function keka_shop_part( $template, $slug, $name ): string {
	return 'content' === $slug && 'product' === $name ? locate_template( 'shop/card.php' ) : (string) $template;
}
add_filter( 'wc_get_template_part', 'keka_shop_part', 10, 3 );
add_filter( 'woocommerce_product_loop_start', static fn( $html ): string => str_replace( 'class="products', 'class="pgrid products', (string) $html ) );

/**
 * WooCommerce's hooks: the parts it hangs there itself are taken down where the theme draws them, and the theme's
 * are hung in their place. Everything else on these hooks, WooCommerce's or of its extensions, stays and is drawn.
 */
function keka_shop_hooks(): void {
	foreach ( array(
		array( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 ),
		array( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 ),
		array( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 ),
		array( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 ),
		// The shop and its categories: shopgrid.php.
		array( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 ),
		array( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 ),
		array( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 ),
		array( 'woocommerce_after_shop_loop', 'woocommerce_pagination', 10 ),
		array( 'woocommerce_no_products_found', 'wc_no_products_found', 10 ),
		// The card: keka_pcard().
		array( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 ),
		array( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 ),
		array( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 ),
		array( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 ),
		array( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 ),
		array( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 ),
		array( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 ),
		array( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 ),
		// The page of a piece: inc/piece.php.
		array( 'woocommerce_before_single_product', 'woocommerce_output_all_notices', 10 ),
		array( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 ),
		array( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 ),
		array( 'woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 20 ),
		array( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 ),
		array( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 ),
		array( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 ),
		array( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 ),
		array( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 ),
		array( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 ),
		array( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 ),
		array( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 ),
		array( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 ),
	) as [ $hook, $part, $at ] ) {
		remove_action( $hook, $part, $at );
	}
	add_action( 'woocommerce_before_single_product_summary', 'keka_piece_gallery', 20 );
	add_action( 'woocommerce_single_product_summary', 'keka_piece_title', 5 );
	add_action( 'woocommerce_single_product_summary', 'keka_piece_price', 10 );
	add_action( 'woocommerce_single_product_summary', 'woocommerce_output_all_notices', 25 );
	add_action( 'woocommerce_single_product_summary', 'keka_piece_form', 30 );
	add_action( 'woocommerce_single_product_summary', 'keka_piece_words', 40 );
	add_action( 'woocommerce_single_product_summary', 'keka_piece_mate', 45 );
	add_action( 'woocommerce_before_variations_form', 'keka_piece_sizes', 5 );
	add_action( 'woocommerce_after_add_to_cart_button', 'keka_piece_answer', 5 );
	add_filter( 'woocommerce_product_single_add_to_cart_text', 'keka_piece_button', 10, 2 );
	add_action( 'woocommerce_after_single_product_summary', 'keka_piece_more', 20 );
	add_action( 'woocommerce_after_single_product', 'keka_piece_guide_window' );
}
add_action( 'init', 'keka_shop_hooks', 20 );

/**
 * One of WooCommerce's hooks on a card. With nobody listening it costs nothing.
 *
 * @param string     $hook    Hook.
 * @phpstan-param non-empty-string $hook
 * @param WC_Product $product The piece on the card.
 */
function keka_card_hook( string $hook, WC_Product $product ): void {
	// Outside ordinary pages (the editor's previews) WooCommerce may hang its parts later than the theme took them down.
	if ( has_action( $hook, 'woocommerce_template_loop_product_link_open' ) ) {
		keka_shop_hooks();
	}
	if ( ! has_action( $hook ) ) {
		return;
	}
	// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- extensions read the piece from here; both are put back.
	$was = array( $GLOBALS['post'] ?? null, $GLOBALS['product'] ?? null );
	$now = get_post( $product->get_id() );
	if ( $now ) {
		$GLOBALS['post'] = $now;
		setup_postdata( $now );
	}
	$GLOBALS['product'] = $product;
	do_action( $hook ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- WooCommerce's own hooks.
	$GLOBALS['post'] = $was[0];
	if ( $was[0] instanceof WP_Post ) {
		setup_postdata( $was[0] );
	}
	$GLOBALS['product'] = $was[1];
	// phpcs:enable
}

/**
 * Pieces in the bag right now.
 */
function keka_bag_count(): int {
	return function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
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
	<article <?php wc_product_class( 'pcard rv', $product ); ?> data-product="<?php echo esc_attr( (string) $id ); ?>">
		<?php keka_card_hook( 'woocommerce_before_shop_loop_item', $product ); ?>
		<div class="pcard-media">
			<a class="pcard-ph" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
				<?php
				if ( $img ) {
					keka_the_image(
						$img,
						'medium_large',
						array(
							'class' => 'main',
							'alt'   => '',
							'sizes' => KEKA_SCREENS['below-phone'] . ' 43vw, ' . KEKA_SCREENS['below-wide'] . ' 34vw, 17.4vw',
						)
					);
				}
				if ( $alt ) {
					keka_the_image(
						$alt,
						'medium_large',
						array(
							'class' => 'alt',
							'alt'   => '',
							'sizes' => KEKA_SCREENS['below-phone'] . ' 43vw, ' . KEKA_SCREENS['below-wide'] . ' 34vw, 17.4vw',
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
			<?php keka_card_hook( 'woocommerce_before_shop_loop_item_title', $product ); ?>
		</div>
		<a class="pcard-info" href="<?php echo esc_url( $link ); ?>">
			<h3 class="pcard-name"><?php echo esc_html( $product->get_name() ); ?></h3>
			<?php keka_card_hook( 'woocommerce_shop_loop_item_title', $product ); ?>
			<?php if ( keka_shop_on() ) : ?>
				<p class="pcard-price"><?php echo wp_kses_post( $product->get_price_html() ); ?><?php echo $product->is_in_stock() ? '' : ' <span class="sold">' . esc_html( keka_t( 'sold_out' ) ) . '</span>'; ?></p>
			<?php else : ?>
				<p class="pcard-price pcard-soon"><?php keka_e( 'soon_label' ); ?></p>
			<?php endif; ?>
			<?php keka_card_hook( 'woocommerce_after_shop_loop_item_title', $product ); ?>
		</a>
		<?php keka_card_hook( 'woocommerce_after_shop_loop_item', $product ); ?>
	</article>
	<?php
}

/**
 * A piece this visitor may see: published, or a draft for those who edit pieces.
 *
 * @param mixed $product Product.
 */
function keka_piece_public( $product ): bool {
	return $product instanceof WC_Product && ( 'publish' === $product->get_status() || current_user_can( 'edit_products' ) );
}

/**
 * WooCommerce says "cart" where the site says "bag". Its pages are drawn partly by the server, partly by scripts, and
 * both take their words here. The word is changed in any sentence, so those a new version brings say "bag" as well;
 * the few below read better in words of their own. Only the original English: a translation stays as it is.
 *
 * @return array<string, string>
 */
function keka_bag_words(): array {
	return array(
		'Your cart is currently empty!' => __( 'Your bag is empty.', 'keka' ),
		'Your cart is currently empty.' => __( 'Your bag is empty.', 'keka' ),
		'Return to Cart'                => __( 'Return to the bag', 'keka' ),
		'Remove %s from cart'           => __( 'Remove %s from the bag', 'keka' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- WooCommerce's own sentence.
		'Products in cart'              => __( 'Pieces in the bag', 'keka' ),
	);
}

/**
 * A sentence of WooCommerce with "bag" for "cart", and for the "basket" of British English; the inside of HTML tags
 * is left alone.
 *
 * @param string $shown    Sentence as it is about to be shown.
 * @param string $original WooCommerce's own sentence, in American English.
 */
function keka_say_bag( string $shown, string $original ): string {
	static $words = null;
	if ( ! preg_match( '/cart|basket/i', $shown ) || is_admin() || ! did_action( 'init' ) || ( $shown !== $original && ! str_starts_with( determine_locale(), 'en' ) ) ) {
		return $shown;
	}
	$words = $words ?? keka_bag_words();
	return $words[ $original ] ?? (string) preg_replace( array( '/\b(?:cart|basket)\b(?![^<>]*>)/', '/\b(?:Cart|Basket)\b(?![^<>]*>)/' ), array( 'bag', 'Bag' ), $shown );
}
add_filter( 'gettext_woocommerce', static fn( $shown, $text ) => keka_say_bag( (string) $shown, (string) $text ), 10, 2 );
add_filter( 'gettext_with_context_woocommerce', static fn( $shown, $text ) => keka_say_bag( (string) $shown, (string) $text ), 10, 2 );
add_filter( 'ngettext_woocommerce', static fn( $shown, $one, $many ) => keka_say_bag( (string) $shown, (string) ( $shown === $many ? $many : $one ) ), 10, 3 );

/**
 * The same in what WooCommerce's scripts draw (the bag and the checkout).
 */
function keka_say_bag_scripts(): void {
	if ( ! is_cart() && ! is_checkout() ) {
		return;
	}
	wp_add_inline_script(
		'wp-i18n',
		'(function(w,en){if(!window.wp||!wp.hooks)return;var b=function(t,s){if(t!==s&&!en)return t;return Object.prototype.hasOwnProperty.call(w,s)?w[s]:t.replace(/\\b(?:cart|basket)\\b(?![^<>]*>)/g,"bag").replace(/\\b(?:Cart|Basket)\\b(?![^<>]*>)/g,"Bag");};'
		. 'wp.hooks.addFilter("i18n.gettext_woocommerce","keka/bag",b);wp.hooks.addFilter("i18n.gettext_with_context_woocommerce","keka/bag",b);'
		. 'wp.hooks.addFilter("i18n.ngettext_woocommerce","keka/bag",function(t,s,p){return b(t,t===p?p:s);});})(' . wp_json_encode( keka_bag_words() ) . ',' . wp_json_encode( str_starts_with( determine_locale(), 'en' ) ) . ');'
	);
}
add_action( 'wp_enqueue_scripts', 'keka_say_bag_scripts', 20 );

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
				'others' => array_values( array_filter( array_diff( $ids, array( $product_id ) ), static fn( int $id ): bool => keka_piece_public( wc_get_product( $id ) ) ) ),
			);
		}
	}
	return array(
		'look'   => null,
		'others' => array(),
	);
}
