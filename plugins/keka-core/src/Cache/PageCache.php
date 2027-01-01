<?php
/**
 * The page cache of the site itself, kept by W3 Total Cache. Only its pages are touched, never Redis or OPcache.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * W3 Total Cache, page cache.
 */
final class PageCache implements Store {

	/**
	 * Written at every refresh. A page drawn across a refresh may hold old data, so it is not kept.
	 */
	private const STAMP = 'keka_cache_stamp';

	/**
	 * The stamp this request began with.
	 *
	 * @var string
	 */
	private string $began = '';

	/**
	 * Hooks.
	 */
	public function register(): void {
		$this->began = (string) get_option( self::STAMP, '' );
		add_filter( 'w3tc_can_cache', array( $this, 'still_true' ), 20 );
		add_filter( 'w3tc_pagecache_flush_url', array( $this, 'no_old_copy' ), 20 );
	}

	/**
	 * W3 Total Cache is on and keeps pages.
	 */
	public function ready(): bool {
		return function_exists( 'w3tc_flush_url' ) && function_exists( 'w3tc_flush_posts' );
	}

	/**
	 * Forget pages. W3 Total Cache collects the addresses and deletes the files at the end of the request.
	 *
	 * @param Scope $scope What to forget.
	 */
	public function forget( Scope $scope ): string {
		update_option( self::STAMP, uniqid( '', true ), true );
		if ( ! $this->ready() ) {
			return '';
		}
		if ( $scope->is_all() ) {
			w3tc_flush_posts();
			return '';
		}
		foreach ( $scope->urls() as $url ) {
			w3tc_flush_url( $url );
		}
		return '';
	}

	/**
	 * After a refresh of every page: the old copies W3 Total Cache sets aside and may still serve for half a minute go too,
	 * otherwise the network in front of the site could take one for a fresh page and keep it for an hour.
	 *
	 * @param Scope $scope What was forgotten.
	 */
	public function sweep( Scope $scope ): void {
		if ( ! $scope->is_all() || ! defined( 'W3TC_CACHE_PAGE_ENHANCED_DIR' ) || ! is_dir( W3TC_CACHE_PAGE_ENHANCED_DIR ) ) {
			return;
		}
		try {
			$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( W3TC_CACHE_PAGE_ENHANCED_DIR, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD );
			foreach ( $files as $file ) {
				if ( $file instanceof \SplFileInfo && str_ends_with( $file->getFilename(), '_old' ) ) {
					wp_delete_file( $file->getPathname() );
				}
			}
		} catch ( \UnexpectedValueException $e ) {
			// W3 Total Cache was clearing the same folder at the same moment: then there is nothing left to do.
			unset( $e );
		}
	}

	/**
	 * The same for single addresses: the copy is deleted, not set aside.
	 *
	 * @param mixed $data What W3 Total Cache is about to delete.
	 * @return mixed
	 */
	public function no_old_copy( $data ) {
		if ( ! is_array( $data ) || ! is_object( $data['cache'] ?? null ) || ! is_object( $data['parent'] ?? null ) || ! method_exists( $data['cache'], 'hard_delete' ) || ! method_exists( $data['parent'], '_get_page_key' ) ) {
			return $data;
		}
		// W3 Total Cache names the home page without its slash and then looks for a file that is not there.
		if ( '' === (string) wp_parse_url( (string) $data['url'], PHP_URL_PATH ) && ! str_contains( (string) $data['url'], '?' ) ) {
			$data['url'] .= '/';
		}
		foreach ( (array) $data['mobile_groups'] as $agent ) {
			foreach ( (array) $data['referrer_groups'] as $referrer ) {
				foreach ( (array) $data['cookies'] as $cookie ) {
					foreach ( (array) $data['encryptions'] as $encryption ) {
						foreach ( (array) $data['compressions'] as $compression ) {
							$key = $data['parent']->_get_page_key(
								array(
									'useragent'   => $agent,
									'referrer'    => $referrer,
									'cookie'      => $cookie,
									'encryption'  => $encryption,
									'compression' => $compression,
									'group'       => $data['group'],
								),
								$data['url']
							);
							if ( is_string( $key ) && '' !== $key ) {
								$data['cache']->hard_delete( $key, $data['group'] );
							}
						}
					}
				}
			}
		}
		return $data;
	}

	/**
	 * Keep a page only if nothing was refreshed while it was being drawn. The stamp is read from the database itself:
	 * the copy in memory is as old as this request.
	 *
	 * @param mixed $can The page may be kept.
	 * @return mixed
	 */
	public function still_true( $can ) {
		if ( ! $can ) {
			return $can;
		}
		global $wpdb;
		$now = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::STAMP ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- past the cache on purpose, one row by its key.
		return $now === $this->began;
	}
}
