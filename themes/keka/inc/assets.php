<?php
/**
 * Styles, the script and the font.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the theme's style and script.
 */
function keka_assets(): void {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'keka', $uri . '/assets/css/site.css', array(), KEKA_THEME_VERSION );
	wp_enqueue_script(
		'keka',
		$uri . '/assets/js/site.js',
		array(),
		KEKA_THEME_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	$shop = function_exists( 'keka_shop_visible' ) && keka_shop_visible();
	wp_localize_script(
		'keka',
		'KEKA',
		array(
			'shop'      => $shop,
			'store'     => $shop ? esc_url_raw( rest_url( 'wc/store/v1/' ) ) : '',
			'nonce'     => $shop ? wp_create_nonce( 'wc_store_api' ) : '',
			'checkout'  => $shop && function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
			'subscribe' => esc_url_raw( rest_url( 'keka/v1/subscribe' ) ),
			'curtain'   => is_front_page() && function_exists( 'keka_setting' ) && keka_setting( 'curtain', true ),
			'text'      => array(
				'added'    => __( 'Added', 'keka' ),
				'add'      => __( 'Add to bag', 'keka' ),
				'remove'   => __( 'Remove', 'keka' ),
				'size'     => __( 'Size', 'keka' ),
				'choose'   => __( 'Choose a size', 'keka' ),
				'error'    => __( 'Something went wrong. Please try again.', 'keka' ),
				'thanks'   => __( 'Thank you. We will write to you.', 'keka' ),
				'bademail' => __( 'Enter an email address like name@example.com.', 'keka' ),
				'pause'    => __( 'Pause', 'keka' ),
				'play'     => __( 'Play', 'keka' ),
				'emptyBag' => __( 'Your bag is empty.', 'keka' ),
				/* translators: 1: look number, 2: number of looks, 3: look name */
				'lookOf'   => __( 'Look %1$s of %2$s, %3$s', 'keka' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'keka_assets' );

/**
 * Preload the Latin face of Montserrat; the others load when a page needs them.
 */
function keka_preload_font(): void {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . '/assets/fonts/montserrat-latin.woff2' ) );
}
add_action( 'wp_head', 'keka_preload_font', 1 );

// WooCommerce's own front-end styles are replaced by the theme's.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
