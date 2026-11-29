<?php
/**
 * Block: text that inks itself in as it is read.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
if ( '' === trim( (string) $args['text'] ) ) {
	return;
}
?>
<section class="mani"><p class="mani-text"><?php echo keka_words( (string) $args['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every word escaped in keka_words(). ?></p></section>
