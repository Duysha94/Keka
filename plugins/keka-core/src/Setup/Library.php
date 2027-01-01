<?php
/**
 * The media library during the setup: photographs the site already has are found, files of the plugin are added once.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Setup;

use function Keka\Core\path;

defined( 'ABSPATH' ) || exit;

/**
 * Finds and adds photographs.
 *
 * @phpstan-import-type Photo from Seed
 */
final class Library {

	/**
	 * Messages.
	 *
	 * @param Journal $log Journal of the run.
	 */
	public function __construct( private readonly Journal $log ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	/**
	 * A photograph that already lives on keka.design: reuse it from the media library, else bring it in.
	 *
	 * @param array<string, mixed> $m         The photograph.
	 * @phpstan-param Photo $m
	 * @param int                  $parent_id Post to attach to.
	 */
	public function photo( array $m, int $parent_id = 0 ): int {
		$url = $m['url'] ?? '';
		$key = $url ? $url : ( $m['file'] ?? '' );
		$id  = $this->seeded( $key );
		if ( $id ) {
			return $id;
		}
		if ( $url ) {
			$id = attachment_url_to_postid( $url );
			if ( ! $id && preg_match( '#/wp-content/uploads/(.+)$#', $url, $mm ) ) {
				// The file as it is, as WordPress stores large originals (-scaled), and without a size suffix.
				$file  = (string) preg_replace( '#\.webp$#', '', $mm[1] );
				$plain = (string) preg_replace( '#-\d+x\d+(\.\w+)$#', '$1', $file );
				$found = get_posts(
					array(
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off setup.
							array(
								'key'     => '_wp_attached_file',
								'value'   => array_values( array_unique( array( $file, $plain, (string) preg_replace( '#(\.\w+)$#', '-scaled$1', $plain ) ) ) ),
								'compare' => 'IN',
							),
						),
						'fields'         => 'ids',
						'posts_per_page' => 1,
					)
				);
				$id    = $found ? (int) $found[0] : 0;
			}
			if ( $id ) {
				return (int) $id;
			}
		}
		$local = defined( 'KEKA_SEED_MEDIA_DIR' ) ? trailingslashit( (string) KEKA_SEED_MEDIA_DIR ) . ( $m['file'] ?? '' ) : '';
		return $this->sideload( $local && is_readable( $local ) ? $local : '', $url, $key, $parent_id );
	}

	/**
	 * A file shipped with the plugin, in the media library (added once, found again after).
	 *
	 * @param string $rel       Path under data/media.
	 * @param int    $parent_id Post to attach to.
	 */
	public function media( string $rel, int $parent_id = 0 ): int {
		$key = 'keka-core/' . $rel;
		$id  = $this->seeded( $key );
		return $id ? $id : $this->sideload( path( 'data/media/' . $rel ), '', $key, $parent_id );
	}

	/**
	 * An attachment brought in by an earlier run.
	 *
	 * @param string $key Seed key.
	 */
	private function seeded( string $key ): int {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'meta_key'       => '_keka_seed', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off setup.
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off setup.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Copy a local file, or download an address, into the media library.
	 *
	 * @param string $local  Local file.
	 * @param string $url    Remote address.
	 * @param string $key    Seed key remembered on the attachment.
	 * @param int    $parent_id Post to attach to.
	 */
	private function sideload( string $local, string $url, string $key, int $parent_id ): int {
		if ( $local ) {
			$tmp = wp_tempnam( basename( $local ) );
			if ( ! $tmp || ! copy( $local, $tmp ) ) {
				$this->log->add( 'Could not copy ' . basename( $local ) );
				return 0;
			}
			$name = basename( $local );
		} elseif ( $url ) {
			$tmp = download_url( $url, 60 );
			if ( is_wp_error( $tmp ) ) {
				$this->log->add( 'Could not download ' . $url . ': ' . $tmp->get_error_message() );
				return 0;
			}
			$name = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		} else {
			$this->log->add( 'No source for ' . $key );
			return 0;
		}
		$id = media_handle_sideload(
			array(
				'name'     => $name,
				'tmp_name' => $tmp,
			),
			$parent_id
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			$this->log->add( 'Could not add ' . $name . ': ' . $id->get_error_message() );
			return 0;
		}
		update_post_meta( $id, '_keka_seed', $key );
		return (int) $id;
	}
}
