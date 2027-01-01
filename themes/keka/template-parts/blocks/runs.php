<?php
/**
 * Block: the shows, one per line.
 *
 * @package Keka
 * @var array{title: string, meta: string, rows: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_rows = class_exists( '\Keka\Core\Blocks' ) ? \Keka\Core\Blocks::rows( $args['rows'] ) : array();
if ( ! $keka_rows ) {
	return;
}
$keka_uid = wp_unique_id( 'runs-' );
?>
<section class="sec" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="sec-row"><h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( $args['title'] ); ?></h2><span class="t-xs grey rv"><?php echo esc_html( $args['meta'] ); ?></span></div>
	<div class="runs-wrap"><ol class="runs">
		<?php
		foreach ( $keka_rows as $keka_r ) :
			[ $keka_date, $keka_title, $keka_place, $keka_href ] = array_pad( $keka_r, 4, '' );
			$keka_inner = '<span class="t-xs grey">' . esc_html( $keka_date ) . '</span><span class="t-s">' . esc_html( $keka_title ) . '</span><span class="t-xs r">' . esc_html( $keka_place ) . '</span>';
			?>
			<li class="rv"><?php echo $keka_href ? '<a href="' . esc_url( $keka_href ) . '">' . $keka_inner . '</a>' : '<div class="run">' . $keka_inner . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- parts escaped above. ?></li>
		<?php endforeach; ?>
	</ol></div>
</section>
