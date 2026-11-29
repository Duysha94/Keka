<?php
/**
 * Small drawing helpers shared by the templates.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;

/**
 * Width over height of an image, so its frame takes its own proportions.
 *
 * @param int $id Attachment ID.
 */
function keka_ar( int $id ): float {
	$meta = wp_get_attachment_metadata( $id );
	if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		return round( (int) $meta['width'] / (int) $meta['height'], 4 );
	}
	return 0.6667;
}

/**
 * An image, lazy by default.
 *
 * @param int                  $id   Attachment ID.
 * @param string               $size Size.
 * @param array<string, mixed> $attr Attributes.
 */
function keka_image( int $id, string $size = 'large', array $attr = array() ): string {
	return wp_get_attachment_image(
		$id,
		$size,
		false,
		array_merge(
			array(
				'loading'  => 'lazy',
				'decoding' => 'async',
			),
			$attr
		)
	);
}

/**
 * Print an image (core markup, escaped by WordPress).
 *
 * @param int                  $id   Attachment ID.
 * @param string               $size Size.
 * @param array<string, mixed> $attr Attributes.
 */
function keka_the_image( int $id, string $size = 'large', array $attr = array() ): void {
	echo keka_image( $id, $size, $attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its attributes.
}

/**
 * The shop shows for this visitor.
 */
function keka_shop_on(): bool {
	return function_exists( 'keka_shop_visible' ) && keka_shop_visible();
}

/**
 * Menu when none is assigned yet.
 *
 * @param array<string, mixed> $args Menu arguments.
 */
function keka_menu_fallback( array $args = array() ): void {
	$links = array();
	if ( keka_shop_on() && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
		$links[] = array( __( 'Shop', 'keka' ), get_permalink( wc_get_page_id( 'shop' ) ) );
	}
	if ( post_type_exists( 'keka_collection' ) ) {
		$links[] = array( __( 'Collections', 'keka' ), get_post_type_archive_link( 'keka_collection' ) );
	}
	$about = get_page_by_path( 'about' );
	if ( $about instanceof WP_Post ) {
		$links[] = array( __( 'About', 'keka' ), get_permalink( $about ) );
	}
	if ( (int) get_option( 'page_for_posts' ) ) {
		$links[] = array( __( 'News', 'keka' ), get_permalink( (int) get_option( 'page_for_posts' ) ) );
	}
	echo '<ul class="' . esc_attr( (string) ( $args['menu_class'] ?? 'nav-list' ) ) . '">';
	foreach ( $links as [ $label, $href ] ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( (string) $href ), esc_html( $label ) );
	}
	echo '</ul>';
}

/**
 * Two-line date for the news cards: "01.05" over "2026".
 *
 * @param WP_Post $post Post.
 */
function keka_date_lines( WP_Post $post ): string {
	return esc_html( get_the_date( 'd.m', $post ) ) . '<br>' . esc_html( get_the_date( 'Y', $post ) );
}

/**
 * Opening of a story, cut at a word.
 *
 * @param WP_Post $post Post.
 * @param int     $max  Characters.
 */
function keka_excerpt( WP_Post $post, int $max = 230 ): string {
	$text = $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max );
	return mb_substr( $cut, 0, (int) mb_strrpos( $cut, ' ' ) ) . '…';
}

/**
 * Text that inks itself in: every word in a span; *bold* and _italic_ as marked.
 *
 * @param string $text Text.
 */
function keka_words( string $text ): string {
	$bold = false;
	$ital = false;
	$out  = array();
	$toks = preg_split( '/\s+/', trim( $text ) );
	foreach ( is_array( $toks ) ? $toks : array() as $tok ) {
		if ( str_starts_with( $tok, '*' ) ) {
			$bold = true;
			$tok  = substr( $tok, 1 );
		}
		if ( str_starts_with( $tok, '_' ) ) {
			$ital = true;
			$tok  = substr( $tok, 1 );
		}
		$end_b = str_ends_with( $tok, '*' );
		$tok   = $end_b ? substr( $tok, 0, -1 ) : $tok;
		$end_i = str_ends_with( $tok, '_' );
		$tok   = $end_i ? substr( $tok, 0, -1 ) : $tok;
		$h     = '<span class="w">' . esc_html( $tok ) . '</span>';
		$h     = $bold ? '<b>' . $h . '</b>' : $h;
		$h     = $ital ? '<i>' . $h . '</i>' : $h;
		$out[] = $h;
		$bold  = $end_b ? false : $bold;
		$ital  = $end_i ? false : $ital;
	}
	return implode( ' ', $out );
}

/**
 * News as full-screen cards laid one over the other.
 *
 * @param WP_Post[] $posts Stories.
 */
function keka_news_cards( array $posts ): void {
	$total = count( $posts );
	foreach ( $posts as $i => $post ) {
		$link  = get_permalink( $post );
		$thumb = (int) get_post_thumbnail_id( $post );
		?>
		<li class="card"><article class="card-in" aria-labelledby="nt-<?php echo esc_attr( (string) $post->ID ); ?>">
			<div class="card-text">
				<p class="t-xs card-no"><?php echo esc_html( sprintf( '%02d / %02d', $i + 1, $total ) ); ?></p>
				<p class="card-date"><time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo keka_date_lines( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></time></p>
				<h2 class="card-t" id="nt-<?php echo esc_attr( (string) $post->ID ); ?>"><a href="<?php echo esc_url( (string) $link ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2>
				<p class="card-x"><?php echo esc_html( keka_excerpt( $post ) ); ?></p>
				<a class="btn" href="<?php echo esc_url( (string) $link ); ?>" tabindex="-1" aria-hidden="true"><?php esc_html_e( 'Read the story', 'keka' ); ?></a>
			</div>
			<?php if ( $thumb ) : ?>
				<figure class="card-ph" style="--ar:<?php echo esc_attr( (string) keka_ar( $thumb ) ); ?>"><?php keka_the_image( $thumb, 'large', array( 'alt' => '' ) ); ?></figure>
			<?php endif; ?>
		</article></li>
		<?php
	}
}

/**
 * A small news card (more news, journal rows).
 *
 * @param WP_Post $post Story.
 */
function keka_news_card( WP_Post $post ): void {
	$thumb = (int) get_post_thumbnail_id( $post );
	?>
	<a class="ncard rv" href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>">
		<span class="ph" style="--ar:<?php echo esc_attr( (string) ( $thumb ? keka_ar( $thumb ) : 0.6667 ) ); ?>">
		<?php
		if ( $thumb ) {
			keka_the_image( $thumb, 'large', array( 'alt' => '' ) ); }
		?>
		</span>
		<span class="txt"><span class="t-xs grey"><?php echo esc_html( get_the_date( 'j F Y', $post ) ); ?></span><h3><?php echo esc_html( get_the_title( $post ) ); ?></h3></span>
	</a>
	<?php
}

/**
 * The cut-out, packshot or photograph frames of a product: packshots and cut-outs (transparent) sit on a wash,
 * photographs keep their own proportions.
 *
 * @param int $id Attachment ID.
 */
function keka_is_cutout( int $id ): bool {
	return in_array( get_post_mime_type( $id ), array( 'image/webp', 'image/png' ), true );
}

/**
 * Social links from the settings.
 *
 * @return array<string, string>
 */
function keka_social(): array {
	$out = array();
	foreach ( array(
		'instagram' => 'Instagram',
		'facebook'  => 'Facebook',
	) as $key => $label ) {
		$href = function_exists( 'keka_setting' ) ? (string) keka_setting( $key, '' ) : '';
		if ( $href ) {
			$out[ $label ] = $href;
		}
	}
	return $out;
}

/**
 * The newsletter form: the plugin form when one is set, else the site's own field.
 *
 * @param string $id_prefix Unique prefix for the field ID.
 */
function keka_newsletter_form( string $id_prefix ): void {
	$code = function_exists( 'keka_setting' ) ? (string) keka_setting( 'newsletter', '' ) : '';
	if ( $code ) {
		echo '<div class="notify-plugin">' . do_shortcode( $code ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output.
		return;
	}
	?>
	<form class="notify" novalidate>
		<label class="vh" for="<?php echo esc_attr( $id_prefix ); ?>-email"><?php esc_html_e( 'Email', 'keka' ); ?></label>
		<input id="<?php echo esc_attr( $id_prefix ); ?>-email" type="email" name="email" autocomplete="email" required placeholder="<?php esc_attr_e( 'Email address', 'keka' ); ?>">
		<input class="vh" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
		<button type="submit"><?php esc_html_e( 'Subscribe', 'keka' ); ?></button>
		<p class="status" role="status"></p>
	</form>
	<?php
}
