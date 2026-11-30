<?php
/**
 * Theme setup: supports, menus, image sizes (never cropped).
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		load_theme_textdomain( 'keka', get_template_directory() . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'editor-styles' );
		// KEKA Core shows the theme's own Coming soon page while the store is closed (coming-soon.php).
		add_theme_support( 'keka-coming-soon' );
		add_editor_style( 'assets/css/editor.css' );
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 700,
				'single_image_width'    => 1200,
				'product_grid'          => array(
					'default_columns' => 4,
					'min_columns'     => 2,
					'max_columns'     => 4,
				),
			)
		);
		register_nav_menus(
			array(
				'primary' => __( 'Main menu', 'keka' ),
				'footer'  => __( 'Footer menu', 'keka' ),
			)
		);
	}
);

// Photographs are never cropped: shop images keep their own proportions.
foreach ( array( 'woocommerce_get_image_size_thumbnail', 'woocommerce_get_image_size_single', 'woocommerce_get_image_size_gallery_thumbnail' ) as $keka_hook ) {
	add_filter(
		$keka_hook,
		static function ( array $size ): array {
			$size['height'] = 0;
			$size['crop']   = 0;
			return $size;
		}
	);
}

/**
 * Pages that are built from KEKA blocks draw edge to edge; ordinary pages get a reading column.
 *
 * @param int|null $post_id Post.
 */
function keka_is_block_page( ?int $post_id = null ): bool {
	$post = get_post( $post_id );
	return $post instanceof WP_Post && str_contains( $post->post_content, '<!-- wp:keka/' );
}

/**
 * Dark header over pages that are dark throughout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function keka_body_class( array $classes ): array {
	if ( is_home() || ( is_archive() && 'post' === get_post_type() ) ) {
		$classes[] = 'keka-dark-page';
	}
	if ( ! function_exists( 'keka_shop_visible' ) ) {
		$classes[] = 'keka-shop-off';
	}
	return $classes;
}
add_filter( 'body_class', 'keka_body_class' );

/**
 * News archive: room for a long stack of cards.
 *
 * @param WP_Query $query Query.
 */
function keka_news_query( WP_Query $query ): void {
	if ( ! is_admin() && $query->is_main_query() && $query->is_home() ) {
		$query->set( 'posts_per_page', 12 );
	}
}
add_action( 'pre_get_posts', 'keka_news_query' );

/**
 * The menu marks the right section: a collection marks Collections, a piece marks Shop; News is marked
 * only for stories (WordPress marks the posts page for every single entry that is not a page).
 *
 * @param string[] $classes Item classes.
 * @param mixed    $item    Menu item.
 * @return string[]
 */
function keka_menu_current( array $classes, $item ): array {
	// A menu item carries its link fields as extra properties of the post.
	$link = is_object( $item ) ? get_object_vars( $item ) : array();
	if ( 'post_type' !== ( $link['type'] ?? '' ) || 'page' !== ( $link['object'] ?? '' ) ) {
		return $classes;
	}
	$page    = (int) ( $link['object_id'] ?? 0 );
	$story   = is_singular( 'post' ) || is_category() || is_tag() || is_date() || is_author();
	$section = 0;
	if ( is_singular( 'keka_collection' ) || is_post_type_archive( 'keka_collection' ) ) {
		$section = (int) get_option( 'keka_collections_page' );
	} elseif ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		$section = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
	}
	if ( (int) get_option( 'page_for_posts' ) === $page && ! $story && ! is_home() ) {
		$classes = array_values( array_diff( $classes, array( 'current_page_parent', 'current-menu-parent', 'current-menu-ancestor' ) ) );
	}
	if ( $section && $section === $page ) {
		$classes[] = 'current_page_parent';
	}
	return $classes;
}
add_filter( 'nav_menu_css_class', 'keka_menu_current', 10, 2 );
