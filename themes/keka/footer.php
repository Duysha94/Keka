<?php
/**
 * Footer, uncovered under the page: newsletter (unless the page has just offered it), links, the logo.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<footer class="foot">
	<div class="foot-grid<?php echo keka_signup_on_page() ? ' no-news' : ''; ?>">
		<?php if ( ! keka_signup_on_page() ) : ?>
			<div class="news-l">
				<p class="t-s"><?php keka_e( 'foot_news' ); ?></p>
				<p><?php keka_e( 'foot_news_txt' ); ?></p>
				<?php keka_newsletter_form( 'foot' ); ?>
			</div>
		<?php endif; ?>
		<?php if ( keka_shop_on() && taxonomy_exists( 'product_cat' ) ) : ?>
			<div>
				<p class="t-s"><?php keka_e( 'foot_shop' ); ?></p>
				<ul>
					<?php if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) : ?>
						<li><a href="<?php echo esc_url( (string) get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"><?php keka_e( 'all_pieces' ); ?></a></li>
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
						<li><a href="<?php echo esc_url( keka_term_url( $keka_cat ) ); ?>"><?php echo esc_html( $keka_cat->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<div>
			<p class="t-s"><?php keka_e( 'foot_brand' ); ?></p>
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
				<p class="t-s"><?php keka_e( 'foot_follow' ); ?></p>
				<ul>
					<?php foreach ( $keka_social as $keka_label => $keka_href ) : ?>
						<li><a href="<?php echo esc_url( $keka_href ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $keka_label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
	<p class="foot-mark" aria-hidden="true"><?php echo keka_logo( 'foot-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own SVG. ?></p>
	<div class="foot-row"><p class="t-xs"><?php keka_e( 'foot_motto' ); ?></p><p class="t-xs"><?php echo esc_html( str_replace( '{year}', (string) wp_date( 'Y' ), keka_t( 'foot_copy' ) ) ); ?></p></div>
</footer>

<?php if ( keka_shop_on() ) : ?>
	<dialog id="bag" aria-labelledby="bag-title">
		<button type="button" class="dlg-close" data-close><?php keka_e( 'close' ); ?></button>
		<div class="dlg-body bag-body">
			<h2 class="t-m" id="bag-title"><?php keka_e( 'bag' ); ?></h2>
			<ul class="bag-list"></ul>
			<p class="bag-empty"><?php keka_e( 'bag_empty' ); ?></p>
			<p class="bag-sum t-s" hidden><span><?php keka_e( 'total' ); ?></span><span class="bag-total"></span></p>
			<a class="btn wide bag-checkout" href="<?php echo esc_url( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '#' ); ?>" hidden><?php keka_e( 'checkout' ); ?></a>
			<p class="bag-note"><?php keka_e( 'bag_note' ); ?></p>
			<p class="bag-more"><a class="link" href="<?php echo esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '#' ); ?>"><?php keka_e( 'view_bag' ); ?></a></p>
		</div>
	</dialog>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
