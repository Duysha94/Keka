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
				'added'    => keka_t( 'added' ),
				'add'      => keka_t( 'add_bag' ),
				'remove'   => keka_t( 'remove' ),
				'size'     => keka_t( 'size' ),
				'choose'   => keka_t( 'choose' ),
				'error'    => keka_t( 'error' ),
				'thanks'   => keka_t( 'thanks' ),
				'bademail' => keka_t( 'bademail' ),
				'pause'    => keka_t( 'pause' ),
				'play'     => keka_t( 'play' ),
				'emptyBag' => keka_t( 'bag_empty' ),
				'close'    => keka_t( 'close' ),
				'prev'     => keka_t( 'prev' ),
				'next'     => keka_t( 'next' ),
				'photo'    => __( 'Photograph', 'keka' ),
				'view'     => keka_t( 'view_piece' ),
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

/**
 * Tell the stylesheet the theme script is on its way, so reveals may start hidden. Should the script never run
 * (blocked, delayed by an optimisation plugin, failed to load), the flag is taken back and everything shows.
 */
function keka_script_flag(): void {
	wp_print_inline_script_tag( "document.documentElement.classList.add('keka-js');addEventListener('load',function(){setTimeout(function(){if(!window.KEKA_ON)document.documentElement.classList.remove('keka-js');},1500);});" );
}
add_action( 'wp_head', 'keka_script_flag', 1 );
