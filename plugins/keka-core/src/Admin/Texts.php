<?php
/**
 * KEKA → Texts: every word the theme shows by itself (buttons, captions, notes), editable.
 * The theme lists them (filter keka_texts_registry); this screen stores only what was changed.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Texts screen.
 */
final class Texts {

	public const OPTION = 'keka_texts';
	public const PAGE   = 'keka-texts';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_action( 'admin_init', array( self::class, 'register_setting' ) );
	}

	/**
	 * Menu entry under KEKA.
	 */
	public static function menu(): void {
		add_submenu_page( Setup::PAGE, __( 'KEKA texts', 'keka-core' ), __( 'Texts', 'keka-core' ), 'manage_options', self::PAGE, array( self::class, 'render' ) );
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
				'default'           => array(),
			)
		);
	}

	/**
	 * The theme's texts: group => key => [label, default, kind].
	 *
	 * @return array<string, array<string, array<int, string>>>
	 */
	public static function registry(): array {
		/**
		 * Texts the active theme shows by itself.
		 *
		 * @param array<string, array<string, array<int, string>>> $texts Group => key => [label, default, 'line'|'text'].
		 */
		return (array) apply_filters( 'keka_texts_registry', array() );
	}

	/**
	 * Keep only known keys whose wording differs from the default.
	 *
	 * @param mixed $in Submitted values.
	 * @return array<string, string>
	 */
	public static function sanitize( mixed $in ): array {
		$out = array();
		if ( ! is_array( $in ) ) {
			return $out;
		}
		foreach ( self::registry() as $group ) {
			foreach ( (array) $group as $key => $text ) {
				if ( ! isset( $in[ $key ] ) ) {
					continue;
				}
				$value = 'text' === ( $text[2] ?? 'line' ) ? sanitize_textarea_field( (string) $in[ $key ] ) : sanitize_text_field( (string) $in[ $key ] );
				if ( '' !== trim( $value ) && (string) ( $text[1] ?? '' ) !== $value ) {
					$out[ (string) $key ] = $value;
				}
			}
		}
		return $out;
	}

	/**
	 * The screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$saved    = (array) get_option( self::OPTION, array() );
		$registry = self::registry();
		?>
		<div class="wrap keka-admin">
			<h1><?php esc_html_e( 'KEKA texts', 'keka-core' ); ?></h1>
			<p class="description"><?php esc_html_e( 'The words the site shows by itself: buttons, captions and notes. Page texts and photographs are edited on the pages themselves. An empty field brings back the original wording.', 'keka-core' ); ?></p>
			<?php if ( ! $registry ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Activate the KEKA theme to edit its texts.', 'keka-core' ); ?></p></div>
			<?php else : ?>
				<form method="post" action="options.php">
					<?php settings_fields( self::PAGE ); ?>
					<?php foreach ( $registry as $group => $texts ) : ?>
						<h2><?php echo esc_html( (string) $group ); ?></h2>
						<table class="form-table" role="presentation">
							<?php
							foreach ( (array) $texts as $key => $text ) :
								$id    = 'keka-t-' . sanitize_key( (string) $key );
								$name  = self::OPTION . '[' . $key . ']';
								$value = (string) ( $saved[ $key ] ?? '' );
								?>
								<tr>
									<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( (string) $text[0] ); ?></label></th>
									<td>
										<?php if ( 'text' === ( $text[2] ?? 'line' ) ) : ?>
											<textarea id="<?php echo esc_attr( $id ); ?>" class="large-text" rows="3" name="<?php echo esc_attr( $name ); ?>" placeholder="<?php echo esc_attr( (string) $text[1] ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
										<?php else : ?>
											<input id="<?php echo esc_attr( $id ); ?>" class="regular-text" type="text" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( (string) $text[1] ); ?>">
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</table>
					<?php endforeach; ?>
					<?php submit_button(); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
