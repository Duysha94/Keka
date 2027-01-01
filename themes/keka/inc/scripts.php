<?php
/**
 * The theme's scripts: native modules. Every page gets the core and the site module; each block asks for the module that
 * moves it, so a page never loads what it does not show. Sources are in src/js, made by "npm run build".
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Tell WordPress of every module. Nothing is loaded by this.
 */
function keka_register_scripts(): void {
	// Readable files for a developer: "npm run dev" writes them, SCRIPT_DEBUG shows them.
	$dir     = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG && is_dir( get_template_directory() . '/assets/js/dev' ) ? '/assets/js/dev/' : '/assets/js/';
	$modules = array(
		'core'     => array(),
		'walk'     => array( '@keka/core' ),
		'flight'   => array( '@keka/core' ),
		'rows'     => array( '@keka/core' ),
		'about'    => array( '@keka/core' ),
		'lookbook' => array( '@keka/core' ),
		'shop'     => array( '@keka/core' ),
		'lightbox' => array( '@keka/core' ),
		'site'     => array(
			'@keka/core',
			// The full-screen window comes when the page has settled, or with the first press on a photograph.
			array(
				'id'     => '@keka/lightbox',
				'import' => 'dynamic',
			),
		),
	);
	foreach ( $modules as $name => $needs ) {
		wp_register_script_module( '@keka/' . $name, get_template_directory_uri() . $dir . $name . '.js', $needs, KEKA_THEME_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'keka_register_scripts' );

/**
 * This page shows something that needs a module.
 *
 * @param 'walk'|'flight'|'rows'|'about'|'lookbook' $name Module.
 */
function keka_script( string $name ): void {
	if ( ! is_admin() ) {
		wp_enqueue_script_module( '@keka/' . $name );
	}
}

/**
 * The site module comes last of all: it starts what the others have prepared (one that comes later still is laid out at
 * once). What the modules are told stands above them, for they do not wait for the end of the page.
 */
function keka_enqueue_site_script(): void {
	if ( keka_shop_on() ) {
		wp_enqueue_script_module( '@keka/shop' );
	}
	wp_enqueue_script_module( '@keka/site' );
	wp_print_inline_script_tag(
		(string) wp_json_encode( keka_script_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
		array(
			'type' => 'application/json',
			'id'   => 'wp-script-module-data-@keka/core',
		)
	);
}
add_action( 'wp_footer', 'keka_enqueue_site_script', 1 );

/**
 * The modules run as soon as they are here. Left as they are, they would wait for every script further down the page: a
 * spam guard or a counter that answers late would hold back the menu and the texts, which appear with the theme's script.
 *
 * @param array<string, string|bool> $tag Attributes of a script tag.
 * @return array<string, string|bool>
 */
function keka_script_at_once( array $tag ): array {
	if ( 'module' === ( $tag['type'] ?? '' ) && str_starts_with( (string) ( $tag['id'] ?? '' ), '@keka/' ) ) {
		$tag['async'] = true;
	}
	return $tag;
}
add_filter( 'wp_script_attributes', 'keka_script_at_once' );

/**
 * What the scripts are told: addresses and words.
 *
 * @return array<string, mixed>
 */
function keka_script_data(): array {
	$data = array();
	$text = array(
		'sending'  => keka_t( 'sending' ),
		'error'    => keka_t( 'error' ),
		'thanks'   => keka_t( 'thanks' ),
		'bademail' => keka_t( 'bademail' ),
		'pause'    => keka_t( 'pause' ),
		'play'     => keka_t( 'play' ),
		'finale'   => keka_t( 'finale' ),
		'lineup'   => keka_t( 'lineup' ),
		'close'    => keka_t( 'close' ),
		'prev'     => keka_t( 'prev' ),
		'next'     => keka_t( 'next' ),
		'photo'    => __( 'Photograph', 'keka' ),
		/* translators: 1: look number, 2: number of looks, 3: look name */
		'lookOf'   => __( 'Look %1$s of %2$s, %3$s', 'keka' ),
	);
	if ( keka_shop_on() ) {
		$data['store'] = esc_url_raw( rest_url( 'wc/store/v1/' ) );
		$data['nonce'] = wp_create_nonce( 'wc_store_api' );
		$text         += array(
			'added'  => keka_t( 'added' ),
			'add'    => keka_t( 'add_bag' ),
			'remove' => keka_t( 'remove' ),
			'size'   => keka_t( 'size' ),
			'choose' => keka_t( 'choose' ),
			'sold'   => keka_t( 'sold_out' ),
			'view'   => keka_t( 'view_piece' ),
		);
	}
	$data['subscribe'] = esc_url_raw( rest_url( 'keka/v1/subscribe' ) );
	$data['text']      = $text;
	return $data;
}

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
