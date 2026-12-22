<?php
/**
 * Block: numbered points side by side, each under its own photograph (whole, at its own proportions).
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_rows = class_exists( '\Keka\Core\Blocks' ) ? \Keka\Core\Blocks::rows( (string) $args['rows'] ) : array();
$keka_ids  = array_values( array_filter( array_map( 'intval', (array) $args['images'] ) ) );
if ( ! $keka_rows ) {
	return;
}
$keka_uid   = wp_unique_id( 'pillars-' );
$keka_parts = keka_shares( array_map( 'keka_ar', $keka_ids ) );
?>
<section class="sec pillars" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="sec-row"><h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( (string) $args['title'] ); ?></h2><span class="t-xs grey rv"><?php echo esc_html( (string) $args['label'] ); ?></span></div>
	<?php if ( '' !== (string) $args['text'] ) : ?>
		<div class="sec-txt rv"><?php echo wp_kses_post( wpautop( (string) $args['text'] ) ); ?></div>
	<?php endif; ?>
	<ol class="pillars-list" style="--n:<?php echo esc_attr( (string) count( $keka_rows ) ); ?>">
		<?php foreach ( $keka_rows as $keka_i => $keka_r ) : ?>
			<li<?php echo isset( $keka_ids[ $keka_i ] ) ? ' style="--ar:' . esc_attr( (string) keka_ar( $keka_ids[ $keka_i ] ) ) . '"' : ''; ?>>
				<?php if ( isset( $keka_ids[ $keka_i ] ) ) : ?>
					<figure class="pillars-ph rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_ids[ $keka_i ] ) ); ?>"><?php keka_the_image( $keka_ids[ $keka_i ], 'large', array_merge( array( 'alt' => (string) ( $keka_r[0] ?? '' ) ), keka_sizes( round( 0.91 * $keka_parts[ $keka_i ], 1 ) . 'vw', 'min(92.5vw, calc(70vh * ' . keka_ar( $keka_ids[ $keka_i ] ) . '))', 899 ) ) ); ?></figure>
				<?php endif; ?>
				<div class="pillars-txt rv">
					<span class="n t-xs grey"><?php echo esc_html( sprintf( '%02d', $keka_i + 1 ) ); ?></span>
					<h3><?php echo esc_html( (string) ( $keka_r[0] ?? '' ) ); ?></h3>
					<p><?php echo esc_html( (string) ( $keka_r[1] ?? '' ) ); ?></p>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>
</section>
