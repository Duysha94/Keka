<?php
/**
 * Collections without a Collections page: the collections block with its defaults.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="content" data-page="collections">
	<?php keka_block( 'collections' ); ?>
</main>
<?php
get_footer();
