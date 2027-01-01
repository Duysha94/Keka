<?php
/**
 * KEKA → Setup: what is in place, a button to move the site over, a button to put the previous
 * site back, and the newsletter sign-ups kept by the site.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Admin;

use Keka\Core\Setup\Importer;
use Keka\Core\Setup\Site;
use Keka\Core\Subscribers;
use function Keka\Core\url;
use const Keka\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * The setup screen.
 */
final class Setup {

	public const PAGE = 'keka';

	/** So many addresses of the newsletter stand on the screen; a longer list is downloaded. */
	private const SHOWN = 1000;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_keka_restore', array( self::class, 'restore' ) );
		add_action( 'admin_post_keka_subscribers', array( self::class, 'subscribers' ) );
	}

	/**
	 * The whole list of the newsletter as a text file, an address on each line.
	 */
	public static function subscribers(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'keka-core' ), 403 );
		}
		check_admin_referer( 'keka_subscribers' );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="keka-newsletter.txt"' );
		$last = 0;
		do {
			$part = Subscribers::part( $last );
			foreach ( $part as $last => $email ) {
				echo $email . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a plain text file, not a page.
			}
		} while ( $part );
		exit;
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
		wp_add_inline_script( 'keka-setup', 'window.kekaSteps = ' . wp_json_encode( Importer::STEPS ) . ';', 'before' );
	}

	/**
	 * Step names for people.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	private static function steps(): array {
		return array(
			'film'        => array( __( 'Film of the home page', 'keka-core' ), __( 'The line-up film, horizontal and vertical, into the media library and KEKA → Settings.', 'keka-core' ) ),
			'collections' => array( __( 'Collections', 'keka-core' ), __( 'TRACE, Tudor and every lookbook, with all their photographs and words. Photographs already in the media library are reused; old lookbook addresses lead to the collections.', 'keka-core' ) ),
			'products'    => array( __( 'Shop pieces', 'keka-core' ), __( '16 pieces in sizes XS–XL with sample prices. Visitors see the Coming soon page until the shop opens.', 'keka-core' ) ),
			'looks'       => array( __( 'Line-up', 'keka-core' ), __( 'Eight looks with their cut-outs and pieces.', 'keka-core' ) ),
			'news'        => array( __( 'News', 'keka-core' ), __( 'Every story on the site stays as it is; the four runway stories are added only if missing.', 'keka-core' ) ),
			'pages'       => array( __( 'Pages', 'keka-core' ), __( 'Home, About, Collections, News, Contact, Shop, Coming soon and the legal pages from KEKA blocks, with the texts of the site. Existing pages keep their address; their previous content is kept. Compare and Wishlist go to the bin.', 'keka-core' ) ),
			'forms'       => array( __( 'Forms and letters', 'keka-core' ), __( 'The contact form\'s reply in the KEKA letter, newsletter sign-ups to MailPoet, WooCommerce letters in black and white.', 'keka-core' ) ),
			'theme'       => array( __( 'Theme', 'keka-core' ), __( 'Switches to the KEKA theme. The previous theme stays installed.', 'keka-core' ) ),
			'menus'       => array( __( 'Menus', 'keka-core' ), __( 'Main and footer menu of the KEKA theme, if their places are empty.', 'keka-core' ) ),
			'plugins'     => array( __( 'Previous theme\'s plugins', 'keka-core' ), __( 'Switches off Konte Addons, Kirki, Slider Revolution, Meta Box, Elementor and the compare, wishlist and swatches add-ons. Nothing is deleted.', 'keka-core' ) ),
			'finish'      => array( __( 'Finish', 'keka-core' ), __( 'Refreshes the addresses and empties the caches.', 'keka-core' ) ),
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
		?>
		<div class="wrap keka-admin">
			<h1><?php esc_html_e( 'KEKA setup', 'keka-core' ); ?></h1>
			<p class="keka-note"><?php esc_html_e( 'Make a full backup of the site first (files and database). The setup deletes nothing: pages it rebuilds keep their previous content, plugins it switches off stay installed, and everything can be put back with the button at the bottom. You can run it again at any time; it continues where it stopped.', 'keka-core' ); ?></p>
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

			<?php if ( self::anything_to_restore() ) : ?>
				<h2><?php esc_html_e( 'Put the previous site back', 'keka-core' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="keka-restore">
					<?php wp_nonce_field( 'keka_restore' ); ?>
					<input type="hidden" name="action" value="keka_restore">
					<p><?php esc_html_e( 'Switches the previous theme and its plugins on again, puts the previous content of every rebuilt page back (with its page-builder data), returns the front page, the Compare and Wishlist pages, the contact form\'s reply and the colours of the WooCommerce letters. The collections, the pieces and the new pages stay, unused.', 'keka-core' ); ?></p>
					<p><label><input type="checkbox" name="sure" value="1" required> <?php esc_html_e( 'Yes, put the previous site back', 'keka-core' ); ?></label></p>
					<?php submit_button( __( 'Put the previous site back', 'keka-core' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php $subs = Subscribers::part( 0, self::SHOWN + 1 ); ?>
			<?php if ( $subs ) : ?>
				<h2><?php esc_html_e( 'Newsletter sign-ups kept by the site', 'keka-core' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Addresses left through the site\'s field while no MailPoet list is chosen in KEKA → Settings.', 'keka-core' ); ?></p>
				<textarea class="large-text code" rows="6" readonly aria-label="<?php esc_attr_e( 'Newsletter sign-ups kept by the site', 'keka-core' ); ?>"><?php echo esc_textarea( implode( "\n", array_slice( $subs, 0, self::SHOWN ) ) ); ?></textarea>
				<?php if ( count( $subs ) > self::SHOWN ) : ?>
					<p>
					<?php
					/* translators: 1: how many addresses are shown, 2: how many there are */
					echo esc_html( sprintf( __( 'The first %1$s of %2$s addresses.', 'keka-core' ), number_format_i18n( self::SHOWN ), number_format_i18n( Subscribers::count() ) ) );
					?>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=keka_subscribers' ), 'keka_subscribers' ) ); ?>"><?php esc_html_e( 'Download the whole list', 'keka-core' ); ?></a></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The setup changed something that can be put back.
	 */
	private static function anything_to_restore(): bool {
		return false !== get_option( 'keka_previous_theme' ) || false !== get_option( 'keka_previous_reading' ) || (bool) get_option( 'keka_deactivated_plugins' ) || (bool) get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'meta_key'       => '_keka_old_content', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin screen only.
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
	}

	/**
	 * Put the previous site back.
	 */
	public static function restore(): void {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'switch_themes' ) || ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'keka-core' ), 403 );
		}
		check_admin_referer( 'keka_restore' );
		if ( empty( $_POST['sure'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
			exit;
		}
		Site::restore();
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}
}
