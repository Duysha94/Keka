<?php
/**
 * One-time fixes after the plugin is updated. Each runs once, in the admin, and never undoes the owner's choices.
 *
 * @package Keka\Core
 */

namespace Keka\Core\Setup;

use Keka\Core\Images;
use Keka\Core\Settings;
use const Keka\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Runs what a new version needs on a site that already exists.
 */
final class Upgrade {

	private const DONE = 'keka_fixes';
	private const NOTE = 'keka_upgrade_note';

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
		$done  = (array) get_option( self::DONE, array() );
		$notes = array();
		if ( ! in_array( 'film-2026-12', $done, true ) ) {
			$note = self::film();
			if ( null === $note ) {
				return; // Could not copy the files this time: try again on the next screen.
			}
			if ( '' !== $note ) {
				$notes[] = $note;
			}
			$done[] = 'film-2026-12';
		}
		if ( ! in_array( 'sizes-2026-12', $done, true ) ) {
			// Version 1.3.0 made a small copy of every photograph in the background: nothing of that is left.
			wp_clear_scheduled_hook( 'keka_photo_sizes' );
			delete_option( 'keka_photo_sizes_after' );
			if ( Images::settings() ) {
				$notes[] = __( 'KEKA: photographs are no longer cropped. WordPress makes its standard sizes of a new photograph and nothing else; the theme and the plugin make no copies. Settings → Media shows the sizes.', 'keka-core' );
			}
			$done[] = 'sizes-2026-12';
		}
		update_option( self::DONE, $done, false );
		update_option( 'keka_core_version', VERSION, false );
		if ( $notes ) {
			set_transient( self::NOTE, implode( ' ', $notes ), WEEK_IN_SECONDS );
		}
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
