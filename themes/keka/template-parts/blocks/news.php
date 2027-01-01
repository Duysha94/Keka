<?php
/**
 * Block: the latest news as full-screen cards laid one over the other.
 *
 * @package Keka
 * @var array{title: string, count: int, allText: string, preview: bool} $args Block attributes.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
$keka_posts = get_posts(
	array(
		'post_type'      => 'post',
		'posts_per_page' => max( 1, $args['count'] ),
		'has_password'   => false,
	)
);
if ( ! $keka_posts ) {
	return;
}
$keka_page = (int) get_option( 'page_for_posts' );
$keka_uid  = wp_unique_id( 'news-' );
keka_script( 'rows' );
?>
<section class="news-home" data-dark aria-labelledby="<?php echo esc_attr( $keka_uid ); ?>">
	<div class="sec-row inv"><h2 class="t-m rv-line" id="<?php echo esc_attr( $keka_uid ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
	<?php
	if ( $keka_page ) :
		?>
		<a class="link rv" href="<?php echo esc_url( (string) get_permalink( $keka_page ) ); ?>"><?php echo esc_html( $args['allText'] ); ?></a><?php endif; ?></div>
	<ol class="stack"><?php keka_news_cards( $keka_posts ); ?></ol>
</section>
