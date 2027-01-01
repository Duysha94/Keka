<?php
/**
 * REST routes: the setup steps (administrators only) and the newsletter sign-up fallback.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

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
	 * Newsletter sign-up from the site's own form (MailPoet list, or kept by the site).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @phpstan-param \WP_REST_Request<array<string, mixed>> $request
	 */
	public static function subscribe( \WP_REST_Request $request ): \WP_REST_Response {
		$state = \Keka\Core\Newsletter::sign_up( (string) $request['email'], (string) $request['website'] );
		$codes = array(
			'ok'    => 200,
			'email' => 400,
			'error' => 429,
		);
		return new \WP_REST_Response( array( 'ok' => 'ok' === $state ), $codes[ $state ] ?? 400 );
	}
}
