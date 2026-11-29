<?php
/**
 * Pagination for lists.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
$keka_links = paginate_links(
	array(
		'type'      => 'array',
		'prev_text' => __( 'Previous', 'keka' ),
		'next_text' => __( 'Next', 'keka' ),
	)
);
if ( $keka_links ) :
	?>
	<nav class="pager" aria-label="<?php esc_attr_e( 'Pages', 'keka' ); ?>"><?php echo wp_kses_post( implode( '', $keka_links ) ); ?></nav>
	<?php
endif;
