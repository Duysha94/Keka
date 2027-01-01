<?php
/**
 * A place that keeps ready pages: the page cache of the site, or the network in front of it.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * One keeper of pages.
 */
interface Store {

	/**
	 * It is there and can be asked.
	 */
	public function ready(): bool;

	/**
	 * Forget these pages.
	 *
	 * @param Scope $scope What to forget.
	 * @return string Empty when done; otherwise what went wrong, in plain words and without any keys.
	 */
	public function forget( Scope $scope ): string;
}
