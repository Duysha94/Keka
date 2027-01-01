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

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Newsletter.
 */
final class Newsletter {

	/**
	 * Hooks: the form sent without a script, and WordPress's own export and erasure of personal data.
	 */
	public static function register(): void {
		add_action( 'admin_post_keka_subscribe', array( self::class, 'post' ) );
		add_action( 'admin_post_nopriv_keka_subscribe', array( self::class, 'post' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'eraser' ) );
	}

	/**
	 * One sign-up as it comes from the page: checked, counted (five an hour from one address), taken.
	 *
	 * @param string $email   What was written.
	 * @param string $website The hidden field; only robots fill it.
	 * @return string ok, email (not an address) or error (too many).
	 */
	public static function sign_up( string $email, string $website ): string {
		// A filled hidden field means a robot; answer as if all went well.
		if ( '' !== $website ) {
			return 'ok';
		}
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) || 254 < strlen( $email ) ) {
			return 'email';
		}
		if ( ! self::turn( 'keka_sub_' . md5( Visitor::ip() ), 5 ) ) {
			return 'error';
		}
		return self::subscribe( $email ) ? 'ok' : 'error';
	}

	/**
	 * Count something that may happen only so many times an hour. With a lasting object cache (Redis) the counting is done
	 * there in one step, so requests that come together are all counted.
	 *
	 * @param string $key   What is counted.
	 * @param int    $limit How many times an hour.
	 * @return int Which time it is, 0 when it is one too many.
	 */
	private static function turn( string $key, int $limit ): int {
		if ( wp_using_ext_object_cache() ) {
			wp_cache_add( $key, 0, 'keka', HOUR_IN_SECONDS );
			$n = wp_cache_incr( $key, 1, 'keka' );
			if ( is_int( $n ) ) {
				return $n <= $limit ? $n : 0;
			}
		}
		$now  = time();
		$seen = get_transient( $key );
		$n    = is_array( $seen ) ? (int) ( $seen['n'] ?? 0 ) : 0;
		$till = $n ? (int) ( $seen['till'] ?? 0 ) : $now + HOUR_IN_SECONDS;
		if ( $n >= $limit ) {
			return 0;
		}
		set_transient(
			$key,
			array(
				'n'    => $n + 1,
				'till' => $till,
			),
			max( 1, $till - $now )
		);
		return $n + 1;
	}

	/**
	 * The form sent without a script: take the address and go back to the page it came from, to the form, with the
	 * answer in the address of the page (the theme shows it).
	 */
	public static function post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- open to everyone and kept on cached pages, where a key would be stale; limited by address and a hidden field.
		$state = self::sign_up(
			sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['website'] ?? '' ) )
		);
		$back  = sanitize_html_class( sanitize_text_field( wp_unslash( $_POST['back'] ?? '' ) ) );
		// phpcs:enable
		$from = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'signup', $state, remove_query_arg( 'signup', $from ? $from : home_url( '/' ) ) ) . ( '' !== $back ? '#' . $back : '' ), 303 );
		exit;
	}

	/**
	 * Tools → Export personal data knows the addresses kept by the site.
	 *
	 * @param array<string, array<string, mixed>> $known Exporters.
	 * @return array<string, array<string, mixed>>
	 */
	public static function exporter( array $known ): array {
		$known['keka-newsletter'] = array(
			'exporter_friendly_name' => __( 'KEKA newsletter', 'keka-core' ),
			'callback'               => static function ( string $email ): array {
				$since = Subscribers::since( $email );
				$data  = array();
				if ( '' !== $since ) {
					$data[] = array(
						'group_id'    => 'keka-newsletter',
						'group_label' => __( 'Newsletter', 'keka-core' ),
						'item_id'     => 'keka-newsletter',
						'data'        => array(
							array(
								'name'  => __( 'Email', 'keka-core' ),
								'value' => $email,
							),
							array(
								'name'  => __( 'Signed up', 'keka-core' ),
								'value' => $since,
							),
						),
					);
				}
				return array(
					'data' => $data,
					'done' => true,
				);
			},
		);
		return $known;
	}

	/**
	 * Tools → Erase personal data removes the address from the site's own list.
	 *
	 * @param array<string, array<string, mixed>> $known Erasers.
	 * @return array<string, array<string, mixed>>
	 */
	public static function eraser( array $known ): array {
		$known['keka-newsletter'] = array(
			'eraser_friendly_name' => __( 'KEKA newsletter', 'keka-core' ),
			'callback'             => static function ( string $email ): array {
				return array(
					'items_removed'  => Subscribers::remove( $email ),
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		);
		return $known;
	}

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
	 * People who sign up go to a list of MailPoet.
	 */
	public static function to_mailpoet(): bool {
		return 0 < (int) Settings::get( 'mailpoet_list', 0 ) && null !== self::mailpoet();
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
	 * The address is on the MailPoet list.
	 *
	 * @param object $api     MailPoet API.
	 * @param string $email   Address.
	 * @param int    $list_id List.
	 */
	private static function on_list( object $api, string $email, int $list_id ): bool {
		if ( ! method_exists( $api, 'getSubscriber' ) ) {
			return false;
		}
		try {
			$subscriber = (array) $api->getSubscriber( $email );
		} catch ( \Throwable $e ) {
			return false;
		}
		foreach ( (array) ( $subscriber['subscriptions'] ?? array() ) as $sub ) {
			if ( is_array( $sub ) && (int) ( $sub['segment_id'] ?? 0 ) === $list_id && 'subscribed' === ( $sub['status'] ?? '' ) ) {
				return true;
			}
		}
		return false;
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
				// Already a subscriber, or added but MailPoet could not send its letter: what counts is the list.
				try {
					if ( method_exists( $api, 'subscribeToLists' ) && ! self::on_list( $api, $email, $list ) ) {
						$api->subscribeToLists( $email, array( $list ) );
					}
				} catch ( \Throwable $e2 ) {
					unset( $e2 );
				}
				if ( self::on_list( $api, $email, $list ) ) {
					return true;
				}
			}
		}
		$new = Subscribers::add( $email );
		if ( $new ) {
			self::tell( $email );
		}
		return null !== $new;
	}

	/** Letters about sign-ups an hour: a robot with many addresses must not fill the owner's mailbox. */
	private const LETTERS = 30;

	/**
	 * Tell the owner about a new address.
	 *
	 * @param string $email Address.
	 */
	private static function tell( string $email ): void {
		$n = self::turn( 'keka_sub_letters', self::LETTERS );
		if ( ! $n ) {
			return;
		}
		$text = sprintf( "A new sign-up for the KEKA newsletter:\n\n%s\n\nAll sign-ups are listed under KEKA → Setup.", $email );
		if ( self::LETTERS === $n ) {
			$text .= "\n\n" . sprintf( 'This is letter %d within an hour. The next sign-ups of this hour come without a letter; they are on the list.', $n );
		}
		wp_mail( (string) get_option( 'admin_email' ), 'KEKA newsletter: ' . $email, $text );
	}
}
