<?php
/**
 * Block: the full-screen film, then the line-up walking out of it.
 *
 * @package Keka
 * @var array{title: string, subtitle: string, linkText: string, linkUrl: string, hint: string, finale: bool, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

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
$keka_link = esc_url_raw( $args['linkUrl'] );
// On the home page the title over the film is the page's title.
$keka_tag = is_front_page() ? 'h1' : 'p';
if ( ! empty( $args['preview'] ) ) : // Core 1.2 does not say; for a moment of the update it stands beside this theme.
	// In the editor the scene stands still: the film's own frame with its words, then the models in a row.
	$keka_frame = $keka_film['posterDesktop'] ? $keka_film['posterDesktop'] : $keka_film['posterMobile'];
	?>
	<section class="walk is-still">
		<div class="stage">
			<div class="film"<?php echo $keka_frame ? ' style="--still:url(' . esc_url( $keka_frame ) . ');--still-m:url(' . esc_url( $keka_frame ) . ')"' : ''; ?>></div>
			<div class="intro"><p class="t-l"><?php echo esc_html( $args['title'] ); ?></p><p class="t-xs"><?php echo esc_html( $args['subtitle'] ); ?></p>
			<?php
			if ( $keka_link && '' !== $args['linkText'] ) :
				?>
				<span class="link"><?php echo esc_html( $args['linkText'] ); ?></span><?php endif; ?></div>
		</div>
		<?php if ( $keka_looks ) : ?>
			<div class="still-line">
				<?php foreach ( $keka_looks as $keka_look ) : ?>
					<img src="<?php echo esc_url( (string) $keka_look['cut'][0] ); ?>" alt="" width="<?php echo esc_attr( (string) $keka_look['cut'][1] ); ?>" height="<?php echo esc_attr( (string) $keka_look['cut'][2] ); ?>">
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
	return;
endif;
keka_script( 'walk' );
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
		<?php
		// The still under the film is the film's own first frame: it is on the screen from the first paint, and the
		// film starts over it without a seam. The film is asked for while the page is still being read; with the data
		// saver on, or reduced motion, it waits for Play.
		$keka_still   = (string) $keka_film['posterDesktop'];
		$keka_still_m = $keka_film['mobile'] && $keka_film['posterMobile'] ? (string) $keka_film['posterMobile'] : $keka_still;
		$keka_style   = ( $keka_still ? '--still:url("' . esc_url( $keka_still ) . '");' : '' ) . ( $keka_still_m ? '--still-m:url("' . esc_url( $keka_still_m ) . '");' : '' );
		?>
		<div class="film"<?php echo $keka_style ? ' style="' . esc_attr( $keka_style ) . '"' : ''; ?>>
			<video muted playsinline loop preload="auto" data-d="<?php echo esc_url( $keka_film['desktop'] ); ?>" data-m="<?php echo esc_url( $keka_film['mobile'] ); ?>" aria-label="<?php esc_attr_e( 'Runway film', 'keka' ); ?>"></video>
			<?php wp_print_inline_script_tag( "(function(v){var m=v.getAttribute('data-m'),k=m&&innerHeight>innerWidth*1.05?'mobile':'desktop',s=k==='mobile'?m:v.getAttribute('data-d'),c=navigator.connection;if(!s||(c&&c.saveData)||matchMedia('(prefers-reduced-motion: reduce)').matches)return;v.setAttribute('data-k',k);v.autoplay=true;v.src=s;})(document.currentScript.previousElementSibling);" ); ?>
			<button type="button" class="film-btn" aria-pressed="false"><?php keka_e( 'pause' ); ?></button>
		</div>
		<div class="intro">
			<?php
			if ( '' !== $args['title'] ) :
				?>
				<<?php echo $keka_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h1 or p, set above. ?> class="t-l"><?php echo is_front_page() ? '<span class="vh">' . esc_html( get_bloginfo( 'name' ) ) . ', </span>' : ''; ?><?php echo esc_html( $args['title'] ); ?></<?php echo $keka_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as above. ?>><?php endif; ?>
			<?php
			if ( '' !== $args['subtitle'] ) :
				?>
				<p class="t-xs"><?php echo esc_html( $args['subtitle'] ); ?></p><?php endif; ?>
			<?php
			if ( $keka_link && '' !== $args['linkText'] ) :
				?>
				<a class="link" href="<?php echo esc_url( $keka_link ); ?>"><?php echo esc_html( $args['linkText'] ); ?></a><?php endif; ?>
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
			if ( '' !== $args['hint'] ) :
				?>
				<p class="walk-hint t-xs off"><?php echo esc_html( $args['hint'] ); ?></p><?php endif; ?>
			<p class="vh" aria-live="polite" id="look-live"></p>
		<?php endif; ?>
	</div>
	<script type="application/json" class="keka-walk-data">
	<?php
	echo wp_json_encode(
		array(
			'looks'  => $keka_looks,
			'film'   => array(
				'desktop' => $keka_film['desktop'],
				'mobile'  => $keka_film['mobile'],
			),
			'shop'   => $keka_shop,
			'finale' => (bool) ( $args['finale'] ?? true ),
			'title'  => $args['title'],
			'link'   => array(
				'url'  => $keka_link,
				'text' => $args['linkText'],
			),
		)
	);
	?>
	</script>
</section>
