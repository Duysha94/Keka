<?php
/**
 * Block: a form from a form plugin, with a title and a note.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_uid = wp_unique_prefixed_id( 'form-' );
// The first form of a page is where the links with a subject lead.
$keka_id = 'form-1' === $keka_uid ? 'enquiry' : $keka_uid . '-s';
?>
<section class="sec formsec" id="<?php echo esc_attr( $keka_id ); ?>" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="formsec-in">
		<div class="formsec-txt">
			<?php if ( '' !== (string) $args['label'] ) : ?>
				<p class="t-xs grey rv"><?php echo esc_html( (string) $args['label'] ); ?></p>
			<?php endif; ?>
			<h2 class="t-l rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) $args['title'] ); ?></h2>
			<?php if ( '' !== (string) $args['text'] ) : ?>
				<div class="body rv"><?php echo wp_kses_post( wpautop( (string) $args['text'] ) ); ?></div>
			<?php endif; ?>
			<?php if ( '' !== (string) $args['note'] ) : ?>
				<p class="note rv"><?php echo esc_html( (string) $args['note'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="formsec-form rv">
			<?php echo '' !== trim( (string) $args['shortcode'] ) ? do_shortcode( (string) $args['shortcode'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the form plugin's output. ?>
		</div>
	</div>
</section>
