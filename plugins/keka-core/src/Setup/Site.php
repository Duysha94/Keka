<?php
/**
 * The site around the content: letters, the theme, menus, plugins of the previous theme. Everything changed can be put back.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Setup;

use Keka\Core\Cache\Engine;
use Keka\Core\Content;
use Keka\Core\Design;
use Keka\Core\Images;
use Keka\Core\Newsletter;
use Keka\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Switches the site over to KEKA, and back.
 */
final class Site {

	/**
	 * Plugins of the previous theme (Konte) that the KEKA theme does not use. They are switched off,
	 * never deleted, and KEKA → Setup can switch them on again.
	 */
	public const OLD_PLUGINS = array(
		'konte-addons/konte-addons.php',
		'kirki/kirki.php',
		'revslider/revslider.php',
		'meta-box/meta-box.php',
		'elementor/elementor.php',
		'elementor-pro/elementor-pro.php',
		'wcboost-products-compare/wcboost-products-compare.php',
		'wcboost-wishlist/wcboost-wishlist.php',
		'wcboost-variation-swatches/wcboost-variation-swatches.php',
	);

	/**
	 * Messages.
	 *
	 * @param Journal $log Journal of the run.
	 */
	public function __construct( private readonly Journal $log ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	/**
	 * Forms and letters: the contact form's reply drawn in the KEKA letter, the newsletter list,
	 * WooCommerce's letters in black and white. Everything changed is kept to put back.
	 */
	public function forms(): void {
		// The contact form's reply to the visitor: the words only, the KEKA letter draws the rest.
		$form = $this->contact_form_id();
		if ( $form ) {
			$mail = get_post_meta( $form, '_mail_2', true );
			if ( is_array( $mail ) && ! get_post_meta( $form, '_keka_old_mail_2', true ) ) {
				update_post_meta( $form, '_keka_old_mail_2', wp_slash( $mail ) );
				$mail['active']   = true;
				$mail['use_html'] = true;
				$mail['body']     = implode(
					"\n",
					array(
						'<p class="label">KEKA / Message received</p>',
						'<h1>Thank you, [your-name].</h1>',
						'<p>We’ve received your message and a member of the KEKA team will review your enquiry.</p>',
						'<p>If a response is required, we’ll get back to you using the email address provided in your message.</p>',
						'<table class="summary"><tr><th>Your enquiry</th></tr><tr><td><strong>Subject:</strong> [your-topic]</td></tr><tr><td>[your-message]</td></tr></table>',
						'<p class="note">This is an automated message from KEKA. Please do not reply to this email, as this inbox is not monitored.</p>',
					)
				);
				update_post_meta( $form, '_mail_2', wp_slash( $mail ) );
				$this->log->add( __( 'Contact form: the reply to the visitor now uses the KEKA letter (the previous one is kept).', 'keka-core' ) );
			} else {
				$this->log->add( __( 'Contact form already set.', 'keka-core' ) );
			}
		}
		// The newsletter: sign-ups from the site go to MailPoet's newsletter list, when MailPoet is there.
		if ( ! Settings::get( 'mailpoet_list' ) ) {
			$list = Newsletter::default_list();
			if ( $list ) {
				Settings::update( array( 'mailpoet_list' => $list ) );
				$this->log->add( __( 'Newsletter: sign-ups go to the MailPoet newsletter list.', 'keka-core' ) );
			} else {
				$this->log->add( __( 'Newsletter: sign-ups are kept in KEKA → Setup (no MailPoet list found).', 'keka-core' ) );
			}
		}
		// WooCommerce letters in black and white (the KEKA theme draws them; these are its settings).
		if ( class_exists( 'WooCommerce' ) && false === get_option( 'keka_old_wc_email' ) ) {
			$colours = array(
				'woocommerce_email_base_color'            => Design::INK,
				'woocommerce_email_background_color'      => Design::WASH,
				'woocommerce_email_body_background_color' => Design::PAPER,
				'woocommerce_email_text_color'            => Design::INK,
				'woocommerce_email_footer_text_color'     => Design::GREY,
				'woocommerce_email_header_alignment'      => 'center',
			);
			$old     = array();
			foreach ( $colours as $option => $value ) {
				$old[ $option ] = get_option( $option );
				update_option( $option, $value );
			}
			add_option( 'keka_old_wc_email', $old, '', false );
			$this->log->add( __( 'WooCommerce letters: black and white, as the KEKA letters.', 'keka-core' ) );
		}
		update_option( 'keka_forms_done', 1, false );
	}

	/**
	 * Switch to the KEKA theme (the previous one stays installed and can be switched back).
	 */
	public function theme(): void {
		if ( 'keka' === get_template() ) {
			$this->log->add( __( 'The KEKA theme is active.', 'keka-core' ) );
			return;
		}
		$theme = wp_get_theme( 'keka' );
		if ( ! $theme->exists() ) {
			$this->log->add( __( 'Install the KEKA theme first (Appearance → Themes → Add → Upload), then run this step again.', 'keka-core' ) );
			return;
		}
		if ( false === get_option( 'keka_previous_theme' ) ) {
			add_option( 'keka_previous_theme', get_stylesheet(), '', false );
		}
		switch_theme( 'keka' );
		// Let WordPress finish the switch now (it carries the previous theme's menus over), so the menus step comes after it.
		check_theme_switched();
		/* translators: %s: previous theme */
		$this->log->add( sprintf( __( 'The KEKA theme is now active (the previous theme, %s, stays installed).', 'keka-core' ), (string) get_option( 'keka_previous_theme' ) ) );
	}

	/**
	 * Switch off the previous theme's plugins (never deleted).
	 */
	public function old_plugins(): void {
		if ( 'keka' !== get_template() ) {
			$this->log->add( __( 'This step waits for the KEKA theme: run the Theme step first.', 'keka-core' ) );
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$off  = array_values( array_filter( self::OLD_PLUGINS, 'is_plugin_active' ) );
		$done = (array) get_option( 'keka_deactivated_plugins', array() );
		if ( $off ) {
			deactivate_plugins( $off );
			update_option( 'keka_deactivated_plugins', array_values( array_unique( array_merge( $done, $off ) ) ), false );
			foreach ( $off as $plugin ) {
				$data = file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ? get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin, false, false ) : array( 'Name' => '' );
				$this->log->add( sprintf( 'Switched off: %s.', $data['Name'] ? $data['Name'] : dirname( $plugin ) ) );
			}
		} else {
			$this->log->add( __( 'The previous theme\'s plugins are already off.', 'keka-core' ) );
		}
	}

	/**
	 * The main menu and the footer menu, if the theme's places are empty.
	 */
	public function menus(): void {
		if ( 'keka' !== get_template() ) {
			$this->log->add( __( 'Menus wait for the KEKA theme: run the Theme step first.', 'keka-core' ) );
			return;
		}
		$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
		$page      = static fn( string $role ): int => Pages::id( $role );
		$main      = array();
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
			$main[] = wc_get_page_id( 'shop' );
		}
		foreach ( array( 'collections', 'about', 'news', 'contact' ) as $role ) {
			$main[] = $page( $role );
		}
		$foot = array();
		foreach ( array( 'collections', 'about', 'news', 'contact', 'privacy', 'cookies', 'terms', 'disclaimer' ) as $role ) {
			$foot[] = $page( $role );
		}
		foreach ( array(
			'primary' => array( 'KEKA main', $main ),
			'footer'  => array( 'KEKA footer', $foot ),
		) as $location => [ $name, $ids ] ) {
			// The first time, the KEKA menus take their places (the previous theme's menus stay in Appearance → Menus);
			// after that, whatever the owner chose is kept.
			if ( get_option( 'keka_menus_done' ) && ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
				$this->log->add( sprintf( 'Menu for "%s" already set.', $location ) );
				continue;
			}
			$menu = wp_get_nav_menu_object( $name );
			$id   = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );
			if ( is_wp_error( $id ) ) {
				$this->log->add( sprintf( 'Menu "%s" could not be made: %s', $name, $id->get_error_message() ) );
				continue;
			}
			if ( ! $menu ) {
				foreach ( array_filter( $ids ) as $object ) {
					wp_update_nav_menu_item(
						$id,
						0,
						array(
							'menu-item-object-id' => $object,
							'menu-item-object'    => 'page',
							'menu-item-type'      => 'post_type',
							'menu-item-status'    => 'publish',
						)
					);
				}
			}
			$locations[ $location ] = $id;
			$this->log->add( sprintf( 'Menu "%s" set.', $name ) );
		}
		set_theme_mod( 'nav_menu_locations', $locations );
		update_option( 'keka_menus_done', 1, false );
	}

	/**
	 * Fresh addresses and empty caches, so visitors see the new site at once.
	 */
	public function finish(): void {
		Content::refresh_rewrites();
		wp_cache_flush();
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
			$this->log->add( __( 'W3 Total Cache emptied.', 'keka-core' ) );
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
		}
		update_option( 'keka_setup_finished', time(), false );
		Engine::everything();
		$this->log->add( __( 'Addresses refreshed and caches emptied, Cloudflare included if its plugin is connected.', 'keka-core' ) );
	}

	/**
	 * The site's contact form (Contact Form 7).
	 */
	private function contact_form_id(): int {
		if ( ! post_type_exists( 'wpcf7_contact_form' ) ) {
			return 0;
		}
		foreach ( get_posts(
			array(
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		) as $form ) {
			if ( str_contains( strtolower( $form->post_title ), 'contact' ) ) {
				return $form->ID;
			}
		}
		return 0;
	}

	/**
	 * Put the previous site back: pages, front page, theme, plugins, the contact form's reply, letter colours.
	 * Nothing the setup made is deleted (collections, pieces, the Coming soon page stay, unpublished or unused).
	 */
	public static function restore(): void {
		Pages::restore();
		foreach ( get_posts(
			array(
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => 'any',
				'meta_key'       => '_keka_old_mail_2', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- restore only.
				'fields'         => 'ids',
				'posts_per_page' => -1,
			)
		) as $form ) {
			$form = (int) $form;
			if ( $form > 0 ) {
				update_post_meta( $form, '_mail_2', wp_slash( get_post_meta( $form, '_keka_old_mail_2', true ) ) );
				delete_post_meta( $form, '_keka_old_mail_2' );
			}
		}
		$old = get_option( 'keka_old_wc_email' );
		if ( is_array( $old ) ) {
			foreach ( $old as $option => $value ) {
				false === $value ? delete_option( (string) $option ) : update_option( (string) $option, $value );
			}
		}
		delete_option( 'keka_old_wc_email' );
		Images::restore();
		delete_option( 'keka_forms_done' );
		delete_option( 'keka_menus_done' );
		delete_option( 'keka_setup_finished' );
		$theme = (string) get_option( 'keka_previous_theme' );
		if ( '' !== $theme && wp_get_theme( $theme )->exists() ) {
			switch_theme( $theme );
			delete_option( 'keka_previous_theme' );
		}
		// Last, and silently: a plugin's own welcome redirect on activation must not cut the restore short.
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		foreach ( (array) get_option( 'keka_deactivated_plugins', array() ) as $plugin ) {
			if ( is_string( $plugin ) && file_exists( WP_PLUGIN_DIR . '/' . $plugin ) && ! is_plugin_active( $plugin ) ) {
				activate_plugin( $plugin, '', false, true );
			}
		}
		delete_option( 'keka_deactivated_plugins' );
		wp_cache_flush();
		Engine::everything();
	}
}
