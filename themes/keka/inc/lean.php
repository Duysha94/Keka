<?php
/**
 * Scripts and styles of other plugins only where they do something.
 *
 * Nothing that is seen or used is taken away: the galleries and the lightbox are the theme's own, the bag is on the
 * page only while the shop shows, a form's script comes with the form. Every rule can be switched off:
 * add_filter( 'keka_lean', '__return_false' ).
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Whether plugin files are kept to the pages that need them.
 */
function keka_lean(): bool {
	/**
	 * Keep plugin scripts and styles to the pages that need them.
	 *
	 * @param bool $lean Keep them.
	 */
	return ! is_admin() && (bool) apply_filters( 'keka_lean', true );
}

/**
 * The texts drawn on this page: the page itself, the News, Shop or Coming soon page behind an archive.
 */
function keka_page_text(): string {
	static $text = null;
	if ( null !== $text ) {
		return $text;
	}
	$ids = array();
	if ( is_singular() ) {
		$ids[] = (int) get_queried_object_id();
	} elseif ( is_home() ) {
		$ids[] = (int) get_option( 'page_for_posts' );
	}
	$text = '';
	foreach ( array_filter( $ids ) as $id ) {
		$text .= (string) get_post_field( 'post_content', $id );
	}
	return $text;
}

/**
 * A form of Contact Form 7 is on this page.
 */
function keka_has_form(): bool {
	$text  = keka_page_text();
	$foot  = function_exists( 'keka_setting' ) ? (string) keka_setting( 'newsletter', '' ) : '';
	$marks = '#\[contact-form|wp:contact-form-7/|wp:keka/form#';
	return (bool) preg_match( $marks, $text ) || (bool) preg_match( $marks, $foot );
}

/**
 * A gallery of Simply Gallery the theme does not draw itself (it draws those with a list of photographs).
 */
function keka_has_foreign_gallery(): bool {
	preg_match_all( '#<!-- wp:pgcsimplygalleryblock/\S+ (\{.*?\}) /?-->#s', keka_page_text(), $found );
	foreach ( $found[1] as $attrs ) {
		if ( ! str_contains( $attrs, '"images":[{' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Contact Form 7 loads its files only with a form.
 *
 * @param bool $load Load.
 */
function keka_form_files( $load ): bool {
	return $load && ( ! keka_lean() || keka_has_form() );
}
add_filter( 'wpcf7_load_js', 'keka_form_files' );
add_filter( 'wpcf7_load_css', 'keka_form_files' );

/**
 * Whether a script is built on jQuery, directly or through another one.
 *
 * @param string   $handle Script.
 * @param string[] $seen   Scripts already looked at.
 */
function keka_needs_jquery( string $handle, array $seen = array() ): bool {
	$script = wp_scripts()->registered[ $handle ] ?? null;
	if ( ! $script || in_array( $handle, $seen, true ) ) {
		return false;
	}
	$seen[] = $handle;
	foreach ( $script->deps as $dep ) {
		if ( str_starts_with( $dep, 'jquery' ) || keka_needs_jquery( $dep, $seen ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Take the files of some plugins off the page.
 */
function keka_lean_files(): void {
	if ( ! keka_lean() ) {
		return;
	}
	$off = array();
	if ( ! keka_has_foreign_gallery() ) {
		$off[] = '/plugins/simply-gallery-block/';
	}
	// While the shop is closed to the visitor there is no price, bag or currency on any page.
	if ( ! keka_shop_on() ) {
		$off[] = '/plugins/woocommerce/';
		$off[] = '/plugins/woocommerce-currency-switcher/';
		$off[] = '/simple-cloudflare-turnstile/js/integrations/woocommerce';
	}
	if ( ! $off ) {
		return;
	}
	foreach ( array( wp_scripts(), wp_styles() ) as $files ) {
		foreach ( $files->queue as $handle ) {
			$src = isset( $files->registered[ $handle ] ) ? (string) $files->registered[ $handle ]->src : '';
			foreach ( $off as $part ) {
				if ( str_contains( $src, $part ) ) {
					$files->dequeue( $handle );
				}
			}
		}
	}
	// jQuery was asked for by the shop's plugins: with them gone it stays only if a script on the page is built on it.
	if ( ! keka_shop_on() ) {
		$scripts = wp_scripts();
		foreach ( array_diff( $scripts->queue, array( 'jquery', 'jquery-core', 'jquery-migrate' ) ) as $handle ) {
			if ( keka_needs_jquery( $handle ) ) {
				return;
			}
		}
		$scripts->dequeue( array( 'jquery', 'jquery-core', 'jquery-migrate' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'keka_lean_files', PHP_INT_MAX );
add_action( 'wp_print_footer_scripts', 'keka_lean_files', 1 );

/**
 * WordPress's script that swaps emoji for pictures: every current device draws them itself.
 */
function keka_no_emoji_script(): void {
	if ( keka_lean() ) {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
	}
}
add_action( 'template_redirect', 'keka_no_emoji_script' );
