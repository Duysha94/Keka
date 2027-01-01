<?php
/**
 * One-time fixes after the plugin is updated. Each runs once, in the admin, and never undoes the owner's choices.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Setup;

use Keka\Core\Content;
use Keka\Core\Images;
use Keka\Core\Settings;
use Keka\Core\Subscribers;
use const Keka\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Runs what a new version needs on a site that already exists.
 */
final class Upgrade {

	private const DONE = 'keka_fixes';
	private const NOTE = 'keka_upgrade_note';
	private const WAIT = 'keka_fix_wait_';

	/**
	 * The film the site was set up with: 2560 × 1440 HEVC at 15 Mbit/s, 33 MB, its index at the end of the file.
	 * Browsers without HEVC (Firefox, many Windows and Android machines) never play it, the others wait for most
	 * of the file before the first frame. The plugin ships the same film as H.264 that starts at once.
	 */
	private const HEAVY_FILM = array(
		'name' => '0826.mp4',
		'size' => 32877633,
	);

	/**
	 * Hook up.
	 */
	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'run' ) );
		add_action( 'admin_notices', array( self::class, 'notice' ) );
	}

	/**
	 * Run the fixes a new version brings, once.
	 */
	public static function run(): void {
		if ( VERSION === get_option( 'keka_core_version' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		// Asked on every change of version, not once: after a step back to an earlier version its list is taken over again.
		Subscribers::ready();
		$done  = (array) get_option( self::DONE, array() );
		$notes = array();
		$left  = false;
		foreach ( self::fixes() as $id => $fix ) {
			if ( in_array( $id, $done, true ) ) {
				continue;
			}
			if ( get_transient( self::WAIT . $id ) ) {
				$left = true;
				continue;
			}
			$note = $fix();
			if ( null === $note ) {
				// It could not be done this time (files not copied): again in an hour, the rest goes on.
				set_transient( self::WAIT . $id, 1, HOUR_IN_SECONDS );
				$left = true;
				continue;
			}
			if ( '' !== $note ) {
				$notes[] = $note;
			}
			$done[] = $id;
			update_option( self::DONE, $done, false );
		}
		if ( ! $left ) {
			update_option( 'keka_core_version', VERSION, false );
		}
		if ( $notes ) {
			set_transient( self::NOTE, implode( ' ', $notes ), WEEK_IN_SECONDS );
		}
	}

	/**
	 * Every fix: id => what does it. A fix answers with a note for the owner ('' when nothing needed to change),
	 * or null when it could not be done yet.
	 *
	 * @return array<string, callable(): (string|null)>
	 */
	private static function fixes(): array {
		return array(
			'film-2026-12'    => array( self::class, 'film' ),
			'sizes-2026-12'   => array( self::class, 'sizes' ),
			'bag-2026-12'     => array( self::class, 'bag' ),
			'tags-2026-12'    => array( self::class, 'tags' ),
			'contact-2026-12' => array( self::class, 'contact' ),
			'guide-2026-12'   => array( self::class, 'guide' ),
			'empty-2026-12'   => array( self::class, 'empty_bag' ),
			'media-2027-01'   => array( self::class, 'media' ),
		);
	}

	/**
	 * Version 1.3.0 made a small copy of every photograph in the background: nothing of that is left waiting.
	 */
	public static function sizes(): string {
		wp_clear_scheduled_hook( 'keka_photo_sizes' );
		delete_option( 'keka_photo_sizes_after' );
		return '';
	}

	/**
	 * Settings → Media as the owner decided on 1 January 2027: nothing is made beside an upload. What was there before is
	 * remembered (and put back with the previous site); no photograph is touched.
	 */
	public static function media(): string {
		return Images::settings() ? __( 'KEKA: WordPress makes no more copies of new photographs: an upload stays one file, and only your image optimiser works on it, by its own settings. Photographs you already have keep everything they have. Settings → Media shows the sizes.', 'keka-core' ) : '';
	}

	/**
	 * The page of the bag is called what the rest of the site calls it, unless the owner has named it.
	 */
	public static function bag(): string {
		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'cart' ) : 0;
		if ( $id < 1 || ! in_array( get_post_field( 'post_title', $id ), array( 'Cart', 'Basket' ), true ) ) {
			return '';
		}
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => 'Bag',
			)
		);
		return __( 'KEKA: the page “Cart” is now called “Bag”, as everywhere else on the site; its address is the same.', 'keka-core' );
	}

	/**
	 * The page of the bag keeps the line for an empty bag in its own text: WooCommerce's words become the site's. A line
	 * the owner has written stays.
	 */
	public static function empty_bag(): string {
		$id   = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'cart' ) : 0;
		$text = $id > 0 ? (string) get_post_field( 'post_content', $id, 'raw' ) : '';
		$new  = str_replace( array( '>Your cart is currently empty!<', '>Your basket is currently empty!<' ), '>Your bag is empty.<', $text );
		if ( $new !== $text ) {
			wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => wp_slash( $new ),
				)
			);
		}
		return '';
	}

	/**
	 * Each collection keeps the product tag of its pieces, so changing its address no longer breaks the link.
	 */
	public static function tags(): string {
		foreach ( Content::collections( true ) as $collection ) {
			$tag = Content::tag( $collection->ID );
			if ( $tag && ! metadata_exists( 'post', $collection->ID, 'keka_tag' ) ) {
				update_post_meta( $collection->ID, 'keka_tag', $tag->term_id );
			}
		}
		return '';
	}

	/**
	 * Contact: Press, Collab and Retail lead to the form with the subject chosen. Only where the three lines are
	 * still the setup's own words.
	 */
	public static function contact(): string {
		$id = Pages::id( 'contact' );
		if ( ! $id ) {
			return '';
		}
		$content = (string) get_post_field( 'post_content', $id );
		$blocks  = parse_blocks( $content );
		$changed = false;
		foreach ( $blocks as $k => $block ) {
			if ( 'keka/facts' === $block['blockName'] && Pages::CONTACT_WAS === str_replace( "\r\n", "\n", trim( (string) ( $block['attrs']['rows'] ?? '' ) ) ) ) {
				$blocks[ $k ]['attrs']['rows'] = Pages::CONTACT_NOW;
				$changed                       = true;
			}
		}
		if ( ! $changed ) {
			return '';
		}
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( serialize_blocks( $blocks ) ),
			)
		);
		return __( 'KEKA: on Contact, Press, Collab and Retail now open the form with the subject chosen. The previous version is in the page\'s revisions.', 'keka-core' );
	}

	/**
	 * A draft for the size guide, with empty cells for the owner's measurements.
	 */
	public static function guide(): string {
		if ( ! class_exists( 'WooCommerce' ) || ! Pages::size_guide() ) {
			return '';
		}
		return __( 'KEKA: a draft page “Size guide” is waiting for your measurements (Pages → Size guide). Published with figures in it, it opens next to the sizes of every piece.', 'keka-core' );
	}

	/**
	 * The home film: the heavy original is swapped for the light copy of the same film, horizontal and vertical,
	 * each with its own first frame as the still. The original stays in the media library. Stills the owner chose
	 * are kept; only the stills the setup brought in are replaced.
	 *
	 * @return string|null What changed ('' when nothing needed to), null when the files could not be added.
	 */
	public static function film(): ?string {
		$film = (int) Settings::get( 'film_desktop' );
		if ( ! $film || ! self::is_heavy( $film ) ) {
			return '';
		}
		$importer = new Importer();
		$set      = array(
			'film_desktop' => $importer->media( 'film/keka-film-1080.mp4' ),
		);
		$mobile   = (int) Settings::get( 'film_mobile' );
		if ( ! $mobile || $mobile === $film || self::is_heavy( $mobile ) ) {
			$set['film_mobile'] = $importer->media( 'film/keka-film-vertical.mp4' );
		}
		foreach ( array(
			'poster_desktop' => 'film/keka-film-1080.jpg',
			'poster_mobile'  => 'film/keka-film-vertical.jpg',
		) as $key => $rel ) {
			$still = (int) Settings::get( $key );
			if ( ! $still || str_starts_with( (string) get_post_meta( $still, '_keka_seed', true ), 'keka-core/film/' ) ) {
				$set[ $key ] = $importer->media( $rel );
			}
		}
		if ( in_array( 0, $set, true ) ) {
			return null;
		}
		Settings::update( $set );
		return __( 'KEKA: the home film is now a light copy of the same film (5 MB instead of 33 MB, and a vertical one for phones) that every browser plays at once, over its own first frame. The original stays in the media library; KEKA → Settings shows both.', 'keka-core' );
	}

	/**
	 * Whether an attachment is the heavy original film.
	 *
	 * @param int $id Attachment.
	 */
	private static function is_heavy( int $id ): bool {
		$file = (string) get_attached_file( $id );
		if ( wp_basename( $file ) !== self::HEAVY_FILM['name'] ) {
			return false;
		}
		return ! file_exists( $file ) || filesize( $file ) === self::HEAVY_FILM['size'];
	}

	/**
	 * Say once what the update changed.
	 */
	public static function notice(): void {
		$note = get_transient( self::NOTE );
		if ( ! $note || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( self::NOTE );
		printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( (string) $note ) );
	}
}
