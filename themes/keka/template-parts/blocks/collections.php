<?php
/**
 * Block: collections, a flight through the archive, then every collection as a row of photographs.
 *
 * @package Keka
 * @var array{title: string, hint: string, listTitle: string, text: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_items = array();
foreach ( class_exists( '\Keka\Core\Content' ) ? \Keka\Core\Content::collections( false, 3 ) : array() as $keka_c ) {
	$keka_ids = keka_collection_photos( $keka_c->ID, 3 );
	if ( ! $keka_ids ) {
		continue;
	}
	// Each photograph is shown twice, in the flight and in the list: one file, right for the larger of the two frames.
	$keka_ids   = array_slice( $keka_ids, 0, 3 );
	$keka_sizes = array();
	foreach ( keka_shares( array_map( 'keka_ar', $keka_ids ) ) as $keka_k => $keka_part ) {
		$keka_land    = keka_ar( $keka_ids[ $keka_k ] ) > 1;
		$keka_sizes[] = keka_sizes(
			sprintf( 'max(%s, %dvw)', $keka_land ? 'min(30vw, 560px)' : 'min(19vw, 340px)', $keka_part ),
			max( $keka_land ? 72 : 46, $keka_part ) . 'vw',
			819
		);
	}
	$keka_items[] = array(
		'post'   => $keka_c,
		'ids'    => $keka_ids,
		'sizes'  => $keka_sizes,
		'season' => (string) get_post_meta( $keka_c->ID, 'keka_season', true ),
		'place'  => (string) get_post_meta( $keka_c->ID, 'keka_place', true ),
	);
}
$keka_where = static fn( array $i ): string => trim( $i['season'] . ( $i['place'] ? ', ' . $i['place'] : ', lookbook' ), ', ' );
$keka_data  = array_map(
	static function ( array $i ) use ( $keka_where ): array {
		return array(
			'title'  => get_the_title( $i['post'] ),
			'season' => $i['season'],
			'where'  => $keka_where( $i ),
			'url'    => get_permalink( $i['post'] ),
			'photos' => array_map( 'keka_ar', $i['ids'] ),
		);
	},
	$keka_items
);
if ( ! $keka_items ) :
	?>
	<div class="closed"><h1 class="t-m"><?php echo esc_html( $args['title'] ); ?></h1><p class="grey"><?php keka_e( 'no_colls' ); ?></p></div>
	<?php
	return;
endif;
keka_script( 'flight' );
?>
<?php if ( ! empty( $args['preview'] ) ) : // In the editor the flight stands still: its title and hint, then the list. ?>
	<header class="lb-head page-head"><h1><?php echo esc_html( $args['title'] ); ?></h1><p class="t-xs grey"><?php echo esc_html( $args['hint'] ); ?></p></header>
<?php else : ?>
<section class="arch" aria-labelledby="arch-h">
	<div class="arch-stage">
		<div class="arch-world" aria-hidden="true"></div>
		<div class="arch-hud">
			<div class="arch-head"><h1 class="t-m" id="arch-h"><?php echo esc_html( $args['title'] ); ?></h1><p class="t-xs grey"><?php echo esc_html( $args['hint'] ); ?></p></div>
			<div class="arch-now"><span class="arch-n">01</span><span class="t-m js-at"><?php echo esc_html( $keka_data[0]['title'] ); ?></span><span class="t-xs grey js-atw"><?php echo esc_html( $keka_data[0]['where'] ); ?></span><a class="btn js-open" href="<?php echo esc_url( (string) $keka_data[0]['url'] ); ?>"><?php keka_e( 'view_coll' ); ?></a></div>
			<ol class="arch-list" aria-label="<?php echo esc_attr( $args['listTitle'] ); ?>">
				<?php foreach ( $keka_data as $keka_d ) : ?>
					<li><a href="<?php echo esc_url( (string) $keka_d['url'] ); ?>"><?php echo esc_html( $keka_d['title'] ); ?></a></li>
				<?php endforeach; ?>
			</ol>
			<div class="arch-bar" aria-hidden="true"><span></span></div>
		</div>
	</div>
	<script type="application/json" class="keka-arch-data"><?php echo wp_json_encode( $keka_data ); ?></script>
	<?php // The photographs of the flight, in order. Inside a template nothing loads; the script takes each one out as it draws near. ?>
	<template class="keka-arch-photos">
		<?php
		foreach ( $keka_items as $keka_i ) {
			foreach ( $keka_i['ids'] as $keka_k => $keka_id ) {
				keka_the_image(
					$keka_id,
					'large',
					array_merge(
						array(
							'alt'     => '',
							'loading' => 'eager',
						),
						$keka_i['sizes'][ $keka_k ]
					)
				);
			}
		}
		?>
	</template>
</section>
<?php endif; ?>
<section class="sec" aria-labelledby="all-h">
	<div class="sec-row"><h2 class="t-m rv-line" id="all-h"><?php echo esc_html( $args['listTitle'] ); ?></h2><span class="t-xs grey rv"><?php echo esc_html( sprintf( '%02d', count( $keka_items ) ) ); ?></span></div>
	<?php if ( '' !== (string) ( $args['text'] ?? '' ) ) : ?>
		<div class="sec-txt rv"><?php echo wp_kses_post( wpautop( $args['text'] ) ); ?></div>
	<?php endif; ?>
	<?php foreach ( $keka_items as $keka_i ) : ?>
		<section class="coll" aria-labelledby="c-<?php echo esc_attr( (string) $keka_i['post']->ID ); ?>">
			<a class="row" href="<?php echo esc_url( (string) get_permalink( $keka_i['post'] ) ); ?>" tabindex="-1" aria-hidden="true">
				<?php
				foreach ( $keka_i['ids'] as $keka_k => $keka_id ) :
					?>
					<span class="rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', array_merge( array( 'alt' => '' ), $keka_i['sizes'][ $keka_k ] ) ); ?></span>
				<?php endforeach; ?>
			</a>
			<div class="coll-cap"><p><a class="t-m" id="c-<?php echo esc_attr( (string) $keka_i['post']->ID ); ?>" href="<?php echo esc_url( (string) get_permalink( $keka_i['post'] ) ); ?>"><?php echo esc_html( get_the_title( $keka_i['post'] ) ); ?></a><span class="t-xs grey"><?php echo esc_html( $keka_where( $keka_i ) ); ?></span></p><a class="link" href="<?php echo esc_url( (string) get_permalink( $keka_i['post'] ) ); ?>"><?php keka_e( 'view_coll' ); ?></a></div>
		</section>
	<?php endforeach; ?>
</section>
