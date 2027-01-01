<?php
/**
 * The kinds of fields a block can have.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * A kind of field: what WordPress keeps for it, and what a template can count on.
 */
enum Field: string {

	case Text       = 'text';
	case Textarea   = 'textarea';
	case Url        = 'url';
	case Number     = 'number';
	case Image      = 'image';
	case Images     = 'images';
	case Collection = 'collection';
	case Products   = 'products';
	case Toggle     = 'toggle';
	case Rows       = 'rows';

	/**
	 * Type of the block attribute.
	 */
	public function attribute(): string {
		return match ( $this ) {
			self::Number, self::Image, self::Collection => 'integer',
			self::Images => 'array',
			self::Toggle => 'boolean',
			default => 'string',
		};
	}

	/**
	 * Type a template gets, as written in its heading.
	 */
	public function type(): string {
		return match ( $this ) {
			self::Number, self::Image, self::Collection => 'int',
			self::Images => 'list<int>',
			self::Toggle => 'bool',
			default => 'string',
		};
	}

	/**
	 * Any value, whoever wrote it, as the type of this field; what makes no sense becomes the default.
	 *
	 * @param mixed                     $value    Value.
	 * @param string|int|bool|list<int> $fallback Default of the field.
	 * @return string|int|bool|list<int>
	 */
	public function clean( mixed $value, string|int|bool|array $fallback ): string|int|bool|array {
		return match ( $this ) {
			self::Number, self::Image, self::Collection => is_numeric( $value ) ? (int) $value : $fallback,
			self::Images => is_array( $value ) ? array_values( array_filter( array_map( static fn( mixed $id ): int => is_numeric( $id ) ? (int) $id : 0, $value ), static fn( int $id ): bool => $id > 0 ) ) : $fallback,
			self::Toggle => is_bool( $value ) ? $value : ( is_scalar( $value ) ? filter_var( $value, FILTER_VALIDATE_BOOLEAN ) : $fallback ),
			default => is_scalar( $value ) ? (string) $value : $fallback,
		};
	}
}
