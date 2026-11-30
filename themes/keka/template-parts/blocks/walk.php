<?php
/**
 * Block: the full-screen film, then the line-up walking out of it.
 *
 * @package Keka
 * @var array<string, mixed> $args Block attributes.
 */

defined( 'ABSPATH' ) || exit;
$keka_looks = function_exists( 'keka_looks' ) ? keka_looks() : array();
$keka_shop  = keka_shop_on();
$keka_media = static function ( string $key ): string {
	$id = function_exists( 'keka_setting' ) ? (int) keka_setting( $key, 0 ) : 0;
	return $id ? (string) wp_get_attachment_url( $id ) : '';
};
$keka_film  = array(
	'desktop'       => $keka_media( 'film_desktop' ),
	'mobile'        => $keka_media( 'film_mobile' ),
	'posterDesktop' => $keka_media( 'poster_desktop' ),
	'posterMobile'  => $keka_media( 'poster_mobile' ),
);
if ( ! $keka_shop ) {
	// The shop is not open yet: the pieces show, with "Coming soon" in place of the price and nothing to add.
	foreach ( $keka_looks as &$keka_look ) {
		foreach ( $keka_look['pieces'] as &$keka_piece ) {
			$keka_piece['price'] = keka_t( 'soon_label' );
			$keka_piece['sizes'] = array();
		}
		unset( $keka_piece );
	}
	unset( $keka_look );
}
$keka_link = (string) ( $args['linkUrl'] ?? '' );
?>
<section id="walk" class="walk<?php echo $keka_looks ? '' : ' film-only'; ?>" aria-label="<?php esc_attr_e( 'The runway film and the line-up', 'keka' ); ?>">
	<div class="stage">
		<?php $keka_rw = wp_unique_id( 'keka-rw-' ); ?>
		<svg class="runway" aria-hidden="true">
			<defs>
				<linearGradient id="<?php echo esc_attr( $keka_rw ); ?>-f" class="rw-g" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".3" stop-color="#fff" stop-opacity=".85"/><stop offset="1" stop-color="#fff"/></linearGradient>
				<linearGradient id="<?php echo esc_attr( $keka_rw ); ?>-e" class="rw-g" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#000" stop-opacity="0"/><stop offset=".45" stop-color="#000" stop-opacity=".07"/><stop offset="1" stop-color="#000" stop-opacity=".12"/></linearGradient>
			</defs>
			<path class="rw-floor" d="" fill="url(#<?php echo esc_attr( $keka_rw ); ?>-f)"/>
			<path class="rw-edge" d="" stroke="url(#<?php echo esc_attr( $keka_rw ); ?>-e)"/>
		</svg>
		<div class="backdrop" aria-hidden="true"><?php echo keka_logo( 'bd-logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup built by the theme. ?></div>
		<div class="film">
			<video muted playsinline loop preload="metadata" poster="<?php echo esc_url( $keka_film['posterDesktop'] ); ?>" aria-label="<?php esc_attr_e( 'Runway film', 'keka' ); ?>"></video>
			<button type="button" class="film-btn" aria-pressed="false"><?php keka_e( 'pause' ); ?></button>
		</div>
		<div class="intro">
			<?php
			if ( '' !== (string) $args['title'] ) :
				?>
				<p class="t-l"><?php echo esc_html( (string) $args['title'] ); ?></p><?php endif; ?>
			<?php
			if ( '' !== (string) $args['subtitle'] ) :
				?>
				<p class="t-xs"><?php echo esc_html( (string) $args['subtitle'] ); ?></p><?php endif; ?>
			<?php
			if ( $keka_link && '' !== (string) $args['linkText'] ) :
				?>
				<a class="link" href="<?php echo esc_url( $keka_link ); ?>"><?php echo esc_html( (string) $args['linkText'] ); ?></a><?php endif; ?>
		</div>
		<?php if ( $keka_looks ) : ?>
			<div class="line"></div>
			<aside class="look off" aria-label="<?php echo esc_attr( keka_t( 'front_look' ) ); ?>">
				<div class="look-head"><p class="t-xs grey"><?php keka_e( 'lineup' ); ?></p><p class="t-s look-no"></p></div>
				<h2 class="look-name"></h2>
				<ul class="pieces"></ul>
				<div class="look-nav"><button type="button" class="js-prev"><?php keka_e( 'prev' ); ?></button><button type="button" class="js-next"><?php keka_e( 'next' ); ?></button></div>
			</aside>
			<ol class="index off" aria-label="<?php echo esc_attr( keka_t( 'all_looks' ) ); ?>"></ol>
			<?php
			if ( '' !== (string) $args['hint'] ) :
				?>
				<p class="walk-hint t-xs off"><?php echo esc_html( (string) $args['hint'] ); ?></p><?php endif; ?>
			<p class="vh" aria-live="polite" id="look-live"></p>
		<?php endif; ?>
	</div>
	<script type="application/json" class="keka-walk-data">
	<?php
	echo wp_json_encode(
		array(
			'looks' => $keka_looks,
			'film'  => $keka_film,
			'shop'  => $keka_shop,
		)
	);
	?>
	</script>
</section>
