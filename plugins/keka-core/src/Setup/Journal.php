<?php
/**
 * What the setup did, in words for the screen.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Setup;

defined( 'ABSPATH' ) || exit;

/**
 * Messages of one run, shared by everything that takes part in it.
 */
final class Journal {

	/**
	 * Messages.
	 *
	 * @var list<string>
	 */
	private array $lines = array();

	/**
	 * Add one.
	 *
	 * @param string $line Message.
	 */
	public function add( string $line ): void {
		$this->lines[] = $line;
	}

	/**
	 * All of them.
	 *
	 * @return list<string>
	 */
	public function lines(): array {
		return $this->lines;
	}
}
