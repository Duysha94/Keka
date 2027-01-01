<?php
/**
 * Before the shop opens: what is still a sample from the setup, or not set, next to the switch that opens it.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core\Admin;

use Keka\Core\Setup\Pages;
use Keka\Core\Shop;
use Keka\Core\Woo;
use function Keka\Core\path;

defined( 'ABSPATH' ) || exit;

/**
 * The list on KEKA → Settings. It only warns: the switch stays the owner's.
 *
 * @phpstan-type Row array{state: 'todo'|'check'|'ok', text: string, link: string, url: string}
 */
final class Ready {

	/**
	 * Every line of the list.
	 *
	 * @return list<Row>
	 */
	public static function rows(): array {
		return class_exists( 'WooCommerce' ) ? array( self::woocommerce(), self::prices(), self::payments(), self::delivery(), self::terms(), self::address(), self::taxes(), self::sizes(), self::letters() ) : array();
	}

	/**
	 * Draw the list.
	 */
	public static function render(): void {
		$rows = self::rows();
		if ( ! $rows ) {
			return;
		}
		$states = array_count_values( array_column( $rows, 'state' ) );
		$todo   = $states['todo'] ?? 0;
		$check  = $states['check'] ?? 0;
		$words  = array(
			'todo'  => __( 'To do', 'keka-core' ),
			'check' => __( 'Check', 'keka-core' ),
			'ok'    => __( 'Ready', 'keka-core' ),
		);
		if ( ! $todo && ! $check ) {
			$head = __( 'Everything is ready.', 'keka-core' );
		} else {
			/* translators: %d: number of things */
			$parts = array_filter( array( $todo ? sprintf( _n( '%d thing to finish', '%d things to finish', $todo, 'keka-core' ), $todo ) : '', $check ? sprintf( /* translators: %d: number of things */ __( '%d to check', 'keka-core' ), $check ) : '' ) );
			$head  = ( Shop::open() ? __( 'The shop is open', 'keka-core' ) : __( 'Before you open', 'keka-core' ) ) . ': ' . implode( ', ', $parts ) . '.';
		}
		?>
		<div class="keka-ready">
			<p class="keka-ready-h"><strong><?php echo esc_html( $head ); ?></strong></p>
			<ul>
				<?php foreach ( $rows as $row ) : ?>
					<li class="is-<?php echo esc_attr( $row['state'] ); ?>"><b><?php echo esc_html( $words[ $row['state'] ] ); ?></b><span><?php echo esc_html( $row['text'] ); ?></span>
					<?php
					if ( 'ok' !== $row['state'] && '' !== $row['url'] ) :
						?>
						<a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['link'] ); ?></a><?php endif; ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * One line.
	 *
	 * @param 'todo'|'check'|'ok' $state State.
	 * @param string              $text  What is so.
	 * @param string              $link  Words of the link.
	 * @param string              $url   Where it is changed.
	 * @return Row
	 */
	private static function row( string $state, string $text, string $link = '', string $url = '' ): array {
		return array(
			'state' => $state,
			'text'  => $text,
			'link'  => $link,
			'url'   => $url,
		);
	}

	/**
	 * WooCommerce's version against the one KEKA was tried with.
	 *
	 * @return Row
	 */
	private static function woocommerce(): array {
		$v = Woo::versions();
		return match ( $v['state'] ) {
			/* translators: 1: installed version, 2: version needed */
			'old'   => self::row( 'todo', sprintf( __( 'WooCommerce %1$s is older than KEKA needs (%2$s). Update it.', 'keka-core' ), $v['now'], $v['needs'] ), __( 'Plugins', 'keka-core' ), admin_url( 'plugins.php' ) ),
			'data'  => self::row( 'todo', __( 'WooCommerce is updated, its data not yet: run “Update database”.', 'keka-core' ), __( 'WooCommerce, Status, Tools', 'keka-core' ), admin_url( 'admin.php?page=wc-status&tab=tools' ) ),
			/* translators: 1: installed version, 2: version tried */
			'newer' => self::row( 'check', sprintf( __( 'WooCommerce %1$s is newer than the version KEKA was tried with (%2$s). The theme holds no copies of its files, so there is nothing to update in it; look once through a piece, the bag and checkout.', 'keka-core' ), $v['now'], $v['tried'] ), __( 'Open the shop', 'keka-core' ), (string) wc_get_page_permalink( 'shop' ) ),
			/* translators: %s: installed version */
			default => self::row( 'ok', sprintf( __( 'WooCommerce %s: its pages and letters come from WooCommerce itself and are updated together with it.', 'keka-core' ), $v['now'] ) ),
		};
	}

	/**
	 * A screen of WooCommerce's settings.
	 *
	 * @param string $tab Tab.
	 */
	private static function settings( string $tab ): string {
		return admin_url( 'admin.php?page=wc-settings&tab=' . $tab );
	}

	/**
	 * Prices: the setup fills the pieces with samples, to be replaced by the owner's.
	 *
	 * @return Row
	 */
	private static function prices(): array {
		$url  = admin_url( 'edit.php?post_type=product' );
		$ids  = (array) wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => -1,
				'return' => 'ids',
			)
		);
		$all  = count( $ids );
		$left = 0;
		if ( ! $all ) {
			return self::row( 'todo', __( 'No piece is published yet', 'keka-core' ), __( 'Pieces', 'keka-core' ), $url );
		}
		$seed = json_decode( (string) file_get_contents( path( 'data/seed.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own file.
		foreach ( is_array( $seed ) ? (array) ( $seed['products'] ?? array() ) : array() as $sample ) {
			$id    = (int) wc_get_product_id_by_sku( (string) $sample['sku'] );
			$piece = $id && in_array( $id, $ids, true ) ? wc_get_product( $id ) : null;
			if ( $piece && abs( (float) $piece->get_price( 'edit' ) - (float) $sample['price'] ) < 0.005 ) {
				++$left;
			}
		}
		if ( ! $left ) {
			/* translators: %d: number of pieces */
			return self::row( 'ok', sprintf( _n( '%d piece has your price', '%d pieces have your prices', $all, 'keka-core' ), $all ) );
		}
		/* translators: 1: pieces with a sample price, 2: all pieces */
		return self::row( $left === $all ? 'todo' : 'check', sprintf( __( '%1$d of %2$d pieces still carry the sample price from the setup', 'keka-core' ), $left, $all ), __( 'Check the prices', 'keka-core' ), $url );
	}

	/**
	 * A way to pay.
	 *
	 * @return Row
	 */
	private static function payments(): array {
		$on = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
			if ( 'yes' === $gateway->enabled ) {
				$on[] = wp_strip_all_tags( $gateway->get_method_title() );
			}
		}
		return $on
			/* translators: %s: ways to pay */
			? self::row( 'ok', sprintf( __( 'Payment: %s', 'keka-core' ), implode( ', ', $on ) ) )
			: self::row( 'todo', __( 'No way to pay is switched on', 'keka-core' ), __( 'Payments', 'keka-core' ), self::settings( 'checkout' ) );
	}

	/**
	 * A delivery zone with a method in it.
	 *
	 * @return Row
	 */
	private static function delivery(): array {
		$zones = array();
		foreach ( array_merge( array_column( \WC_Shipping_Zones::get_zones(), 'zone_id' ), array( 0 ) ) as $id ) {
			$zone = new \WC_Shipping_Zone( (int) $id );
			if ( $zone->get_shipping_methods( true ) ) {
				$zones[] = $zone->get_zone_name();
			}
		}
		return $zones
			/* translators: %s: delivery zones */
			? self::row( 'ok', sprintf( __( 'Delivery: %s', 'keka-core' ), implode( ', ', $zones ) ) )
			: self::row( 'todo', __( 'No delivery zone has a delivery method', 'keka-core' ), __( 'Delivery', 'keka-core' ), self::settings( 'shipping' ) );
	}

	/**
	 * Terms and conditions at the checkout.
	 *
	 * @return Row
	 */
	private static function terms(): array {
		$id = (int) wc_terms_and_conditions_page_id();
		return $id && 'publish' === get_post_status( $id )
			/* translators: %s: page title */
			? self::row( 'ok', sprintf( __( 'Terms and conditions: the page “%s”', 'keka-core' ), get_the_title( $id ) ) )
			: self::row( 'todo', __( 'Terms and conditions are not chosen for the checkout', 'keka-core' ), __( 'Choose the page', 'keka-core' ), self::settings( 'advanced' ) );
	}

	/**
	 * The shop's address and the look of a price belong together: 640.00$ is not how a price reads in the United States.
	 *
	 * @return Row
	 */
	private static function address(): array {
		$base    = WC()->countries->get_base_country();
		$file    = WC()->plugin_path() . '/i18n/locale-info.php';
		$locales = is_readable( $file ) ? include $file : array();
		$usual   = is_array( $locales ) ? (array) ( $locales[ $base ] ?? array() ) : array();
		$price   = html_entity_decode( wp_strip_all_tags( wc_price( 640 ) ), ENT_QUOTES, 'UTF-8' );
		$country = (string) ( WC()->countries->get_countries()[ $base ] ?? $base );
		$fits    = '' !== (string) WC()->countries->get_base_address() && get_woocommerce_currency() === ( $usual['currency_code'] ?? '' ) && get_option( 'woocommerce_currency_pos' ) === ( $usual['currency_pos'] ?? '' );
		/* translators: 1: a price as the shop shows it, 2: country */
		$text = sprintf( __( 'Prices read %1$s; the shop address is in %2$s', 'keka-core' ), $price, html_entity_decode( $country, ENT_QUOTES, 'UTF-8' ) );
		return $fits ? self::row( 'ok', $text ) : self::row( 'check', $text, __( 'General settings', 'keka-core' ), self::settings( 'general' ) );
	}

	/**
	 * Taxes.
	 *
	 * @return Row
	 */
	private static function taxes(): array {
		if ( ! wc_tax_enabled() ) {
			return self::row( 'check', __( 'Taxes are off', 'keka-core' ), __( 'Taxes', 'keka-core' ), self::settings( 'general' ) );
		}
		return self::row( 'ok', __( 'Taxes are on', 'keka-core' ) );
	}

	/**
	 * The size guide.
	 *
	 * @return Row
	 */
	private static function sizes(): array {
		if ( Shop::size_guide() ) {
			return self::row( 'ok', __( 'The size guide is on the pages of the pieces', 'keka-core' ) );
		}
		$id = Pages::id( 'sizeguide' );
		return self::row( 'check', __( 'The size guide waits for your measurements: fill the page and publish it', 'keka-core' ), __( 'Size guide', 'keka-core' ), $id ? (string) get_edit_post_link( $id, 'raw' ) : admin_url( 'edit.php?post_type=page' ) );
	}

	/**
	 * Letters of the shop.
	 *
	 * @return Row
	 */
	private static function letters(): array {
		return function_exists( 'keka_letter' )
			? self::row( 'ok', __( 'Letters go out in the KEKA style', 'keka-core' ) )
			: self::row( 'check', __( 'Letters go out in WooCommerce\'s own style: the KEKA theme is not active', 'keka-core' ), __( 'Themes', 'keka-core' ), admin_url( 'themes.php' ) );
	}
}
