<?php
/**
 * Styles and the font. The scripts are in inc/scripts.php.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the theme's styles.
 */
function keka_assets(): void {
	$uri = get_template_directory_uri();
	// Made from src/css by "npm run build"; SCRIPT_DEBUG shows the readable ones of "npm run dev" when they are there.
	$dir = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG && is_readable( get_template_directory() . '/assets/css/dev/site.css' ) ? '/assets/css/dev/' : '/assets/css/';
	wp_enqueue_style( 'keka', $uri . $dir . 'site.css', array(), KEKA_THEME_VERSION );
	if ( function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() || is_product() ) && keka_shop_on() ) {
		wp_enqueue_style( 'keka-shop', $uri . $dir . 'shop.css', array( 'keka' ), KEKA_THEME_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'keka_assets' );

/**
 * Preload the Latin face of Montserrat; the others load when a page needs them.
 */
function keka_preload_font(): void {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . '/assets/fonts/montserrat-latin.woff2' ) );
}
add_action( 'wp_head', 'keka_preload_font', 1 );

/**
 * One page is drawn into the next (src/css/motion.css says how). That it may be, the browser wants to know while the page is
 * still arriving: said in the stylesheet alone, a stylesheet that comes late says it too late, and the transition is dropped.
 */
function keka_page_transition(): void {
	echo "<style id=\"keka-transition\">@view-transition{navigation:auto}</style>\n";
}
add_action( 'wp_head', 'keka_page_transition', 1 );

// WooCommerce's own front-end styles are replaced by the theme's.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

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
	keka_prime( array( $desktop, $mobile ) );
	foreach ( array(
		array( $desktop, KEKA_SCREENS['lying'] ),
		array( $mobile, KEKA_SCREENS['upright'] ),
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
		wp_enqueue_style( 'keka-page', $uri . '/assets/css/site.css', array(), KEKA_THEME_VERSION );
		wp_enqueue_style( 'keka-page-editor', $uri . '/assets/css/editor.css', array( 'keka-page' ), KEKA_THEME_VERSION );
	}
);
