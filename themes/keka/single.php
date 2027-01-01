<?php
/**
 * A story.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$keka_thumb = post_password_required() ? 0 : (int) get_post_thumbnail_id();
	$keka_news  = (int) get_option( 'page_for_posts' );
	?>
	<main id="content" data-page="article">
		<article <?php post_class(); ?>>
			<header class="art">
				<p class="t-xs grey">
				<?php
				if ( $keka_news ) :
					?>
					<a href="<?php echo esc_url( (string) get_permalink( $keka_news ) ); ?>"><?php echo esc_html( get_the_title( $keka_news ) ); ?></a> / <?php endif; ?><time datetime="<?php echo esc_attr( (string) get_the_date( 'c' ) ); ?>"><?php echo esc_html( (string) get_the_date( 'j F Y' ) ); ?></time></p>
				<h1><?php the_title(); ?></h1>
				<?php if ( $keka_thumb ) : ?>
					<figure data-full="<?php echo esc_url( (string) wp_get_attachment_image_url( $keka_thumb, 'full' ) ); ?>">
					<?php
					keka_the_image(
						$keka_thumb,
						'large',
						array(
							'alt'           => keka_alt( $keka_thumb, get_the_title() ),
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'sizes'         => 'min(92.5vw, 820px, calc(82vh * ' . keka_ar( $keka_thumb ) . '))',
						)
					);
					?>
						<?php $keka_caption = wp_get_attachment_caption( $keka_thumb ); ?>
						<?php
						if ( $keka_caption ) :
							?>
							<figcaption class="t-xs grey"><?php echo esc_html( $keka_caption ); ?></figcaption><?php endif; ?>
					</figure>
				<?php endif; ?>
			</header>
			<div class="art-text entry"><?php the_content(); ?></div>
		</article>
		<?php
		$keka_more = get_posts(
			array(
				'post_type'      => 'post',
				'posts_per_page' => 3,
				'post__not_in'   => array( (int) get_the_ID() ),
				'has_password'   => false,
			)
		);
		if ( $keka_more ) :
			?>
			<section class="sec" aria-labelledby="more-news-h">
				<div class="sec-row"><h2 class="t-m rv-line" id="more-news-h"><?php keka_e( 'more_news' ); ?></h2>
				<?php
				if ( $keka_news ) :
					?>
					<a class="link rv" href="<?php echo esc_url( (string) get_permalink( $keka_news ) ); ?>"><?php keka_e( 'all_news' ); ?></a><?php endif; ?></div>
				<div class="ngrid"><?php array_map( 'keka_news_card', $keka_more ); ?></div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
