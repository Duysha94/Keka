<?php
/**
 * The page of a piece, part by part. Every part is hooked to WooCommerce's own hook, at the place WooCommerce gives
 * the same part (name 5, price 10, form 30, meta 40, sharing 50): keka_shop_hooks() in inc/woocommerce.php.
 *
 * The form is WooCommerce's own. For a piece chosen by one attribute the theme lays its row of sizes over
 * WooCommerce's list; the two are kept together by the script, so extensions see the form they know.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * The piece on the page and what the theme knows about it.
 *
 * @return array{product: WC_Product, sizes: list<array<string, mixed>>, own: bool, buy: bool, look: ?WP_Post, others: int[]}|null
 */
function keka_piece_now(): ?array {
	static $known = array();
	$product      = $GLOBALS['product'] ?? null;
	if ( ! $product instanceof WC_Product ) {
		return null;
	}
	$id = $product->get_id();
	if ( ! isset( $known[ $id ] ) ) {
		$piece        = class_exists( '\Keka\Core\Shop' ) ? \Keka\Core\Shop::piece( $id ) : null;
		$sizes        = $piece ? array_values( (array) $piece['sizes'] ) : array();
		$known[ $id ] = array_merge(
			array(
				'product' => $product,
				'sizes'   => $sizes,
				'own'     => $piece && ( $product->is_type( 'simple' ) || $sizes ),
				'buy'     => keka_shop_on() && $product->is_purchasable(),
			),
			keka_look_of( $id )
		);
	}
	return $known[ $id ];
}

/**
 * The size guide a piece with sizes leads to; 0 without one.
 */
function keka_piece_guide(): int {
	$now = keka_piece_now();
	return $now && $now['sizes'] && $now['buy'] && function_exists( 'keka_size_guide' ) ? keka_size_guide() : 0;
}

/**
 * The photographs.
 */
function keka_piece_gallery(): void {
	$now = keka_piece_now();
	if ( ! $now ) {
		return;
	}
	$product = $now['product'];
	foreach ( array_values( array_filter( array_merge( array( (int) $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ) as $i => $id ) {
		if ( keka_is_cutout( $id ) ) {
			$file = (array) wp_get_attachment_image_src( $id, 'full' );
			?>
			<figure class="pack" style="--fw:<?php echo esc_attr( (string) (int) ( $file[1] ?? 0 ) ); ?>;--fh:<?php echo esc_attr( (string) (int) ( $file[2] ?? 0 ) ); ?>">
				<?php
				keka_the_image(
					$id,
					'full',
					array(
						'alt'     => 0 === $i ? $product->get_name() : '',
						'loading' => $i ? 'lazy' : 'eager',
						'sizes'   => KEKA_SCREENS['below-piece'] . ' 64vw, 43vw',
					)
				);
				?>
			</figure>
			<?php
		} else {
			?>
			<figure class="shot" style="--ar:<?php echo esc_attr( (string) keka_ar( $id ) ); ?>"><?php keka_the_image( $id, 'large', array_merge( array( 'alt' => $product->get_name() ), keka_sizes( '59vw', '88vw', 959 ) ) ); ?></figure>
			<?php
		}
	}
	do_action( 'woocommerce_product_thumbnails' );
}

/**
 * The way back and the name.
 */
function keka_piece_title(): void {
	$now = keka_piece_now();
	if ( ! $now ) {
		return;
	}
	$cats = wc_get_product_terms( $now['product']->get_id(), 'product_cat' );
	?>
	<p class="crumbs t-xs"><a href="<?php echo esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"><?php keka_e( 'shop' ); ?></a>
	<?php
	if ( $cats ) :
		?>
		<span>/</span><a href="<?php echo esc_url( keka_term_url( $cats[0] ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a><?php endif; ?></p>
	<h1 class="product_title"><?php echo esc_html( $now['product']->get_name() ); ?></h1>
	<?php
}

/**
 * The price, "sold out" and the colour.
 */
function keka_piece_price(): void {
	$now = keka_piece_now();
	if ( ! $now ) {
		return;
	}
	$product = $now['product'];
	if ( keka_shop_on() ) {
		echo '<div class="price">' . wp_kses_post( $product->get_price_html() ) . '</div>';
		if ( ! $product->is_in_stock() ) {
			echo '<p class="note">' . esc_html( keka_t( 'sold_out' ) ) . '</p>';
		}
	}
	$colour = $now['own'] ? $product->get_attribute( 'Colour' ) : '';
	if ( $colour ) :
		?>
		<div class="opt"><div class="opt-h t-xs"><span><?php keka_e( 'colour' ); ?></span></div><span class="colour"><?php echo esc_html( $colour ); ?></span></div>
		<?php
	endif;
}

/**
 * WooCommerce's form for the piece: the row of sizes over it, the line for a phone under it.
 */
function keka_piece_form(): void {
	$now = keka_piece_now();
	if ( ! $now || ! $now['buy'] ) {
		return;
	}
	$own = $now['own'];
	echo '<div class="wc-form' . ( $own ? ' keka-cart' . ( $now['sizes'] ? ' has-sizes' : '' ) : '' ) . '">';
	woocommerce_template_single_add_to_cart();
	echo '</div>';
	if ( ! $own || ! $now['product']->is_in_stock() ) {
		return;
	}
	// On a phone the choice is below the photographs: a quiet line at the bottom keeps it at hand until the button itself is on the screen.
	?>
	<div class="buybar" inert>
		<p><b><?php echo esc_html( $now['product']->get_name() ); ?></b><span><?php echo wp_kses_post( $now['product']->get_price_html() ); ?></span></p>
		<button type="button" class="btn js-buy"><?php keka_e( $now['sizes'] ? 'choose' : 'add_bag' ); ?></button>
	</div>
	<?php
}

/**
 * The row of sizes, at the head of WooCommerce's form.
 */
function keka_piece_sizes(): void {
	$now = keka_piece_now();
	if ( ! $now || ! $now['sizes'] ) {
		return;
	}
	$guide = keka_piece_guide();
	// With WooCommerce's "back in stock" letters on, a size that is sold out can be chosen, to ask for one.
	$ask = 'yes' === get_option( 'woocommerce_customer_stock_notifications_allow_signups', 'no' );
	?>
	<fieldset class="opt" id="keka-sizes"><legend class="vh"><?php keka_e( 'size' ); ?></legend>
		<div class="opt-h t-xs"><span aria-hidden="true"><?php keka_e( 'size' ); ?></span><span class="grey"><?php keka_e( 'unisex' ); ?>
		<?php
		if ( $guide ) :
			?>
			/ <a class="guide-link" href="<?php echo esc_url( (string) get_permalink( $guide ) ); ?>" aria-haspopup="dialog"><?php keka_e( 'size_guide' ); ?></a><?php endif; ?></span></div>
		<div class="sizes">
			<?php foreach ( $now['sizes'] as $size ) : ?>
				<label class="size<?php echo $size['stock'] ? '' : ' is-out'; ?>"><input type="radio" name="keka_size" value="<?php echo esc_attr( (string) $size['value'] ); ?>" data-id="<?php echo esc_attr( (string) $size['id'] ); ?>" data-attr="<?php echo esc_attr( (string) $size['attr'] ); ?>"<?php echo $size['stock'] ? '' : ' data-out'; ?><?php disabled( ! $size['stock'] && ! $ask ); ?>><span><?php echo esc_html( (string) $size['label'] ); ?></span></label>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<?php
}

/**
 * The line under the button where the form answers.
 */
function keka_piece_answer(): void {
	$now = keka_piece_now();
	if ( $now && $now['own'] ) {
		echo '<p class="add-msg" role="status"></p>';
	}
}

/**
 * The word on the button (KEKA → Texts), where the form is the theme's row of sizes or a single piece.
 *
 * @param string $text    Word.
 * @param mixed  $product Product.
 */
function keka_piece_button( $text, $product ): string {
	$now = keka_piece_now();
	return $now && $now['own'] && $product instanceof WC_Product && $product->get_id() === $now['product']->get_id() ? keka_t( 'add_bag' ) : (string) $text;
}

/**
 * What is said of the piece: the text, the details, its look, delivery, and what extensions add to WooCommerce's tabs.
 */
function keka_piece_words(): void {
	$now = keka_piece_now();
	if ( ! $now ) {
		return;
	}
	$product = $now['product'];
	$short   = $product->get_short_description();
	$facts   = keka_piece_facts( $product );
	$coll    = $now['look'] ? (int) get_post_meta( $now['look']->ID, 'keka_collection', true ) : 0;
	do_action( 'woocommerce_product_meta_start' );
	?>
	<div class="desc entry"><?php the_content(); ?></div>
	<div class="acc">
		<?php if ( $short || $facts ) : ?>
			<details open><summary><?php keka_e( 'details' ); ?></summary><div class="entry"><?php echo wp_kses_post( wpautop( $short ) . $facts ); ?></div></details>
		<?php endif; ?>
		<?php if ( $now['look'] ) : ?>
			<details<?php echo $short || $facts ? '' : ' open'; ?>><summary><?php keka_e( 'the_look' ); ?></summary><p>
				<?php
				echo esc_html( keka_tf( 'shown_in', get_the_title( $now['look'] ) ) );
				if ( $coll && 'publish' === get_post_status( $coll ) ) {
					echo ' <a href="' . esc_url( (string) get_permalink( $coll ) ) . '">' . esc_html( keka_tf( 'view_x', get_the_title( $coll ) ) ) . '</a>';
				}
				?>
			</p></details>
		<?php endif; ?>
		<details><summary><?php keka_e( 'delivery' ); ?></summary><?php echo wp_kses_post( wpautop( keka_t( 'delivery_txt' ) ) ); ?></details>
		<?php
		// WooCommerce's own three tabs are drawn above in the theme's manner (reviews are not shown); the rest are of extensions.
		$tabs = apply_filters( 'woocommerce_product_tabs', array() );
		foreach ( array_diff_key( is_array( $tabs ) ? $tabs : array(), array_flip( array( 'description', 'additional_information', 'reviews' ) ) ) as $key => $tab ) :
			if ( ! is_array( $tab ) || ! is_callable( $tab['callback'] ?? null ) ) {
				continue;
			}
			?>
			<details><summary><?php echo esc_html( (string) ( $tab['title'] ?? $key ) ); ?></summary><div class="entry"><?php call_user_func( $tab['callback'], $key, $tab ); ?></div></details>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Attributes, weight and measurements the owner has filled in and the page does not say elsewhere.
 *
 * @param WC_Product $product Product.
 */
function keka_piece_facts( WC_Product $product ): string {
	$said = array( 'attribute_colour', 'attribute_pa_colour' );
	foreach ( $product->get_attributes() as $attribute ) {
		if ( $attribute instanceof WC_Product_Attribute && $attribute->get_variation() ) {
			$said[] = 'attribute_' . sanitize_title_with_dashes( $attribute->get_name() );
		}
	}
	$left = static fn( $rows ): array => array_diff_key( (array) $rows, array_flip( $said ) );
	add_filter( 'woocommerce_display_product_attributes', $left, 99 );
	ob_start();
	wc_display_product_attributes( $product );
	$table = trim( (string) ob_get_clean() );
	remove_filter( 'woocommerce_display_product_attributes', $left, 99 );
	return str_contains( $table, '<td' ) ? $table : '';
}

/**
 * The piece it is worn with.
 */
function keka_piece_mate(): void {
	$now  = keka_piece_now();
	$mate = $now && $now['others'] ? wc_get_product( $now['others'][0] ) : null;
	if ( $mate ) :
		?>
		<a class="mate" href="<?php echo esc_url( (string) get_permalink( $mate->get_id() ) ); ?>">
			<span class="ph"><?php keka_the_image( (int) $mate->get_image_id(), 'medium_large', array( 'alt' => '' ) ); ?></span>
			<span><span class="t-xs grey"><?php keka_e( 'mate' ); ?></span><b><?php echo esc_html( $mate->get_name() ); ?></b>
			<?php if ( keka_shop_on() ) : ?>
				<span><?php echo wp_kses_post( $mate->get_price_html() ); ?></span>
			<?php endif; ?>
			</span>
		</a>
		<?php
	endif;
	do_action( 'woocommerce_product_meta_end' );
}

/**
 * Four more pieces: those the owner has set as "Upsells" first, then WooCommerce's related ones.
 */
function keka_piece_more(): void {
	$now = keka_piece_now();
	if ( ! $now ) {
		return;
	}
	$id    = $now['product']->get_id();
	$ids   = array_diff( array_map( 'intval', $now['product']->get_upsell_ids() ), $now['others'] );
	$ids   = count( $ids ) < 4 ? array_merge( $ids, wc_get_related_products( $id, 4, array_merge( $now['others'], $ids ) ) ) : $ids;
	$cards = array_slice( array_filter( array_map( 'wc_get_product', array_unique( $ids ) ), static fn( $p ): bool => $p instanceof WC_Product && $p->is_visible() ), 0, 4 );
	if ( $cards ) :
		?>
		<section class="sec" aria-labelledby="more-h">
			<div class="sec-row"><h2 class="t-m rv-line" id="more-h"><?php keka_e( 'related' ); ?></h2><a class="link rv" href="<?php echo esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"><?php keka_e( 'all_pieces' ); ?></a></div>
			<div class="pgrid"><?php array_map( 'keka_pcard', $cards ); ?></div>
		</section>
		<?php
	endif;
}

/**
 * The size guide, over the page.
 */
function keka_piece_guide_window(): void {
	$guide = keka_piece_guide();
	if ( $guide ) :
		?>
		<dialog id="size-guide" class="guide" aria-labelledby="size-guide-t">
			<button type="button" class="dlg-close" data-close><?php keka_e( 'close' ); ?></button>
			<div class="dlg-body guide-body">
				<h2 class="t-m" id="size-guide-t"><?php echo esc_html( get_the_title( $guide ) ); ?></h2>
				<div class="entry"><?php echo do_blocks( (string) get_post_field( 'post_content', $guide ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the owner's own page, drawn as WordPress draws it. ?></div>
			</div>
		</dialog>
		<?php
	endif;
}
