<?php
/**
 * Small drawing helpers shared by the templates.
 *
 * @package Keka
 */

declare( strict_types=1 );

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

// Every photograph of the theme says how wide it is shown. WordPress's "auto" would let the browser choose again when
// loading starts early, and fetch a second file.
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

/**
 * How wide a photograph is shown, for the browser to choose the right file before the page is laid out
 * (the "sizes" attribute): never the full original in a small frame, never a small file in a large one.
 * A phone with three dots a pixel gets a little over two: more is not seen in a frame (the lightbox opens the
 * photograph whole, in full size).
 *
 * The frames' own margins are counted: 92.5vw is a phone's width without them.
 *
 * @param string $wide  Width on a computer, CSS length.
 * @param string $phone Width on a phone, CSS length.
 * @param int    $until Widest phone screen, pixels.
 * @return array{sizes: string}
 */
function keka_sizes( string $wide, string $phone = '100vw', int $until = 699 ): array {
	return array( 'sizes' => sprintf( '(max-width: %1$dpx) and (min-resolution: 2.5dppx) calc(%2$s * .74), (max-width: %1$dpx) %2$s, %3$s', $until, $phone, $wide ) );
}

/**
 * The part of the row each photograph takes when a row has one height and every photograph its own proportions.
 * One upright photograph alone does not fill the row: it takes as much of it as its proportions say.
 *
 * @param float[] $ars Proportions of the photographs of one row.
 * @return int[] Parts in percent.
 */
function keka_shares( array $ars ): array {
	$sum = array_sum( $ars );
	return array_map( static fn( float $ar ): int => (int) ceil( 100 * $ar / max( $sum, 1 ) ), $ars );
}

/**
 * The photographs of a collection broken into rows of one height: nothing cropped, no holes. A row is full when its
 * photographs' proportions add up to the target or when it holds the most it may.
 *
 * @param float[] $ars    Proportions, in order.
 * @param float   $target Proportions a row adds up to.
 * @param int     $most   Photographs in a row at most.
 * @return array<int, array{part: float, gaps: int}> For each photograph its part of the row (0–1) and the gaps in the row.
 */
function keka_rows( array $ars, float $target, int $most ): array {
	$out  = array();
	$row  = array();
	$last = array_key_last( $ars );
	foreach ( $ars as $k => $ar ) {
		$row[] = $ar;
		$full  = array_sum( $row ) >= $target || count( $row ) >= $most;
		if ( $full || $k === $last ) {
			// The last row, when short, keeps near the height of the others instead of filling the width.
			$sum = $full ? array_sum( $row ) : max( array_sum( $row ), $target * 0.8 );
			foreach ( $row as $one ) {
				$out[] = array(
					'part' => round( $one / $sum, 5 ),
					'gaps' => count( $row ) - 1,
				);
			}
			$row = array();
		}
	}
	return $out;
}

/**
 * Read photographs and their data in one go instead of one by one.
 *
 * @param int[] $ids Attachment IDs.
 */
function keka_prime( array $ids ): void {
	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	if ( count( $ids ) > 1 ) {
		_prime_post_caches( $ids, false, true );
	}
}

/**
 * For the photograph the first screen is made of: fetched at once and before the others.
 */
const KEKA_AT_ONCE = array(
	'loading'       => 'eager',
	'fetchpriority' => 'high',
);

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
 * What a photograph shows, for those who do not see it: the words written where it stands, else those of the media
 * library, else what it belongs to. Nothing is stored.
 *
 * @param int    $id       Attachment ID.
 * @param string $fallback What it belongs to (the story's title).
 * @param string $written  Words written where it stands.
 */
function keka_alt( int $id, string $fallback, string $written = '' ): string {
	foreach ( array( $written, (string) get_post_meta( $id, '_wp_attachment_image_alt', true ), $fallback ) as $words ) {
		$words = trim( html_entity_decode( wp_strip_all_tags( $words ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' !== $words ) {
			return $words;
		}
	}
	return '';
}

/**
 * A search field in the house manner.
 */
function keka_search_form(): void {
	$id = wp_unique_id( 'search-' );
	?>
	<form class="notify find" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="vh" for="<?php echo esc_attr( $id ); ?>"><?php keka_e( 'search_ph' ); ?></label>
		<input id="<?php echo esc_attr( $id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php echo esc_attr( keka_t( 'search_ph' ) ); ?>">
		<button type="submit"><?php keka_e( 'search_go' ); ?></button>
	</form>
	<?php
}

/**
 * Where to go from a page with nothing on it: home, the collections, the news.
 */
function keka_ways_on(): void {
	$news  = (int) get_option( 'page_for_posts' );
	$links = array(
		'back_home' => home_url( '/' ),
		'all_colls' => keka_collections_url(),
		'all_news'  => $news ? (string) get_permalink( $news ) : '',
	);
	echo '<p class="links">';
	foreach ( array_filter( $links ) as $key => $href ) {
		printf( '<a class="link" href="%s">%s</a>', esc_url( $href ), esc_html( keka_t( $key ) ) );
	}
	echo '</p>';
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
 * Address of a category, a tag or a collection's tag; the home page if WordPress has none for it.
 *
 * @param WP_Term $term Term.
 */
function keka_term_url( WP_Term $term ): string {
	$url = get_term_link( $term );
	return is_string( $url ) ? $url : home_url( '/' );
}

/**
 * Pieces WooCommerce finds.
 *
 * @param array<string, mixed> $query What wc_get_products() takes.
 * @return list<WC_Product>
 */
function keka_pieces( array $query ): array {
	$found = function_exists( 'wc_get_products' ) ? wc_get_products( $query ) : array();
	return array_values( array_filter( (array) $found, static fn( $piece ): bool => $piece instanceof WC_Product ) );
}

/**
 * Two-line date for the news cards: "01.05" over "2026".
 *
 * @param WP_Post $post Post.
 */
function keka_date_lines( WP_Post $post ): string {
	return esc_html( (string) get_the_date( 'd.m', $post ) ) . '<br><span class="y">' . esc_html( (string) get_the_date( 'Y', $post ) ) . '</span>';
}

/**
 * Opening of a story, cut at a word.
 *
 * @param WP_Post $post Post.
 * @param int     $max  Characters.
 */
function keka_excerpt( WP_Post $post, int $max = 230 ): string {
	if ( post_password_required( $post ) ) {
		return '';
	}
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
 * @param bool      $first  The cards open the page: the first photograph is loaded at once.
 * @param int       $full   On a phone so many stories are full-screen cards, the rest a quiet list (-1: all are cards).
 */
function keka_news_cards( array $posts, int $total = 0, int $offset = 0, bool $first = false, int $full = -1 ): void {
	$total = $total ? $total : count( $posts );
	keka_prime( array_map( static fn( WP_Post $p ): int => (int) get_post_thumbnail_id( $p ), $posts ) );
	foreach ( array_values( $posts ) as $i => $post ) {
		$link  = get_permalink( $post );
		$thumb = post_password_required( $post ) ? 0 : (int) get_post_thumbnail_id( $post );
		$row   = $full >= 0 && $i >= $full;
		if ( $row && $i === $full ) {
			// Only a phone shows this line: there the older stories are a list.
			printf( '<li class="stack-h" aria-hidden="true"><span class="t-s">%s</span><span class="t-xs">%s</span></li>', esc_html( keka_t( 'archive' ) ), esc_html( sprintf( '%02d', $total - $offset - $full ) ) );
		}
		?>
		<li class="card<?php echo $row ? ' is-row' : ''; ?>"><article class="card-in" aria-labelledby="nt-<?php echo esc_attr( (string) $post->ID ); ?>">
			<div class="card-text">
				<p class="t-xs card-no"><?php echo esc_html( sprintf( '%02d / %02d', $offset + $i + 1, $total ) ); ?></p>
				<p class="card-date"><time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $post ) ); ?>"><?php echo keka_date_lines( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></time></p>
				<h2 class="card-t" id="nt-<?php echo esc_attr( (string) $post->ID ); ?>"><a href="<?php echo esc_url( (string) $link ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2>
				<p class="card-x"><?php echo esc_html( keka_excerpt( $post ) ); ?></p>
				<a class="btn" href="<?php echo esc_url( (string) $link ); ?>" tabindex="-1" aria-hidden="true"><?php keka_e( 'read_story' ); ?></a>
			</div>
			<?php if ( $thumb ) : ?>
				<figure class="card-ph" style="--ar:<?php echo esc_attr( (string) keka_ar( $thumb ) ); ?>"><?php keka_the_image( $thumb, 'large', keka_card_image( $thumb, $first && 0 === $i, $row ) ); ?></figure>
			<?php endif; ?>
		</article></li>
		<?php
	}
}

/**
 * Attributes of the photograph on a full-screen news card.
 *
 * @param int  $id    Attachment.
 * @param bool $first It opens the page.
 * @param bool $row   On a phone it is a small picture in the list of older stories.
 * @return array<string, string>
 */
function keka_card_image( int $id, bool $first, bool $row = false ): array {
	$ar = keka_ar( $id );
	return array_merge(
		// The title stands next to it: only words written for the photograph itself add something.
		array( 'alt' => keka_alt( $id, '' ) ),
		keka_sizes( "min(39.5vw, calc((100vh - 136px) * $ar))", $row ? '84px' : "min(92.5vw, calc(42vh * $ar))", 899 ),
		$first ? KEKA_AT_ONCE : array()
	);
}

/**
 * A small news card (more news, journal rows).
 *
 * @param WP_Post $post  Story.
 * @param string  $wide  Its width on a computer, CSS length: a third of the page under a story, a half in a list.
 * @param bool    $first It stands at the head of the page: its photograph is not held back.
 */
function keka_news_card( WP_Post $post, string $wide = '33.4vw', bool $first = false ): void {
	$thumb = post_password_required( $post ) ? 0 : (int) get_post_thumbnail_id( $post );
	?>
	<a class="ncard rv" href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>">
		<span class="ph" style="--ar:<?php echo esc_attr( (string) ( $thumb ? keka_ar( $thumb ) : 0.6667 ) ); ?>">
		<?php
		if ( $thumb ) {
			keka_the_image( $thumb, 'large', array_merge( array( 'alt' => '' ), keka_sizes( $wide, '100vw', 759 ), $first ? KEKA_AT_ONCE : array() ) ); }
		?>
		</span>
		<div class="txt"><span class="t-xs grey"><?php echo esc_html( (string) get_the_date( 'j F Y', $post ) ); ?></span><h3><?php echo esc_html( get_the_title( $post ) ); ?></h3></div>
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
	<form class="notify" id="<?php echo esc_attr( $id_prefix ); ?>-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
		<input type="hidden" name="action" value="keka_subscribe">
		<input type="hidden" name="back" value="<?php echo esc_attr( $id_prefix ); ?>-form">
		<label class="vh" for="<?php echo esc_attr( $id_prefix ); ?>-email"><?php esc_html_e( 'Email', 'keka' ); ?></label>
		<input id="<?php echo esc_attr( $id_prefix ); ?>-email" type="email" name="email" autocomplete="email" required aria-describedby="<?php echo esc_attr( $id_prefix ); ?>-consent" placeholder="<?php echo esc_attr( keka_t( 'email_ph' ) ); ?>">
		<input class="vh" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
		<button type="submit"><?php keka_e( 'subscribe' ); ?></button>
		<?php
		// Without the script the form is sent the ordinary way and the page comes back with the answer in its address.
		$answers = array(
			'ok'    => 'thanks',
			'email' => 'bademail',
			'error' => 'error',
		);
		$got     = isset( $_GET['signup'] ) ? sanitize_key( wp_unslash( $_GET['signup'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses which of three texts is shown.
		$answer  = $answers[ $got ] ?? '';
		?>
		<p class="status" role="status"<?php echo $answer ? ' data-state="' . esc_attr( 'ok' === $got ? 'ok' : 'error' ) . '"' : ''; ?>><?php echo $answer ? esc_html( keka_t( $answer ) ) : ''; ?></p>
		<p class="consent" id="<?php echo esc_attr( $id_prefix ); ?>-consent"><?php keka_e( 'consent' ); ?>
		<?php
		$policy = get_privacy_policy_url();
		if ( $policy ) {
			printf( ' <a href="%s">%s</a>', esc_url( $policy ), esc_html( keka_t( 'privacy' ) ) );
		}
		?>
		</p>
	</form>
	<?php
}

/**
 * What a block about a collection shows: its own photographs, or else the first of the collection, and where they lead.
 * Without a collection they lead nowhere: they are plain frames, not links.
 *
 * @param int[]  $ids        Photographs chosen in the block.
 * @param int    $collection Collection, 0 if none.
 * @param string $title      Title of the block.
 * @param int    $most       Photographs to take from the collection.
 * @return array{ids: int[], link: string, open: string, end: string}
 */
function keka_collection_frames( array $ids, int $collection, string $title, int $most ): array {
	if ( ! $ids && $collection && function_exists( 'keka_collection_photos' ) ) {
		$ids = array_slice( keka_collection_photos( $collection, $most ), 0, $most );
	}
	$link = $collection ? (string) get_permalink( $collection ) : '';
	return array(
		'ids'  => $ids,
		'link' => $link,
		'open' => $link ? 'a href="' . esc_url( $link ) . '" aria-label="' . esc_attr( $title ? $title : get_the_title( $collection ) ) . '"' : 'span',
		'end'  => $link ? 'a' : 'span',
	);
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
		echo '<nav class="pager" aria-label="' . esc_attr__( 'Pages', 'keka' ) . '">' . wp_kses_post( implode( '', (array) $links ) ) . '</nav>';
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
