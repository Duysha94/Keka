<?php
/**
 * The home page: its content is built from KEKA blocks in the editor.
 *
 * @package Keka
 */

declare( strict_types=1 );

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
<?php
get_footer();
