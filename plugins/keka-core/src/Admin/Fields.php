<?php
/**
 * Admin fields: media pickers, the photographs of a collection, the look's collection and pieces.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Admin;

use Keka\Core\Content;
use function Keka\Core\url;
use const Keka\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Meta boxes and shared field markup.
 */
final class Fields {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'add_meta_boxes', array( self::class, 'boxes' ) );
		add_action( 'save_post_' . Content::COLLECTION, array( self::class, 'save_collection' ) );
		add_action( 'save_post_' . Content::LOOK, array( self::class, 'save_look' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'maybe_enqueue' ) );
		add_action( 'wp_ajax_keka_pieces', array( self::class, 'search' ) );
	}

	/** So many pieces stand in a plain list; where there are more, they are searched for. */
	private const LISTED = 300;

	/** So many collections are offered to a look. */
	private const OFFERED = 1000;

	/**
	 * There are more pieces than a list holds.
	 */
	private static function many(): bool {
		$n = wp_count_posts( 'product' );
		return self::LISTED < (int) ( $n->publish ?? 0 ) + (int) ( $n->draft ?? 0 ) + (int) ( $n->private ?? 0 );
	}

	/**
	 * How a choice is called for this person: a draft of someone else stays chosen, but only its number is told.
	 *
	 * @param int    $id   Collection or piece.
	 * @param string $name Its name.
	 */
	private static function name( int $id, string $name ): string {
		return current_user_can( 'read_post', $id ) ? $name : '#' . $id;
	}

	/**
	 * WooCommerce's own search for the field of a look (it checks the key and the rights), drafts included as in the list.
	 */
	public static function search(): void {
		if ( ! current_user_can( 'edit_products' ) || ! class_exists( '\WC_AJAX' ) ) {
			wp_die( -1, 403 );
		}
		add_filter( 'woocommerce_search_products_post_statuses', static fn(): array => array( 'publish', 'draft', 'private' ) );
		\WC_AJAX::json_search_products();
	}

	/**
	 * Scripts for the media pickers.
	 */
	public static function enqueue(): void {
		wp_enqueue_media();
		wp_enqueue_script( 'keka-admin', url( 'assets/admin.js' ), array( 'jquery', 'jquery-ui-sortable' ), VERSION, true );
		wp_enqueue_style( 'keka-admin', url( 'assets/admin.css' ), array(), VERSION );
	}

	/**
	 * Load the pickers on the collection and look screens.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function maybe_enqueue( string $hook ): void {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->post_type, array( Content::COLLECTION, Content::LOOK ), true ) && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			self::enqueue();
			if ( Content::LOOK === $screen->post_type && class_exists( 'WooCommerce' ) && self::many() ) {
				wp_enqueue_script( 'wc-enhanced-select' );
				wp_enqueue_style( 'woocommerce_admin_styles' );
			}
		}
	}

	/**
	 * One media picker: a hidden ID, a preview, choose and remove.
	 *
	 * @param string $name  Input name.
	 * @param int    $id    Attachment ID.
	 * @param string $type  image or video.
	 */
	public static function media( string $name, int $id, string $type = 'image' ): void {
		$label = $id ? get_the_title( $id ) : '';
		?>
		<div class="keka-media" data-type="<?php echo esc_attr( $type ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $id ); ?>">
			<span class="keka-media-preview">
				<?php
				if ( $id && 'image' === $type ) {
					echo wp_get_attachment_image( $id, 'thumbnail' );
				} elseif ( $id ) {
					echo esc_html( $label );
				}
				?>
			</span>
			<button type="button" class="button keka-media-pick"><?php esc_html_e( 'Choose', 'keka-core' ); ?></button>
			<button type="button" class="button-link keka-media-clear"<?php echo $id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'keka-core' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Meta boxes.
	 */
	public static function boxes(): void {
		add_meta_box( 'keka-collection', __( 'Collection', 'keka-core' ), array( self::class, 'collection_box' ), Content::COLLECTION, 'normal', 'high' );
		add_meta_box( 'keka-look', __( 'Look', 'keka-core' ), array( self::class, 'look_box' ), Content::LOOK, 'normal', 'high' );
	}

	/**
	 * Collection: season, place, kind, photographs.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function collection_box( \WP_Post $post ): void {
		wp_nonce_field( 'keka_collection', 'keka_collection_nonce' );
		$ids  = Content::gallery( $post->ID );
		$kind = (string) get_post_meta( $post->ID, 'keka_kind', true );
		?>
		<p><label><?php esc_html_e( 'Season', 'keka-core' ); ?><br><input class="regular-text" name="keka_season" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, 'keka_season', true ) ); ?>" placeholder="AW25-26"></label></p>
		<p><label><?php esc_html_e( 'Shown at', 'keka-core' ); ?><br><input class="regular-text" name="keka_place" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, 'keka_place', true ) ); ?>" placeholder="London Fashion Day, Season 7"></label></p>
		<p><label><?php esc_html_e( 'Kind', 'keka-core' ); ?><br>
			<select name="keka_kind">
				<option value="runway" <?php selected( $kind, 'runway' ); ?>><?php esc_html_e( 'Runway collection', 'keka-core' ); ?></option>
				<option value="lookbook" <?php selected( $kind, 'lookbook' ); ?>><?php esc_html_e( 'Lookbook', 'keka-core' ); ?></option>
			</select></label></p>
		<?php
		$tags = taxonomy_exists( 'product_tag' ) ? get_terms(
			array(
				'taxonomy'   => 'product_tag',
				'hide_empty' => false,
			)
		) : array();
		if ( is_array( $tags ) && $tags ) :
			$tag = Content::tag( $post->ID );
			?>
			<p><label><?php esc_html_e( 'Its pieces in the shop (product tag)', 'keka-core' ); ?><br>
				<select name="keka_tag">
					<option value="0">—</option>
					<?php foreach ( $tags as $t ) : ?>
						<option value="<?php echo esc_attr( (string) $t->term_id ); ?>" <?php selected( $tag ? $tag->term_id : 0, $t->term_id ); ?>><?php echo esc_html( sprintf( '%s (%d)', $t->name, $t->count ) ); ?></option>
					<?php endforeach; ?>
				</select></label><br>
				<span class="description"><?php esc_html_e( '“Shop the collection” leads to the pieces with this tag.', 'keka-core' ); ?></span></p>
		<?php endif; ?>
		<div class="keka-gallery">
			<p><strong><?php esc_html_e( 'Photographs, in order', 'keka-core' ); ?></strong> <span class="description"><?php esc_html_e( 'Shown whole, never cropped. Drag to reorder.', 'keka-core' ); ?></span></p>
			<input type="hidden" name="keka_gallery" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
			<ul class="keka-gallery-list">
				<?php foreach ( $ids as $id ) : ?>
					<li data-id="<?php echo esc_attr( (string) $id ); ?>"><?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?><button type="button" class="keka-gallery-remove" aria-label="<?php esc_attr_e( 'Remove', 'keka-core' ); ?>">×</button></li>
				<?php endforeach; ?>
			</ul>
			<button type="button" class="button keka-gallery-add"><?php esc_html_e( 'Add photographs', 'keka-core' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Look: collection and pieces.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function look_box( \WP_Post $post ): void {
		wp_nonce_field( 'keka_look', 'keka_look_nonce' );
		$collection = (int) get_post_meta( $post->ID, 'keka_collection', true );
		$chosen     = Content::sanitize_ids( get_post_meta( $post->ID, 'keka_products', true ) );
		$offered    = array_column( Content::collections( true, 0, self::OFFERED ), null, 'ID' );
		// What the look has is always among the choices, a draft too: what is not in the field is lost when the look is saved.
		if ( $collection && ! isset( $offered[ $collection ] ) && Content::COLLECTION === get_post_type( $collection ) ) {
			$offered[ $collection ] = get_post( $collection );
		}
		?>
		<p class="description"><?php esc_html_e( 'The cut-out is the featured image: the model on a transparent background, head to toe.', 'keka-core' ); ?></p>
		<p><label><?php esc_html_e( 'Collection', 'keka-core' ); ?><br>
			<select name="keka_collection">
				<option value="0">—</option>
				<?php foreach ( array_filter( $offered ) as $c ) : ?>
					<option value="<?php echo esc_attr( (string) $c->ID ); ?>" <?php selected( $collection, $c->ID ); ?>><?php echo esc_html( self::name( $c->ID, get_the_title( $c ) ) ); ?></option>
				<?php endforeach; ?>
			</select></label></p>
		<?php if ( function_exists( 'wc_get_products' ) ) : ?>
			<p><strong><?php esc_html_e( 'Pieces in this look', 'keka-core' ); ?></strong></p>
			<?php
			$many     = self::many();
			$products = $many ? array() : wc_get_products(
				array(
					'limit'   => self::LISTED,
					'status'  => array( 'publish', 'draft', 'private' ),
					'orderby' => 'title',
					'order'   => 'ASC',
				)
			);
			$products = is_array( $products ) ? array_filter( $products, static fn( \WC_Product $p ): bool => current_user_can( 'read_post', $p->get_id() ) ) : array();
			$there    = array_map( static fn( \WC_Product $p ): int => $p->get_id(), $products );
			Content::prime( array_diff( $chosen, $there ), true );
			$products = array_merge( array_filter( array_map( 'wc_get_product', array_diff( $chosen, $there ) ) ), $products );
			?>
			<select name="keka_products[]" multiple size="8" <?php echo $many ? 'class="wc-product-search" data-action="keka_pieces" style="width:100%;max-width:640px"' : 'style="min-width:320px"'; ?>>
				<?php
				foreach ( $products as $p ) :
					?>
					<option value="<?php echo esc_attr( (string) $p->get_id() ); ?>" <?php selected( in_array( $p->get_id(), $chosen, true ) ); ?>><?php echo esc_html( self::name( $p->get_id(), $p->get_name() . ( $p->get_sku() ? ' (' . $p->get_sku() . ')' : '' ) ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description"><?php $many ? esc_html_e( 'Type a name or an SKU to find a piece.', 'keka-core' ) : esc_html_e( 'Hold Ctrl (Cmd on a Mac) to choose more than one.', 'keka-core' ); ?></p>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Pieces come from WooCommerce products; activate WooCommerce to choose them.', 'keka-core' ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Save the collection fields.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_collection( int $post_id ): void {
		if ( ! isset( $_POST['keka_collection_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['keka_collection_nonce'] ) ), 'keka_collection' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array( 'keka_season', 'keka_place' ) as $key ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) );
		}
		$kind = sanitize_key( wp_unslash( $_POST['keka_kind'] ?? 'runway' ) );
		update_post_meta( $post_id, 'keka_kind', in_array( $kind, array( 'runway', 'lookbook' ), true ) ? $kind : 'runway' );
		if ( isset( $_POST['keka_tag'] ) ) {
			update_post_meta( $post_id, 'keka_tag', absint( $_POST['keka_tag'] ) );
		}
		$ids = Content::sanitize_ids( sanitize_text_field( wp_unslash( $_POST['keka_gallery'] ?? '' ) ) );
		update_post_meta( $post_id, 'keka_gallery', $ids );
		if ( $ids && ! has_post_thumbnail( $post_id ) ) {
			set_post_thumbnail( $post_id, $ids[0] );
		}
	}

	/**
	 * Save the look fields.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_look( int $post_id ): void {
		if ( ! isset( $_POST['keka_look_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['keka_look_nonce'] ) ), 'keka_look' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, 'keka_collection', absint( $_POST['keka_collection'] ?? 0 ) );
		$ids = isset( $_POST['keka_products'] ) ? Content::sanitize_ids( array_map( 'absint', (array) wp_unslash( $_POST['keka_products'] ) ) ) : array();
		update_post_meta( $post_id, 'keka_products', $ids );
	}
}
