<?php
/**
 * The home page: its content is built from KEKA blocks in the editor.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
if ( 'posts' === get_option( 'show_on_front' ) ) {
	get_template_part( 'home' );
	return;
}
get_header();
?>
<main id="content" data-page="home">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php if ( function_exists( 'keka_setting' ) && keka_setting( 'curtain', true ) ) : ?>
	<div class="curtain" aria-hidden="true" hidden><div class="cm"><span style="--i:0">K</span><span style="--i:1">E</span><span style="--i:2">K</span><span style="--i:3">A</span></div><div class="cl"></div></div>
<?php endif; ?>
<?php
get_footer();
