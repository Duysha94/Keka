<?php
/**
 * Collections: a flight through the archive, then every collection as a row of photographs.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
$keka_items = array();
foreach ( function_exists( 'keka_collection_photos' ) ? \Keka\Core\Content::collections() : array() as $keka_c ) {
	$keka_ids = keka_collection_photos( $keka_c->ID );
	if ( ! $keka_ids ) {
		continue;
	}
	$keka_items[] = array(
		'post'   => $keka_c,
		'ids'    => $keka_ids,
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
			'photos' => array_map(
				static function ( int $id ): array {
					$src = wp_get_attachment_image_src( $id, 'large' );
					return $src ? array( $src[0], (int) $src[1], (int) $src[2] ) : array( '', 1, 1 );
				},
				array_slice( $i['ids'], 0, 3 )
			),
		);
	},
	$keka_items
);
?>
<main id="content" data-page="collections">
	<?php if ( $keka_items ) : ?>
		<section class="arch" aria-labelledby="arch-h">
			<div class="arch-stage">
				<div class="arch-world" aria-hidden="true"></div>
				<div class="arch-hud">
					<div class="arch-head"><h1 class="t-m" id="arch-h"><?php esc_html_e( 'Collections', 'keka' ); ?></h1><p class="t-xs grey"><?php esc_html_e( 'Scroll to travel through', 'keka' ); ?></p></div>
					<div class="arch-now"><span class="arch-n">01</span><span class="t-m js-at"><?php echo esc_html( $keka_data[0]['title'] ); ?></span><span class="t-xs grey js-atw"><?php echo esc_html( $keka_data[0]['where'] ); ?></span><a class="btn js-open" href="<?php echo esc_url( (string) $keka_data[0]['url'] ); ?>"><?php esc_html_e( 'View the collection', 'keka' ); ?></a></div>
					<ol class="arch-list" aria-label="<?php esc_attr_e( 'All collections', 'keka' ); ?>">
						<?php foreach ( $keka_data as $keka_d ) : ?>
							<li><a href="<?php echo esc_url( (string) $keka_d['url'] ); ?>"><?php echo esc_html( $keka_d['title'] ); ?></a></li>
						<?php endforeach; ?>
					</ol>
					<div class="arch-bar" aria-hidden="true"><span></span></div>
				</div>
			</div>
			<script type="application/json" class="keka-arch-data"><?php echo wp_json_encode( $keka_data ); ?></script>
		</section>
		<section class="sec" aria-labelledby="all-h">
			<div class="sec-row"><h2 class="t-m rv-line" id="all-h"><?php esc_html_e( 'All collections', 'keka' ); ?></h2><span class="t-xs grey rv"><?php echo esc_html( sprintf( '%02d', count( $keka_items ) ) ); ?></span></div>
			<?php foreach ( $keka_items as $keka_i ) : ?>
				<section class="coll" aria-labelledby="c-<?php echo esc_attr( (string) $keka_i['post']->ID ); ?>">
					<a class="row" data-stagger href="<?php echo esc_url( (string) get_permalink( $keka_i['post'] ) ); ?>" tabindex="-1" aria-hidden="true">
						<?php foreach ( array_slice( $keka_i['ids'], 0, 3 ) as $keka_id ) : ?>
							<span class="rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', array( 'alt' => '' ) ); ?></span>
						<?php endforeach; ?>
					</a>
					<div class="coll-cap"><p><a class="t-m" id="c-<?php echo esc_attr( (string) $keka_i['post']->ID ); ?>" href="<?php echo esc_url( (string) get_permalink( $keka_i['post'] ) ); ?>"><?php echo esc_html( get_the_title( $keka_i['post'] ) ); ?></a><span class="t-xs grey"><?php echo esc_html( $keka_where( $keka_i ) ); ?></span></p><a class="link" href="<?php echo esc_url( (string) get_permalink( $keka_i['post'] ) ); ?>"><?php esc_html_e( 'View the collection', 'keka' ); ?></a></div>
				</section>
			<?php endforeach; ?>
		</section>
	<?php else : ?>
		<div class="closed"><h1 class="t-m"><?php esc_html_e( 'Collections', 'keka' ); ?></h1><p class="grey"><?php esc_html_e( 'No collections yet.', 'keka' ); ?></p></div>
	<?php endif; ?>
</main>
<?php
get_footer();
