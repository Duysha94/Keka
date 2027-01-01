<?php
/**
 * Block: the opening of a page.
 *
 * @package Keka
 * @var array{label: string, title: string, text: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_title = '' !== $args['title'] ? $args['title'] : get_the_title();
?>
<header class="lb-head page-head">
	<?php if ( '' !== $args['label'] ) : ?>
		<p class="t-xs grey rv"><?php echo esc_html( $args['label'] ); ?></p>
	<?php endif; ?>
	<h1 class="rv-line"><?php echo esc_html( $keka_title ); ?></h1>
	<?php if ( '' !== $args['text'] ) : ?>
		<div class="txt rv"><?php echo wp_kses_post( wpautop( $args['text'] ) ); ?></div>
	<?php endif; ?>
</header>
