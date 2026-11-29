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
	foreach ( $keka_looks as &$keka_look ) {
		$keka_look['pieces'] = array();
	}
	unset( $keka_look );
}
$keka_link = (string) ( $args['linkUrl'] ?? '' );
?>
<section id="walk" class="walk<?php echo $keka_looks ? '' : ' film-only'; ?>" aria-label="<?php esc_attr_e( 'The runway film and the line-up', 'keka' ); ?>">
	<div class="stage">
		<svg class="runway" aria-hidden="true"><path d=""/></svg>
		<div class="film">
			<video muted playsinline loop preload="metadata" poster="<?php echo esc_url( $keka_film['posterDesktop'] ); ?>" aria-label="<?php esc_attr_e( 'Runway film', 'keka' ); ?>"></video>
			<button type="button" class="film-btn" aria-pressed="false"><?php esc_html_e( 'Pause', 'keka' ); ?></button>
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
			<aside class="look off" aria-label="<?php esc_attr_e( 'The front look', 'keka' ); ?>">
				<div class="look-head"><p class="t-xs grey"><?php esc_html_e( 'The line-up', 'keka' ); ?></p><p class="t-s look-no"></p></div>
				<h2 class="look-name"></h2>
				<ul class="pieces"></ul>
				<div class="look-nav"><button type="button" class="js-prev"><?php esc_html_e( 'Previous', 'keka' ); ?></button><button type="button" class="js-next"><?php esc_html_e( 'Next', 'keka' ); ?></button></div>
			</aside>
			<ol class="index off" aria-label="<?php esc_attr_e( 'All looks', 'keka' ); ?>"></ol>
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
