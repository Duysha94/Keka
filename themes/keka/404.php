<?php
/**
 * Not found.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="content" data-page="404" class="closed">
	<p class="t-xs grey">404</p>
	<h1 class="t-l"><?php keka_e( 'nf_title' ); ?></h1>
	<p class="grey"><?php keka_e( 'nf_text' ); ?></p>
	<?php keka_search_form(); ?>
	<?php keka_ways_on(); ?>
</main>
<?php
get_footer();
