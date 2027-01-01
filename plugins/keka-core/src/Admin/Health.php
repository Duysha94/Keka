<?php
/**
 * Tools → Site Health knows KEKA: what is installed, where it is kept, what was last done, and what needs a look. Everything
 * is asked only when the screen is opened (and once a week by WordPress itself). No keys, no addresses of people.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Admin;

use Keka\Core\Cache\Engine;
use Keka\Core\Content;
use Keka\Core\Images;
use Keka\Core\Newsletter;
use Keka\Core\Redirects;
use Keka\Core\Setup\Pages;
use Keka\Core\Shop;
use Keka\Core\Subscribers;
use Keka\Core\Woo;
use const Keka\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * The KEKA part of Site Health.
 *
 * @phpstan-type Result array{label: string, status: 'good'|'recommended'|'critical', badge: array{label: string, color: string}, description: string, actions: string, test: string}
 */
final class Health {

	/** PHP this version was tried on, from and to. */
	private const PHP = array( '8.4', '8.6' );

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'debug_information', array( self::class, 'information' ) );
		add_filter( 'site_status_tests', array( self::class, 'tests' ) );
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * The theme's version, '' when another theme is on.
	 */
	private static function theme(): string {
		return 'keka' === get_template() ? (string) wp_get_theme( 'keka' )->get( 'Version' ) : '';
	}

	/**
	 * The page cache of the site, by its plugin.
	 */
	private static function page_cache(): string {
		return match ( true ) {
			defined( 'W3TC' ) => 'W3 Total Cache',
			defined( 'WP_ROCKET_VERSION' ) => 'WP Rocket',
			defined( 'LSCWP_V' ) => 'LiteSpeed Cache',
			defined( 'WPCACHEHOME' ) => 'WP Super Cache',
			default => defined( 'WP_CACHE' ) && WP_CACHE ? __( 'another plugin', 'keka-core' ) : __( 'none', 'keka-core' ),
		};
	}

	/**
	 * Memory of PHP for compiled files, in per cent taken, and since when it holds them; null when the server does not tell.
	 *
	 * @return array{taken: int, full: bool, since: int}|null
	 */
	private static function opcache(): ?array {
		$state = function_exists( 'opcache_get_status' ) ? @opcache_get_status( false ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a host may forbid the question, with a warning.
		if ( ! is_array( $state ) || ! isset( $state['memory_usage'] ) ) {
			return null;
		}
		// "Used" comes out below zero on large caches; what is free is always right.
		$all = (int) ini_get( 'opcache.memory_consumption' ) * MB_IN_BYTES;
		return array(
			'taken' => $all ? max( 0, (int) round( 100 - 100 * $state['memory_usage']['free_memory'] / $all ) ) : 0,
			'full'  => (bool) $state['cache_full'],
			'since' => (int) ( $state['opcache_statistics']['start_time'] ?? 0 ),
		);
	}

	/**
	 * How full the memory for compiled files is, and since when they are there. A hosting that puts PHP to sleep between visits
	 * loses them: the time is then minutes ago, and the first visitor after each pause waits for seconds.
	 */
	private static function compiled(): string {
		$op = self::opcache();
		if ( ! $op ) {
			return __( 'the server does not tell', 'keka-core' );
		}
		/* translators: 1: per cent, 2: date and time */
		return sprintf( __( '%1$d%% of its memory is taken; compiled files are kept since %2$s', 'keka-core' ), $op['taken'], $op['since'] ? (string) wp_date( 'Y-m-d H:i', $op['since'] ) : '—' );
	}

	/**
	 * The last clearing of the cache, in words.
	 */
	private static function cleared(): string {
		$last = (array) get_option( Engine::STATE, array() );
		if ( ! isset( $last['time'] ) || ! is_numeric( $last['time'] ) ) {
			return __( 'not yet', 'keka-core' );
		}
		$count = is_numeric( $last['count'] ?? null ) ? (int) $last['count'] : 0;
		/* translators: %d: number of addresses */
		$what  = ! empty( $last['all'] ) ? __( 'the whole site', 'keka-core' ) : sprintf( _n( '%d address', '%d addresses', $count, 'keka-core' ), $count );
		$error = is_scalar( $last['error'] ?? null ) ? (string) $last['error'] : '';
		return wp_date( 'Y-m-d H:i', (int) $last['time'] ) . ', ' . $what . ', ' . ( ! empty( $last['edge'] ) ? 'Cloudflare' : __( 'without Cloudflare', 'keka-core' ) ) . ( '' !== $error ? ', ' . $error : '' );
	}

	/**
	 * Files WooCommerce keeps about fatal errors of the last 30 days.
	 */
	private static function fatal(): int {
		$dir = defined( 'WC_LOG_DIR' ) ? (string) constant( 'WC_LOG_DIR' ) : '';
		$all = '' !== $dir ? glob( trailingslashit( $dir ) . 'fatal-errors-*.log' ) : array();
		return count( array_filter( $all ? $all : array(), static fn( string $f ): bool => (int) filemtime( $f ) > time() - 30 * DAY_IN_SECONDS ) );
	}

	/**
	 * Published posts of a type.
	 *
	 * @param string $type Post type.
	 */
	private static function published( string $type ): int {
		return post_type_exists( $type ) ? (int) ( wp_count_posts( $type )->publish ?? 0 ) : 0;
	}

	/**
	 * Tools → Site Health → Info → KEKA.
	 *
	 * @param array<string, array<string, mixed>> $info Sections.
	 * @return array<string, array<string, mixed>>
	 */
	public static function information( array $info ): array {
		$theme  = self::theme();
		$woo    = class_exists( 'WooCommerce' ) ? Woo::versions() : null;
		$next   = wp_next_scheduled( Engine::AGAIN );
		$old    = (array) get_option( Redirects::OPTION, array() );
		$rows   = class_exists( 'WooCommerce' ) ? array_count_values( array_column( Ready::rows(), 'state' ) ) : array();
		$images = (array) wp_count_attachments( 'image' );
		unset( $images['trash'] );
		$fields = array(
			'theme'       => array( __( 'KEKA theme', 'keka-core' ), '' !== $theme ? $theme : __( 'not active', 'keka-core' ) ),
			'core'        => array( __( 'KEKA Core', 'keka-core' ), VERSION ),
			/* translators: 1: version of PHP, 2 and 3: the versions it was tried on */
			'php'         => array( 'PHP', sprintf( __( '%1$s (tried on %2$s to %3$s)', 'keka-core' ), PHP_VERSION, ...self::PHP ) ),
			/* translators: 1: installed version, 2: version tried */
			'woocommerce' => array( 'WooCommerce', $woo ? sprintf( __( '%1$s (tried with %2$s)', 'keka-core' ), $woo['now'], $woo['tried'] ) : __( 'not active', 'keka-core' ) ),
			'seo'         => array( 'Yoast SEO', defined( 'WPSEO_VERSION' ) ? (string) WPSEO_VERSION : __( 'not active', 'keka-core' ) ),
			'objects'     => array( __( 'Object cache (Redis)', 'keka-core' ), wp_using_ext_object_cache() ? __( 'on', 'keka-core' ) : __( 'off', 'keka-core' ) ),
			'pages'       => array( __( 'Page cache', 'keka-core' ), self::page_cache() ),
			'cleared'     => array( __( 'Cache last cleared by KEKA', 'keka-core' ), self::cleared() ),
			'again'       => array( __( 'Clearing is asked again', 'keka-core' ), $next ? (string) wp_date( 'Y-m-d H:i', $next ) : __( 'not needed', 'keka-core' ) ),
			'opcache'     => array( 'OPcache', self::compiled() ),
			'content'     => array(
				__( 'Content', 'keka-core' ),
				/* translators: 1: collections, 2: looks, 3: stories, 4: pieces, 5: photographs */
				sprintf( __( '%1$d collections, %2$d looks, %3$d stories, %4$d pieces, %5$d photographs', 'keka-core' ), self::published( Content::COLLECTION ), self::published( Content::LOOK ), self::published( 'post' ), self::published( 'product' ), array_sum( array_map( 'intval', $images ) ) ),
			),
			'shop'        => array( __( 'Shop', 'keka-core' ), ! $woo ? __( 'not active', 'keka-core' ) : ( Shop::open() ? __( 'open', 'keka-core' ) : __( 'closed: visitors see Coming soon', 'keka-core' ) ) ),
			/* translators: 1: things to finish, 2: things to check, 3: things that are ready */
			'ready'       => array( __( 'Before opening', 'keka-core' ), sprintf( __( '%1$d to finish, %2$d to check, %3$d ready', 'keka-core' ), $rows['todo'] ?? 0, $rows['check'] ?? 0, $rows['ok'] ?? 0 ) ),
			'newsletter'  => array( __( 'Newsletter', 'keka-core' ), ( Newsletter::to_mailpoet() ? __( 'a MailPoet list', 'keka-core' ) . ', ' : '' ) . sprintf( /* translators: %d: how many */ _n( '%d address kept by the site', '%d addresses kept by the site', Subscribers::count(), 'keka-core' ), Subscribers::count() ) ),
			'redirects'   => array( __( 'Old addresses led to new ones', 'keka-core' ), (string) count( $old ) ),
			'updates'     => array( __( 'Changes made by updates', 'keka-core' ), implode( ', ', array_filter( (array) get_option( 'keka_fixes', array() ), 'is_string' ) ) ),
			'fatal'       => array( __( 'Fatal errors in the last 30 days (WooCommerce’s log)', 'keka-core' ), (string) self::fatal() ),
		);

		$info['keka'] = array(
			'label'  => 'KEKA',
			'fields' => array_map(
				static fn( array $f ): array => array(
					'label' => $f[0],
					'value' => '' !== $f[1] ? $f[1] : '—',
				),
				$fields
			),
		);
		return $info;
	}

	/**
	 * Tools → Site Health → Status: what of KEKA needs a look.
	 *
	 * @param array<string, array<string, mixed>> $tests Tests.
	 * @return array<string, array<string, mixed>>
	 */
	public static function tests( array $tests ): array {
		foreach ( array( 'versions', 'cache', 'content', 'photographs', 'newsletter', 'memory', 'shop' ) as $name ) {
			$tests['direct'][ 'keka_' . $name ] = array(
				'label' => 'KEKA',
				'test'  => array( self::class, $name ),
			);
		}
		// The site asks for its own pages, as a visitor does: after the screen has come, not before.
		foreach ( array( 'visitors', 'forgotten' ) as $name ) {
			$tests['async'][ 'keka_' . $name ] = array(
				'label'             => 'KEKA',
				'test'              => rest_url( 'keka/v1/health/' . $name ),
				'has_rest'          => true,
				'async_direct_test' => array( self::class, $name ),
			);
		}
		return $tests;
	}

	/**
	 * The addresses the screen asks for the answers that take their time.
	 */
	public static function routes(): void {
		register_rest_route(
			'keka/v1',
			'/health/(?P<test>visitors|forgotten)',
			array(
				'methods'             => 'GET',
				'permission_callback' => static fn(): bool => current_user_can( 'view_site_health_checks' ),
				'callback'            => static fn( \WP_REST_Request $ask ): \WP_REST_Response => new \WP_REST_Response( 'forgotten' === $ask['test'] ? self::forgotten() : self::visitors() ),
			)
		);
	}

	/**
	 * One heading of an answer, '' when it is not there.
	 *
	 * @param array<mixed> $answer Answer.
	 * @param string       $name   Heading.
	 */
	private static function heading( array $answer, string $name ): string {
		$all = wp_remote_retrieve_header( $answer, $name );
		return is_array( $all ) ? (string) end( $all ) : $all;
	}

	/**
	 * Cloudflare saying "done" is not yet a fresh page. After a clearing some of its pages are asked for as a visitor asks, and
	 * the time each was drawn is compared with the time of the clearing. Only reads; the clearing itself is not repeated.
	 *
	 * @return Result
	 */
	public static function forgotten(): array {
		$last  = (array) get_option( Engine::STATE, array() );
		$since = is_numeric( $last['since'] ?? null ) ? (int) $last['since'] : 0;
		$good  = __( 'Cloudflare gives fresh pages after a change', 'keka-core' );
		if ( ! $since || empty( $last['edge'] ) || ! empty( $last['error'] ) ) {
			// Nothing was cleared yet, there is no Cloudflare, or it refused: that is told by the test of the last clearing.
			return self::result( 'forgotten', $good, array(), '', '', __( 'Nothing to compare yet: change something on the site and look here again.', 'keka-core' ) );
		}
		$old   = array();
		$notes = array();
		$fresh = array();
		foreach ( empty( $last['all'] ) ? array_filter( (array) ( $last['pages'] ?? array() ), 'is_string' ) : array( home_url( '/' ) ) as $url ) {
			$path   = (string) wp_parse_url( $url, PHP_URL_PATH );
			$answer = wp_remote_get( $url, array( 'timeout' => 8 ) );
			$kept   = is_wp_error( $answer ) ? '' : self::heading( $answer, 'cf-cache-status' );
			if ( is_wp_error( $answer ) || '' === $kept ) {
				/* translators: %s: address of a page */
				$notes[] = sprintf( __( '%s: the server does not reach the site through Cloudflare, so this could not be looked at from here.', 'keka-core' ), $path );
				continue;
			}
			// When the page was drawn; without that, how long the network has had it.
			$drawn = strtotime( self::heading( $answer, 'last-modified' ) );
			$drawn = $drawn ? $drawn : time() - (int) self::heading( $answer, 'age' );
			if ( 'HIT' === $kept && $drawn < $since ) {
				$old[] = $path;
				/* translators: 1: address of a page, 2: time it was drawn, 3: time of the clearing */
				$notes[] = sprintf( __( '%1$s was drawn at %2$s, before the clearing at %3$s.', 'keka-core' ), $path, (string) wp_date( 'Y-m-d H:i:s', $drawn ), (string) wp_date( 'Y-m-d H:i:s', $since ) );
			} else {
				$fresh[] = $path;
			}
		}
		if ( $old ) {
			$notes[] = __( 'Cloudflare said it had cleared these pages. Look whether the plugin of Cloudflare holds the key of this very site, and clear once by hand: Caching, Configuration, Purge Everything.', 'keka-core' );
		} elseif ( $fresh ) {
			/* translators: 1: addresses of pages, 2: time of the clearing */
			$notes[] = sprintf( __( 'Looked at as a visitor sees it, after the clearing at %2$s: %1$s', 'keka-core' ), implode( ', ', $fresh ), (string) wp_date( 'Y-m-d H:i:s', $since ) );
		}
		return self::result(
			'forgotten',
			$good,
			/* translators: %s: addresses of pages */
			$old ? array( sprintf( __( 'Cloudflare still gives old pages after a change: %s', 'keka-core' ), implode( ', ', $old ) ), ...$notes ) : array(),
			'https://dash.cloudflare.com/',
			'Cloudflare',
			$old ? '' : implode( ' ', $notes )
		);
	}

	/**
	 * Visitors get the site's own pages. What stands in front of it, a network or the guard of the hosting, may answer with a page
	 * of its own ("One moment, please…"), and a network may keep that page for everybody.
	 *
	 * @return Result
	 */
	public static function visitors(): array {
		$ids   = array( (int) get_option( 'page_for_posts' ), Pages::id( 'collections' ), function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0 );
		$pages = array( home_url( '/' ), ...array_map( static fn( int $id ): string => $id > 0 ? (string) get_permalink( $id ) : '', $ids ) );
		$wrong = array();
		$notes = array();
		foreach ( array_unique( array_filter( $pages ) ) as $url ) {
			$path   = (string) wp_parse_url( $url, PHP_URL_PATH );
			$answer = wp_remote_get( $url, array( 'timeout' => 8 ) );
			if ( is_wp_error( $answer ) ) {
				/* translators: 1: address of a page, 2: error */
				$notes[] = sprintf( __( '%1$s could not be asked for from the server itself: %2$s', 'keka-core' ), $path, $answer->get_error_message() );
				continue;
			}
			if ( 200 === wp_remote_retrieve_response_code( $answer ) && str_contains( wp_remote_retrieve_body( $answer ), '/themes/' . get_template() . '/' ) ) {
				continue;
			}
			$wrong[] = $path;
			if ( 'HIT' === self::heading( $answer, 'cf-cache-status' ) ) {
				/* translators: 1: address of a page, 2: minutes */
				$notes[] = sprintf( __( '%1$s: Cloudflare has kept the wrong page for %2$d minutes.', 'keka-core' ), $path, (int) round( (int) self::heading( $answer, 'age' ) / 60 ) );
			}
		}
		if ( $wrong ) {
			$notes[] = __( 'Clear Cloudflare: Caching, Configuration, Purge Everything. So that it does not come back: Caching, Cache Rules, Edge TTL, "Use cache-control header if present, bypass cache if not".', 'keka-core' );
		}
		$answer = self::result(
			'visitors',
			__( 'visitors get the pages of the site', 'keka-core' ),
			/* translators: %s: addresses of pages */
			$wrong ? array( sprintf( __( 'visitors get a page that is not the site\'s: %s', 'keka-core' ), implode( ', ', $wrong ) ), ...$notes ) : array(),
			'https://dash.cloudflare.com/',
			'Cloudflare',
			$wrong ? '' : implode( ' ', $notes )
		);
		if ( $wrong ) {
			$answer['status'] = 'critical';
		}
		return $answer;
	}

	/**
	 * One answer.
	 *
	 * @param string   $test   Name of the test.
	 * @param string   $good   Its heading when all is well.
	 * @param string[] $wrong  What is not, '' dropped.
	 * @param string   $link   Where it is changed.
	 * @param string   $words  Words of the link.
	 * @param string   $detail A word on what was looked at.
	 * @return Result
	 */
	private static function result( string $test, string $good, array $wrong, string $link = '', string $words = '', string $detail = '' ): array {
		$wrong = array_values( array_filter( $wrong ) );
		return array(
			'label'       => 'KEKA: ' . ( $wrong ? $wrong[0] : $good ),
			'status'      => $wrong ? 'recommended' : 'good',
			'badge'       => array(
				'label' => 'KEKA',
				'color' => 'gray',
			),
			'description' => '<p>' . implode( '</p><p>', array_map( 'esc_html', array_filter( array( ...array_slice( $wrong, 1 ), $detail ) ) ) ) . '</p>',
			'actions'     => $wrong && '' !== $link ? sprintf( '<p><a href="%s">%s</a></p>', esc_url( $link ), esc_html( $words ) ) : '',
			'test'        => 'keka_' . $test,
		);
	}

	/**
	 * The theme and the plugin belong to each other, and to this PHP.
	 *
	 * @return Result
	 */
	public static function versions(): array {
		$php   = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
		$theme = self::theme();
		$pair  = '' === $theme ? '' : get_file_data( get_template_directory() . '/style.css', array( 'core' => 'KEKA Core' ) )['core'];
		return self::result(
			'versions',
			__( 'the theme and the plugin fit together', 'keka-core' ),
			array(
				'' === $theme ? __( 'the plugin works without its theme: pages show in a plain form', 'keka-core' ) : '',
				/* translators: 1: version of the plugin, 2: version the theme was made with */
				'' !== $theme && '' !== $pair && version_compare( VERSION, $pair, '<' ) ? sprintf( __( 'the plugin %1$s is older than the theme expects (%2$s): update KEKA Core', 'keka-core' ), VERSION, $pair ) : '',
				/* translators: 1: version of PHP, 2: the newest it was tried on */
				version_compare( $php, self::PHP[1], '>' ) ? sprintf( __( 'PHP %1$s is newer than the newest KEKA was tried on (%2$s)', 'keka-core' ), $php, self::PHP[1] ) : '',
			),
			admin_url( 'plugins.php' ),
			__( 'Plugins', 'keka-core' )
		);
	}

	/**
	 * A change reached the caches.
	 *
	 * @return Result
	 */
	public static function cache(): array {
		$last  = (array) get_option( Engine::STATE, array() );
		$error = is_scalar( $last['error'] ?? null ) ? (string) $last['error'] : '';
		return self::result(
			'cache',
			__( 'the last change reached the caches', 'keka-core' ),
			array( '' !== $error ? __( 'Cloudflare did not take the last clearing', 'keka-core' ) : '', $error ),
			admin_url( 'admin.php?page=keka-settings' ),
			__( 'KEKA → Settings', 'keka-core' ),
			self::cleared()
		);
	}

	/**
	 * Nothing published is left out of the pages that show it.
	 *
	 * @return Result
	 */
	public static function content(): array {
		$looks = self::published( Content::LOOK );
		$colls = self::published( Content::COLLECTION );
		return self::result(
			'content',
			__( 'every collection and every look has its place', 'keka-core' ),
			array(
				/* translators: 1: how many looks are published, 2: how many are shown */
				$looks > Content::LOOKS ? sprintf( __( '%1$d looks are published, the line-up shows the first %2$d', 'keka-core' ), $looks, Content::LOOKS ) : '',
				/* translators: 1: how many collections are published, 2: how many are shown */
				$colls > Content::COLLECTIONS ? sprintf( __( '%1$d collections are published, the Collections page shows the first %2$d', 'keka-core' ), $colls, Content::COLLECTIONS ) : '',
			),
			admin_url( 'edit.php?post_type=' . ( $looks > Content::LOOKS ? Content::LOOK : Content::COLLECTION ) ),
			__( 'Open the list', 'keka-core' )
		);
	}

	/**
	 * The list of the newsletter can be written to, and nothing waits outside it.
	 *
	 * @return Result
	 */
	public static function newsletter(): array {
		$ready = Subscribers::ready();
		$old   = get_option( Subscribers::OLD );
		return self::result(
			'newsletter',
			__( 'the list of the newsletter is in order', 'keka-core' ),
			array(
				$ready ? '' : __( 'the table of the newsletter could not be made: sign-ups are refused', 'keka-core' ),
				/* translators: %d: how many addresses */
				is_array( $old ) && $old ? sprintf( __( '%d addresses of the old list could not be moved; they are kept where they were', 'keka-core' ), count( $old ) ) : '',
			)
		);
	}

	/**
	 * An upload stays one file, and the image optimiser that alone works on photographs is there. Without copies and without it
	 * a photograph goes to every phone as heavy as it left the camera.
	 *
	 * @return Result
	 */
	public static function photographs(): array {
		$made = Images::made();
		return self::result(
			'photographs',
			__( 'an uploaded photograph stays one file', 'keka-core' ),
			array(
				/* translators: %s: names of image sizes */
				$made ? sprintf( __( 'another plugin makes copies of new photographs: %s', 'keka-core' ), implode( ', ', $made ) ) : '',
				defined( 'EWWW_IMAGE_OPTIMIZER_VERSION' ) ? '' : __( 'the image optimiser (EWWW) is off: a new photograph is shown as heavy as it was uploaded', 'keka-core' ),
			),
			admin_url( 'plugins.php' ),
			__( 'Plugins', 'keka-core' ),
			__( 'WordPress, the theme and the plugin make no copies and change nothing; what is done to a photograph is set in EWWW.', 'keka-core' )
		);
	}

	/**
	 * PHP has room for the compiled files of the site. Without it every page is compiled anew and takes several times longer.
	 *
	 * @return Result
	 */
	public static function memory(): array {
		$op = self::opcache();
		return self::result(
			'memory',
			__( 'PHP has room for the site', 'keka-core' ),
			array( $op && ( $op['full'] || 95 < $op['taken'] ) ? __( 'the memory of OPcache is full: pages are slower than they could be', 'keka-core' ) : '', $op && ( $op['full'] || 95 < $op['taken'] ) ? __( 'Ask the hosting to raise opcache.memory_consumption to 256 MB or more and opcache.max_accelerated_files to 20000.', 'keka-core' ) : '' ),
			'',
			'',
			'OPcache: ' . self::compiled() . '. ' . __( 'If that time is always only minutes ago, the hosting puts PHP to sleep between visits and the first page after a pause takes seconds: ask it to set opcache.file_cache or not to stop PHP.', 'keka-core' )
		);
	}

	/**
	 * An open shop has everything it needs.
	 *
	 * @return Result
	 */
	public static function shop(): array {
		$open = class_exists( 'WooCommerce' ) && Shop::open();
		$todo = $open ? array_values( array_column( array_filter( Ready::rows(), static fn( array $r ): bool => 'todo' === $r['state'] ), 'text' ) ) : array();
		return self::result(
			'shop',
			$open ? __( 'the open shop has everything it needs', 'keka-core' ) : __( 'the shop is closed for visitors', 'keka-core' ),
			$todo ? array( __( 'the shop is open, but not everything is ready', 'keka-core' ), ...$todo ) : array(),
			admin_url( 'admin.php?page=keka-settings' ),
			__( 'KEKA → Settings', 'keka-core' )
		);
	}
}
