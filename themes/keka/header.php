<?php
/**
 * Header: menu on the left, the logo in the middle, the bag on the right.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#content"><?php esc_html_e( 'Skip to content', 'keka' ); ?></a>
<header class="top">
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
	<button type="button" class="menu-btn" aria-expanded="false" aria-controls="menu"><?php esc_html_e( 'Menu', 'keka' ); ?></button>
	<a class="mark" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: site name */ __( '%s, home', 'keka' ), get_bloginfo( 'name' ) ) ); ?>">KEKA</a>
	<div class="top-r">
		<?php if ( keka_shop_on() ) : ?>
			<button type="button" class="bag-btn" aria-haspopup="dialog"><?php esc_html_e( 'Bag', 'keka' ); ?> (<span class="bag-n"><?php echo esc_html( (string) ( function_exists( 'keka_bag_count' ) ? keka_bag_count() : 0 ) ); ?></span>)</button>
		<?php endif; ?>
	</div>
</header>
<nav id="menu" class="menu" aria-label="<?php esc_attr_e( 'Main', 'keka' ); ?>" hidden>
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'keka' ); ?></a>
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
</nav>
