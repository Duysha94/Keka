<?php
/**
 * Block: facts in four columns.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_rows = class_exists( '\Keka\Core\Blocks' ) ? \Keka\Core\Blocks::rows( (string) $args['rows'] ) : array();
if ( ! $keka_rows ) {
	return;
}
?>
<dl class="facts" data-stagger>
	<?php foreach ( $keka_rows as $keka_r ) : ?>
		<div class="rv"><dt class="t-xs"><?php echo esc_html( (string) ( $keka_r[0] ?? '' ) ); ?></dt><dd><?php echo esc_html( (string) ( $keka_r[1] ?? '' ) ); ?></dd></div>
	<?php endforeach; ?>
</dl>
