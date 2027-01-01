<?php
/**
 * Styles, the script and the font.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the theme's style and script.
 */
function keka_assets(): void {
	$uri = get_template_directory_uri();
	// The compressed files are made by "npm run build"; SCRIPT_DEBUG shows the readable ones.
	$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
	wp_enqueue_style( 'keka', $uri . '/assets/css/site' . $min . '.css', array(), KEKA_THEME_VERSION );
	if ( function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() || is_product() ) && keka_shop_on() ) {
		wp_enqueue_style( 'keka-shop', $uri . '/assets/css/shop' . $min . '.css', array( 'keka' ), KEKA_THEME_VERSION );
	}
	wp_enqueue_script(
		'keka',
		$uri . '/assets/js/site' . $min . '.js',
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
			'text'      => array(
				'added'    => keka_t( 'added' ),
				'add'      => keka_t( 'add_bag' ),
				'remove'   => keka_t( 'remove' ),
				'size'     => keka_t( 'size' ),
				'choose'   => keka_t( 'choose' ),
				'sold'     => keka_t( 'sold_out' ),
				'error'    => keka_t( 'error' ),
				'sending'  => keka_t( 'sending' ),
				'thanks'   => keka_t( 'thanks' ),
				'bademail' => keka_t( 'bademail' ),
				'pause'    => keka_t( 'pause' ),
				'finale'   => keka_t( 'finale' ),
				'lineup'   => keka_t( 'lineup' ),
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
 * The opening curtain is decided here too, before anything is drawn: once a visit, never with reduced motion,
 * so it is either there from the first paint or not at all.
 */
function keka_script_flag(): void {
	wp_print_inline_script_tag(
		"(function(d){d.classList.add('keka-js');try{if(sessionStorage.getItem('keka-curtain')==='1'||matchMedia('(prefers-reduced-motion: reduce)').matches)d.classList.add('keka-seen');}catch(e){}"
		. "addEventListener('load',function(){setTimeout(function(){if(!window.KEKA_ON)d.classList.remove('keka-js');},1500);});})(document.documentElement);"
	);
}
add_action( 'wp_head', 'keka_script_flag', 1 );

/**
 * The film's still is asked for first, so the screen shows the film's own first frame from the first paint.
 */
function keka_preload_still(): void {
	if ( ! function_exists( 'keka_setting' ) || ! keka_opens_with_film() ) {
		return;
	}
	$desktop = (int) keka_setting( 'poster_desktop', 0 );
	$mobile  = (int) keka_setting( 'poster_mobile', 0 );
	$mobile  = $mobile && (int) keka_setting( 'film_mobile', 0 ) ? $mobile : $desktop;
	foreach ( array(
		array( $desktop, '(min-aspect-ratio: 20/21)' ),
		array( $mobile, '(max-aspect-ratio: 20/21)' ),
	) as [ $id, $media ] ) {
		$url = $id ? wp_get_attachment_url( $id ) : '';
		if ( $url ) {
			printf( '<link rel="preload" as="image" href="%s" media="%s" fetchpriority="high">' . "\n", esc_url( $url ), esc_attr( $media ) );
		}
	}
}
add_action( 'wp_head', 'keka_preload_still', 2 );

/**
 * The editor shows a page as it stands on the site: the site's own styles inside the frame of the page, and only
 * there. The controls around it stay WordPress's own.
 */
add_action(
	'enqueue_block_assets',
	static function (): void {
		// Inside the frame WordPress answers "no editor here"; for the screen around it the answer is "yes".
		if ( ! is_admin() || wp_should_load_block_editor_scripts_and_styles() ) {
			return;
		}
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'keka-page', $uri . '/assets/css/site.min.css', array(), KEKA_THEME_VERSION );
		wp_enqueue_style( 'keka-page-editor', $uri . '/assets/css/editor.css', array( 'keka-page' ), KEKA_THEME_VERSION );
	}
);
