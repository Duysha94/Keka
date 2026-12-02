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
	// The file that is shown (an image cropped in the media editor keeps its old size in the record).
	$src = wp_get_attachment_image_src( $id, 'large' );
	if ( is_array( $src ) && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
		return round( (int) $src[1] / (int) $src[2], 4 );
	}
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
	$ids = array();
	if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
		$ids[] = wc_get_page_id( 'shop' );
	}
	foreach ( array( 'collections', 'about' ) as $role ) {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'meta_key'       => '_keka_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only until a menu is set.
				'meta_value'     => $role, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		$ids   = array_merge( $ids, $found );
	}
	if ( (int) get_option( 'page_for_posts' ) ) {
		$ids[] = (int) get_option( 'page_for_posts' );
	}
	echo '<ul class="' . esc_attr( (string) ( $args['menu_class'] ?? 'nav-list' ) ) . '">';
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( (string) get_permalink( $id ) ), esc_html( get_the_title( $id ) ) );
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
 * @param WP_Post[] $posts  Stories.
 * @param int       $total  Stories in all (for the counter); 0: these.
 * @param int       $offset Stories on the pages before this one.
 */
function keka_news_cards( array $posts, int $total = 0, int $offset = 0 ): void {
	$total = $total ? $total : count( $posts );
	foreach ( array_values( $posts ) as $i => $post ) {
		$link  = get_permalink( $post );
		$thumb = (int) get_post_thumbnail_id( $post );
		?>
		<li class="card"><article class="card-in" aria-labelledby="nt-<?php echo esc_attr( (string) $post->ID ); ?>">
			<div class="card-text">
				<p class="t-xs card-no"><?php echo esc_html( sprintf( '%02d / %02d', $offset + $i + 1, $total ) ); ?></p>
				<p class="card-date"><time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo keka_date_lines( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></time></p>
				<h2 class="card-t" id="nt-<?php echo esc_attr( (string) $post->ID ); ?>"><a href="<?php echo esc_url( (string) $link ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2>
				<p class="card-x"><?php echo esc_html( keka_excerpt( $post ) ); ?></p>
				<a class="btn" href="<?php echo esc_url( (string) $link ); ?>" tabindex="-1" aria-hidden="true"><?php keka_e( 'read_story' ); ?></a>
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
	if ( 'foot' !== $id_prefix ) {
		keka_signup_on_page( true );
	}
	$code = function_exists( 'keka_setting' ) ? (string) keka_setting( 'newsletter', '' ) : '';
	if ( $code ) {
		echo '<div class="notify-plugin">' . do_shortcode( $code ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output.
		return;
	}
	?>
	<form class="notify" novalidate>
		<label class="vh" for="<?php echo esc_attr( $id_prefix ); ?>-email"><?php esc_html_e( 'Email', 'keka' ); ?></label>
		<input id="<?php echo esc_attr( $id_prefix ); ?>-email" type="email" name="email" autocomplete="email" required placeholder="<?php echo esc_attr( keka_t( 'email_ph' ) ); ?>">
		<input class="vh" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
		<button type="submit"><?php keka_e( 'subscribe' ); ?></button>
		<p class="status" role="status"></p>
	</form>
	<?php
}

/**
 * Draw a KEKA block outside the editor (archive templates), with its defaults.
 *
 * @param string               $name  Block name without the namespace.
 * @param array<string, mixed> $attrs Attributes.
 */
function keka_block( string $name, array $attrs = array() ): void {
	if ( class_exists( '\Keka\Core\Blocks' ) ) {
		echo \Keka\Core\Blocks::render( $name, $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own template part, escaped inside.
	}
}

/**
 * The attributes of the first block of a kind on a page (so an archive can draw it as the page says).
 *
 * @param int    $page_id Page.
 * @param string $name    Block name without the namespace.
 * @return array<string, mixed>|null
 */
function keka_block_attrs( int $page_id, string $name ): ?array {
	if ( ! $page_id ) {
		return null;
	}
	foreach ( parse_blocks( (string) get_post_field( 'post_content', $page_id ) ) as $block ) {
		if ( 'keka/' . $name === $block['blockName'] ) {
			return (array) $block['attrs'];
		}
	}
	return null;
}

/**
 * The blocks of a page, drawn (for archives that show a page: news, shop).
 *
 * @param int $page_id Page.
 */
function keka_page_blocks( int $page_id ): string {
	$content = $page_id ? (string) get_post_field( 'post_content', $page_id ) : '';
	return has_blocks( $content ) ? do_shortcode( do_blocks( $content ) ) : '';
}

/**
 * Page links under a list.
 *
 * @param WP_Query|null $query The list; empty: the main one.
 */
function keka_pager( ?WP_Query $query = null ): void {
	$query = $query ? $query : $GLOBALS['wp_query'];
	$links = paginate_links(
		array(
			'type'      => 'array',
			'total'     => (int) $query->max_num_pages,
			'current'   => max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ),
			'prev_text' => keka_t( 'prev_page' ),
			'next_text' => keka_t( 'next_page' ),
		)
	);
	if ( $links ) {
		echo '<nav class="pager" aria-label="' . esc_attr__( 'Pages', 'keka' ) . '">' . wp_kses_post( implode( '', $links ) ) . '</nav>';
	}
}

/**
 * Where the collections live: the Collections page, else the collections archive.
 */
function keka_collections_url(): string {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'meta_key'       => '_keka_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one small lookup, cached by WordPress.
			'meta_value'     => 'collections', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
			'fields'         => 'ids',
			'posts_per_page' => 1,
		)
	);
	if ( $pages ) {
		return (string) get_permalink( (int) $pages[0] );
	}
	$archive = post_type_exists( 'keka_collection' ) ? get_post_type_archive_link( 'keka_collection' ) : false;
	return $archive ? (string) $archive : home_url( '/' );
}

/**
 * Whether this page opens with the full-screen film, so the header starts light over it from the first paint.
 */
function keka_opens_with_film(): bool {
	if ( ! is_front_page() || ! is_page() ) {
		return false;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		if ( null === $block['blockName'] && '' === trim( (string) $block['innerHTML'] ) ) {
			continue;
		}
		return 'keka/walk' === $block['blockName'];
	}
	return false;
}

/**
 * The header's state on the first paint, so it never changes colour while the page loads.
 */
function keka_header_class(): string {
	if ( keka_opens_with_film() ) {
		return 'top over';
	}
	return in_array( 'keka-dark-page', get_body_class(), true ) ? 'top dark' : 'top';
}

/**
 * Whether the page itself already offers the sign-up (the black band, the Coming soon block): then the footer
 * does not offer it a second time. The page is drawn before the footer, so the footer knows.
 *
 * @param bool $set Mark that the page has one.
 */
function keka_signup_on_page( bool $set = false ): bool {
	static $on = false;
	if ( $set ) {
		$on = true;
	}
	return $on;
}
