<?php
/**
 * Block: three photographs of a collection with its name laid over them.
 *
 * @package Keka
 * @var array{collection: int, images: list<int>, overlay: string, title: string, meta: string, text: string, shopText: string, bookText: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_frames = keka_collection_frames( $args['images'], $args['collection'], $args['title'], 3 );
if ( ! $keka_frames['ids'] ) {
	return;
}
$keka_uid = wp_unique_id( 'camp-' );
?>
<section class="sec" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="camp-ph">
		<div class="row">
			<?php
			// On a phone the first two share the row; the third is not shown.
			$keka_ars   = array_map( 'keka_ar', $keka_frames['ids'] );
			$keka_wide  = keka_shares( $keka_ars );
			$keka_phone = keka_shares( array_slice( $keka_ars, 0, 2 ) );
			foreach ( $keka_frames['ids'] as $keka_k => $keka_id ) :
				?>
				<<?php echo $keka_frames['open']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> class="rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', keka_sizes( $keka_wide[ $keka_k ] . 'vw', ( $keka_phone[ $keka_k ] ?? 1 ) . 'vw' ) ); ?></<?php echo esc_attr( $keka_frames['end'] ); ?>>
			<?php endforeach; ?>
		</div>
		<?php if ( '' !== $args['overlay'] ) : ?>
			<p class="camp-t" aria-hidden="true"><span class="w">
				<?php
				foreach ( mb_str_split( $args['overlay'] ) as $keka_i => $keka_ch ) {
					printf( '<span class="ch" style="--i:%d">%s</span>', (int) $keka_i, esc_html( $keka_ch ) );
				}
				?>
			</span></p>
		<?php endif; ?>
	</div>
	<?php
	get_template_part(
		'template-parts/collection-caption',
		null,
		array_merge(
			$args,
			array(
				'uid'   => $keka_uid,
				'title' => $args['title'],
				'link'  => $keka_frames['link'],
			)
		)
	);
	?>
</section>
