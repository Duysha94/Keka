<?php
/**
 * Every word the theme shows by itself (buttons, captions, notes). Each one can be changed in
 * KEKA → Texts without touching code; empty means the default below, which stays translatable.
 *
 * Page texts and photographs are not here: they live in the pages themselves (KEKA blocks).
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * The texts by group: key => [label in KEKA → Texts, default, 'line' | 'text'].
 *
 * @return array<string, array<string, array{0: string, 1: string, 2?: string}>>
 */
function keka_texts(): array {
	static $texts = null;
	if ( null !== $texts ) {
		return $texts;
	}
	$texts = array(
		__( 'Header and footer', 'keka' ) => array(
			'menu'          => array( __( 'Menu button (phone)', 'keka' ), __( 'Menu', 'keka' ) ),
			'close'         => array( __( 'Close button', 'keka' ), __( 'Close', 'keka' ) ),
			'home'          => array( __( 'Home link in the phone menu', 'keka' ), __( 'Home', 'keka' ) ),
			'foot_news'     => array( __( 'Footer: newsletter title', 'keka' ), __( 'Newsletter', 'keka' ) ),
			'foot_news_txt' => array( __( 'Footer: newsletter text', 'keka' ), __( 'New collections, runway shows and the opening of the store.', 'keka' ), 'text' ),
			'foot_shop'     => array( __( 'Footer: shop column title', 'keka' ), __( 'Shop', 'keka' ) ),
			'foot_brand'    => array( __( 'Footer: menu column title', 'keka' ), 'KEKA' ),
			'foot_follow'   => array( __( 'Footer: social column title', 'keka' ), __( 'Follow', 'keka' ) ),
			'foot_motto'    => array( __( 'Footer: line under the logo', 'keka' ), __( 'Be like KEKA', 'keka' ) ),
			'foot_copy'     => array( __( 'Footer: copyright ({year} is the current year)', 'keka' ), '© KEKA {year}' ),
		),
		__( 'Newsletter form', 'keka' )   => array(
			'email_ph'  => array( __( 'Field placeholder', 'keka' ), __( 'Email address', 'keka' ) ),
			'subscribe' => array( __( 'Button', 'keka' ), __( 'Subscribe', 'keka' ) ),
			'sending'   => array( __( 'Button while the address is being sent', 'keka' ), __( 'Sending', 'keka' ) ),
			'consent'   => array( __( 'Line under the field', 'keka' ), __( 'By subscribing you agree to receive letters from KEKA. Unsubscribe in one click.', 'keka' ), 'text' ),
			'privacy'   => array( __( 'Link to the privacy policy in that line', 'keka' ), __( 'Privacy Policy', 'keka' ) ),
			'thanks'    => array( __( 'After signing up', 'keka' ), __( 'Thank you for subscribing.', 'keka' ), 'text' ),
			'bademail'  => array( __( 'Wrong address', 'keka' ), __( 'Enter an email address like name@example.com.', 'keka' ) ),
			'error'     => array( __( 'Something went wrong', 'keka' ), __( 'Something went wrong. Please try again.', 'keka' ) ),
		),
		__( 'Home page', 'keka' )         => array(
			'pause'      => array( __( 'Film: pause', 'keka' ), __( 'Pause', 'keka' ) ),
			'play'       => array( __( 'Film: play', 'keka' ), __( 'Play', 'keka' ) ),
			'lineup'     => array( __( 'Line-up label', 'keka' ), __( 'The line-up', 'keka' ) ),
			'finale'     => array( __( 'Line-up: all the models together at the end', 'keka' ), __( 'The finale', 'keka' ) ),
			'prev'       => array( __( 'Previous', 'keka' ), __( 'Previous', 'keka' ) ),
			'next'       => array( __( 'Next', 'keka' ), __( 'Next', 'keka' ) ),
			'all_looks'  => array( __( 'Link to all looks', 'keka' ), __( 'All looks', 'keka' ) ),
			'read_story' => array( __( 'News card button', 'keka' ), __( 'Read the story', 'keka' ) ),
		),
		__( 'Collections', 'keka' )       => array(
			'view_coll'  => array( __( 'Link to a collection', 'keka' ), __( 'View the collection', 'keka' ) ),
			'coll_of'    => array(
				__( 'Counter on a collection (keep the two number marks)', 'keka' ),
				/* translators: 1: this collection's number, 2: number of collections */
				__( 'Collection %1$02d / %2$02d', 'keka' ),
			),
			'look_n'     => array(
				__( 'Look number (keep the number mark)', 'keka' ),
				/* translators: %02d: look number */
				__( 'Look %02d', 'keka' ),
			),
			'looks_all'  => array(
				__( 'Number of looks above the photographs (keep the number mark)', 'keka' ),
				/* translators: %d: number of looks */
				__( '%d looks', 'keka' ),
			),
			'view_full'  => array( __( 'Photographs: large, one after another', 'keka' ), __( 'Full', 'keka' ) ),
			'view_over'  => array( __( 'Photographs: all of them, small', 'keka' ), __( 'Overview', 'keka' ) ),
			'next_coll'  => array( __( 'Link to the next collection', 'keka' ), __( 'Next collection', 'keka' ) ),
			'all_colls'  => array( __( 'Link to all collections', 'keka' ), __( 'All collections', 'keka' ) ),
			'front_look' => array( __( 'Viewer: the look in front', 'keka' ), __( 'The front look', 'keka' ) ),
			'no_colls'   => array( __( 'No collections yet', 'keka' ), __( 'No collections yet.', 'keka' ) ),
		),
		__( 'News', 'keka' )              => array(
			'more_news' => array( __( 'Under a story: more news', 'keka' ), __( 'More news', 'keka' ) ),
			'all_news'  => array( __( 'Link to all news', 'keka' ), __( 'All news', 'keka' ) ),
			'photo_n'   => array(
				__( 'Description of a photograph without one of its own, for search engines and screen readers (keep both marks)', 'keka' ),
				/* translators: 1: story title, 2: number of the photograph */
				__( '%1$s, photograph %2$d', 'keka' ),
			),
			'archive'   => array( __( 'Phone: title over the older stories', 'keka' ), __( 'Archive', 'keka' ) ),
			'no_news'   => array( __( 'No news yet', 'keka' ), __( 'No news yet.', 'keka' ) ),
			'prev_page' => array( __( 'Pages: previous', 'keka' ), __( 'Previous', 'keka' ) ),
			'next_page' => array( __( 'Pages: next', 'keka' ), __( 'Next', 'keka' ) ),
		),
		__( 'Shop', 'keka' )              => array(
			'shop'         => array( __( 'Shop (breadcrumbs)', 'keka' ), __( 'Shop', 'keka' ) ),
			'all'          => array( __( 'Filter: everything', 'keka' ), __( 'All', 'keka' ) ),
			'pieces'       => array(
				__( 'Number of pieces (keep the number mark)', 'keka' ),
				/* translators: %d: number of pieces */
				__( '%d pieces', 'keka' ),
			),
			'all_pieces'   => array( __( 'Link to all pieces', 'keka' ), __( 'All pieces', 'keka' ) ),
			'preview'      => array( __( 'Note for you while the shop is closed', 'keka' ), __( 'Preview: the shop is closed to visitors', 'keka' ) ),
			'empty'        => array( __( 'Nothing in this category', 'keka' ), __( 'Nothing here yet.', 'keka' ) ),
			'interlude'    => array( __( 'Line between the pieces', 'keka' ), __( 'Every piece here walked the runway first', 'keka' ) ),
			'the_colls'    => array( __( 'Link to the collections', 'keka' ), __( 'The collections', 'keka' ) ),
			'add'          => array( __( 'Card: add', 'keka' ), __( 'Add', 'keka' ) ),
			'add_bag'      => array( __( 'Add to bag', 'keka' ), __( 'Add to bag', 'keka' ) ),
			'added'        => array( __( 'Added', 'keka' ), __( 'Added', 'keka' ) ),
			'sold_out'     => array( __( 'Sold out', 'keka' ), __( 'Sold out', 'keka' ) ),
			'soon_label'   => array( __( 'In place of the price while the shop is closed', 'keka' ), __( 'Coming soon', 'keka' ) ),
			'view_piece'   => array( __( 'Line-up: link to a piece with several choices', 'keka' ), __( 'View', 'keka' ) ),
			'size'         => array( __( 'Size', 'keka' ), __( 'Size', 'keka' ) ),
			'unisex'       => array( __( 'Next to the sizes', 'keka' ), __( 'Unisex', 'keka' ) ),
			'size_guide'   => array( __( 'Size guide (shown once the page “Size guide” is published with its measurements)', 'keka' ), __( 'Size guide', 'keka' ) ),
			'choose'       => array( __( 'No size chosen', 'keka' ), __( 'Choose a size', 'keka' ) ),
			'colour'       => array( __( 'Colour', 'keka' ), __( 'Colour', 'keka' ) ),
			'details'      => array( __( 'Product: details', 'keka' ), __( 'Details', 'keka' ) ),
			'the_look'     => array( __( 'Product: the look', 'keka' ), __( 'The look', 'keka' ) ),
			'shown_in'     => array(
				__( 'Product: shown in the look (keep the name mark)', 'keka' ),
				/* translators: %s: look name */
				__( 'Shown in the look “%s”.', 'keka' ),
			),
			'view_x'       => array(
				__( 'Product: view the collection (keep the name mark)', 'keka' ),
				/* translators: %s: collection name */
				__( 'View %s', 'keka' ),
			),
			'delivery'     => array( __( 'Product: delivery title', 'keka' ), __( 'Delivery and returns', 'keka' ) ),
			'delivery_txt' => array( __( 'Product: delivery text', 'keka' ), __( 'Delivery options and costs are shown at checkout. Pieces can be returned unworn within the period stated in the terms of sale.', 'keka' ), 'text' ),
			'mate'         => array( __( 'Product: the other piece of the look', 'keka' ), __( 'Complete the look', 'keka' ) ),
			'related'      => array( __( 'Product: more pieces', 'keka' ), __( 'You may also like', 'keka' ) ),
			'shop_coll'    => array( __( 'Link from a collection to its pieces', 'keka' ), __( 'Shop the collection', 'keka' ) ),
		),
		__( 'Bag', 'keka' )               => array(
			'bag'       => array( __( 'Bag', 'keka' ), __( 'Bag', 'keka' ) ),
			'bag_empty' => array( __( 'Empty bag', 'keka' ), __( 'Your bag is empty.', 'keka' ) ),
			'total'     => array( __( 'Total', 'keka' ), __( 'Total', 'keka' ) ),
			'checkout'  => array( __( 'Checkout button', 'keka' ), __( 'Checkout', 'keka' ) ),
			'view_bag'  => array( __( 'Link to the full bag', 'keka' ), __( 'View bag', 'keka' ) ),
			'remove'    => array( __( 'Remove', 'keka' ), __( 'Remove', 'keka' ) ),
			'bag_note'  => array( __( 'Note under the bag', 'keka' ), __( 'Delivery and returns are shown at checkout.', 'keka' ) ),
			'account'   => array( __( 'Account link', 'keka' ), __( 'Account', 'keka' ) ),
			'continue'  => array( __( 'Back to the shop', 'keka' ), __( 'Continue shopping', 'keka' ) ),
		),
		__( 'Other pages', 'keka' )       => array(
			'nf_title'  => array( __( 'Page not found: title', 'keka' ), __( 'This page has walked off', 'keka' ) ),
			'nf_text'   => array( __( 'Page not found: text', 'keka' ), __( 'The address may have changed. The collections and the news are still here.', 'keka' ), 'text' ),
			'back_home' => array( __( 'Back to the home page', 'keka' ), __( 'Back to the home page', 'keka' ) ),
			'search'    => array(
				__( 'Search results (keep the words mark)', 'keka' ),
				/* translators: %s: search words */
				__( 'Search: %s', 'keka' ),
			),
			'nothing'   => array( __( 'Nothing found', 'keka' ), __( 'Nothing here yet.', 'keka' ) ),
			'not_found' => array( __( 'Search without results', 'keka' ), __( 'Nothing was found. Try another word, or look here:', 'keka' ), 'text' ),
			'search_ph' => array( __( 'Search field', 'keka' ), __( 'Search the site', 'keka' ) ),
			'search_go' => array( __( 'Search button', 'keka' ), __( 'Search', 'keka' ) ),
		),
	);
	return $texts;
}

/**
 * One text: the owner's wording from KEKA → Texts, else the default.
 *
 * @param string $key Key from keka_texts().
 */
function keka_t( string $key ): string {
	static $saved = null;
	if ( null === $saved ) {
		$saved = (array) get_option( 'keka_texts', array() );
	}
	if ( isset( $saved[ $key ] ) && '' !== trim( (string) $saved[ $key ] ) ) {
		return (string) $saved[ $key ];
	}
	foreach ( keka_texts() as $group ) {
		if ( isset( $group[ $key ] ) ) {
			return $group[ $key ][1];
		}
	}
	return $key;
}

/**
 * One text with its marks (%s, %d, %02d, %1$02d) filled in. Only the marks are read: a per cent sign the owner
 * writes is just a sign, and a text without a mark is shown as it is.
 *
 * @param string     $key     Key from keka_texts().
 * @param string|int ...$args What the marks stand for, in order.
 */
function keka_tf( string $key, string|int ...$args ): string {
	$next = 0;
	return (string) preg_replace_callback(
		'/%(?:(\d)\$)?(?:0(\d))?([ds])/',
		static function ( array $m ) use ( $args, &$next ): string {
			$at = '' !== $m[1] ? (int) $m[1] - 1 : $next++;
			if ( ! isset( $args[ $at ] ) ) {
				return $m[0];
			}
			return 'd' === $m[3] ? str_pad( (string) (int) $args[ $at ], (int) $m[2], '0', STR_PAD_LEFT ) : (string) $args[ $at ];
		},
		keka_t( $key )
	);
}

/**
 * Print one text, escaped.
 *
 * @param string $key Key.
 */
function keka_e( string $key ): void {
	echo esc_html( keka_t( $key ) );
}

// KEKA Core shows these on its Texts screen.
add_filter( 'keka_texts_registry', static fn(): array => keka_texts() );
