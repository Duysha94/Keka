<?php
/**
 * KEKA theme.
 *
 * The theme draws; the KEKA Core plugin keeps the content (collections, the line-up, blocks, settings).
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'KEKA_THEME_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );

require get_template_directory() . '/inc/tokens.php';
require get_template_directory() . '/inc/texts.php';
require get_template_directory() . '/inc/logo.php';
require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/assets.php';
require get_template_directory() . '/inc/scripts.php';
require get_template_directory() . '/inc/lean.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/content.php';
require get_template_directory() . '/inc/mail.php';
require get_template_directory() . '/inc/woocommerce.php';
require get_template_directory() . '/inc/piece.php';
