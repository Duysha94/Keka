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
 * The site module comes last of all: modules run in the order they stand, and it starts what the others have prepared.
 */
function keka_enqueue_site_script(): void {
	if ( keka_shop_on() ) {
		wp_enqueue_script_module( '@keka/shop' );
	}
	wp_enqueue_script_module( '@keka/site' );
}
add_action( 'wp_footer', 'keka_enqueue_site_script', 1 );

/**
 * What the scripts are told: addresses and words.
 *
 * @param array<string, mixed> $data Nothing yet.
 * @return array<string, mixed>
 */
function keka_script_data( array $data ): array {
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
add_filter( 'script_module_data_@keka/core', 'keka_script_data' );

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
