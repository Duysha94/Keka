<?php
/**
 * KEKA → Setup: what is in place, a button to bring in the rest, and the newsletter sign-ups.
 *
 * @package Keka\Core
 */

namespace Keka\Core\Admin;

use Keka\Core\Setup\Importer;
use function Keka\Core\url;
use const Keka\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * The setup screen.
 */
final class Setup {

	public const PAGE = 'keka';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_keka_restore_about', array( self::class, 'restore_about' ) );
		add_action( 'admin_post_keka_restore_reading', array( self::class, 'restore_reading' ) );
	}

	/**
	 * Script for the setup screen.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( string $hook ): void {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'keka-admin', url( 'assets/admin.css' ), array(), VERSION );
		wp_enqueue_script( 'keka-setup', url( 'assets/setup.js' ), array( 'wp-api-fetch' ), VERSION, true );
	}

	/**
	 * Step names for people.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	private static function steps(): array {
		return array(
			'film'        => array( __( 'Film of the home page', 'keka-core' ), __( 'The line-up film, horizontal and vertical, into the media library and KEKA → Settings.', 'keka-core' ) ),
			'collections' => array( __( 'Collections', 'keka-core' ), __( 'TRACE, Tudor and the lookbooks with their photographs. Photographs already in the media library are reused.', 'keka-core' ) ),
			'products'    => array( __( 'Shop pieces', 'keka-core' ), __( '16 pieces in sizes XS–XL with sample prices, while the shop stays closed to visitors.', 'keka-core' ) ),
			'looks'       => array( __( 'Line-up', 'keka-core' ), __( 'Eight looks with their cut-outs and pieces.', 'keka-core' ) ),
			'news'        => array( __( 'News', 'keka-core' ), __( 'The four runway stories; stories already on the site are left as they are.', 'keka-core' ) ),
			'pages'       => array( __( 'Pages', 'keka-core' ), __( 'Home and About from KEKA blocks; Home becomes the front page. The previous About content is kept.', 'keka-core' ) ),
			'menus'       => array( __( 'Menus', 'keka-core' ), __( 'Main and footer menu of the KEKA theme, if their places are empty.', 'keka-core' ) ),
		);
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$status = ( new Importer() )->status();
		$theme  = 'keka' === get_template();
		?>
		<div class="wrap keka-admin">
			<h1><?php esc_html_e( 'KEKA setup', 'keka-core' ); ?></h1>
			<p class="keka-note"><?php esc_html_e( 'Make a full backup of the site first (files and database). The setup only adds: nothing is deleted, and content already on the site is kept. You can run it again at any time; it continues where it stopped.', 'keka-core' ); ?></p>
			<?php if ( ! $theme ) : ?>
				<p class="keka-note"><?php esc_html_e( 'The KEKA theme is not active yet. Content can be brought in now; the menus step waits for the theme.', 'keka-core' ); ?></p>
			<?php endif; ?>
			<table class="keka-steps">
				<thead><tr><th><?php esc_html_e( 'Step', 'keka-core' ); ?></th><th><?php esc_html_e( 'What it does', 'keka-core' ); ?></th><th><?php esc_html_e( 'In place', 'keka-core' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php
				foreach ( self::steps() as $step => [ $name, $what ] ) :
					[ $have, $want ] = $status[ $step ];
					$ok              = $have >= $want;
					?>
					<tr data-step="<?php echo esc_attr( $step ); ?>">
						<td><strong><?php echo esc_html( $name ); ?></strong></td>
						<td><?php echo esc_html( $what ); ?></td>
						<td><span class="keka-state <?php echo $ok ? 'ok' : 'todo'; ?>"><?php echo esc_html( $have . ' / ' . $want ); ?></span></td>
						<td><button type="button" class="button keka-run-one" data-step="<?php echo esc_attr( $step ); ?>"><?php esc_html_e( 'Run', 'keka-core' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p><button type="button" class="button button-primary button-hero keka-run-all"><?php esc_html_e( 'Run all steps', 'keka-core' ); ?></button></p>
			<pre class="keka-log" aria-live="polite" hidden></pre>

			<?php if ( get_post_meta( (int) self::about_id(), '_keka_old_content', true ) ) : ?>
				<h2><?php esc_html_e( 'Previous About page', 'keka-core' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'keka_restore_about' ); ?>
					<input type="hidden" name="action" value="keka_restore_about">
					<p><?php esc_html_e( 'The About page was switched to KEKA blocks. Its previous content and page-builder data are kept and can be put back.', 'keka-core' ); ?></p>
					<?php submit_button( __( 'Restore the previous About page', 'keka-core' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php $prev = get_option( 'keka_previous_reading' ); ?>
			<?php if ( is_array( $prev ) ) : ?>
				<h2><?php esc_html_e( 'Previous front page', 'keka-core' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'keka_restore_reading' ); ?>
					<input type="hidden" name="action" value="keka_restore_reading">
					<p>
						<?php
						$front = (int) ( $prev['page_on_front'] ?? 0 );
						$posts = (int) ( $prev['page_for_posts'] ?? 0 );
						printf(
							/* translators: 1: previous front page, 2: previous posts page */
							esc_html__( 'Before the setup the front page was %1$s and the posts page was %2$s. Nothing was deleted; this puts both back.', 'keka-core' ),
							'<strong>' . esc_html( 'page' === ( $prev['show_on_front'] ?? '' ) && $front ? get_the_title( $front ) : __( 'the latest posts', 'keka-core' ) ) . '</strong>',
							'<strong>' . esc_html( $posts ? get_the_title( $posts ) : __( 'not set', 'keka-core' ) ) . '</strong>'
						);
						?>
					</p>
					<?php submit_button( __( 'Restore the previous front page', 'keka-core' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php $subs = (array) get_option( 'keka_subscribers', array() ); ?>
			<?php if ( $subs ) : ?>
				<h2><?php esc_html_e( 'Newsletter sign-ups', 'keka-core' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Addresses left through the site form while no newsletter plugin form is set.', 'keka-core' ); ?></p>
				<textarea class="large-text code" rows="6" readonly><?php echo esc_textarea( implode( "\n", array_keys( $subs ) ) ); ?></textarea>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The About page made by the setup.
	 */
	private static function about_id(): int {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'meta_key'       => '_keka_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin screen only.
				'meta_value'     => 'about', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- admin screen only.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Put the front page and the posts page back as they were before the setup.
	 */
	public static function restore_reading(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'keka-core' ), 403 );
		}
		check_admin_referer( 'keka_restore_reading' );
		$prev = get_option( 'keka_previous_reading' );
		if ( is_array( $prev ) ) {
			update_option( 'show_on_front', 'page' === ( $prev['show_on_front'] ?? '' ) ? 'page' : 'posts' );
			update_option( 'page_on_front', (int) ( $prev['page_on_front'] ?? 0 ) );
			update_option( 'page_for_posts', (int) ( $prev['page_for_posts'] ?? 0 ) );
			delete_option( 'keka_previous_reading' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Put the previous About content and its page-builder data back.
	 */
	public static function restore_about(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'keka-core' ), 403 );
		}
		check_admin_referer( 'keka_restore_about' );
		$id = self::about_id();
		if ( $id ) {
			wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => wp_slash( (string) get_post_meta( $id, '_keka_old_content', true ) ),
				)
			);
			foreach ( array( '_elementor_edit_mode', '_elementor_data', '_wp_page_template' ) as $meta ) {
				$old = get_post_meta( $id, '_keka_old' . $meta, true );
				if ( '' !== $old ) {
					update_post_meta( $id, $meta, wp_slash( $old ) );
				}
				delete_post_meta( $id, '_keka_old' . $meta );
			}
			delete_post_meta( $id, '_keka_old_content' );
			delete_post_meta( $id, '_keka_page' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}
}
