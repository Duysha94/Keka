<?php
/**
 * What has to be drawn again after a change: some addresses, or every page.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * A set of addresses. Each address is kept once; "every page" swallows the rest.
 */
final class Scope {

	/**
	 * More addresses than this are not worth naming one by one: every page is refreshed instead.
	 */
	public const LIMIT = 500;

	/**
	 * Addresses, as keys.
	 *
	 * @var array<string, true>
	 */
	private array $urls = array();

	/**
	 * Every page.
	 *
	 * @var bool
	 */
	private bool $all = false;

	/**
	 * Prices, stock or the state of the shop changed: no copy may outlive the change.
	 *
	 * @var bool
	 */
	private bool $strict = false;

	/**
	 * Every page of the site.
	 */
	public static function everything(): self {
		$scope      = new self();
		$scope->all = true;
		return $scope;
	}

	/**
	 * These addresses.
	 *
	 * @param array<mixed> $urls Addresses; whatever is not an address of this site is left out.
	 */
	public static function of( array $urls ): self {
		$scope = new self();
		foreach ( $urls as $url ) {
			$scope->add( $url );
		}
		return $scope;
	}

	/**
	 * Add one address. Addresses with a query are never kept by a page cache, so they are not needed here.
	 *
	 * @param mixed $url Address.
	 */
	public function add( mixed $url ): self {
		if ( $this->all || ! is_string( $url ) || '' === $url ) {
			return $this;
		}
		$url  = (string) strtok( $url, '#' );
		$home = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( str_contains( $url, '?' ) || wp_parse_url( $url, PHP_URL_HOST ) !== $home ) {
			return $this;
		}
		$this->urls[ $url ] = true;
		if ( count( $this->urls ) > self::LIMIT ) {
			$this->all  = true;
			$this->urls = array();
		}
		return $this;
	}

	/**
	 * Add everything another set holds.
	 *
	 * @param self $other Another set.
	 */
	public function join( self $other ): self {
		$this->strict = $this->strict || $other->strict;
		if ( $other->all ) {
			$this->all  = true;
			$this->urls = array();
		}
		foreach ( $other->urls() as $url ) {
			$this->add( $url );
		}
		return $this;
	}

	/**
	 * Mark the change as one of prices, stock or the state of the shop.
	 */
	public function strictly(): self {
		$this->strict = true;
		return $this;
	}

	/**
	 * Nothing to do.
	 */
	public function is_empty(): bool {
		return ! $this->all && ! $this->urls;
	}

	/**
	 * Every page.
	 */
	public function is_all(): bool {
		return $this->all;
	}

	/**
	 * Prices, stock or the state of the shop.
	 */
	public function is_strict(): bool {
		return $this->strict;
	}

	/**
	 * The addresses.
	 *
	 * @return list<string>
	 */
	public function urls(): array {
		return array_keys( $this->urls );
	}

	/**
	 * For keeping between requests.
	 *
	 * @return array{all: bool, strict: bool, urls: list<string>}
	 */
	public function to_array(): array {
		return array(
			'all'    => $this->all,
			'strict' => $this->strict,
			'urls'   => $this->urls(),
		);
	}

	/**
	 * Back from what was kept.
	 *
	 * @param mixed $data What to_array() gave.
	 */
	public static function from_array( mixed $data ): self {
		$data  = is_array( $data ) ? $data : array();
		$scope = empty( $data['all'] ) ? self::of( (array) ( $data['urls'] ?? array() ) ) : self::everything();
		return empty( $data['strict'] ) ? $scope : $scope->strictly();
	}
}
