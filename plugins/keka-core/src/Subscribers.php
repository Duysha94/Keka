<?php
/**
 * The list of the newsletter: one row for one address, so that people who sign up at the same moment do not write over
 * each other. Versions up to 1.4.1 kept the whole list in one option.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Addresses kept by the site while no MailPoet list is chosen.
 */
final class Subscribers {

	/** The list of earlier versions: address => when it was left (ISO 8601). */
	public const OLD = 'keka_subscribers';

	private const MADE  = 'keka_subscribers_table';
	private const SHAPE = 1;
	private const BATCH = 500;

	/**
	 * The name of the table.
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'keka_subscribers';
	}

	/**
	 * The way an address is kept and compared: letters of any case are one mailbox.
	 *
	 * @param string $email Address.
	 */
	private static function same( string $email ): string {
		return strtolower( trim( $email ) );
	}

	/**
	 * The table is there and holds the list of earlier versions too. It can be asked as often as needed: with nothing
	 * to do it costs two options.
	 *
	 * @return bool Whether the table can be written to.
	 */
	public static function ready(): bool {
		if ( self::SHAPE !== (int) get_option( self::MADE ) && ! self::make() ) {
			return false;
		}
		$old = get_option( self::OLD );
		if ( is_array( $old ) ) {
			self::take_over( $old );
		}
		return true;
	}

	/**
	 * Make the table.
	 */
	private static function make(): bool {
		global $wpdb;
		$table = self::table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- the table's own name; one small table of the plugin's own.
		$made = $wpdb->query(
			"CREATE TABLE IF NOT EXISTS {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				email varchar(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
				signed_up datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY email (email)
			) {$wpdb->get_charset_collate()}"
		);
		// phpcs:enable
		if ( false === $made ) {
			return false;
		}
		update_option( self::MADE, self::SHAPE, true );
		return true;
	}

	/**
	 * Move the list of an earlier version into the table with its dates. What has been found in the table leaves the option,
	 * nothing else does; an address that is there already keeps the earlier of its two dates.
	 *
	 * @param array<array-key, mixed> $old Address => date.
	 */
	private static function take_over( array $old ): void {
		global $wpdb;
		$table = self::table();
		$rows  = array();
		$odd   = array();
		foreach ( $old as $key => $date ) {
			$email = self::same( (string) $key );
			$time  = is_scalar( $date ) ? strtotime( (string) $date ) : false;
			$when  = gmdate( 'Y-m-d H:i:s', $time ? $time : time() );
			if ( ! preg_match( '/^[\x21-\x7e]{3,254}$/', $email ) ) {
				$odd[ $key ] = $date; // Nothing a letter could be sent to, and nothing the table can hold.
			} elseif ( ! isset( $rows[ $email ] ) || $when < $rows[ $email ] ) {
				$rows[ $email ] = $when;
			}
		}
		$left = $rows;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- the table's own name and the placeholders are put in.
		foreach ( array_chunk( $rows, self::BATCH, true ) as $part ) {
			$values = array();
			foreach ( $part as $email => $when ) {
				array_push( $values, (string) $email, $when );
			}
			$wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (email, signed_up) VALUES " . implode( ',', array_fill( 0, count( $part ), '(%s,%s)' ) ) . ' ON DUPLICATE KEY UPDATE signed_up = LEAST(signed_up, VALUES(signed_up))', ...$values ) );
			$left = array_diff_key( $left, array_flip( $wpdb->get_col( $wpdb->prepare( "SELECT email FROM {$table} WHERE email IN (" . implode( ',', array_fill( 0, count( $part ), '%s' ) ) . ')', ...array_map( 'strval', array_keys( $part ) ) ) ) ) );
		}
		// phpcs:enable
		$left += $odd;
		if ( ! $left ) {
			delete_option( self::OLD );
		} elseif ( count( $left ) < count( $old ) ) {
			update_option( self::OLD, $left, false );
		}
	}

	/**
	 * Put an address on the list. The database itself sees to it that there is one row for one address.
	 *
	 * @param string $email Address, already checked.
	 * @return bool|null True: new on the list, false: was there, null: it could not be written down.
	 */
	public static function add( string $email ): ?bool {
		global $wpdb;
		if ( ! self::ready() ) {
			return null;
		}
		$table = self::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- the table's own name.
		$done = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (email, signed_up) VALUES (%s, %s)", self::same( $email ), gmdate( 'Y-m-d H:i:s' ) ) );
		return false === $done ? null : 0 < $done;
	}

	/**
	 * When an address was left.
	 *
	 * @param string $email Address.
	 * @return string ISO 8601, or '' when it is not on the list.
	 */
	public static function since( string $email ): string {
		global $wpdb;
		if ( ! self::ready() ) {
			return '';
		}
		$table = self::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- the table's own name.
		$when = $wpdb->get_var( $wpdb->prepare( "SELECT signed_up FROM {$table} WHERE email = %s", self::same( $email ) ) );
		return is_string( $when ) ? gmdate( 'c', (int) strtotime( $when . ' UTC' ) ) : '';
	}

	/**
	 * Take an address off the list.
	 *
	 * @param string $email Address.
	 * @return bool Whether it was there.
	 */
	public static function remove( string $email ): bool {
		global $wpdb;
		if ( ! self::ready() ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table.
		return 0 < (int) $wpdb->delete( self::table(), array( 'email' => self::same( $email ) ), '%s' );
	}

	/**
	 * How many addresses there are.
	 */
	public static function count(): int {
		global $wpdb;
		if ( ! self::ready() ) {
			return 0;
		}
		$table = self::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- the table's own name.
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * The list in parts, the earliest first.
	 *
	 * @param int $after Row after which to go on (0: from the start).
	 * @param int $limit How many.
	 * @return array<int, string> Row => address.
	 */
	public static function part( int $after = 0, int $limit = self::BATCH ): array {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		$table = self::table();
		$out   = array();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- the table's own name.
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, email FROM {$table} WHERE id > %d ORDER BY id LIMIT %d", $after, $limit ), ARRAY_A ) as $row ) {
			$out[ (int) $row['id'] ] = (string) $row['email'];
		}
		return $out;
	}
}
