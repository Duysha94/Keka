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
	<p class="t-xs grey">404</p>
	<h1 class="t-l"><?php keka_e( 'nf_title' ); ?></h1>
	<p class="grey"><?php keka_e( 'nf_text' ); ?></p>
	<p class="links"><a class="link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php keka_e( 'back_home' ); ?></a><a class="link" href="<?php echo esc_url( keka_collections_url() ); ?>"><?php keka_e( 'all_colls' ); ?></a></p>
</main>
<?php
get_footer();
