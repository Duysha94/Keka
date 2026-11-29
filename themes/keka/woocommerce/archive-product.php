<?php
/**
 * The shop: categories and collections as quiet text filters, the pieces in a grid.
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
get_header();
$keka_shop    = (string) get_permalink( wc_get_page_id( 'shop' ) );
$keka_current = get_queried_object();
$keka_cats    = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	)
);
$keka_tags    = get_terms(
	array(
		'taxonomy'   => 'product_tag',
		'hide_empty' => true,
	)
);
$keka_is      = static fn( WP_Term $t ): bool => $keka_current instanceof WP_Term && $keka_current->term_id === $t->term_id;
$keka_title   = is_product_taxonomy() ? single_term_title( '', false ) : __( 'Shop', 'keka' );
$keka_total   = (int) $GLOBALS['wp_query']->found_posts;
?>
<main id="content" data-page="shop">
	<header class="shop-head">
		<h1 class="t-m"><?php echo esc_html( (string) $keka_title ); ?></h1>
		<nav class="filters" aria-label="<?php esc_attr_e( 'Category', 'keka' ); ?>">
			<a href="<?php echo esc_url( $keka_shop ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'keka' ); ?></a>
			<?php foreach ( is_array( $keka_cats ) ? $keka_cats : array() as $keka_t ) : ?>
				<a href="<?php echo esc_url( (string) get_term_link( $keka_t ) ); ?>"<?php echo $keka_is( $keka_t ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $keka_t->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	</header>
	<div class="shop-bar">
		<p class="t-xs grey"><?php echo esc_html( sprintf( /* translators: %d: number of pieces */ _n( '%d piece', '%d pieces', $keka_total, 'keka' ), $keka_total ) ); ?></p>
		<?php if ( is_array( $keka_tags ) && $keka_tags ) : ?>
			<nav class="filters" aria-label="<?php esc_attr_e( 'Collection', 'keka' ); ?>">
				<?php foreach ( $keka_tags as $keka_t ) : ?>
					<a href="<?php echo esc_url( (string) get_term_link( $keka_t ) ); ?>"<?php echo $keka_is( $keka_t ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $keka_t->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<p class="t-xs grey"><?php echo function_exists( 'keka_setting' ) && ! keka_setting( 'shop_open' ) ? esc_html__( 'Preview: closed to visitors', 'keka' ) : '&nbsp;'; ?></p>
	</div>
	<?php woocommerce_output_all_notices(); ?>
	<?php if ( have_posts() ) : ?>
		<div class="shop-grid"><div class="pgrid">
			<?php
			$keka_n     = 0;
			$keka_trace = get_page_by_path( 'trace', OBJECT, 'keka_collection' );
			while ( have_posts() ) :
				the_post();
				$keka_product = wc_get_product( get_the_ID() );
				if ( $keka_product ) {
					keka_pcard( $keka_product );
				}
				++$keka_n;
				if ( 8 === $keka_n && is_shop() && $keka_trace instanceof WP_Post && function_exists( 'keka_collection_photos' ) ) :
					$keka_ph = array_slice( keka_collection_photos( $keka_trace->ID ), 3, 3 );
					if ( count( $keka_ph ) === 3 ) :
						?>
						<div class="interlude">
							<a class="row" data-stagger href="<?php echo esc_url( (string) get_permalink( $keka_trace ) ); ?>" tabindex="-1" aria-hidden="true">
								<?php foreach ( $keka_ph as $keka_id ) : ?>
									<span class="rv-up" style="--ar:<?php echo esc_attr( (string) keka_ar( $keka_id ) ); ?>"><?php keka_the_image( $keka_id, 'large', array( 'alt' => '' ) ); ?></span>
								<?php endforeach; ?>
							</a>
							<div class="cap"><p class="t-xs grey"><?php esc_html_e( 'Every piece here walked the runway first', 'keka' ); ?></p><a class="link" href="<?php echo esc_url( (string) get_post_type_archive_link( 'keka_collection' ) ); ?>"><?php esc_html_e( 'The collections', 'keka' ); ?></a></div>
						</div>
						<?php
					endif;
				endif;
			endwhile;
			?>
		</div></div>
		<?php get_template_part( 'template-parts/pagination' ); ?>
	<?php else : ?>
		<p class="cap grey"><?php esc_html_e( 'Nothing here yet.', 'keka' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
