<?php
/**
 * The blocks of KEKA and their fields: the one place that says what a block holds. The editor, the attributes WordPress keeps,
 * the values a template gets and the types written over every template (checked by tests/unit/BlocksTest.php) all come from here.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * List of blocks.
 *
 * @phpstan-type FieldRow array{0: string, 1: string, 2: string|int|bool|list<int>, 3?: list<string>}
 * @phpstan-type Block array{title: string, icon: string, note: string, fields: array<string, FieldRow>}
 */
final class Schema {

	/**
	 * Every block: title, icon, a short note for the editor, and its fields.
	 * Field: [type, label, default, columns]. The types are those of Field; in rows (a list, one item per line, its parts
	 * separated by |) the columns name the parts, * marks a long one.
	 *
	 * @return array<string, Block>
	 */
	public static function all(): array {
		return array(
			'walk'        => array(
				'title'  => __( 'Film and line-up', 'keka-core' ),
				'icon'   => 'video-alt3',
				'note'   => __( 'The full-screen film, then the models walking out of it. The films are set in KEKA → Settings, the looks in KEKA → Line-up.', 'keka-core' ),
				'fields' => array(
					'title'    => array( 'text', __( 'Title over the film', 'keka-core' ), 'TRACE' ),
					'subtitle' => array( 'text', __( 'Line under the title', 'keka-core' ), 'Collection 2026' ),
					'linkText' => array( 'text', __( 'Link text', 'keka-core' ), 'Discover the collection' ),
					'linkUrl'  => array( 'url', __( 'Link address', 'keka-core' ), '' ),
					'hint'     => array( 'text', __( 'Hint under the line-up', 'keka-core' ), 'Scroll or drag to walk the line' ),
					'finale'   => array( 'toggle', __( 'Finale: after the last look all the models come out together', 'keka-core' ), true ),
				),
			),
			'campaign'    => array(
				'title'  => __( 'Collection campaign', 'keka-core' ),
				'icon'   => 'format-image',
				'note'   => __( 'Three photographs with the collection name laid over them.', 'keka-core' ),
				'fields' => array(
					'collection' => array( 'collection', __( 'Collection', 'keka-core' ), 0 ),
					'images'     => array( 'images', __( 'Photographs (three; empty: the first three of the collection)', 'keka-core' ), array() ),
					'overlay'    => array( 'text', __( 'Word over the photographs', 'keka-core' ), 'Trace' ),
					'title'      => array( 'text', __( 'Title', 'keka-core' ), 'TRACE' ),
					'meta'       => array( 'text', __( 'Season line', 'keka-core' ), '' ),
					'text'       => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
					'shopText'   => array( 'text', __( 'Shop link text', 'keka-core' ), 'Shop the collection' ),
					'bookText'   => array( 'text', __( 'Collection link text', 'keka-core' ), 'View the lookbook' ),
				),
			),
			'newin'       => array(
				'title'  => __( 'New in', 'keka-core' ),
				'icon'   => 'products',
				'note'   => __( 'A rail of pieces you can drag. Shown only while the shop shows.', 'keka-core' ),
				'fields' => array(
					'title'    => array( 'text', __( 'Title', 'keka-core' ), 'New in' ),
					'products' => array( 'products', __( 'Pieces (product IDs, comma separated; empty: the newest)', 'keka-core' ), '' ),
					'count'    => array( 'number', __( 'How many', 'keka-core' ), 8 ),
					'allText'  => array( 'text', __( 'Link to the shop', 'keka-core' ), 'View all' ),
				),
			),
			'categories'  => array(
				'title'  => __( 'Shop by category', 'keka-core' ),
				'icon'   => 'list-view',
				'note'   => __( 'Category names; the piece follows the cursor. Shown only while the shop shows.', 'keka-core' ),
				'fields' => array(
					'title' => array( 'text', __( 'Title', 'keka-core' ), 'Shop by category' ),
					'meta'  => array( 'text', __( 'Line on the right', 'keka-core' ), 'Unisex sizing' ),
					'cats'  => array( 'text', __( 'Category slugs, comma separated (empty: all)', 'keka-core' ), '' ),
				),
			),
			'duo'         => array(
				'title'  => __( 'Two photographs', 'keka-core' ),
				'icon'   => 'images-alt2',
				'note'   => __( 'Two photographs set off-beat, drifting at different speeds, with a caption.', 'keka-core' ),
				'fields' => array(
					'collection' => array( 'collection', __( 'Collection', 'keka-core' ), 0 ),
					'images'     => array( 'images', __( 'Photographs (two; empty: the first two of the collection)', 'keka-core' ), array() ),
					'title'      => array( 'text', __( 'Title', 'keka-core' ), '' ),
					'meta'       => array( 'text', __( 'Season line', 'keka-core' ), '' ),
					'text'       => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
					'shopText'   => array( 'text', __( 'Shop link text', 'keka-core' ), 'Shop the collection' ),
					'bookText'   => array( 'text', __( 'Collection link text', 'keka-core' ), 'View the lookbook' ),
				),
			),
			'news'        => array(
				'title'  => __( 'News cards', 'keka-core' ),
				'icon'   => 'admin-post',
				'note'   => __( 'The latest news as full-screen cards laid one over the other.', 'keka-core' ),
				'fields' => array(
					'title'   => array( 'text', __( 'Title', 'keka-core' ), 'News' ),
					'count'   => array( 'number', __( 'How many', 'keka-core' ), 3 ),
					'allText' => array( 'text', __( 'Link to all news', 'keka-core' ), 'All news' ),
				),
			),
			'newsletter'  => array(
				'title'  => __( 'Newsletter', 'keka-core' ),
				'icon'   => 'email',
				'note'   => __( 'Black band with a running line and the sign-up. The form is set in KEKA → Settings.', 'keka-core' ),
				'fields' => array(
					'title' => array( 'text', __( 'Title', 'keka-core' ), 'Newsletter' ),
					'text'  => array( 'textarea', __( 'Text', 'keka-core' ), 'New collections, runway shows and the opening of the store.' ),
					'words' => array( 'text', __( 'Running line, phrases separated by /', 'keka-core' ), 'Be like KEKA / New collections / Runway shows' ),
				),
			),
			'abouthero'   => array(
				'title'  => __( 'About: photograph and statement', 'keka-core' ),
				'icon'   => 'format-quote',
				'note'   => '',
				'fields' => array(
					'image'     => array( 'image', __( 'Photograph', 'keka-core' ), 0 ),
					'title'     => array( 'text', __( 'Title', 'keka-core' ), 'About KEKA' ),
					'statement' => array( 'text', __( 'Statement', 'keka-core' ), 'Fashion as identity. Form as freedom.' ),
				),
			),
			'manifesto'   => array(
				'title'  => __( 'Text that inks itself in', 'keka-core' ),
				'icon'   => 'editor-paragraph',
				'note'   => __( 'Words turn from grey to black as you read. *Bold* and _italic_ as marked.', 'keka-core' ),
				'fields' => array(
					'text' => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
				),
			),
			'zoom'        => array(
				'title'  => __( 'Leave only what matters', 'keka-core' ),
				'icon'   => 'search',
				'note'   => __( 'A photograph grows while four words move to the corners.', 'keka-core' ),
				'fields' => array(
					'image' => array( 'image', __( 'Photograph', 'keka-core' ), 0 ),
					'words' => array( 'text', __( 'Four words', 'keka-core' ), 'Leave only what matters' ),
					'quote' => array( 'textarea', __( 'Quote', 'keka-core' ), '' ),
				),
			),
			'runs'        => array(
				'title'  => __( 'Shows list', 'keka-core' ),
				'icon'   => 'calendar-alt',
				'note'   => __( 'The shows, one under another. A show with a link opens its story.', 'keka-core' ),
				'fields' => array(
					'title' => array( 'text', __( 'Title', 'keka-core' ), 'On the runway' ),
					'meta'  => array( 'text', __( 'Line on the right', 'keka-core' ), 'Shows' ),
					'rows'  => array( 'rows', __( 'Shows', 'keka-core' ), '', array( __( 'Date', 'keka-core' ), __( 'Title', 'keka-core' ), __( 'Place', 'keka-core' ), __( 'Link', 'keka-core' ) ) ),
				),
			),
			'facts'       => array(
				'title'  => __( 'Facts', 'keka-core' ),
				'icon'   => 'editor-table',
				'note'   => __( 'Facts side by side, each with a link if it needs one. The address “topic:Collaboration” leads to the form of this page with that subject chosen.', 'keka-core' ),
				'fields' => array(
					'rows' => array( 'rows', __( 'Facts', 'keka-core' ), '', array( __( 'Label', 'keka-core' ), '*' . __( 'Text', 'keka-core' ), __( 'Link text', 'keka-core' ), __( 'Link address, or topic:Subject', 'keka-core' ) ) ),
				),
			),
			'pagehead'    => array(
				'title'  => __( 'Page title', 'keka-core' ),
				'icon'   => 'heading',
				'note'   => __( 'The opening of a page: a small label, the title and a few words.', 'keka-core' ),
				'fields' => array(
					'label' => array( 'text', __( 'Label above', 'keka-core' ), '' ),
					'title' => array( 'text', __( 'Title (empty: the page title)', 'keka-core' ), '' ),
					'text'  => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
				),
			),
			'collections' => array(
				'title'  => __( 'Collections: flight and list', 'keka-core' ),
				'icon'   => 'images-alt',
				'note'   => __( 'A flight through every collection, then each collection as a row of photographs. Collections are edited in Collections.', 'keka-core' ),
				'fields' => array(
					'title'     => array( 'text', __( 'Title', 'keka-core' ), 'Collections' ),
					'hint'      => array( 'text', __( 'Hint', 'keka-core' ), 'Scroll to travel through' ),
					'listTitle' => array( 'text', __( 'Title of the list', 'keka-core' ), 'All collections' ),
					'text'      => array( 'textarea', __( 'Text under the list title', 'keka-core' ), '' ),
				),
			),
			'newslist'    => array(
				'title'  => __( 'News: all stories', 'keka-core' ),
				'icon'   => 'admin-post',
				'note'   => __( 'Every story as a card laid over the last, page by page. Stories are edited in Posts.', 'keka-core' ),
				'fields' => array(
					'title' => array( 'text', __( 'Title', 'keka-core' ), 'News' ),
					'meta'  => array( 'text', __( 'Line on the right', 'keka-core' ), 'From the runway' ),
				),
			),
			'shopgrid'    => array(
				'title'  => __( 'Shop: pieces and filters', 'keka-core' ),
				'icon'   => 'store',
				'note'   => __( 'Categories and collections as filters, the pieces in a grid. Pieces are edited in Products.', 'keka-core' ),
				'fields' => array(
					'title'      => array( 'text', __( 'Title (empty: Shop, or the category name)', 'keka-core' ), '' ),
					'collection' => array( 'collection', __( 'Collection shown between the pieces', 'keka-core' ), 0 ),
					'interlude'  => array( 'text', __( 'Line under it', 'keka-core' ), 'Every piece here walked the runway first' ),
				),
			),
			'comingsoon'  => array(
				'title'  => __( 'Shop coming soon', 'keka-core' ),
				'icon'   => 'clock',
				'note'   => __( 'What visitors see on the shop pages while the shop is closed (WooCommerce → Settings → Site visibility).', 'keka-core' ),
				'fields' => array(
					'image'      => array( 'image', __( 'Photograph', 'keka-core' ), 0 ),
					'label'      => array( 'text', __( 'Label above', 'keka-core' ), 'KEKA / Shop' ),
					'title'      => array( 'text', __( 'Title', 'keka-core' ), 'Online store, coming soon' ),
					'text'       => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
					'newsletter' => array( 'toggle', __( 'Show the newsletter sign-up', 'keka-core' ), true ),
					'linkText'   => array( 'text', __( 'Link text', 'keka-core' ), 'Explore the collections' ),
					'linkUrl'    => array( 'url', __( 'Link address', 'keka-core' ), '' ),
				),
			),
			'designer'    => array(
				'title'  => __( 'Designer', 'keka-core' ),
				'icon'   => 'admin-users',
				'note'   => __( 'Portrait, name, a few words, a link and a quote.', 'keka-core' ),
				'fields' => array(
					'image'      => array( 'image', __( 'Portrait', 'keka-core' ), 0 ),
					'label'      => array( 'text', __( 'Label above', 'keka-core' ), 'Designer / KEKA' ),
					'name'       => array( 'text', __( 'Name', 'keka-core' ), '' ),
					'text'       => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
					'moreLabel'  => array( 'text', __( 'Second label', 'keka-core' ), '' ),
					'more'       => array( 'textarea', __( 'Second text', 'keka-core' ), '' ),
					'linkText'   => array( 'text', __( 'Link text', 'keka-core' ), '' ),
					'linkUrl'    => array( 'url', __( 'Link address', 'keka-core' ), '' ),
					'quoteLabel' => array( 'text', __( 'Quote label', 'keka-core' ), 'In his words' ),
					'quote'      => array( 'textarea', __( 'Quote (paragraphs on new lines)', 'keka-core' ), '' ),
					'author'     => array( 'text', __( 'Under the quote', 'keka-core' ), '' ),
				),
			),
			'pillars'     => array(
				'title'  => __( 'Numbered points with photographs', 'keka-core' ),
				'icon'   => 'editor-ol',
				'note'   => __( 'Points side by side, each under its own photograph (whole, never cropped). The photographs go to the points in order.', 'keka-core' ),
				'fields' => array(
					'images' => array( 'images', __( 'Photographs, one per point', 'keka-core' ), array() ),
					'label'  => array( 'text', __( 'Line on the right', 'keka-core' ), '' ),
					'title'  => array( 'text', __( 'Title', 'keka-core' ), '' ),
					'text'   => array( 'textarea', __( 'Text under the title', 'keka-core' ), '' ),
					'rows'   => array( 'rows', __( 'Points', 'keka-core' ), '', array( __( 'Title', 'keka-core' ), '*' . __( 'Text', 'keka-core' ) ) ),
				),
			),
			'statement'   => array(
				'title'  => __( 'Statement on black', 'keka-core' ),
				'icon'   => 'megaphone',
				'note'   => __( 'A large statement on a black band with links.', 'keka-core' ),
				'fields' => array(
					'label' => array( 'text', __( 'Label above', 'keka-core' ), '' ),
					'title' => array( 'text', __( 'Statement', 'keka-core' ), '' ),
					'text'  => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
					'links' => array( 'rows', __( 'Links', 'keka-core' ), '', array( __( 'Text', 'keka-core' ), __( 'Address', 'keka-core' ) ) ),
					'note'  => array( 'textarea', __( 'Last line', 'keka-core' ), '' ),
				),
			),
			'form'        => array(
				'title'  => __( 'Form', 'keka-core' ),
				'icon'   => 'feedback',
				'note'   => __( 'A form from a form plugin (for example Contact Form 7) with a title and a note.', 'keka-core' ),
				'fields' => array(
					'label'     => array( 'text', __( 'Label above', 'keka-core' ), '' ),
					'title'     => array( 'text', __( 'Title', 'keka-core' ), '' ),
					'text'      => array( 'textarea', __( 'Text', 'keka-core' ), '' ),
					'shortcode' => array( 'text', __( 'Form shortcode', 'keka-core' ), '' ),
					'note'      => array( 'textarea', __( 'Note beside the form', 'keka-core' ), '' ),
				),
			),
		);
	}
}
