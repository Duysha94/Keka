<?php
/**
 * Notes what changes on the site during a request: posts, pieces, stock, terms, photographs, menus, settings.
 * Nothing is refreshed here; the Map turns the notes into addresses once the request has finished its work.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

use Keka\Core\Content;
use Keka\Core\Redirects;
use Keka\Core\Settings;
use Keka\Core\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * What changed.
 *
 * @phpstan-import-type Before from Map
 */
final class Watch {

	/**
	 * Fields of a post that a visitor sees. Everything else (edit locks, counters, other plugins' notes) changes nothing on a page.
	 */
	private const FIELDS = '/^(?:_thumbnail_id|keka_[a-z]+|_yoast_wpseo_.+|_wp_page_template|_product_image_gallery|_product_attributes|_default_attributes|_price|_regular_price|_sale_price|_sale_price_dates_(?:from|to)|_stock|_stock_status|_manage_stock|_backorders|_sku|_upsell_ids|_tax_class|_tax_status|_variation_description|attribute_.+)$/';

	/**
	 * Fields of an attachment that change what is drawn.
	 */
	private const MEDIA = array( '_wp_attachment_image_alt', '_wp_attached_file', '_wp_attachment_metadata' );

	/**
	 * More photographs than this changed in one request: every page is refreshed.
	 */
	private const MANY = 20;

	/**
	 * Settings seen on every page.
	 */
	private const EVERYWHERE = array( 'blogname', 'blogdescription', 'site_icon', 'show_on_front', 'page_on_front', 'page_for_posts', 'posts_per_page', 'permalink_structure', 'category_base', 'tag_base', 'date_format', 'WPLANG', 'timezone_string', 'gmt_offset', 'sidebars_widgets', 'keka_texts', 'keka_collections_page', Redirects::OPTION, 'keka_core_version', 'wpseo_titles', 'wpseo_social', 'woocommerce_permalinks', 'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id' );

	/**
	 * Settings seen wherever a price stands.
	 */
	private const PRICES = '/^(?:woocommerce_(?:currency|currency_pos|price_.+|calc_taxes|prices_include_tax|tax_.+|default_country|default_customer_address|hide_out_of_stock_items|notify_no_stock_amount|stock_format|manage_stock|default_catalog_orderby|weight_unit|dimension_unit)|woocs(?:_.+)?)$/';

	/**
	 * Posts that changed: ID → type and what was so before.
	 *
	 * @var array<int, array{type: string, before: Before}>
	 */
	private array $posts = array();

	/**
	 * Attachments that changed.
	 *
	 * @var array<int, true>
	 */
	private array $media = array();

	/**
	 * Attachments uploaded in this request: nothing shows them yet.
	 *
	 * @var array<int, true>
	 */
	private array $uploaded = array();

	/**
	 * Terms that changed.
	 *
	 * @var array<int, true>
	 */
	private array $terms = array();

	/**
	 * Addresses and groups already known.
	 *
	 * @var Scope
	 */
	private Scope $known;

	/**
	 * Prices everywhere changed.
	 *
	 * @var bool
	 */
	private bool $prices = false;

	/**
	 * Takes the map it asks.
	 *
	 * @param Map $map The map.
	 */
	public function __construct( private readonly Map $map ) {
		$this->known = new Scope();
	}

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_action( 'post_updated', array( $this, 'post_updated' ), 10, 3 );
		add_action( 'transition_post_status', array( $this, 'status' ), 10, 3 );
		add_action( 'before_delete_post', array( $this, 'deleted' ) );
		foreach ( array( 'update', 'delete' ) as $verb ) {
			add_action( $verb . '_post_meta', array( $this, 'field_before' ), 10, 3 );
		}
		foreach ( array( 'added', 'updated', 'deleted' ) as $verb ) {
			add_action( $verb . '_post_meta', array( $this, 'field' ), 10, 3 );
			add_action( $verb . '_term_meta', array( $this, 'term_field' ), 10, 3 );
			add_action( $verb . '_option', array( $this, 'option' ), 10, 3 );
		}
		add_action( 'set_object_terms', array( $this, 'filed' ), 10, 6 );
		add_action( 'created_term', array( $this, 'term' ) );
		add_action( 'edited_term', array( $this, 'term' ) );
		add_action( 'pre_delete_term', array( $this, 'term_going' ) );
		add_action( 'add_attachment', array( $this, 'uploaded' ) );
		add_action( 'attachment_updated', array( $this, 'photograph' ) );
		add_action( 'delete_attachment', array( $this, 'photograph_going' ) );
		add_action( 'wp_update_comment_count', array( $this, 'post' ) );

		foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_new_product_variation', 'woocommerce_update_product_variation', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status' ) as $hook ) {
			add_action( $hook, array( $this, 'piece' ) );
		}
		foreach ( array( 'woocommerce_tax_rate_added', 'woocommerce_tax_rate_updated', 'woocommerce_tax_rate_deleted', 'woocommerce_attribute_updated' ) as $hook ) {
			add_action( $hook, array( $this, 'prices' ) );
		}
		foreach ( array( 'wp_update_nav_menu', 'wp_delete_nav_menu', 'switch_theme', 'customize_save_after', 'upgrader_process_complete', 'activated_plugin', 'deactivated_plugin' ) as $hook ) {
			add_action( $hook, array( $this, 'everything' ), 10, 0 );
		}
	}

	/**
	 * What has to be refreshed after everything noted so far; the notes are cleared.
	 */
	public function take(): Scope {
		if ( ! $this->posts && ! $this->media && ! $this->terms && ! $this->prices && $this->known->is_empty() ) {
			return new Scope();
		}
		$scope       = $this->known;
		$this->known = new Scope();
		foreach ( array_keys( $this->posts ) as $id ) {
			$this->map->reread( $id );
		}
		if ( count( $this->media ) > self::MANY ) {
			$scope->join( Scope::everything() );
		}
		if ( $scope->is_all() ) {
			// Nothing more to look for; the list of blocks is read afresh next time.
			delete_option( Map::OPTION );
			$this->posts = array();
			$this->media = array();
			$this->terms = array();
			if ( $this->prices ) {
				$scope->strictly();
			}
			$this->prices = false;
			return $scope;
		}
		if ( $this->prices ) {
			$scope->join( $this->map->shop() );
		}
		foreach ( $this->posts as $id => $noted ) {
			$scope->join( $this->map->post( $id, $noted['type'], $noted['before'] ) );
		}
		foreach ( array_keys( $this->terms ) as $id ) {
			$scope->join( $this->map->term( $id ) );
		}
		foreach ( array_keys( $this->media ) as $id ) {
			$scope->join( $this->map->media( $id ) );
		}
		$this->posts  = array();
		$this->media  = array();
		$this->terms  = array();
		$this->prices = false;
		return $scope;
	}

	/**
	 * Every page.
	 */
	public function everything(): void {
		$this->known->join( Scope::everything() );
	}

	/**
	 * Every price.
	 */
	public function prices(): void {
		if ( Shop::open() ) {
			$this->prices = true;
		}
	}

	/**
	 * A post a visitor can see, directly or through a page that shows it.
	 *
	 * @param string $type Post type.
	 */
	private function seen( string $type ): bool {
		return ( is_post_type_viewable( $type ) && 'attachment' !== $type )
			|| in_array( $type, array( Content::LOOK, 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_global_styles', 'custom_css', 'wpcf7_contact_form' ), true );
	}

	/**
	 * Note a post; what was so before is kept from the first note and only added to.
	 *
	 * @param int                  $id   Post ID.
	 * @param array<string, mixed> $more More of what was so before.
	 */
	private function note( int $id, array $more = array() ): void {
		$type = (string) get_post_type( $id );
		if ( ! $this->seen( $type ) || $this->blank( $id, $type ) ) {
			return;
		}
		$was = $this->posts[ $id ]['before'] ?? Map::before();
		foreach ( array( 'urls', 'pieces', 'terms' ) as $key ) {
			$was[ $key ] = array_values( array_unique( array_merge( $was[ $key ], (array) ( $more[ $key ] ?? array() ) ) ) );
		}
		$was['order'] = $was['order'] || ! empty( $more['order'] );
		if ( isset( $more['place'] ) ) {
			$was['place'] = null === $was['place'] ? (int) $more['place'] : min( $was['place'], (int) $more['place'] );
		}
		$this->posts[ $id ] = array(
			'type'   => $type,
			'before' => $was,
		);
	}

	/**
	 * The record for the site's own styles that WordPress makes, empty, when the editor is opened for the first time.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type Its type.
	 */
	private function blank( int $id, string $type ): bool {
		return 'wp_global_styles' === $type
			&& 1 !== preg_match( '/"(?:styles|settings)"/', (string) get_post_field( 'post_content', $id, 'raw' ) )
			&& get_post_field( 'post_date', $id, 'raw' ) === get_post_field( 'post_modified', $id, 'raw' );
	}

	/**
	 * A post changed in any way. A size or a colour of a piece is seen on the piece.
	 *
	 * @param mixed $id Post ID.
	 */
	public function post( $id ): void {
		$id = 'product_variation' === get_post_type( (int) $id ) ? (int) wp_get_post_parent_id( (int) $id ) : (int) $id;
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$this->note( $id );
		}
	}

	/**
	 * A post was saved: its address and place before the change are still known here.
	 *
	 * @param int      $id     Post ID.
	 * @param \WP_Post $after  Now.
	 * @param \WP_Post $before Before.
	 */
	public function post_updated( $id, $after, $before ): void {
		if ( 'publish' !== $before->post_status || ! $this->seen( $before->post_type ) ) {
			return;
		}
		$moved = false;
		foreach ( array( 'post_title', 'post_name', 'post_status', 'post_date', 'post_password', 'post_parent', 'menu_order' ) as $key ) {
			$moved = $moved || $before->$key !== $after->$key;
		}
		$more = array( 'order' => $moved );
		if ( $moved && is_post_type_viewable( $before->post_type ) ) {
			$more['urls'] = array_filter( array( get_permalink( $before ) ) );
		}
		if ( $moved && 'post' === $before->post_type ) {
			$more['place'] = $this->place_of( $before );
		}
		$this->note( (int) $id, $more );
	}

	/**
	 * Place of a story by the date it had.
	 *
	 * @param \WP_Post $post Story as it was.
	 */
	private function place_of( \WP_Post $post ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND ID <> %d AND post_date > %s", $post->ID, $post->post_date ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a count by the index, asked when a story moves.
	}

	/**
	 * A post was published, or is published no more.
	 *
	 * @param string   $now  New status.
	 * @param string   $was  Old status.
	 * @param \WP_Post $post Post.
	 */
	public function status( $now, $was, $post ): void {
		if ( $now === $was || ( 'publish' !== $now && 'publish' !== $was ) ) {
			return;
		}
		if ( 'product_variation' === $post->post_type ) {
			$this->post( $post->ID );
			return;
		}
		$this->note( $post->ID, array( 'order' => true ) );
	}

	/**
	 * A published post is about to be deleted for good.
	 *
	 * @param int $id Post ID.
	 */
	public function deleted( $id ): void {
		$post = get_post( $id );
		if ( $post instanceof \WP_Post && 'product_variation' === $post->post_type ) {
			$this->post( $post->ID );
			return;
		}
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || ! $this->seen( $post->post_type ) ) {
			return;
		}
		$this->known->join(
			$this->map->post(
				$post->ID,
				$post->post_type,
				array_merge(
					Map::before(),
					array(
						'urls'  => is_post_type_viewable( $post->post_type ) ? array_values( array_filter( array( get_permalink( $post ) ) ) ) : array(),
						'order' => true,
						'terms' => $this->map->terms_of( $post->ID ),
						'place' => 'post' === $post->post_type ? $this->place_of( $post ) : null,
					)
				)
			)
		);
		$this->map->reread( $post->ID );
		unset( $this->posts[ $post->ID ] );
	}

	/**
	 * A field is about to change: the pieces a look had are still known.
	 *
	 * @param mixed  $meta_id Row or rows.
	 * @param int    $id      Post ID.
	 * @param string $key     Field.
	 */
	public function field_before( $meta_id, $id, $key ): void {
		if ( 'keka_products' === $key && Content::LOOK === get_post_type( (int) $id ) ) {
			$this->note( (int) $id, array( 'pieces' => Content::sanitize_ids( get_post_meta( (int) $id, 'keka_products', true ) ) ) );
		}
	}

	/**
	 * A field changed.
	 *
	 * @param mixed  $meta_id Row or rows.
	 * @param int    $id      Post ID.
	 * @param string $key     Field.
	 */
	public function field( $meta_id, $id, $key ): void {
		if ( in_array( $key, self::MEDIA, true ) ) {
			$this->photograph( $id );
		} elseif ( preg_match( self::FIELDS, (string) $key ) ) {
			$this->post( $id );
		}
	}

	/**
	 * A piece or its stock changed. WooCommerce gives either the piece or its ID.
	 *
	 * @param mixed $piece Piece or ID.
	 */
	public function piece( $piece ): void {
		$this->post( is_object( $piece ) && method_exists( $piece, 'get_id' ) ? $piece->get_id() : $piece );
	}

	/**
	 * A post was put into other terms.
	 *
	 * @param int    $id       Post ID.
	 * @param mixed  $terms    Terms.
	 * @param int[]  $now      Term taxonomy IDs now.
	 * @param string $taxonomy Taxonomy.
	 * @param bool   $append   Added to those it had.
	 * @param int[]  $was      Term taxonomy IDs before.
	 */
	public function filed( $id, $terms, $now, $taxonomy, $append, $was ): void {
		$now = array_map( 'intval', (array) $now );
		$was = array_map( 'intval', (array) $was );
		if ( array_diff( $now, $was ) || ( ! $append && array_diff( $was, $now ) ) ) {
			if ( 'publish' !== get_post_status( (int) $id ) ) {
				return;
			}
			$left = array();
			foreach ( array_diff( $was, $append ? $was : $now ) as $tt_id ) {
				$term = get_term_by( 'term_taxonomy_id', $tt_id );
				if ( $term instanceof \WP_Term ) {
					$left[] = $term->term_id;
				}
			}
			$this->note(
				(int) $id,
				array(
					'terms' => $left,
					'order' => 'product' === get_post_type( (int) $id ),
				)
			);
		}
	}

	/**
	 * A term was added or renamed.
	 *
	 * @param int $id Term.
	 */
	public function term( $id ): void {
		$this->terms[ (int) $id ] = true;
	}

	/**
	 * A term is about to go: its address is still known.
	 *
	 * @param int $id Term.
	 */
	public function term_going( $id ): void {
		$this->known->join( $this->map->term( (int) $id ) );
	}

	/**
	 * A field of a term changed (the photograph of a category, its order).
	 *
	 * @param mixed  $meta_id Row or rows.
	 * @param int    $id      Term.
	 * @param string $key     Field.
	 */
	public function term_field( $meta_id, $id, $key ): void {
		if ( in_array( $key, array( 'thumbnail_id', 'order', 'display_type' ), true ) ) {
			$this->term( $id );
		}
	}

	/**
	 * An attachment came in with this request.
	 *
	 * @param int $id Attachment.
	 */
	public function uploaded( $id ): void {
		$this->uploaded[ (int) $id ] = true;
	}

	/**
	 * The words or the file of a photograph changed.
	 *
	 * @param int $id Attachment.
	 */
	public function photograph( $id ): void {
		if ( ! isset( $this->uploaded[ (int) $id ] ) && count( $this->media ) <= self::MANY ) {
			$this->media[ (int) $id ] = true;
		}
	}

	/**
	 * A photograph is about to be deleted: the pages that show it are still known.
	 *
	 * @param int $id Attachment.
	 */
	public function photograph_going( $id ): void {
		if ( ! $this->known->is_all() ) {
			$this->known->join( $this->map->media( (int) $id ) );
		}
	}

	/**
	 * A setting changed.
	 *
	 * @param string $name Setting.
	 * @param mixed  $was  Before (for a new one: its value).
	 * @param mixed  $now  Now.
	 */
	public function option( $name, $was = null, $now = null ): void {
		$name = (string) $name;
		if ( in_array( $name, array( 'woocommerce_coming_soon', 'woocommerce_store_pages_only' ), true ) ) {
			$this->known->join( Scope::everything()->strictly() );
		} elseif ( Settings::OPTION === $name ) {
			$this->settings( (array) $was, (array) $now );
		} elseif ( in_array( $name, self::EVERYWHERE, true ) || str_starts_with( $name, 'theme_mods_' ) ) {
			$this->everything();
		} elseif ( 'sticky_posts' === $name ) {
			$this->known->join( $this->map->news() );
		} elseif ( preg_match( self::PRICES, $name ) ) {
			$this->prices();
		}
	}

	/**
	 * KEKA → Settings: the film is only on the pages with the line-up, the rest is on every page.
	 *
	 * @param array<mixed> $was Before.
	 * @param array<mixed> $now Now.
	 */
	private function settings( array $was, array $now ): void {
		$film    = array( 'film_desktop', 'film_mobile', 'poster_desktop', 'poster_mobile', 'curtain' );
		$changed = array();
		foreach ( array_keys( Settings::defaults() ) as $key ) {
			if ( ( $was[ $key ] ?? null ) !== ( $now[ $key ] ?? null ) ) {
				$changed[] = $key;
			}
		}
		// The shop switch has its own setting (above), the MailPoet list is not seen on a page.
		$changed = array_diff( $changed, array( 'shop_open', 'mailpoet_list' ) );
		if ( array_diff( $changed, $film ) ) {
			$this->everything();
		} elseif ( $changed ) {
			// The curtain is the home page's own, whatever blocks it holds.
			$this->known->join( Scope::of( $this->map->pages_with( 'walk' ) ) )->add( home_url( '/' ) );
		}
	}
}
