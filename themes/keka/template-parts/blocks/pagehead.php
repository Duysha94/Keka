<?php
/**
 * Block: the opening of a page.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_title = '' !== (string) $args['title'] ? (string) $args['title'] : get_the_title();
?>
<header class="lb-head page-head" data-stagger>
	<?php if ( '' !== (string) $args['label'] ) : ?>
		<p class="t-xs grey rv"><?php echo esc_html( (string) $args['label'] ); ?></p>
	<?php endif; ?>
	<h1 class="rv-line"><?php echo esc_html( $keka_title ); ?></h1>
	<?php if ( '' !== (string) $args['text'] ) : ?>
		<div class="txt rv"><?php echo wp_kses_post( wpautop( (string) $args['text'] ) ); ?></div>
	<?php endif; ?>
</header>
