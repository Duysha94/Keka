<?php
/**
 * KEKA against the WooCommerce that is installed, to be run after each of its updates: dev/wp eval-file dev/woo.php
 * It reads WooCommerce's own files: a hook it has added to its shop pages, a function it has taken away or a class
 * name its blocks no longer use is named here.
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.

$keka_bad = 0;
$keka_ok  = static function ( string $name, array $wrong, string $note = '' ) use ( &$keka_bad ): void {
	$keka_bad += $wrong ? 1 : 0;
	echo ( $wrong ? 'FAIL  ' : 'PASS  ' ) . $name . ( $note ? "  ($note)" : '' ) . ( $wrong ? "\n      " . implode( "\n      ", $wrong ) : '' ) . "\n";
};
$files = static function ( string $dir, string $ext ): array {
	$out = array();
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
		if ( preg_match( '#\.(' . $ext . ')$#', $f->getFilename() ) ) {
			$out[] = $f->getPathname();
		}
	}
	return $out;
};
$woo   = WC()->plugin_path();
$theme = realpath( get_template_directory() );
$core  = realpath( dirname( \Keka\Core\FILE ) );
echo 'WooCommerce ' . WC_VERSION . ', WordPress ' . get_bloginfo( 'version' ) . ', PHP ' . PHP_VERSION . "\n";
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );

// 1. No copies of WooCommerce's templates.
$copies = array();
foreach ( $files( $woo . '/templates', 'php' ) as $f ) {
	$name = substr( $f, strlen( $woo . '/templates/' ) );
	$used = apply_filters( 'wc_get_template', wc_locate_template( $name ), $name, array(), WC()->template_path(), $woo . '/templates/' );
	if ( ! str_starts_with( (string) $used, $woo ) ) {
		$copies[] = $name . ' -> ' . $used;
	}
}
$keka_ok( 'The theme holds no copies of WooCommerce\'s templates', $copies );

// 2. Every hook of WooCommerce's shop pages is called on the theme's.
$hooks = array();
$parts = array(
	'piece' => array( 'single-product.php', 'content-single-product.php', 'single-product/meta.php', 'single-product/product-image.php', 'single-product/add-to-cart/variable.php', 'single-product/add-to-cart/variation-add-to-cart-button.php' ),
	'shop'  => array( 'archive-product.php', 'content-product.php' ),
);
$seen = array( 'piece' => array(), 'shop' => array() );
$draw = static function ( string $page, string $url, array $query ) use ( &$seen ): string {
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'] = new WP_Query( $query );
	$_SERVER['REQUEST_URI']  = $url;
	$note = static function ( $tag ) use ( &$seen, $page ): void { $seen[ $page ][ $tag ] = true; };
	// An empty listener on the cards' hooks: with nobody listening the theme does not call them.
	foreach ( array( 'shop_loop', 'before_shop_loop_item', 'before_shop_loop_item_title', 'shop_loop_item_title', 'after_shop_loop_item_title', 'after_shop_loop_item' ) as $h ) {
		add_action( 'woocommerce_' . $h, '__return_null' );
	}
	add_action( 'all', $note );
	ob_start();
	$file = WC_Template_Loader::template_loader( '' );
	include $file;
	$html = (string) ob_get_clean();
	remove_action( 'all', $note );
	return substr( $file, strlen( get_template_directory() ) + 1 ) . "\n" . $html;
};
if ( ! WC()->cart ) {
	wc_load_cart();
}
$one   = wc_get_products( array( 'limit' => 1, 'type' => 'variable', 'slug' => 'belted-trench' ) )[0] ?? wc_get_products( array( 'limit' => 1, 'type' => 'variable' ) )[0];
$piece = $draw( 'piece', wp_make_link_relative( $one->get_permalink() ), array( 'post_type' => 'product', 'p' => $one->get_id() ) );
$shop  = $draw( 'shop', wp_make_link_relative( wc_get_page_permalink( 'shop' ) ), array( 'post_type' => 'product', 'posts_per_page' => 4 ) );
foreach ( $parts as $page => $names ) {
	$lost = array();
	$all  = 0;
	foreach ( $names as $name ) {
		preg_match_all( "#do_action\(\s*'(woocommerce_[a-z_]+)'#", (string) file_get_contents( "$woo/templates/$name" ), $m );
		foreach ( array_unique( $m[1] ) as $hook ) {
			++$all;
			// With pieces to show this one is never called, neither by WooCommerce.
			if ( empty( $seen[ $page ][ $hook ] ) && 'woocommerce_no_products_found' !== $hook ) {
				$lost[] = "$hook  ($name)";
			}
		}
	}
	$keka_ok( "The $page page calls every hook of WooCommerce's own", $lost, "$all hooks" );
}
$keka_ok( 'The theme\'s pages are the ones shown', array_filter( array( str_starts_with( $piece, 'shop/piece.php' ) ? '' : strtok( $piece, "\n" ), str_starts_with( $shop, 'shop/archive.php' ) ? '' : strtok( $shop, "\n" ) ) ) );
$keka_ok( 'A list WooCommerce draws itself has the theme\'s cards', array_filter( array( preg_match( '#<ul class="pgrid products[^>]*>\s*<li>\s*<article class="pcard#', do_shortcode( '[products limit="2"]' ) ) ? '' : substr( do_shortcode( '[products limit="2"]' ), 0, 300 ) ) ) );

// 3. What KEKA calls is there.
$gone = array();
$n    = 0;
foreach ( array_merge( $files( $theme, 'php' ), $files( $core, 'php' ) ) as $f ) {
	$t = token_get_all( (string) file_get_contents( $f ) );
	foreach ( $t as $i => $x ) {
		if ( ! is_array( $x ) || ! in_array( $x[0], array( T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED ), true ) ) {
			continue;
		}
		$name = ltrim( $x[1], '\\' );
		$call = '(' === ( $t[ $i + 1 ] ?? '' );
		$prev = $t[ $i - 1 ][0] ?? '';
		if ( $call && preg_match( '#^(wc_|woocommerce_|is_(shop|cart|checkout|product|account_page|woocommerce|product_taxonomy)$)#', $name ) && T_OBJECT_OPERATOR !== $prev && T_DOUBLE_COLON !== $prev && T_FUNCTION !== ( $t[ $i - 2 ][0] ?? '' ) ) {
			++$n;
			if ( ! function_exists( $name ) ) {
				$gone[] = "$name()  " . basename( $f ) . ':' . $x[2];
			}
		} elseif ( ! $call && preg_match( '#^(WC_[A-Z]\w+|Automattic\\\\WooCommerce\\\\.+)$#', $name ) && 'WC_VERSION' !== $name ) {
			++$n;
			if ( ! class_exists( $name ) && ! defined( $name ) ) {
				$gone[] = "$name  " . basename( $f ) . ':' . $x[2];
			}
		}
	}
	// Parts named as text: the ones the theme takes down.
	preg_match_all( "#array\( '(woocommerce_[a-z_]+)', '(w(?:oocommerce|c)_[a-z_]+)', \d+ \)#", (string) file_get_contents( $f ), $m );
	foreach ( $m[2] as $part ) {
		++$n;
		if ( ! function_exists( $part ) ) {
			$gone[] = "$part  " . basename( $f );
		}
	}
}
$keka_ok( 'Every function and class of WooCommerce KEKA uses exists', array_unique( $gone ), "$n uses" );

// 4. The class names the theme dresses are still WooCommerce's.
$hay = '';
foreach ( array_merge( $files( "$woo/templates", 'php' ), $files( "$woo/includes", 'php' ), $files( "$woo/src", 'php' ), $files( "$woo/assets/client/blocks", 'js|css' ), $files( "$woo/assets/js/frontend", 'js' ) ) as $f ) {
	if ( ! str_contains( $f, '-rtl' ) ) {
		$hay .= file_get_contents( $f );
	}
}
preg_match_all( '#\.((?:wc-block|wp-block-woocommerce|woocommerce|wc_bis)[\w-]*)#', (string) preg_replace( '#/\*.*?\*/#s', '', file_get_contents( "$theme/assets/css/shop.css" ) . file_get_contents( "$theme/assets/css/site.css" ) ), $m );
$names = array_unique( $m[1] );
$keka_ok( 'The class names the theme dresses are in WooCommerce', array_values( array_filter( $names, static fn( string $c ): bool => ! str_contains( $hay, $c ) && ! str_contains( $hay, (string) preg_replace( '#^wp-block-woocommerce-#', 'woocommerce/', (string) preg_replace( '#-block$#', '-block', $c ) ) ) && ! str_contains( $hay, (string) preg_replace( '#--.*$#', '--', $c ) ) ) ), count( $names ) . ' names' );

// 5. WooCommerce knows KEKA works with it.
$said = \Automattic\WooCommerce\Utilities\FeaturesUtil::get_compatible_features_for_plugin( plugin_basename( WP_PLUGIN_DIR . '/keka-core/keka-core.php' ) );
$keka_ok( 'KEKA declares the storage of orders, the bag and the checkout', array_diff( array( 'custom_order_tables', 'cart_checkout_blocks' ), $said['compatible'] ?? array() ), implode( ', ', $said['compatible'] ?? array() ) );
$v = \Keka\Core\Woo::versions();
echo "      needs {$v['needs']}, tried with {$v['tried']}, installed {$v['now']}: {$v['state']}\n";

echo $keka_bad ? "$keka_bad failed\n" : "all passed\n";
exit( $keka_bad ? 1 : 0 );
