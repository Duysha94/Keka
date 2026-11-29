<?php
/**
 * REST routes: the setup steps (administrators only) and the newsletter sign-up fallback.
 *
 * @package Keka\Core
 */

namespace Keka\Core\Setup;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under keka/v1.
 */
final class Rest {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Routes.
	 */
	public static function routes(): void {
		register_rest_route(
			'keka/v1',
			'/setup',
			array(
				'methods'             => 'POST',
				'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ),
				'args'                => array(
					'step'   => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => Importer::STEPS,
					),
					'offset' => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
				),
				'callback'            => static function ( \WP_REST_Request $request ): \WP_REST_Response {
					if ( function_exists( 'set_time_limit' ) ) {
						set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- one batch of media import.
					}
					return new \WP_REST_Response( ( new Importer() )->run( (string) $request['step'], (int) $request['offset'] ) );
				},
			)
		);
		register_rest_route(
			'keka/v1',
			'/subscribe',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'email'   => array(
						'type'     => 'string',
						'required' => true,
						'format'   => 'email',
					),
					'website' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => array( self::class, 'subscribe' ),
			)
		);
	}

	/**
	 * Newsletter sign-up when no newsletter plugin form is set: the address is kept and sent to the site e-mail.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @phpstan-param \WP_REST_Request<array<string, mixed>> $request
	 */
	public static function subscribe( \WP_REST_Request $request ): \WP_REST_Response {
		// A filled hidden field means a robot; answer as if all went well.
		if ( '' !== (string) $request['website'] ) {
			return new \WP_REST_Response( array( 'ok' => true ) );
		}
		$email = sanitize_email( (string) $request['email'] );
		if ( ! is_email( $email ) ) {
			return new \WP_REST_Response( array( 'ok' => false ), 400 );
		}
		$ip  = sanitize_text_field( wp_unslash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
		$key = 'keka_sub_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 5 ) {
			return new \WP_REST_Response( array( 'ok' => false ), 429 );
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		$list = (array) get_option( 'keka_subscribers', array() );
		if ( ! isset( $list[ $email ] ) ) {
			$list[ $email ] = gmdate( 'c' );
			update_option( 'keka_subscribers', $list, false );
			wp_mail(
				(string) get_option( 'admin_email' ),
				'KEKA newsletter: ' . $email,
				sprintf( "A new sign-up for the KEKA newsletter:\n\n%s\n\nAll sign-ups are kept under KEKA → Setup.", $email )
			);
		}
		return new \WP_REST_Response( array( 'ok' => true ) );
	}
}
