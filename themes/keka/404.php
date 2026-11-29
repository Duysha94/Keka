<?php
/**
 * Not found.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="content" data-page="404" class="closed">
	<h1 class="t-m"><?php esc_html_e( 'Not found', 'keka' ); ?></h1>
	<p class="t-l"><?php esc_html_e( 'This page has walked off', 'keka' ); ?></p>
	<p><a class="link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the home page', 'keka' ); ?></a></p>
</main>
<?php
get_footer();
