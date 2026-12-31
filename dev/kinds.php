<?php
/**
 * Pieces of every kind WooCommerce knows (two choices, single, grouped, external), for the checks on a stand:
 * dev/wp eval-file dev/kinds.php
 *
 * @package Keka
 */

// phpcs:disable -- a script for the stand, not part of the theme or the plugin.
$img = (int) wc_get_products( array( 'limit' => 1, 'type' => 'variable' ) )[0]->get_image_id();
$mk  = static function ( string $class, string $slug, array $set ) use ( $img ) { $p = get_page_by_path( $slug, OBJECT, 'product' ); $p = $p ? new $class( $p->ID ) : new $class(); $p->set_props( array_merge( array( 'slug' => $slug, 'status' => 'publish', 'image_id' => $img ), $set ) ); $p->save(); return $p; };
$attr = static function ( string $n, array $o ) { $a = new WC_Product_Attribute(); $a->set_name( $n ); $a->set_options( $o ); $a->set_visible( true ); $a->set_variation( true ); return $a; };
$two = $mk( 'WC_Product_Variable', 'test-two-choices', array( 'name' => 'Two choices', 'attributes' => array( $attr( 'Size', array( 'S', 'M' ) ), $attr( 'Tone', array( 'Black', 'Ecru' ) ) ) ) );
if ( ! $two->get_children() ) { foreach ( array( 'S', 'M' ) as $s ) { foreach ( array( 'Black', 'Ecru' ) as $c ) { $v = new WC_Product_Variation(); $v->set_parent_id( $two->get_id() ); $v->set_attributes( array( 'size' => $s, 'tone' => $c ) ); $v->set_regular_price( 'S' === $s ? '100' : '120' ); $v->save(); } } WC_Product_Variable::sync( $two->get_id() ); }
$simple = $mk( 'WC_Product_Simple', 'test-simple', array( 'name' => 'Simple scarf', 'regular_price' => '90', 'sale_price' => '70' ) );
$mk( 'WC_Product_Grouped', 'test-grouped', array( 'name' => 'Grouped set', 'children' => array( $simple->get_id() ) ) );
$mk( 'WC_Product_External', 'test-external', array( 'name' => 'External piece', 'regular_price' => '50', 'product_url' => 'https://example.com/', 'button_text' => 'Buy there' ) );
// A story with a gallery, for the lightbox.
$shots = array_slice( get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image/jpeg', 'posts_per_page' => 6, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) ), 2, 3 );
$inner = implode( '', array_map( static fn( int $id ): string => '<!-- wp:image {"id":' . $id . '} --><figure class="wp-block-image"><img src="' . wp_get_attachment_url( $id ) . '" class="wp-image-' . $id . '"/></figure><!-- /wp:image -->', $shots ) );
if ( ! get_page_by_path( 'test-gallery', OBJECT, 'post' ) ) { wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_name' => 'test-gallery', 'post_title' => 'Test gallery', 'post_date' => '2024-01-01 10:00:00', 'post_content' => '<!-- wp:gallery {"linkTo":"none"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped">' . $inner . '</figure><!-- /wp:gallery -->' ) ); }
foreach ( wc_get_products( array( 'limit' => 40 ) ) as $p ) { echo $p->get_id(), ' ', $p->get_type(), ' ', $p->get_slug(), "\n"; }

// The owner's enquiry form: a subject to choose. A clean Contact Form 7 has a line of text there.
$form = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC' ) );
if ( $form && ! str_contains( (string) get_post_meta( $form[0]->ID, '_form', true ), '[select*' ) ) {
	update_post_meta( $form[0]->ID, '_form', str_replace( '[text* your-subject]', '[select* your-subject "General" "Press & Media" "Collaboration" "Stockists & Retail"]', (string) get_post_meta( $form[0]->ID, '_form', true ) ) );
	echo "enquiry form: subjects to choose\n";
}
