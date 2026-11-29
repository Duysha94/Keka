<?php
/**
 * Newsletter sign-ups from the site's own form.
 *
 * With MailPoet, an address goes to the chosen MailPoet list and MailPoet sends its confirmation letter
 * (the owner then writes to the list from MailPoet). Without MailPoet, addresses are kept and listed in
 * KEKA → Setup, and the site e-mail is told of each new one.
 *
 * @package Keka\Core
 */

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Newsletter.
 */
final class Newsletter {

	/**
	 * MailPoet's API, when MailPoet is active.
	 *
	 * @return object|null
	 */
	private static function mailpoet(): ?object {
		if ( ! class_exists( '\MailPoet\API\API' ) ) {
			return null;
		}
		try {
			return \MailPoet\API\API::MP( 'v1' );
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * MailPoet lists people can sign up to: id => name.
	 *
	 * @return array<int, string>
	 */
	public static function lists(): array {
		$api = self::mailpoet();
		if ( ! $api || ! method_exists( $api, 'getLists' ) ) {
			return array();
		}
		$out = array();
		try {
			foreach ( (array) $api->getLists() as $list ) {
				if ( is_array( $list ) && 'default' === ( $list['type'] ?? '' ) && empty( $list['deleted_at'] ) ) {
					$out[ (int) $list['id'] ] = (string) $list['name'];
				}
			}
		} catch ( \Throwable $e ) {
			return array();
		}
		return $out;
	}

	/**
	 * The first ordinary MailPoet list (MailPoet makes "Newsletter mailing list" itself).
	 */
	public static function default_list(): int {
		$lists = self::lists();
		return $lists ? (int) array_key_first( $lists ) : 0;
	}

	/**
	 * Sign an address up.
	 *
	 * @param string $email Address, already checked.
	 * @return bool Whether it was taken.
	 */
	public static function subscribe( string $email ): bool {
		$list = (int) Settings::get( 'mailpoet_list', 0 );
		$api  = self::mailpoet();
		if ( $api && $list && method_exists( $api, 'addSubscriber' ) ) {
			try {
				$api->addSubscriber( array( 'email' => $email ), array( $list ) );
				return true;
			} catch ( \Throwable $e ) {
				// Already a subscriber: put them on the list (MailPoet keeps their confirmation state).
				try {
					if ( method_exists( $api, 'subscribeToLists' ) ) {
						$api->subscribeToLists( $email, array( $list ) );
					}
					return true;
				} catch ( \Throwable $e2 ) {
					// Fall back to the site's own list below.
					unset( $e2 );
				}
			}
		}
		$all = (array) get_option( 'keka_subscribers', array() );
		if ( ! isset( $all[ $email ] ) ) {
			$all[ $email ] = gmdate( 'c' );
			update_option( 'keka_subscribers', $all, false );
			wp_mail(
				(string) get_option( 'admin_email' ),
				'KEKA newsletter: ' . $email,
				sprintf( "A new sign-up for the KEKA newsletter:\n\n%s\n\nAll sign-ups are listed under KEKA → Setup.", $email )
			);
		}
		return true;
	}
}
