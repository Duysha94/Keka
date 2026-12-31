<?php
/**
 * The pages of the site, built from KEKA blocks with the texts of keka.design.
 *
 * A page that already exists (Home, About, Contact, News, Lookbooks, the legal pages) is rebuilt in
 * place: it keeps its address, its ID and its SEO fields; its previous title, address, content and
 * page-builder data are kept and can be put back from KEKA → Setup. A page already rebuilt (or made)
 * by the setup is never touched again, so the owner's edits stay.
 *
 * @package Keka\Core
 */

namespace Keka\Core\Setup;

use Keka\Core\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Page builder.
 */
final class Pages {

	/**
	 * Every page the setup makes: role => [title, slug, other slugs it may have now].
	 */
	public const ROLES = array(
		'home'        => array( 'Home', 'home', array() ),
		'about'       => array( 'About', 'about', array() ),
		'collections' => array( 'Collections', 'collections', array( 'lookbooks', 'lookbook' ) ),
		'news'        => array( 'News', 'news', array() ),
		'contact'     => array( 'Contact', 'contact', array() ),
		'shop'        => array( 'Shop', 'shop', array() ),
		'comingsoon'  => array( 'Coming soon', 'coming-soon', array() ),
		'privacy'     => array( 'Privacy Policy', 'privacy-policy', array() ),
		'cookies'     => array( 'Cookie Policy', 'cookie-policy', array() ),
		'terms'       => array( 'Terms & Conditions', 'terms-conditions', array() ),
		'disclaimer'  => array( 'Disclaimer', 'disclaimer', array() ),
	);

	/**
	 * The three ways to write to the house on Contact: as the setup used to put them, and as they are now, each
	 * with a link that opens the form with the subject chosen.
	 */
	public const CONTACT_WAS = "Press | Editorial, media and press-related enquiries.\nCollab | Creative partnerships, projects and collaborations.\nRetail | Stockist, showroom and retail opportunities.";
	public const CONTACT_NOW = "Press | Editorial, media and press-related enquiries. | Write to the press office | topic:Press & Media\nCollab | Creative partnerships, projects and collaborations. | Propose a collaboration | topic:Collaboration\nRetail | Stockist, showroom and retail opportunities. | Ask about stock | topic:Stockists & Retail";

	/**
	 * Old pages of the previous theme's plugins, moved to the bin (the bin keeps them 30 days).
	 */
	public const RETIRED = array( 'compare', 'wishlist' );

	/**
	 * Page-builder fields set aside before a rebuild, and put back on restore.
	 */
	private const BUILDER_META = array( '_elementor_edit_mode', '_wp_page_template' );

	/**
	 * Find a photograph by its address in the media library (or bring it in).
	 *
	 * @var callable(string): int
	 */
	private $photo;

	/**
	 * Find a collection by its seed slug.
	 *
	 * @var callable(string): int
	 */
	private $collection;

	/**
	 * Messages for the screen.
	 *
	 * @var string[]
	 */
	public array $log = array();

	/**
	 * Helpers from the importer.
	 *
	 * @param callable(string): int $photo      Photograph by address.
	 * @param callable(string): int $collection Collection by seed slug.
	 */
	public function __construct( callable $photo, callable $collection ) {
		$this->photo      = $photo;
		$this->collection = $collection;
	}

	/**
	 * The page that holds a role, made or rebuilt by the setup.
	 *
	 * @param string $role Role.
	 */
	public static function id( string $role ): int {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'meta_key'       => '_keka_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- setup only.
				'meta_value'     => $role, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- setup only.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * The page that plays a role on the site now, before the setup (by the site's settings, then by address).
	 *
	 * @param string $role Role.
	 */
	private static function current( string $role ): int {
		$by_option = match ( $role ) {
			'home'        => 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0,
			'news'        => (int) get_option( 'page_for_posts' ),
			'shop'        => function_exists( 'wc_get_page_id' ) ? max( 0, wc_get_page_id( 'shop' ) ) : 0,
			'privacy'     => (int) get_option( 'wp_page_for_privacy_policy' ),
			'collections' => (int) get_option( 'konte_portfolio_page_id' ),
			default       => 0,
		};
		if ( $by_option && 'page' === get_post_type( $by_option ) && 'trash' !== get_post_status( $by_option ) ) {
			return $by_option;
		}
		[ , $slug, $others ] = self::ROLES[ $role ];
		foreach ( array_merge( array( $slug ), $others ) as $candidate ) {
			$page = get_page_by_path( $candidate, OBJECT, 'page' );
			if ( $page instanceof \WP_Post && 'trash' !== $page->post_status ) {
				return $page->ID;
			}
		}
		return 0;
	}

	/**
	 * Make every page, then set the front page, the news page and the privacy page.
	 */
	public function run(): void {
		foreach ( array_keys( self::ROLES ) as $role ) {
			$this->page( $role );
		}
		$home = self::id( 'home' );
		$news = self::id( 'news' );
		if ( false === get_option( 'keka_previous_reading' ) ) {
			// The front page and the posts page as they were, so KEKA → Setup can put them back.
			add_option(
				'keka_previous_reading',
				array(
					'show_on_front'  => (string) get_option( 'show_on_front' ),
					'page_on_front'  => (int) get_option( 'page_on_front' ),
					'page_for_posts' => (int) get_option( 'page_for_posts' ),
				),
				'',
				false
			);
		}
		if ( $home ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home );
		}
		if ( $news ) {
			update_option( 'page_for_posts', $news );
		}
		$privacy = self::id( 'privacy' );
		if ( $privacy ) {
			update_option( 'wp_page_for_privacy_policy', $privacy );
		}
		$collections = self::id( 'collections' );
		if ( $collections ) {
			update_option( 'keka_collections_page', $collections );
			foreach ( array( 'lookbooks', 'lookbook' ) as $old ) {
				Redirects::add( $old, $collections );
			}
		}
		if ( class_exists( 'WooCommerce' ) && self::size_guide() ) {
			$this->log[] = 'Page "Size guide" created as a draft for your measurements.';
		}
		$this->retire();
		\Keka\Core\Content::refresh_rewrites();
	}

	/**
	 * One page: kept if the setup made it already; else the current page rebuilt in place, or a new page.
	 *
	 * @param string $role Role.
	 */
	private function page( string $role ): void {
		[ $title, $slug ] = self::ROLES[ $role ];
		$built            = self::id( $role );
		if ( $built ) {
			// A built page the owner emptied is filled again with the setup's blocks; any other is kept.
			if ( '' === trim( (string) get_post_field( 'post_content', $built ) ) && $this->rebuild( $role ) ) {
				$this->log[] = sprintf( 'Page "%s" was empty and is filled again.', $title );
			} else {
				$this->log[] = sprintf( 'Page "%s" is already built; your edits are kept.', $title );
			}
			return;
		}
		$id      = self::current( $role );
		$content = $this->content( $role, $id );
		if ( null === $content ) {
			$this->log[] = sprintf( 'Page "%s" left as it is.', $title );
			return;
		}
		if ( $id ) {
			$post = get_post( $id );
			if ( ! $post instanceof \WP_Post ) {
				return;
			}
			update_post_meta( $id, '_keka_old_content', wp_slash( $post->post_content ) );
			update_post_meta( $id, '_keka_old_title', wp_slash( $post->post_title ) );
			update_post_meta( $id, '_keka_old_name', $post->post_name );
			update_post_meta( $id, '_keka_old_status', $post->post_status );
			foreach ( self::BUILDER_META as $meta ) {
				$old = get_post_meta( $id, $meta, true );
				if ( '' !== $old ) {
					update_post_meta( $id, '_keka_old' . $meta, wp_slash( $old ) );
				}
				delete_post_meta( $id, $meta );
			}
			$keep_title = in_array( $role, array( 'privacy', 'cookies', 'terms', 'disclaimer', 'shop' ), true );
			wp_update_post(
				array(
					'ID'           => $id,
					'post_title'   => $keep_title ? self::title_case( $post->post_title ) : $title,
					'post_name'    => 'home' === $role ? $post->post_name : $slug,
					'post_status'  => 'publish',
					'post_content' => wp_slash( $content ),
				)
			);
			if ( $post->post_name !== $slug && 'home' !== $role ) {
				Redirects::add( $post->post_name, $id );
			}
			$this->log[] = sprintf( 'Page "%s" rebuilt from KEKA blocks; its previous content is kept.', $title );
		} else {
			$id          = (int) wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_name'    => $slug,
					'post_content' => wp_slash( $content ),
				)
			);
			$this->log[] = sprintf( 'Page "%s" created.', $title );
		}
		update_post_meta( $id, '_keka_page', $role );
	}

	/**
	 * The draft of the size guide: an ordinary page with a table to fill in. Nothing is shown on the site until the
	 * owner writes the measurements and publishes it.
	 *
	 * @return bool Whether it was made now.
	 */
	public static function size_guide(): bool {
		if ( self::id( 'sizeguide' ) || get_page_by_path( 'size-guide', OBJECT, 'page' ) instanceof \WP_Post ) {
			return false;
		}
		$sizes = array( 'XS', 'S', 'M', 'L', 'XL' );
		$head  = '<th></th>' . implode( '', array_map( static fn( string $s ): string => '<th>' . $s . '</th>', $sizes ) );
		$body  = '';
		foreach ( array( 'Chest', 'Shoulder', 'Length', 'Sleeve' ) as $row ) {
			$body .= '<tr><td>' . $row . '</td>' . str_repeat( '<td></td>', count( $sizes ) ) . '</tr>';
		}
		$id = (int) wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => 'Size guide',
				'post_name'    => 'size-guide',
				'post_content' => "<!-- wp:paragraph -->\n<p>Every piece is cut unisex. Measurements of the garment, in centimetres.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:table {\"hasFixedLayout\":false} -->\n<figure class=\"wp-block-table\"><table><thead><tr>{$head}</tr></thead><tbody>{$body}</tbody></table></figure>\n<!-- /wp:table -->",
			)
		);
		if ( ! $id ) {
			return false;
		}
		update_post_meta( $id, '_keka_page', 'sizeguide' );
		return true;
	}

	/**
	 * Stand only: write a page's blocks again from the setup (the owner's edits on it are lost).
	 *
	 * @param string $role Role.
	 */
	public function rebuild( string $role ): bool {
		$id      = self::id( $role );
		$content = $id ? $this->content( $role, $id ) : null;
		if ( ! $id || null === $content ) {
			return false;
		}
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $content ),
			)
		);
		return true;
	}

	/**
	 * "COOKIE POLICY" → "Cookie Policy"; titles already in mixed case stay.
	 *
	 * @param string $title Title.
	 */
	private static function title_case( string $title ): string {
		$plain = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
		return mb_strtoupper( $plain ) === $plain ? ucwords( mb_strtolower( $plain ) ) : $plain;
	}

	/**
	 * The pages of the previous theme's plugins (compare, wishlist) go to the bin.
	 */
	private function retire(): void {
		$done = (array) get_option( 'keka_retired_pages', array() );
		foreach ( self::RETIRED as $slug ) {
			$page = get_page_by_path( $slug, OBJECT, 'page' );
			if ( $page instanceof \WP_Post && 'trash' !== $page->post_status && ( str_contains( $page->post_content, 'wcboost' ) || '' === trim( $page->post_content ) ) ) {
				wp_trash_post( $page->ID );
				$done[]      = $page->ID;
				$this->log[] = sprintf( 'Page "%s" of the previous theme moved to the bin.', $page->post_title );
			}
		}
		update_option( 'keka_retired_pages', array_values( array_unique( array_map( 'intval', $done ) ) ), false );
	}

	/**
	 * Put every rebuilt page back as it was, return the front page and the bin pages.
	 */
	public static function restore(): int {
		$count = 0;
		foreach ( get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'meta_key'       => '_keka_old_content', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- restore only.
				'fields'         => 'ids',
				'posts_per_page' => -1,
			)
		) as $id ) {
			$id = (int) $id;
			wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => wp_slash( (string) get_post_meta( $id, '_keka_old_content', true ) ),
					'post_title'   => wp_slash( (string) get_post_meta( $id, '_keka_old_title', true ) ),
					'post_name'    => (string) get_post_meta( $id, '_keka_old_name', true ),
					'post_status'  => (string) get_post_meta( $id, '_keka_old_status', true ) ? (string) get_post_meta( $id, '_keka_old_status', true ) : 'publish',
				)
			);
			foreach ( self::BUILDER_META as $meta ) {
				$old = get_post_meta( $id, '_keka_old' . $meta, true );
				if ( '' !== $old ) {
					update_post_meta( $id, $meta, wp_slash( $old ) );
				}
				delete_post_meta( $id, '_keka_old' . $meta );
			}
			foreach ( array( '_keka_old_content', '_keka_old_title', '_keka_old_name', '_keka_old_status', '_keka_page' ) as $meta ) {
				delete_post_meta( $id, $meta );
			}
			++$count;
		}
		foreach ( (array) get_option( 'keka_retired_pages', array() ) as $id ) {
			wp_untrash_post( (int) $id );
			wp_publish_post( (int) $id );
		}
		delete_option( 'keka_retired_pages' );
		delete_option( 'keka_collections_page' );
		$prev = get_option( 'keka_previous_reading' );
		if ( is_array( $prev ) ) {
			update_option( 'show_on_front', 'page' === ( $prev['show_on_front'] ?? '' ) ? 'page' : 'posts' );
			update_option( 'page_on_front', (int) ( $prev['page_on_front'] ?? 0 ) );
			update_option( 'page_for_posts', (int) ( $prev['page_for_posts'] ?? 0 ) );
			delete_option( 'keka_previous_reading' );
		}
		\Keka\Core\Content::refresh_rewrites();
		return $count;
	}

	/**
	 * A KEKA block comment.
	 *
	 * @param string               $name  Block name without the namespace.
	 * @param array<string, mixed> $attrs Attributes.
	 */
	public static function block( string $name, array $attrs = array() ): string {
		return serialize_block(
			array(
				'blockName'    => 'keka/' . $name,
				'attrs'        => $attrs,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		) . "\n\n";
	}

	/**
	 * Address of a story by its slug (for links on the About page).
	 *
	 * @param string $slug Slug.
	 */
	private static function story( string $slug ): string {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		return $post instanceof \WP_Post ? (string) get_permalink( $post ) : '';
	}

	/**
	 * The blocks of a page. Null leaves a page as it is (a page that is not there yet and is not needed).
	 *
	 * @param string $role    Role.
	 * @param int    $current The page that plays the role now (0: none).
	 */
	private function content( string $role, int $current ): ?string {
		$photo = $this->photo;
		$coll  = $this->collection;
		$up    = 'https://keka.design/wp-content/uploads/';
		switch ( $role ) {
			case 'home':
				$trace = $coll( 'trace' );
				$tudor = $coll( 'tudor' );
				return self::block( 'walk', array( 'linkUrl' => $trace ? (string) get_permalink( $trace ) : '' ) )
					. self::block(
						'campaign',
						array(
							'collection' => $trace,
							'meta'       => 'Collection 2026, London Fashion Day Season 7',
							'text'       => 'Form, clarity of line and the quiet presence of memory. Classic tailoring meets softer volumes, pleating and light layers.',
						)
					)
					. self::block( 'newin' )
					. self::block( 'categories' )
					. self::block(
						'duo',
						array(
							'collection' => $tudor,
							'title'      => 'Tudor',
							'meta'       => 'Collection AW25-26, London Fashion Day Season 5',
							'text'       => 'Tudor tailoring and its decorative details, reinterpreted in contemporary silhouettes.',
						)
					)
					. self::block(
						'news',
						array(
							'title' => 'News',
						)
					)
					. self::block(
						'newsletter',
						array(
							'text'  => 'New collections, runway shows and the opening of the store.',
							'words' => 'Be like KEKA / Fashion as identity / Form as freedom',
						)
					);

			case 'about':
				return self::block(
					'abouthero',
					array(
						'image'     => $photo( $up . '2026/05/photo-229.jpg' ),
						'title'     => 'About KEKA',
						'statement' => 'Clothing shaped by form, identity and self-expression.',
					)
				)
					. self::block( 'manifesto', array( 'text' => 'KEKA is a contemporary fashion brand exploring how *structure, proportion and emotion* can become part of the way we dress. It approaches clothing as a *visual language.* Precise construction meets softer silhouettes, while clear lines exist alongside a more instinctive approach to dressing. Structured forms, contemporary tailoring and visual experimentation become part of an evolving design language, _rather than a fixed formula._' ) )
					. self::block(
						'zoom',
						array(
							'image' => $photo( $up . '2025/04/DSC02726.jpg' ),
							'words' => 'Leave only what matters',
							'quote' => '“Minimalism is not the absence of detail. It is the decision to leave only what matters.” KEKA',
						)
					)
					. self::block(
						'pillars',
						array(
							'images' => array_values(
								array_filter(
									array(
										$photo( $up . '2026/08/keka_1.jpg' ),
										$photo( $up . '2024/03/IMG_1342_20180526_171529.jpg' ),
										$photo( $up . '2024/03/IMG_1343_20180526_171535.jpg' ),
									)
								)
							),
							'label'  => 'Three principles',
							'title'  => 'Visual language',
							'rows'   => "Form | Silhouette begins with proportion. Structure gives each piece clarity without making it rigid.\nIdentity | Clothing becomes personal when it leaves room for the wearer rather than prescribing who they should be.\nExpression | Detail is used with intention, allowing character, emotion and individuality to emerge without excess.",
						)
					)
					. self::block(
						'designer',
						array(
							'image'      => $photo( $up . '2026/08/30.jpg' ),
							'label'      => 'Designer / KEKA',
							'name'       => 'Kostiantyn Lieontiev',
							'text'       => 'Kostiantyn Lieontiev is the designer behind KEKA. His work moves between fashion, visual storytelling and live presentation, shaping the brand through an evolving dialogue between structure, emotion and individuality.',
							'moreLabel'  => 'Beyond KEKA',
							'more'       => 'He is also the founder and producer of London Fashion Day, a London fashion platform supporting designers and creative talent.',
							'linkText'   => 'London Fashion Day',
							'linkUrl'    => 'https://londonfashionday.co.uk/',
							'quoteLabel' => 'In his words',
							'quote'      => "For me, clothes have always been about confidence. Something that can protect you, but at the same time make you stand out.\nI don’t really care if you’re a man or a woman, how old you are or what your views are. Clothes are freedom to express yourself. They are your protection and your way of speaking without words.",
							'author'     => 'Kostiantyn Lieontiev / KEKA',
						)
					)
					. self::block(
						'runs',
						array(
							'rows' => implode(
								"\n",
								array(
									'May 2026 | TRACE | London Fashion Day, Season 7 | ' . self::story( 'keka-presented-trace-at-london-fashion-day-season-7' ),
									'Jan 2026 | Harbin Fashion Week | The first visit to China | ' . self::story( 'keka-at-harbin-fashion-week-first-visit-to-china-and-a-new-international-chapter' ),
									'Apr 2025 | Tudor, AW25-26 | London Fashion Day, Season 5 | ' . self::story( 'keka-brings-tudor-inspired-fashion-to-life-at-london-fashion-day' ),
									'Apr 2024 | The debut men’s collection | London Fashion Day | ' . self::story( 'keka-brand-unveils-debut-mens-collection-at-london-fashion-day' ),
									'2015–2021 | Odessa Fashion Day and Lviv Fashion Week | Ukraine | ',
								)
							),
						)
					)
					. self::block(
						'statement',
						array(
							'label' => 'KEKA',
							'title' => 'Be like KEKA.',
							'text'  => 'An individual approach to clothing, without prescribed rules. Discover collections shaped by form, identity and the freedom to express yourself.',
							'links' => "Explore the collections | /collections/\nLatest from KEKA | /news/",
							'note'  => 'Form is personal. Identity is individual. Clothing becomes meaningful when it leaves space for both.',
						)
					);

			case 'collections':
				return self::block(
					'collections',
					array(
						'text' => 'A visual archive of KEKA collections, exploring form, identity and self-expression.',
					)
				);

			case 'news':
				return self::block(
					'newslist',
					array(
						'meta' => 'Stories, runway moments and the latest from KEKA',
					)
				);

			case 'contact':
				return self::block(
					'pagehead',
					array(
						'label' => 'KEKA / Contact',
						'title' => 'Get in touch.',
						'text'  => "Have a question, idea or project in mind? We’d be glad to hear from you.\n\nContact KEKA for general enquiries, press and media requests, collaborations, retail opportunities or other brand-related matters.",
					)
				)
					. self::block( 'facts', array( 'rows' => self::CONTACT_NOW ) )
					. self::block(
						'form',
						array(
							'label'     => 'Send a message',
							'title'     => 'Let’s talk.',
							'text'      => 'Choose the subject of your enquiry and send us a message. The KEKA team will review your request and respond when required.',
							'shortcode' => self::contact_form(),
							'note'      => 'Privacy: your information is used only to review and respond to your enquiry.',
						)
					)
					. self::block(
						'statement',
						array(
							'label' => 'Connect',
							'title' => 'Follow KEKA.',
							'text'  => 'Follow KEKA for new collections, visual stories, runway moments and the latest from the brand.',
							'links' => "Instagram | https://www.instagram.com/keka_fashion/\nFacebook | https://www.facebook.com/kekabrand\nCollections | /collections/",
						)
					);

			case 'shop':
				if ( ! $current ) {
					return null;
				}
				return self::block(
					'shopgrid',
					array(
						'collection' => $coll( 'trace' ),
					)
				);

			case 'comingsoon':
				$trace = $coll( 'trace' );
				$pics  = $trace ? \Keka\Core\Content::gallery( $trace ) : array();
				return self::block(
					'comingsoon',
					array(
						'image'   => $pics ? (int) $pics[0] : 0,
						'text'    => "A curated selection of KEKA pieces, created beyond prescribed rules.\n\nLeave your email to hear first when the store opens.",
						'linkUrl' => '/collections/',
					)
				);

			default:
				// The legal pages: their own text, out of the page builder into ordinary blocks (published pages only).
				if ( ! $current || 'publish' !== get_post_status( $current ) ) {
					return null;
				}
				return self::legal( (string) get_post_field( 'post_content', $current ), (string) get_the_title( $current ) );
		}
	}

	/**
	 * The text of a legal page without the page builder: the blocks it holds, its repeated title removed.
	 *
	 * @param string $content Content.
	 * @param string $title   Page title.
	 */
	private static function legal( string $content, string $title ): string {
		$content = (string) preg_replace( '#^\s*<h[1-3][^>]*>\s*' . preg_quote( wp_strip_all_tags( $title ), '#' ) . '\s*</h[1-3]>\s*#iu', '', trim( $content ) );
		$content = (string) preg_replace( "/^[ \t]+/m", '', $content );
		// Separators saved by an older editor (a bare <hr/>) in today's markup, so the editor accepts them.
		$content = (string) preg_replace( '#<!-- wp:separator -->\s*<hr\s*/?>\s*<!-- /wp:separator -->#', "<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->", $content );
		if ( ! has_blocks( $content ) ) {
			$content = "<!-- wp:html -->\n" . $content . "\n<!-- /wp:html -->";
		}
		return trim( $content ) . "\n";
	}

	/**
	 * The site's contact form (Contact Form 7), as a shortcode.
	 */
	private static function contact_form(): string {
		if ( ! post_type_exists( 'wpcf7_contact_form' ) ) {
			return '';
		}
		$forms = get_posts(
			array(
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( $forms as $form ) {
			if ( str_contains( strtolower( $form->post_title ), 'contact' ) ) {
				return sprintf( '[contact-form-7 id="%d" title="%s"]', $form->ID, esc_attr( $form->post_title ) );
			}
		}
		return $forms ? sprintf( '[contact-form-7 id="%d"]', $forms[0]->ID ) : '';
	}
}
