<?php
/**
 * Header: menu on the left, the logo in the middle, the bag on the right.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if ( is_front_page() && 'page' === get_option( 'show_on_front' ) && function_exists( 'keka_setting' ) && keka_setting( 'curtain', true ) ) : ?>
	<div class="curtain" aria-hidden="true"><div class="cm"><?php echo keka_logo( 'curtain-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own SVG. ?></div><div class="cl"></div></div>
<?php endif; ?>
<a class="skip" href="#content"><?php esc_html_e( 'Skip to content', 'keka' ); ?></a>
<header class="<?php echo esc_attr( keka_header_class() ); ?>">
	<nav class="nav" aria-label="<?php esc_attr_e( 'Main', 'keka' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => '',
				'menu_class'     => 'nav-list',
				'depth'          => 1,
				'fallback_cb'    => 'keka_menu_fallback',
			)
		);
		?>
	</nav>
	<button type="button" class="menu-btn" aria-expanded="false" aria-controls="menu"><?php keka_e( 'menu' ); ?></button>
	<a class="mark" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: site name */ __( '%s, home', 'keka' ), get_bloginfo( 'name' ) ) ); ?>"><?php echo keka_logo( 'mark-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own SVG, attributes escaped. ?></a>
	<div class="top-r">
		<?php if ( keka_shop_on() && function_exists( 'wc_get_page_permalink' ) ) : ?>
			<a class="acc-link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php keka_e( 'account' ); ?></a>
		<?php endif; ?>
		<?php if ( keka_shop_on() ) : ?>
			<button type="button" class="bag-btn" aria-haspopup="dialog"><?php keka_e( 'bag' ); ?> (<span class="bag-n"><?php echo esc_html( (string) ( function_exists( 'keka_bag_count' ) ? keka_bag_count() : 0 ) ); ?></span>)</button>
		<?php endif; ?>
	</div>
</header>
<nav id="menu" class="menu" aria-label="<?php esc_attr_e( 'Main', 'keka' ); ?>" hidden>
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php keka_e( 'home' ); ?></a>
	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'container'      => '',
			'menu_class'     => 'menu-list',
			'depth'          => 1,
			'fallback_cb'    => 'keka_menu_fallback',
		)
	);
	?>
	<?php if ( keka_shop_on() && function_exists( 'wc_get_page_permalink' ) ) : ?>
		<a class="menu-acc" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php keka_e( 'account' ); ?></a>
	<?php endif; ?>
</nav>
