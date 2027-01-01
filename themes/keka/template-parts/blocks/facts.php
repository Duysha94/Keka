<?php
/**
 * Block: facts in columns, each with a link if it has one. The address "topic:Subject" leads to the form of the
 * page with that subject chosen.
 *
 * @package Keka
 * @var array{rows: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_rows = class_exists( '\Keka\Core\Blocks' ) ? \Keka\Core\Blocks::rows( $args['rows'] ) : array();
if ( ! $keka_rows ) {
	return;
}
?>
<dl class="facts">
	<?php
	foreach ( $keka_rows as $keka_r ) :
		[ $keka_label, $keka_text, $keka_say, $keka_href ] = array_pad( $keka_r, 4, '' );
		$keka_topic                                        = str_starts_with( $keka_href, 'topic:' ) ? trim( substr( $keka_href, 6 ) ) : '';
		?>
		<div class="rv"><dt class="t-xs"><?php echo esc_html( $keka_label ); ?></dt><dd><?php echo esc_html( $keka_text ); ?></dd>
		<?php
		if ( '' !== $keka_say && '' !== $keka_href ) {
			printf( '<dd><a class="link" href="%s"%s>%s</a></dd>', esc_url( $keka_topic ? '#enquiry' : $keka_href ), $keka_topic ? ' data-topic="' . esc_attr( $keka_topic ) . '"' : '', esc_html( $keka_say ) );
		}
		?>
		</div>
	<?php endforeach; ?>
</dl>
