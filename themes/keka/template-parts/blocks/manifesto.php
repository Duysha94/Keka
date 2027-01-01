<?php
/**
 * Block: text that inks itself in as it is read.
 *
 * @package Keka
 * @var array{text: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
if ( '' === trim( $args['text'] ) ) {
	return;
}
keka_script( 'about' );
?>
<section class="mani"><p class="mani-text"><?php echo keka_words( $args['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every word escaped in keka_words(). ?></p></section>
