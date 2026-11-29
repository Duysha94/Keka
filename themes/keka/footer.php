<?php
/**
 * Footer, uncovered under the page: newsletter, links, the logo.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
?>
<footer class="foot">
	<div class="foot-grid">
		<div class="news-l">
			<p class="t-s"><?php esc_html_e( 'Newsletter', 'keka' ); ?></p>
			<p><?php esc_html_e( 'New collections, runway shows and the opening of the store.', 'keka' ); ?></p>
			<?php keka_newsletter_form( 'foot' ); ?>
		</div>
		<?php if ( keka_shop_on() && taxonomy_exists( 'product_cat' ) ) : ?>
			<div>
				<p class="t-s"><?php esc_html_e( 'Shop', 'keka' ); ?></p>
				<ul>
					<?php if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) : ?>
						<li><a href="<?php echo esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"><?php esc_html_e( 'All pieces', 'keka' ); ?></a></li>
					<?php endif; ?>
					<?php
					$keka_cats = get_terms(
						array(
							'taxonomy'   => 'product_cat',
							'hide_empty' => true,
							'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
						)
					);
					foreach ( is_array( $keka_cats ) ? $keka_cats : array() as $keka_cat ) :
						?>
						<li><a href="<?php echo esc_url( (string) get_term_link( $keka_cat ) ); ?>"><?php echo esc_html( $keka_cat->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<div>
			<p class="t-s">KEKA</p>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => '',
					'menu_class'     => 'foot-list',
					'depth'          => 1,
					'fallback_cb'    => 'keka_menu_fallback',
				)
			);
			?>
		</div>
		<?php $keka_social = keka_social(); ?>
		<?php if ( $keka_social ) : ?>
			<div>
				<p class="t-s"><?php esc_html_e( 'Follow', 'keka' ); ?></p>
				<ul>
					<?php foreach ( $keka_social as $keka_label => $keka_href ) : ?>
						<li><a href="<?php echo esc_url( $keka_href ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $keka_label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
	<p class="foot-mark" aria-hidden="true">KEKA</p>
	<div class="foot-row"><p class="t-xs"><?php esc_html_e( 'Be like KEKA', 'keka' ); ?></p><p class="t-xs">© KEKA <?php echo esc_html( gmdate( 'Y' ) ); ?></p></div>
</footer>

<?php if ( keka_shop_on() ) : ?>
	<dialog id="bag" aria-labelledby="bag-title">
		<button type="button" class="dlg-close" data-close><?php esc_html_e( 'Close', 'keka' ); ?></button>
		<div class="dlg-body bag-body">
			<h2 class="t-m" id="bag-title"><?php esc_html_e( 'Bag', 'keka' ); ?></h2>
			<ul class="bag-list"></ul>
			<p class="bag-empty"><?php esc_html_e( 'Your bag is empty.', 'keka' ); ?></p>
			<p class="bag-sum t-s" hidden><span><?php esc_html_e( 'Total', 'keka' ); ?></span><span class="bag-total"></span></p>
			<a class="btn wide bag-checkout" href="<?php echo esc_url( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '#' ); ?>" hidden><?php esc_html_e( 'Checkout', 'keka' ); ?></a>
			<p class="bag-note"><?php esc_html_e( 'Delivery and returns are shown at checkout.', 'keka' ); ?></p>
		</div>
	</dialog>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
