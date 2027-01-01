<?php
/**
 * Block: every story as a card laid over the last, page by page.
 * On the news page it shows the page of stories WordPress asked for; elsewhere it asks itself.
 *
 * @package Keka
 * @var array{title: string, meta: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
if ( is_home() ) {
	$keka_query = $GLOBALS['wp_query'];
} else {
	$keka_query = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'paged'          => max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ),
			// In the editor the latest three stand for the rest.
			'posts_per_page' => ! empty( $args['preview'] ) ? 3 : (int) get_option( 'posts_per_page', 12 ),
			'has_password'   => false,
		)
	);
}
keka_script( 'rows' );
?>
<section class="newslist" aria-labelledby="newslist-h">
	<header class="coll-head">
		<h1 class="t-m" id="newslist-h"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( '' !== $args['meta'] ) : ?>
			<p class="t-xs grey"><?php echo esc_html( $args['meta'] ); ?></p>
		<?php endif; ?>
	</header>
	<?php if ( $keka_query->have_posts() ) : ?>
		<ol class="stack"><?php keka_news_cards( $keka_query->posts, (int) $keka_query->found_posts, max( 0, ( max( 1, (int) $keka_query->get( 'paged' ) ) - 1 ) * (int) $keka_query->get( 'posts_per_page' ) ), true, (int) $keka_query->get( 'paged' ) > 1 ? 0 : 3 ); ?></ol>
		<?php keka_pager( $keka_query ); ?>
	<?php else : ?>
		<p class="cap grey"><?php keka_e( 'no_news' ); ?></p>
	<?php endif; ?>
</section>
