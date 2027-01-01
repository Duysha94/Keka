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
		if ( ! is_email( $email ) ) {
			return 'email';
		}
		$key = 'keka_sub_' . md5( Visitor::ip() );
		$n   = (int) get_transient( $key );
		if ( $n >= 5 ) {
			return 'error';
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		self::subscribe( $email );
		return 'ok';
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
		$back  = sanitize_html_class( wp_unslash( $_POST['back'] ?? '' ) );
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
				$all  = (array) get_option( 'keka_subscribers', array() );
				$data = array();
				if ( isset( $all[ $email ] ) ) {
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
								'value' => (string) $all[ $email ],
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
				$all   = (array) get_option( 'keka_subscribers', array() );
				$there = isset( $all[ $email ] );
				if ( $there ) {
					unset( $all[ $email ] );
					update_option( 'keka_subscribers', $all, false );
				}
				return array(
					'items_removed'  => $there,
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
