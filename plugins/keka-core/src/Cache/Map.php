<?php
/**
 * The one list of what is shown where: from a collection, a look, a story, a piece or a photograph to the pages that show it.
 *
 * Pages are built in the editor, so which of them show collections, news or pieces is read from their blocks, not assumed.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

use Keka\Core\Content;
use Keka\Core\Setup\Pages;
use Keka\Core\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * From a thing to the addresses that show it.
 *
 * @phpstan-type Before array{urls: list<string>, order: bool, place: int|null, pieces: list<int>, terms: list<int>}
 */
final class Map {

	/**
	 * Which blocks stand on which page: post ID → names.
	 */
	public const OPTION = 'keka_cache_blocks';

	/**
	 * Blocks that show pieces, their prices or their sizes.
	 */
	public const PIECES = array( 'walk', 'newin', 'categories', 'shopgrid', 'wc' );

	/**
	 * Stories shown under every story ("More news"), and the one left out because it is the page itself.
	 */
	private const UNDER_STORY = 4;

	/**
	 * Nothing was known before.
	 *
	 * @return Before
	 */
	public static function before(): array {
		return array(
			'urls'   => array(),
			'order'  => false,
			'place'  => null,
			'pieces' => array(),
			'terms'  => array(),
		);
	}

	/**
	 * Names of the blocks in a text: "walk", "collection-12" for a block set to a collection, "ref-5" for a synced pattern,
	 * "form" for a form of another plugin, "wc" for WooCommerce's own blocks and shortcodes.
	 *
	 * @param string $content Post content.
	 * @return list<string>
	 */
	public static function names( string $content ): array {
		$names = array();
		if ( preg_match_all( '#<!-- wp:keka/([a-z]+)(.*?)-->#s', $content, $found, PREG_SET_ORDER ) ) {
			foreach ( $found as [ , $name, $attrs ] ) {
				$names[ $name ] = true;
				if ( preg_match( '/"collection":(\d+)/', $attrs, $id ) ) {
					$names[ 'collection-' . $id[1] ] = true;
				}
			}
		}
		if ( preg_match_all( '#<!-- wp:block \{[^}]*"ref":(\d+)#', $content, $refs ) ) {
			foreach ( $refs[1] as $id ) {
				$names[ 'ref-' . $id ] = true;
			}
		}
		if ( preg_match( '#<!-- wp:woocommerce/|\[(?:products?|recent_products|sale_products|best_selling_products|top_rated_products|featured_products|product_category|product_categories|product_page|add_to_cart)[\s\]]#', $content ) ) {
			$names['wc'] = true;
		}
		if ( preg_match( '#\[contact-form-7|wp:contact-form-7/#', $content ) ) {
			$names['form'] = true;
		}
		return array_keys( $names );
	}

	/**
	 * Read every published page once and note its blocks; after that single pages are noted as they are saved.
	 *
	 * @return array<int, list<string>>
	 */
	public function blocks(): array {
		$known = get_option( self::OPTION );
		if ( is_array( $known ) ) {
			return $known;
		}
		global $wpdb;
		$types = $this->types();
		$marks = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- only the placeholders are put in; read once, then kept in an option.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ( $marks ) AND ( post_content LIKE %s OR post_content LIKE %s )",
				...array( ...$types, '%' . $wpdb->esc_like( '<!-- wp:' ) . '%', '%[%' )
			)
		);
		// phpcs:enable
		$known = array();
		foreach ( (array) $rows as $row ) {
			$names = self::names( (string) $row->post_content );
			if ( $names ) {
				$known[ (int) $row->ID ] = $names;
			}
		}
		update_option( self::OPTION, $known, false );
		return $known;
	}

	/**
	 * Read one page again after it was saved, or forget it once it is gone.
	 *
	 * @param int $id Post ID.
	 */
	public function reread( int $id ): void {
		$known = get_option( self::OPTION );
		if ( ! is_array( $known ) ) {
			return;
		}
		$post  = get_post( $id );
		$names = $post instanceof \WP_Post && 'publish' === $post->post_status && in_array( $post->post_type, $this->types(), true ) ? self::names( $post->post_content ) : array();
		if ( ( $known[ $id ] ?? array() ) === $names ) {
			return;
		}
		unset( $known[ $id ] );
		if ( $names ) {
			$known[ $id ] = $names;
		}
		update_option( self::OPTION, $known, false );
	}

	/**
	 * Types whose text may hold blocks: everything with an address of its own, and synced patterns.
	 *
	 * @return list<string>
	 */
	private function types(): array {
		return array_values( array_diff( array_merge( get_post_types( array( 'public' => true ) ), array( 'wp_block' ) ), array( 'attachment' ) ) );
	}

	/**
	 * Addresses of the pages that hold one of these blocks, also through a synced pattern.
	 *
	 * @param string ...$names Names, as names() gives them.
	 * @return list<string>
	 */
	public function pages_with( string ...$names ): array {
		$urls = array();
		foreach ( $this->blocks() as $id => $held ) {
			if ( ! array_intersect( $names, $held ) ) {
				continue;
			}
			if ( 'wp_block' === get_post_type( $id ) ) {
				if ( ! in_array( 'ref-' . $id, $names, true ) ) {
					array_push( $urls, ...$this->pages_with( 'ref-' . $id ) );
				}
				continue;
			}
			$urls[] = (string) get_permalink( $id );
		}
		return $urls;
	}

	/**
	 * A post of any kind changed.
	 *
	 * @param int    $id     Post ID.
	 * @param string $type   Its type.
	 * @param array  $before What was so before the change.
	 * @phpstan-param Before $before
	 */
	public function post( int $id, string $type, array $before ): Scope {
		$scope = Scope::of( $before['urls'] );
		if ( 'publish' === get_post_status( $id ) && is_post_type_viewable( $type ) ) {
			$scope->add( get_permalink( $id ) );
		}
		return $scope->join(
			match ( $type ) {
				Content::COLLECTION => $this->collection( $id, $before ),
				Content::LOOK       => $this->look( $id, $before ),
				'post'              => $this->story( $id, $before ),
				'page'              => $this->page( $id, $before ),
				'product'           => $this->piece( $id, $before ),
				'wp_block'          => Scope::of( $this->pages_with( 'ref-' . $id ) ),
				'wpcf7_contact_form' => '' !== (string) \Keka\Core\Settings::get( 'newsletter', '' ) ? Scope::everything() : Scope::of( $this->pages_with( 'form' ) ),
				'wp_navigation', 'wp_template', 'wp_template_part', 'wp_global_styles', 'custom_css' => Scope::everything(),
				default             => new Scope(),
			}
		);
	}

	/**
	 * A collection: its page, the lists, the blocks set to it, the line-up if a look belongs to it. Its name, address or place
	 * in the row is also on every other collection's page ("2 of 9", "Next").
	 *
	 * @param int   $id     Collection.
	 * @param array $before What was so before.
	 * @phpstan-param Before $before
	 */
	private function collection( int $id, array $before ): Scope {
		$scope = Scope::of( $this->pages_with( 'collections', 'collection-' . $id ) );
		$scope->add( get_post_type_archive_link( Content::COLLECTION ) );
		foreach ( $this->published( Content::LOOK ) as $look ) {
			if ( (int) get_post_meta( $look->ID, 'keka_collection', true ) === $id ) {
				$scope->join( Scope::of( $this->pages_with( 'walk' ) ) );
				break;
			}
		}
		if ( $before['order'] ) {
			$scope->join( $this->every( Content::COLLECTION ) );
		}
		return $scope;
	}

	/**
	 * A look: the pages with the line-up; in an open shop also the pieces of it, each shows the others.
	 *
	 * @param int   $id     Look.
	 * @param array $before What was so before.
	 * @phpstan-param Before $before
	 */
	private function look( int $id, array $before ): Scope {
		$scope = Scope::of( $this->pages_with( 'walk' ) );
		if ( Shop::open() ) {
			foreach ( array_merge( $before['pieces'], Content::sanitize_ids( get_post_meta( $id, 'keka_products', true ) ) ) as $piece ) {
				$scope->add( get_permalink( $piece ) );
			}
		}
		return $scope;
	}

	/**
	 * A story: the news pages it stands on, the blocks with the latest news, its archives, and every story while it is
	 * among the latest shown under them.
	 *
	 * @param int   $id     Story.
	 * @param array $before What was so before.
	 * @phpstan-param Before $before
	 */
	private function story( int $id, array $before ): Scope {
		$places = array();
		if ( 'publish' === get_post_status( $id ) ) {
			$places[] = $this->place( $id );
		}
		if ( null !== $before['place'] ) {
			$places[] = $before['place'];
		}
		$first = $places ? min( $places ) : 0;
		$size  = max( 1, (int) get_option( 'posts_per_page', 12 ) );
		$from  = intdiv( $first, $size ) + 1;
		$scope = $this->news( $from, $before['order'] ? null : $from );
		$scope->join( Scope::of( $this->pages_with( 'news' ) ) );
		if ( $first < self::UNDER_STORY ) {
			$scope->join( $this->every( 'post' ) );
		}
		$post = get_post( $id );
		if ( $post instanceof \WP_Post ) {
			$date = strtotime( $post->post_date );
			$scope->add( get_author_posts_url( (int) $post->post_author ) );
			$scope->add( get_year_link( (int) gmdate( 'Y', (int) $date ) ) );
			$scope->add( get_month_link( (int) gmdate( 'Y', (int) $date ), (int) gmdate( 'n', (int) $date ) ) );
			$scope->add( get_day_link( (int) gmdate( 'Y', (int) $date ), (int) gmdate( 'n', (int) $date ), (int) gmdate( 'j', (int) $date ) ) );
		}
		foreach ( array_merge( $before['terms'], $this->terms_of( $id ) ) as $term ) {
			$scope->join( $this->term( $term ) );
		}
		return $scope;
	}

	/**
	 * How many stories are newer than this one.
	 *
	 * @param int $id Story.
	 */
	public function place( int $id ): int {
		global $wpdb;
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post ) {
			return 0;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND ID <> %d AND ( post_date > %s OR ( post_date = %s AND ID > %d ) )", $id, $post->post_date, $post->post_date, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a count by the index, asked once per saved story.
	}

	/**
	 * Pages of the news list, from one to another (to the last, when not given).
	 *
	 * @param int      $from First page.
	 * @param int|null $to   Last page.
	 */
	public function news( int $from = 1, ?int $to = null ): Scope {
		$lists = $this->pages_with( 'newslist' );
		if ( 'posts' === get_option( 'show_on_front' ) ) {
			$lists[] = home_url( '/' );
		} elseif ( (int) get_option( 'page_for_posts' ) ) {
			$lists[] = (string) get_permalink( (int) get_option( 'page_for_posts' ) );
		}
		// One more than there are now: the last page may just have gone.
		$last  = (int) ceil( (int) wp_count_posts( 'post' )->publish / max( 1, (int) get_option( 'posts_per_page', 12 ) ) ) + 1;
		$scope = new Scope();
		foreach ( array_unique( $lists ) as $list ) {
			$scope->join( $this->paged( $list, $from, $to ?? $last ) );
		}
		return $scope;
	}

	/**
	 * A page: its own address. Its name and address are in menus and links all over the site, so a new name or address
	 * refreshes everything. Some pages are also shown inside others.
	 *
	 * @param int   $id     Page.
	 * @param array $before What was so before.
	 * @phpstan-param Before $before
	 */
	private function page( int $id, array $before ): Scope {
		if ( $before['order'] && $before['urls'] ) {
			return Scope::everything();
		}
		$scope = new Scope();
		if ( (int) get_option( 'page_for_posts' ) === $id ) {
			$scope->join( $this->news() );
		}
		$shop = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
		if ( in_array( $id, array_filter( array( $shop, Pages::id( 'comingsoon' ), Pages::id( 'sizeguide' ) ) ), true ) ) {
			$scope->join( $this->shop() );
		}
		return $scope;
	}

	/**
	 * A piece. In a closed shop visitors see only its name and packshot in the line-up. In an open one: the shop and its
	 * categories, the pages with pieces, the pieces that show it beside themselves, the collections it belongs to.
	 *
	 * @param int   $id     Piece.
	 * @param array $before What was so before.
	 * @phpstan-param Before $before
	 */
	private function piece( int $id, array $before ): Scope {
		if ( ! Shop::open() ) {
			foreach ( $this->published( Content::LOOK ) as $look ) {
				if ( in_array( $id, Content::sanitize_ids( get_post_meta( $look->ID, 'keka_products', true ) ), true ) ) {
					return Scope::of( $this->pages_with( 'walk' ) );
				}
			}
			return new Scope();
		}
		$scope = Scope::of( $this->pages_with( ...self::PIECES ) );
		$scope->join( $this->shop_pages() );
		$terms = array_values( array_unique( array_merge( $before['terms'], $this->terms_of( $id ) ) ) );
		foreach ( $terms as $term ) {
			$scope->join( $this->term_pages( $term ) );
			foreach ( get_ancestors( $term, 'product_cat', 'taxonomy' ) as $above ) {
				$scope->join( $this->term_pages( (int) $above ) );
			}
		}
		// Pieces of the same categories and collections show this one as "You may also like".
		if ( $terms ) {
			$scope->join( $this->links( $this->in_terms( $terms ) ) );
		}
		foreach ( $this->showing_beside( $id ) as $other ) {
			$scope->add( get_permalink( $other ) );
		}
		if ( $before['order'] || $before['terms'] ) {
			$scope->join( $this->every( Content::COLLECTION ) );
		}
		return $scope->strictly();
	}

	/**
	 * Pieces that name this one themselves: as an upsell, or in the same look.
	 *
	 * @param int $id Piece.
	 * @return list<int>
	 */
	private function showing_beside( int $id ): array {
		global $wpdb;
		$found = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_upsell_ids' AND meta_value LIKE %s", '%i:' . $id . ';%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- by the index of the key; asked when a piece is saved or sold.
		foreach ( $this->published( Content::LOOK ) as $look ) {
			$pieces = Content::sanitize_ids( get_post_meta( $look->ID, 'keka_products', true ) );
			if ( in_array( $id, $pieces, true ) ) {
				array_push( $found, ...$pieces );
			}
		}
		return array_values( array_unique( $found ) );
	}

	/**
	 * Published pieces in any of these terms.
	 *
	 * @param int[] $terms Term IDs.
	 * @return list<int>
	 */
	private function in_terms( array $terms ): array {
		global $wpdb;
		$marks = implode( ',', array_fill( 0, count( $terms ), '%d' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- only the placeholders are put in; by the indexes of terms.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id WHERE t.term_id IN ( $marks ) AND p.post_type = 'product' AND p.post_status = 'publish' LIMIT %d",
				...array( ...$terms, Scope::LIMIT + 1 )
			)
		);
		// phpcs:enable
		return array_values( array_map( 'intval', $ids ) );
	}

	/**
	 * Everything that sells: the shop, its categories and pieces, and the pages with pieces.
	 */
	public function shop(): Scope {
		$scope = Scope::of( $this->pages_with( ...self::PIECES ) );
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return $scope;
		}
		$scope->join( $this->shop_pages() );
		foreach ( $this->shop_taxonomies() as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'ids',
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$scope->join( $this->term_pages( (int) $term ) );
			}
		}
		return $scope->join( $this->every( 'product' ) )->strictly();
	}

	/**
	 * Taxonomies of pieces that have pages.
	 *
	 * @return list<string>
	 */
	public function shop_taxonomies(): array {
		return array_values( array_filter( get_object_taxonomies( 'product' ), 'is_taxonomy_viewable' ) );
	}

	/**
	 * The shop page and its further pages.
	 */
	private function shop_pages(): Scope {
		$shop = (string) wc_get_page_permalink( 'shop' );
		return $this->paged( $shop, 1, $this->pages_of_pieces( (int) wp_count_posts( 'product' )->publish ) );
	}

	/**
	 * How many pages so many pieces take, and one more: the last may just have gone.
	 *
	 * @param int $pieces Number of pieces.
	 */
	private function pages_of_pieces( int $pieces ): int {
		$size = (int) apply_filters( 'loop_shop_per_page', wc_get_default_products_per_row() * wc_get_default_product_rows_per_page() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter, asked for its answer.
		return $size > 0 ? (int) ceil( $pieces / $size ) + 1 : 1;
	}

	/**
	 * A term was renamed, moved, added or removed.
	 *
	 * @param int $id Term.
	 */
	public function term( int $id ): Scope {
		$term = get_term( $id );
		if ( ! $term instanceof \WP_Term || ! is_taxonomy_viewable( $term->taxonomy ) ) {
			return new Scope();
		}
		if ( in_array( $term->taxonomy, $this->shop_taxonomies(), true ) ) {
			return Shop::open() ? $this->shop() : new Scope();
		}
		return $this->term_pages( $id );
	}

	/**
	 * The pages of a term.
	 *
	 * @param int $id Term.
	 */
	private function term_pages( int $id ): Scope {
		$term = get_term( $id );
		if ( ! $term instanceof \WP_Term || ! is_taxonomy_viewable( $term->taxonomy ) ) {
			return new Scope();
		}
		$link = get_term_link( $term );
		if ( ! is_string( $link ) ) {
			return new Scope();
		}
		$last = in_array( $term->taxonomy, $this->shop_taxonomies(), true ) ? $this->pages_of_pieces( $term->count ) : (int) ceil( $term->count / max( 1, (int) get_option( 'posts_per_page', 12 ) ) ) + 1;
		return $this->paged( $link, 1, $last );
	}

	/**
	 * Terms of a post that have pages.
	 *
	 * @param int $id Post ID.
	 * @return list<int>
	 */
	public function terms_of( int $id ): array {
		$all = array();
		foreach ( array_filter( get_object_taxonomies( (string) get_post_type( $id ) ), 'is_taxonomy_viewable' ) as $taxonomy ) {
			$terms = get_the_terms( $id, $taxonomy );
			if ( is_array( $terms ) ) {
				array_push( $all, ...array_map( 'intval', wp_list_pluck( $terms, 'term_id' ) ) );
			}
		}
		return $all;
	}

	/**
	 * A photograph or a film changed (its words, its file): every page that shows it.
	 *
	 * @param int $id Attachment.
	 */
	public function media( int $id ): Scope {
		if ( (int) get_option( 'site_icon' ) === $id ) {
			return Scope::everything();
		}
		$scope = new Scope();
		foreach ( array( 'film_desktop', 'film_mobile', 'poster_desktop', 'poster_mobile' ) as $key ) {
			if ( (int) \Keka\Core\Settings::get( $key, 0 ) === $id ) {
				$scope->join( Scope::of( $this->pages_with( 'walk' ) ) );
			}
		}
		$same = self::before();
		foreach ( $this->holders( $id ) as $post ) {
			$type = (string) get_post_type( $post );
			if ( 'product_variation' === $type ) {
				$post = (int) wp_get_post_parent_id( $post );
				$type = 'product';
			}
			$scope->join( $this->post( $post, $type, $same ) );
		}
		return $scope;
	}

	/**
	 * Published posts that show an attachment: as their photograph, in a gallery, or in the text.
	 *
	 * @param int $id Attachment.
	 * @return list<int>
	 */
	private function holders( int $id ): array {
		global $wpdb;
		$types = array_merge( $this->types(), array( Content::LOOK, 'product_variation' ) );
		$marks = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- only the placeholders are put in; asked when someone edits a photograph, never by a visitor.
		$ids  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_status = 'publish' AND p.post_type IN ( $marks ) AND ( ( m.meta_key = '_thumbnail_id' AND m.meta_value = %s ) OR ( m.meta_key = 'keka_gallery' AND m.meta_value LIKE %s ) OR ( m.meta_key = '_product_image_gallery' AND CONCAT( ',', m.meta_value, ',' ) LIKE %s ) )",
				...array( ...$types, (string) $id, '%i:' . $id . ';%', '%,' . $id . ',%' )
			)
		);
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ( $marks ) AND post_content LIKE %s AND post_content LIKE %s",
				...array( ...$types, '%<!-- wp:%', '%' . $id . '%' )
			)
		);
		// phpcs:enable
		$ids = array_map( 'intval', $ids );
		foreach ( (array) $rows as $row ) {
			if ( preg_match( '/(?:wp-image-|"(?:id|image|mediaId)":|"(?:ids|images)":\[[\d,]*?)' . $id . '(?!\d)/', (string) $row->post_content ) ) {
				$ids[] = (int) $row->ID;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Every published post of a type.
	 *
	 * @param string $type Type.
	 */
	private function every( string $type ): Scope {
		global $wpdb;
		return $this->links( array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' LIMIT %d", $type, Scope::LIMIT + 1 ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- by the index of type and status.
	}

	/**
	 * Addresses of many posts; too many to name mean every page.
	 *
	 * @param int[] $ids Post IDs.
	 */
	private function links( array $ids ): Scope {
		if ( count( $ids ) > Scope::LIMIT ) {
			return Scope::everything();
		}
		_prime_post_caches( $ids, false, false );
		return Scope::of( array_map( 'get_permalink', $ids ) );
	}

	/**
	 * Published posts of a type, for a look through their fields.
	 *
	 * @param string $type Type.
	 * @return \WP_Post[]
	 */
	private function published( string $type ): array {
		return get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
			)
		);
	}

	/**
	 * An address and its further pages.
	 *
	 * @param string $url  Address of the first page.
	 * @param int    $from First page.
	 * @param int    $to   Last page.
	 */
	private function paged( string $url, int $from, int $to ): Scope {
		if ( $to - $from > Scope::LIMIT ) {
			return Scope::everything();
		}
		$scope = new Scope();
		for ( $n = $from; $n <= $to; $n++ ) {
			$scope->add( 1 === $n ? $url : trailingslashit( $url ) . user_trailingslashit( 'page/' . $n, 'paged' ) );
		}
		return $scope;
	}
}
