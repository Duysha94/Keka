<?php
/**
 * One piece: photographs on the left, the choice on the right.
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
	$keka_ids   = array_values( array_filter( array_merge( array( (int) $keka_p->get_image_id() ), $keka_p->get_gallery_image_ids() ) ) );
	$keka_cats  = wc_get_product_terms( $keka_p->get_id(), 'product_cat' );
	$keka_cat   = $keka_cats ? $keka_cats[0] : null;
	$keka_sizes = keka_sizes( $keka_p );
	$keka_look  = keka_look_of( $keka_p->get_id() );
	$keka_lcoll = $keka_look['look'] ? (int) get_post_meta( $keka_look['look']->ID, 'keka_collection', true ) : 0;
	$keka_mate  = $keka_look['others'] ? wc_get_product( $keka_look['others'][0] ) : null;
	$keka_shop  = keka_shop_on() && $keka_p->is_purchasable();
	?>
	<main id="content" data-page="product">
		<div class="pdp">
			<div class="gal">
				<?php foreach ( $keka_ids as $keka_i => $keka_id ) : ?>
					<?php if ( keka_is_cutout( $keka_id ) ) : ?>
						<figure class="pack">
						<?php
						keka_the_image(
							$keka_id,
							'full',
							array(
								'alt'     => 0 === $keka_i ? $keka_p->get_name() : '',
								'loading' => $keka_i ? 'lazy' : 'eager',
							)
						);
						?>
												</figure>
					<?php else : ?>
						<figure class="shot" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', array( 'alt' => $keka_p->get_name() ) ); ?></figure>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<div class="panel"><div class="panel-in">
				<p class="crumbs t-xs"><a href="<?php echo esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"><?php esc_html_e( 'Shop', 'keka' ); ?></a>
				<?php
				if ( $keka_cat ) :
					?>
					<span>/</span><a href="<?php echo esc_url( (string) get_term_link( $keka_cat ) ); ?>"><?php echo esc_html( $keka_cat->name ); ?></a><?php endif; ?></p>
				<h1><?php echo esc_html( $keka_p->get_name() ); ?></h1>
				<?php
				if ( keka_shop_on() ) :
					?>
					<div class="price"><?php echo wp_kses_post( $keka_p->get_price_html() ); ?></div><?php endif; ?>
				<?php $keka_colour = $keka_p->get_attribute( 'Colour' ); ?>
				<?php if ( $keka_colour ) : ?>
					<div class="opt"><div class="opt-h t-xs"><span><?php esc_html_e( 'Colour', 'keka' ); ?></span></div><span class="colour"><?php echo esc_html( $keka_colour ); ?></span></div>
				<?php endif; ?>
				<?php woocommerce_output_all_notices(); ?>
				<?php if ( $keka_shop ) : ?>
					<form class="keka-cart" action="<?php echo esc_url( (string) get_permalink() ); ?>" method="post" novalidate>
						<?php if ( $keka_sizes ) : ?>
							<fieldset class="opt"><legend class="opt-h t-xs"><span><?php esc_html_e( 'Size', 'keka' ); ?></span><span class="grey"><?php esc_html_e( 'Unisex', 'keka' ); ?></span></legend>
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
						<div class="add-row"><button type="submit" class="btn wide js-add"><?php esc_html_e( 'Add to bag', 'keka' ); ?></button></div>
						<p class="add-msg" role="status"></p>
					</form>
				<?php endif; ?>
				<div class="desc entry"><?php the_content(); ?></div>
				<div class="acc">
					<?php if ( $keka_p->get_short_description() ) : ?>
						<details open><summary><?php esc_html_e( 'Details', 'keka' ); ?></summary><div class="entry"><?php echo wp_kses_post( wpautop( $keka_p->get_short_description() ) ); ?></div></details>
					<?php endif; ?>
					<?php if ( $keka_look['look'] ) : ?>
						<details<?php echo $keka_p->get_short_description() ? '' : ' open'; ?>><summary><?php esc_html_e( 'The look', 'keka' ); ?></summary><p>
							<?php
							echo esc_html( sprintf( /* translators: %s: look name */ __( 'Shown in the look “%s”.', 'keka' ), get_the_title( $keka_look['look'] ) ) );
							if ( $keka_lcoll ) {
								echo ' <a href="' . esc_url( (string) get_permalink( $keka_lcoll ) ) . '">' . esc_html( sprintf( /* translators: %s: collection */ __( 'View %s', 'keka' ), get_the_title( $keka_lcoll ) ) ) . '</a>';
							}
							?>
						</p></details>
					<?php endif; ?>
					<details><summary><?php esc_html_e( 'Delivery and returns', 'keka' ); ?></summary><p><?php esc_html_e( 'Delivery options and costs are shown at checkout. Pieces can be returned unworn within the period stated in the terms of sale.', 'keka' ); ?></p></details>
				</div>
				<?php if ( $keka_mate ) : ?>
					<a class="mate" href="<?php echo esc_url( (string) get_permalink( $keka_mate->get_id() ) ); ?>">
						<span class="ph"><?php keka_the_image( (int) $keka_mate->get_image_id(), 'woocommerce_thumbnail', array( 'alt' => '' ) ); ?></span>
						<span><span class="t-xs grey"><?php esc_html_e( 'Complete the look', 'keka' ); ?></span><b><?php echo esc_html( $keka_mate->get_name() ); ?></b>
						<?php
						if ( keka_shop_on() ) :
							?>
							<span><?php echo wp_kses_post( $keka_mate->get_price_html() ); ?></span><?php endif; ?></span>
					</a>
				<?php endif; ?>
			</div></div>
		</div>
		<?php
		$keka_rel = array_filter( array_map( 'wc_get_product', wc_get_related_products( $keka_p->get_id(), 4, $keka_look['others'] ) ) );
		if ( $keka_rel ) :
			?>
			<section class="sec" aria-labelledby="more-h">
				<div class="sec-row"><h2 class="t-m rv-line" id="more-h"><?php esc_html_e( 'You may also like', 'keka' ); ?></h2><a class="link rv" href="<?php echo esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"><?php esc_html_e( 'All pieces', 'keka' ); ?></a></div>
				<div class="pgrid"><?php array_map( 'keka_pcard', $keka_rel ); ?></div>
			</section>
		<?php endif; ?>
	</main>
	<?php
	if ( WC()->structured_data instanceof WC_Structured_Data ) {
		WC()->structured_data->generate_product_data( $keka_p );
	}
endwhile;
get_footer();
