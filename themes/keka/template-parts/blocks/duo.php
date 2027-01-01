<?php
/**
 * Block: two photographs set off-beat, with a caption.
 *
 * @package Keka
 * @var array{collection: int, images: list<int>, title: string, meta: string, text: string, shopText: string, bookText: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_frames = keka_collection_frames( $args['images'], $args['collection'], $args['title'], 2 );
if ( ! $keka_frames['ids'] ) {
	return;
}
$keka_uid = wp_unique_id( 'duo-' );
keka_script( 'rows' );
?>
<section class="sec" aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="duo stagger">
		<?php foreach ( array_slice( $keka_frames['ids'], 0, 2 ) as $keka_k => $keka_id ) : ?>
			<<?php echo $keka_frames['open']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> class="drift rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', $keka_k ? keka_sizes( '36vw', '42vw' ) : keka_sizes( '44vw', '50vw' ) ); ?></<?php echo esc_attr( $keka_frames['end'] ); ?>>
		<?php endforeach; ?>
	</div>
	<?php
	get_template_part(
		'template-parts/collection-caption',
		null,
		array_merge(
			$args,
			array(
				'uid'   => $keka_uid,
				'title' => $args['title'] || ! $args['collection'] ? $args['title'] : get_the_title( $args['collection'] ),
				'link'  => $keka_frames['link'],
			)
		)
	);
	?>
</section>
