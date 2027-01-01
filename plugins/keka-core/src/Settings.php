<?php
/**
 * Site settings: the shop switch, the opening film, the opening curtain, the newsletter form, social links.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

defined( 'ABSPATH' ) || exit;

/**
 * The KEKA → Settings screen and the stored values.
 */
final class Settings {

	public const OPTION = 'keka_settings';
	public const PAGE   = 'keka-settings';

	/**
	 * Defaults for every setting.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'shop_open'      => false,
			'curtain'        => true,
			'film_desktop'   => 0,
			'film_mobile'    => 0,
			'poster_desktop' => 0,
			'poster_mobile'  => 0,
			'newsletter'     => '',
			'mailpoet_list'  => 0,
			'instagram'      => 'https://www.instagram.com/keka_fashion/',
			'facebook'       => 'https://www.facebook.com/kekabrand',
		);
	}

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'register_setting' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
	}

	/**
	 * One setting.
	 *
	 * @param string $key      Key.
	 * @param mixed  $fallback Value when unset.
	 * @return mixed
	 */
	public static function get( string $key, mixed $fallback = null ): mixed {
		$all = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return $all[ $key ] ?? $fallback;
	}

	/**
	 * Store several settings at once (used by the setup).
	 *
	 * @param array<string, mixed> $values Values.
	 */
	public static function update( array $values ): void {
		$all = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		update_option( self::OPTION, self::sanitize( array_merge( $all, $values ) ) );
	}

	/**
	 * Settings API registration.
	 */
	public static function register_setting(): void {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Clean every value on the way in.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( mixed $input ): array {
		$in             = is_array( $input ) ? $input : array();
		$out            = self::defaults();
		$out['curtain'] = ! empty( $in['curtain'] );
		// The shop switch is WooCommerce's site visibility; only the settings form changes it.
		if ( isset( $in['shop_form'] ) && class_exists( 'WooCommerce' ) ) {
			Shop::set_open( ! empty( $in['shop_open'] ) );
		}
		$out['shop_open'] = Shop::open();
		foreach ( array( 'film_desktop', 'film_mobile', 'poster_desktop', 'poster_mobile' ) as $key ) {
			$out[ $key ] = absint( $in[ $key ] ?? 0 );
		}
		$out['newsletter']    = sanitize_text_field( (string) ( $in['newsletter'] ?? '' ) );
		$out['mailpoet_list'] = absint( $in['mailpoet_list'] ?? 0 );
		foreach ( array( 'instagram', 'facebook' ) as $key ) {
			$out[ $key ] = esc_url_raw( (string) ( $in[ $key ] ?? '' ) );
		}
		return $out;
	}

	/**
	 * The KEKA menu: Setup first, Settings second.
	 */
	public static function menu(): void {
		add_menu_page( __( 'KEKA', 'keka-core' ), __( 'KEKA', 'keka-core' ), 'manage_options', Admin\Setup::PAGE, array( Admin\Setup::class, 'render' ), 'dashicons-star-empty', 3 );
		add_submenu_page( Admin\Setup::PAGE, __( 'KEKA setup', 'keka-core' ), __( 'Setup', 'keka-core' ), 'manage_options', Admin\Setup::PAGE, array( Admin\Setup::class, 'render' ) );
		$hook = add_submenu_page( Admin\Setup::PAGE, __( 'KEKA settings', 'keka-core' ), __( 'Settings', 'keka-core' ), 'manage_options', self::PAGE, array( self::class, 'render' ) );
		add_action( 'admin_print_scripts-' . $hook, array( Admin\Fields::class, 'enqueue' ) );
	}

	/**
	 * The settings screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$v    = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$name = static fn( string $key ): string => self::OPTION . '[' . $key . ']';
		?>
		<div class="wrap keka-admin">
			<h1><?php esc_html_e( 'KEKA settings', 'keka-core' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<h2><?php esc_html_e( 'Shop', 'keka-core' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Shop is open', 'keka-core' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name( 'shop_form' ) ); ?>" value="1">
							<label><input type="checkbox" name="<?php echo esc_attr( $name( 'shop_open' ) ); ?>" value="1" <?php checked( Shop::open() ); ?><?php disabled( ! class_exists( 'WooCommerce' ) ); ?>> <?php esc_html_e( 'Show the shop, prices and the bag to every visitor', 'keka-core' ); ?></label>
							<p class="description"><?php esc_html_e( 'This is WooCommerce\'s own switch (WooCommerce → Settings → Site visibility). While it is off, visitors see the Coming soon page on every shop page, and no prices or bag anywhere. You and the shop managers see everything, so the shop can be filled and checked before it opens. The text of the Coming soon page is edited like any page: Pages → Coming soon.', 'keka-core' ); ?></p>
							<?php Admin\Ready::render(); ?>
						</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Opening of the home page', 'keka-core' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Opening curtain', 'keka-core' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name( 'curtain' ) ); ?>" value="1" <?php checked( $v['curtain'] ); ?>> <?php esc_html_e( 'The KEKA logo draws itself, once per visit, while the film gets ready', 'keka-core' ); ?></label></td>
					</tr>
					<?php
					$media = array(
						'film_desktop'   => array( __( 'Film, horizontal (computer, tablet lying)', 'keka-core' ), 'video' ),
						'film_mobile'    => array( __( 'Film, vertical (phone, tablet standing)', 'keka-core' ), 'video' ),
						'poster_desktop' => array( __( 'Still for the horizontal film', 'keka-core' ), 'image' ),
						'poster_mobile'  => array( __( 'Still for the vertical film', 'keka-core' ), 'image' ),
					);
					foreach ( $media as $key => [ $label, $type ] ) :
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><?php Admin\Fields::media( $name( $key ), (int) $v[ $key ], $type ); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
				<h2><?php esc_html_e( 'Newsletter and links', 'keka-core' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="keka-newsletter"><?php esc_html_e( 'Newsletter form shortcode', 'keka-core' ); ?></label></th>
						<td><input id="keka-newsletter" class="regular-text code" type="text" name="<?php echo esc_attr( $name( 'newsletter' ) ); ?>" value="<?php echo esc_attr( $v['newsletter'] ); ?>" placeholder="[mc4wp_form id=&quot;123&quot;]">
							<p class="description"><?php esc_html_e( 'Leave empty to use the site\'s own sign-up field (recommended). A shortcode puts another plugin\'s form in its place.', 'keka-core' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="keka-mailpoet"><?php esc_html_e( 'MailPoet list', 'keka-core' ); ?></label></th>
						<td>
							<?php $lists = Newsletter::lists(); ?>
							<select id="keka-mailpoet" name="<?php echo esc_attr( $name( 'mailpoet_list' ) ); ?>"<?php disabled( ! $lists ); ?>>
								<option value="0"><?php esc_html_e( '— Keep sign-ups on the site —', 'keka-core' ); ?></option>
								<?php foreach ( $lists as $list_id => $list_name ) : ?>
									<option value="<?php echo esc_attr( (string) $list_id ); ?>" <?php selected( (int) $v['mailpoet_list'], $list_id ); ?>><?php echo esc_html( $list_name ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Sign-ups from the site\'s field go to this MailPoet list; MailPoet sends them its confirmation letter. Without a list they are listed in KEKA → Setup.', 'keka-core' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="keka-instagram">Instagram</label></th>
						<td><input id="keka-instagram" class="regular-text" type="url" name="<?php echo esc_attr( $name( 'instagram' ) ); ?>" value="<?php echo esc_attr( $v['instagram'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="keka-facebook">Facebook</label></th>
						<td><input id="keka-facebook" class="regular-text" type="url" name="<?php echo esc_attr( $name( 'facebook' ) ); ?>" value="<?php echo esc_attr( $v['facebook'] ); ?>"></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
