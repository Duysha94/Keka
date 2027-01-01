<?php
/**
 * Fresh pages without an empty cache. When something changes, only the pages that show it are forgotten: first in the page cache
 * of the site, then, once the visitor or the owner has their answer, in the network in front of it.
 *
 * Redis and OPcache are never emptied: WordPress keeps the first true by itself, and code does not change with content.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Ties the watcher, the map and the two keepers of pages together.
 */
final class Engine {

	/**
	 * What the network still has to forget, if it did not answer.
	 */
	private const WAIT = 'keka_cache_wait';

	/**
	 * The last refresh, for the owner's diagnostics.
	 */
	public const STATE = 'keka_cache_state';

	/**
	 * The event that asks the network again.
	 */
	public const AGAIN = 'keka_cache_again';

	/**
	 * Seconds to wait before asking again: after the first failure, the second and so on.
	 */
	private const PAUSES = array( 60, 300, 900, 3600, 3600 );

	/**
	 * Forgotten by the site's own cache in this request, not yet by the network.
	 *
	 * @var Scope
	 */
	private Scope $left;

	/**
	 * When the site's own copies were given up for deletion; a page drawn before that is old.
	 *
	 * @var int
	 */
	private int $since = 0;

	/**
	 * Takes its parts.
	 *
	 * @param Watch     $watch Notes changes.
	 * @param PageCache $pages Page cache of the site.
	 * @param Store     $edge  Network in front of the site.
	 */
	public function __construct( private readonly Watch $watch, private readonly PageCache $pages, private readonly Store $edge ) {
		$this->left = new Scope();
	}

	/**
	 * The engine of this site.
	 */
	public static function create(): self {
		return new self( new Watch( new Map() ), new PageCache(), new Cloudflare() );
	}

	/**
	 * Hooks. W3 Total Cache deletes the files it was given at the end of the request (priority 100000): the addresses are
	 * given to it before, and the network is asked after.
	 */
	public function register(): void {
		$this->watch->register();
		$this->pages->register();
		add_action( 'shutdown', array( $this, 'site' ), 50 );
		add_action( 'shutdown', array( $this, 'network' ), 100100 );
		add_action( self::AGAIN, array( $this, 'again' ) );
		add_action( 'keka_cache_everything', array( $this->watch, 'everything' ) );
	}

	/**
	 * Every page, at the end of this request. For a change no single hook tells about, such as the site setup.
	 */
	public static function everything(): void {
		do_action( 'keka_cache_everything' );
	}

	/**
	 * Step one: the site's own pages.
	 */
	public function site(): void {
		$scope = $this->watch->take();
		if ( $scope->is_empty() ) {
			return;
		}
		$this->since = $this->since ? $this->since : time();
		$this->pages->forget( $scope );
		$this->left->join( $scope );
	}

	/**
	 * Step two: the network. The answer to the browser is finished first, so nobody waits for it.
	 */
	public function network(): void {
		// A post saved while the page cache was being cleared is not lost.
		$this->site();
		if ( $this->left->is_empty() ) {
			return;
		}
		$scope       = $this->left;
		$since       = $this->since;
		$this->left  = new Scope();
		$this->since = 0;
		$this->pages->sweep( $scope );
		if ( $this->edge->ready() ) {
			if ( function_exists( 'fastcgi_finish_request' ) ) {
				fastcgi_finish_request();
			} elseif ( function_exists( 'litespeed_finish_request' ) ) {
				litespeed_finish_request();
			}
		}
		$this->ask( $scope, 0, $since );
		/**
		 * Pages were refreshed. For another cache in front of the site.
		 *
		 * @param list<string> $urls Addresses; empty when it was every page.
		 * @param bool         $all  Every page.
		 */
		do_action( 'keka_cache_refreshed', $scope->urls(), $scope->is_all() );
	}

	/**
	 * Ask the network, and if it fails, later again.
	 *
	 * @param Scope $scope What to forget.
	 * @param int   $tries How many times it was asked before.
	 * @param int   $since When the site gave up its own copies.
	 */
	private function ask( Scope $scope, int $tries, int $since ): void {
		$ready = $this->edge->ready();
		$error = $ready ? $this->edge->forget( $scope ) : '';
		update_option(
			self::STATE,
			array(
				'time'  => time(),
				'since' => $since,
				'all'   => $scope->is_all(),
				'count' => count( $scope->urls() ),
				'pages' => array_slice( $scope->urls(), 0, 3 ),
				'edge'  => $ready,
				'error' => $error,
				'tries' => $tries + 1,
			),
			false
		);
		if ( '' !== $error ) {
			$this->later( $scope, $tries, $since );
			return;
		}
		// A page with a price may have been on its way through the network while it was forgetting: once more in half a minute.
		if ( $ready && 0 === $tries && $scope->is_strict() ) {
			$this->keep( $scope, 1, $since );
			$this->plan( 30 );
		}
	}

	/**
	 * Keep what is left for later.
	 *
	 * @param Scope $scope What to forget.
	 * @param int   $tries How many times it was asked before.
	 * @param int   $since When the site gave up its own copies.
	 */
	private function later( Scope $scope, int $tries, int $since ): void {
		if ( $tries >= count( self::PAUSES ) ) {
			// Ten thousand seconds of silence: the owner sees it in the diagnostics; the network's own hour has passed by then.
			delete_option( self::WAIT );
			return;
		}
		$this->keep( $scope, $tries + 1, $since );
		$this->plan( self::PAUSES[ $tries ] );
	}

	/**
	 * Add to what waits.
	 *
	 * @param Scope $scope What to forget.
	 * @param int   $tries How many times it was asked.
	 * @param int   $since When the site gave up its own copies; the earliest of all that wait is kept.
	 */
	private function keep( Scope $scope, int $tries, int $since ): void {
		$old = (array) get_option( self::WAIT, array() );
		$sum = Scope::from_array( $old['scope'] ?? array() )->join( $scope );
		update_option(
			self::WAIT,
			array(
				'scope' => $sum->to_array(),
				'tries' => $tries,
				'since' => min( $since, (int) ( $old['since'] ?? $since ) ),
			),
			false
		);
	}

	/**
	 * Plan the next try, unless one is planned sooner.
	 *
	 * @param int $seconds From now.
	 */
	private function plan( int $seconds ): void {
		$next = wp_next_scheduled( self::AGAIN );
		if ( $next && $next <= time() + $seconds ) {
			return;
		}
		if ( $next ) {
			wp_unschedule_event( $next, self::AGAIN );
		}
		wp_schedule_single_event( time() + $seconds, self::AGAIN );
	}

	/**
	 * The planned try.
	 */
	public function again(): void {
		$wait = (array) get_option( self::WAIT, array() );
		delete_option( self::WAIT );
		$scope = Scope::from_array( $wait['scope'] ?? array() );
		if ( ! $scope->is_empty() ) {
			$this->ask( $scope, max( 1, (int) ( $wait['tries'] ?? 1 ) ), (int) ( $wait['since'] ?? 0 ) );
		}
	}
}
