<?php
/**
 * One piece: photographs on the left, the choice on the right.
 * Pieces chosen by one attribute (sizes) use the theme's form; any other kind of piece
 * (several attributes, grouped, external) uses WooCommerce's own form, drawn in the same manner.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$keka_p = wc_get_product( get_the_ID() );
	if ( ! $keka_p ) {
		continue;
	}
	$GLOBALS['product'] = $keka_p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's templates and hooks read the global product.
	$keka_ids           = array_values( array_filter( array_merge( array( (int) $keka_p->get_image_id() ), $keka_p->get_gallery_image_ids() ) ) );
	$keka_cats          = wc_get_product_terms( $keka_p->get_id(), 'product_cat' );
	$keka_cat           = $keka_cats ? $keka_cats[0] : null;
	$keka_piece         = class_exists( '\Keka\Core\Shop' ) ? \Keka\Core\Shop::piece( $keka_p->get_id() ) : null;
	$keka_sizes         = $keka_piece ? (array) $keka_piece['sizes'] : array();
	$keka_own           = $keka_piece && ( $keka_p->is_type( 'simple' ) || $keka_sizes );
	$keka_look          = keka_look_of( $keka_p->get_id() );
	$keka_lcoll         = $keka_look['look'] ? (int) get_post_meta( $keka_look['look']->ID, 'keka_collection', true ) : 0;
	$keka_lcoll         = $keka_lcoll && 'publish' === get_post_status( $keka_lcoll ) ? $keka_lcoll : 0;
	$keka_guide         = function_exists( 'keka_size_guide' ) ? keka_size_guide() : 0;
	$keka_mate          = $keka_look['others'] ? wc_get_product( $keka_look['others'][0] ) : null;
	$keka_buy           = keka_shop_on() && $keka_p->is_purchasable();
	$keka_shop          = (string) get_permalink( wc_get_page_id( 'shop' ) );
	?>
	<main id="content" data-page="product">
		<?php do_action( 'woocommerce_before_single_product' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, for its extensions. ?>
		<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'pdp', $keka_p ); ?>>
			<div class="gal">
				<?php foreach ( $keka_ids as $keka_i => $keka_id ) : ?>
					<?php
					if ( keka_is_cutout( $keka_id ) ) :
						$keka_file = (array) wp_get_attachment_image_src( $keka_id, 'full' );
						?>
						<figure class="pack" style="--fw:<?php echo esc_attr( (string) (int) ( $keka_file[1] ?? 0 ) ); ?>;--fh:<?php echo esc_attr( (string) (int) ( $keka_file[2] ?? 0 ) ); ?>">
							<?php
							keka_the_image(
								$keka_id,
								'full',
								array(
									'alt'     => 0 === $keka_i ? $keka_p->get_name() : '',
									'loading' => $keka_i ? 'lazy' : 'eager',
									'sizes'   => '(max-width: 959px) 64vw, 43vw',
								)
							);
							?>
						</figure>
					<?php else : ?>
						<figure class="shot" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', array_merge( array( 'alt' => $keka_p->get_name() ), keka_sizes( '59vw', '88vw', 959 ) ) ); ?></figure>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<div class="panel"><div class="panel-in summary">
				<p class="crumbs t-xs"><a href="<?php echo esc_url( $keka_shop ); ?>"><?php keka_e( 'shop' ); ?></a>
				<?php
				if ( $keka_cat ) :
					?>
					<span>/</span><a href="<?php echo esc_url( (string) get_term_link( $keka_cat ) ); ?>"><?php echo esc_html( $keka_cat->name ); ?></a><?php endif; ?></p>
				<h1 class="product_title"><?php echo esc_html( $keka_p->get_name() ); ?></h1>
				<?php if ( keka_shop_on() ) : ?>
					<div class="price"><?php echo wp_kses_post( $keka_p->get_price_html() ); ?></div>
					<?php if ( ! $keka_p->is_in_stock() ) : ?>
						<p class="note"><?php keka_e( 'sold_out' ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
				<?php $keka_colour = $keka_p->get_attribute( 'Colour' ); ?>
				<?php if ( $keka_colour && $keka_own ) : ?>
					<div class="opt"><div class="opt-h t-xs"><span><?php keka_e( 'colour' ); ?></span></div><span class="colour"><?php echo esc_html( $keka_colour ); ?></span></div>
				<?php endif; ?>
				<?php woocommerce_output_all_notices(); ?>
				<?php if ( $keka_buy && $keka_own && $keka_p->is_in_stock() ) : ?>
					<form class="keka-cart" action="<?php echo esc_url( (string) get_permalink() ); ?>" method="post" novalidate>
						<?php if ( $keka_sizes ) : ?>
							<fieldset class="opt" id="keka-sizes"><legend class="vh"><?php keka_e( 'size' ); ?></legend>
								<div class="opt-h t-xs"><span aria-hidden="true"><?php keka_e( 'size' ); ?></span><span class="grey"><?php keka_e( 'unisex' ); ?>
								<?php
								if ( $keka_guide ) :
									?>
									/ <a class="guide-link" href="<?php echo esc_url( (string) get_permalink( $keka_guide ) ); ?>" aria-haspopup="dialog"><?php keka_e( 'size_guide' ); ?></a><?php endif; ?></span></div>
								<div class="sizes">
									<?php foreach ( $keka_sizes as $keka_s ) : ?>
										<label class="size"><input type="radio" name="attribute_<?php echo esc_attr( (string) $keka_s['attr'] ); ?>" value="<?php echo esc_attr( (string) $keka_s['value'] ); ?>" data-id="<?php echo esc_attr( (string) $keka_s['id'] ); ?>" required<?php disabled( ! $keka_s['stock'] ); ?>><span><?php echo esc_html( (string) $keka_s['label'] ); ?></span></label>
									<?php endforeach; ?>
								</div>
							</fieldset>
							<input type="hidden" name="variation_id" value="">
						<?php endif; ?>
						<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( (string) $keka_p->get_id() ); ?>">
						<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $keka_p->get_id() ); ?>">
						<input type="hidden" name="quantity" value="1">
						<div class="add-row"><button type="submit" class="btn wide js-add"><?php keka_e( 'add_bag' ); ?></button></div>
						<p class="add-msg" role="status"></p>
					</form>
					<?php // On a phone the choice is below the photographs: a quiet line at the bottom keeps it at hand until the button itself is on the screen. ?>
					<div class="buybar" inert>
						<p><b><?php echo esc_html( $keka_p->get_name() ); ?></b><span><?php echo wp_kses_post( $keka_p->get_price_html() ); ?></span></p>
						<button type="button" class="btn js-buy"><?php keka_e( $keka_sizes ? 'choose' : 'add_bag' ); ?></button>
					</div>
				<?php elseif ( $keka_buy && ! $keka_own ) : ?>
					<div class="wc-form"><?php woocommerce_template_single_add_to_cart(); ?></div>
				<?php endif; ?>
				<div class="desc entry"><?php the_content(); ?></div>
				<div class="acc">
					<?php if ( $keka_p->get_short_description() ) : ?>
						<details open><summary><?php keka_e( 'details' ); ?></summary><div class="entry"><?php echo wp_kses_post( wpautop( $keka_p->get_short_description() ) ); ?></div></details>
					<?php endif; ?>
					<?php if ( $keka_look['look'] ) : ?>
						<details<?php echo $keka_p->get_short_description() ? '' : ' open'; ?>><summary><?php keka_e( 'the_look' ); ?></summary><p>
							<?php
							echo esc_html( keka_tf( 'shown_in', get_the_title( $keka_look['look'] ) ) );
							if ( $keka_lcoll ) {
								echo ' <a href="' . esc_url( (string) get_permalink( $keka_lcoll ) ) . '">' . esc_html( keka_tf( 'view_x', get_the_title( $keka_lcoll ) ) ) . '</a>';
							}
							?>
						</p></details>
					<?php endif; ?>
					<details><summary><?php keka_e( 'delivery' ); ?></summary><?php echo wp_kses_post( wpautop( keka_t( 'delivery_txt' ) ) ); ?></details>
				</div>
				<?php if ( $keka_mate ) : ?>
					<a class="mate" href="<?php echo esc_url( (string) get_permalink( $keka_mate->get_id() ) ); ?>">
						<span class="ph"><?php keka_the_image( (int) $keka_mate->get_image_id(), 'medium_large', array( 'alt' => '' ) ); ?></span>
						<span><span class="t-xs grey"><?php keka_e( 'mate' ); ?></span><b><?php echo esc_html( $keka_mate->get_name() ); ?></b>
						<?php if ( keka_shop_on() ) : ?>
							<span><?php echo wp_kses_post( $keka_mate->get_price_html() ); ?></span>
						<?php endif; ?>
						</span>
					</a>
				<?php endif; ?>
				<?php do_action( 'woocommerce_product_meta_end' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, for its extensions. ?>
			</div></div>
		</div>
		<?php
		$keka_rel = array_filter( array_map( 'wc_get_product', wc_get_related_products( $keka_p->get_id(), 4, $keka_look['others'] ) ) );
		if ( $keka_rel ) :
			?>
			<section class="sec" aria-labelledby="more-h">
				<div class="sec-row"><h2 class="t-m rv-line" id="more-h"><?php keka_e( 'related' ); ?></h2><a class="link rv" href="<?php echo esc_url( $keka_shop ); ?>"><?php keka_e( 'all_pieces' ); ?></a></div>
				<div class="pgrid"><?php array_map( 'keka_pcard', $keka_rel ); ?></div>
			</section>
		<?php endif; ?>
		<?php if ( $keka_guide && $keka_buy && $keka_sizes ) : ?>
			<dialog id="size-guide" class="guide" aria-labelledby="size-guide-t">
				<button type="button" class="dlg-close" data-close><?php keka_e( 'close' ); ?></button>
				<div class="dlg-body guide-body">
					<h2 class="t-m" id="size-guide-t"><?php echo esc_html( get_the_title( $keka_guide ) ); ?></h2>
					<div class="entry"><?php echo do_blocks( (string) get_post_field( 'post_content', $keka_guide ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the owner's own page, drawn as WordPress draws it. ?></div>
				</div>
			</dialog>
		<?php endif; ?>
		<?php do_action( 'woocommerce_after_single_product' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook, for its extensions. ?>
	</main>
	<?php
	if ( WC()->structured_data instanceof WC_Structured_Data ) {
		WC()->structured_data->generate_product_data( $keka_p );
	}
endwhile;
get_footer();
