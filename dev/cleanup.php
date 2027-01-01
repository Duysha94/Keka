<?php
/**
 * What plugins and themes that are gone left in the database, and a rehearsal of tidying it up. Only for a copy of the site:
 *
 *   dev/wp eval-file dev/cleanup.php list [names]   what there is, and whose; only reads
 *   dev/wp eval-file dev/cleanup.php quiet          old settings are no longer read on every page (can be undone)
 *   dev/wp eval-file dev/cleanup.php loud           undo "quiet"
 *   dev/wp eval-file dev/cleanup.php remove         remove them; only after a copy of the database has been made
 *
 * Nothing of a plugin that is switched on is ever listed. What the plan leaves alone for good is in docs/PLUGINS.md.
 * Not here on purpose: jetpack_* (WooCommerce carries that library and reads them) and konte_* (KEKA's first filling reads them).
 *
 * @package Keka
 */

defined( 'ABSPATH' ) || exit;
global $wpdb;
$keka_mode = $args[0] ?? 'list';
if ( 'list' !== $keka_mode && ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	WP_CLI::error( 'This is not a copy on this machine. Only "list" works here.' );
}

/** Whose: folder of the plugin ('' for a theme that is gone), names of settings, tables, jobs of the clock. */
$keka_old = array(
	'Slider Revolution'         => array( 'revslider', '^(revslider|rs-|rs_|sr-|sliderrevolution)', '^revslider_', '^(revslider|rs_)' ),
	'Phlox (theme)'             => array( '', '^(phlox|auxin|averta|envato_auxin|widget_auxin)', '', '^auxin' ),
	'Brainstorm Force'          => array( 'ultimate_vc_addons', '^(brainstrom|bsf_|ultimate_|smile_|convert|cp_)', '', '^(bsf|cp_)' ),
	'Elementor'                 => array( 'elementor', '^(elementor|_elementor|widget_elementor|element_pack|bdt|bdthemes|e_editor)', '^e_events$', '^elementor' ),
	'MonsterInsights'           => array( 'google-analytics-for-wordpress', '^(monsterinsights|widget_monsterinsights)', '', '^monsterinsights' ),
	'Kirki'                     => array( 'kirki', '^kirki', '^kirki_', '^kirki' ),
	'Depicter'                  => array( 'depicter', '^depicter', '^depicter_', '^depicter' ),
	'Master Slider'             => array( 'masterslider', '^(masterslider|msp_|widget_master)', '^masterslider_', '^master' ),
	'WP ULike'                  => array( 'wp-ulike', '^(wp_ulike|widget_wp_ulike)', '^ulike', '^wp_ulike' ),
	'FluentCRM'                 => array( 'fluent-crm', '^(fluentcrm|_fluentcrm|fc_)', '^fc_', '^fluentcrm' ),
	'MailPoet'                  => array( 'mailpoet', '^(mailpoet|widget_mailpoet)', '^mailpoet_', '^mailpoet' ),
	'WP SMS'                    => array( 'wp-sms', '^(wpsms|wp_sms|widget_wpsms)', '^sms_', '^wp_?sms' ),
	'Duplicator'                => array( 'duplicator-pro', '^(duplicator|dupli_)', '^duplicator_', '^duplicator' ),
	'WP Rocket'                 => array( 'wp-rocket', '^(wp_rocket|rocket_|wpr_)', '^wpr_', '^rocket' ),
	'WP Captcha'                => array( 'advanced-google-recaptcha', '^wpcaptcha', '^wpc_(login_fails|accesslocks)$', '^wpcaptcha' ),
	'Related Posts for WP'      => array( 'related-posts-for-wp', '^(rp4wp|widget_rp4wp)', '^rp4wp_cache$', '^rp4wp' ),
	'Variation swatches (woosuite)' => array( 'woosuite-variation-swatches', '^woosuite', '', '^woosuite' ),
	'WCBoost'                   => array( 'wcboost-wishlist', '^(wcboost|widget_wcboost)', '^wcboost_', '^wcboost' ),
	'Cookie Notice'             => array( 'cookie-notice', '^cookie_notice', '', '^cookie_notice' ),
);

$keka_on     = implode( ' ', (array) get_option( 'active_plugins', array() ) );
$keka_all    = $wpdb->get_results( "SELECT option_name AS name, LENGTH(option_value) AS size, autoload FROM {$wpdb->options} WHERE option_name NOT LIKE '%transient%'" );
$keka_tables = $wpdb->get_results( $wpdb->prepare( 'SELECT TABLE_NAME AS name, DATA_LENGTH + INDEX_LENGTH AS size FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s', DB_NAME ) );
$keka_jobs   = array();
foreach ( _get_cron_array() as $keka_hooks ) {
	$keka_jobs = array_merge( $keka_jobs, array_keys( $keka_hooks ) );
}
$keka_found = array();
$keka_sum   = array( 0, 0, 0, 0, 0 );
foreach ( $keka_old as $keka_who => $keka_r ) {
	if ( '' !== $keka_r[0] && preg_match( '~(^| )' . $keka_r[0] . '/~', $keka_on ) ) {
		continue;
	}
	$keka_match = static fn( string $rule, string $name ): bool => '' !== $rule && 1 === preg_match( "~$rule~i", $name );
	$keka_f     = array(
		'options' => array_values( array_filter( $keka_all, static fn( $o ): bool => $keka_match( $keka_r[1], $o->name ) && ! str_starts_with( $o->name, 'keka' ) ) ),
		'tables'  => array_values( array_filter( $keka_tables, static fn( $t ): bool => str_starts_with( $t->name, $wpdb->prefix ) && $keka_match( $keka_r[2], substr( $t->name, strlen( $wpdb->prefix ) ) ) ) ),
		'jobs'    => array_values( array_unique( array_filter( $keka_jobs, static fn( $j ): bool => $keka_match( $keka_r[3], $j ) ) ) ),
	);
	if ( ! array_filter( $keka_f ) ) {
		continue;
	}
	$keka_found[ $keka_who ] = $keka_f;
	$keka_loaded             = array_filter( $keka_f['options'], static fn( $o ): bool => in_array( $o->autoload, wp_autoload_values_to_autoload(), true ) );
	$keka_n                  = array( count( $keka_f['options'] ), array_sum( array_column( $keka_loaded, 'size' ) ) / 1024, count( $keka_f['tables'] ), array_sum( array_column( $keka_f['tables'], 'size' ) ) / 1024, count( $keka_f['jobs'] ) );
	$keka_sum                = array_map( static fn( $a, $b ) => $a + $b, $keka_sum, $keka_n );
	if ( 'list' === $keka_mode ) {
		WP_CLI::line( sprintf( '%-30s %3d settings, %6.1f KB on every page; %2d tables, %5d KB; %d jobs', $keka_who, ...$keka_n ) );
		if ( isset( $args[1] ) ) {
			WP_CLI::line( '    ' . implode( ' ', array( ...array_column( $keka_f['options'], 'name' ), ...array_column( $keka_f['tables'], 'name' ), ...$keka_f['jobs'] ) ) );
		}
	}
}
if ( 'list' === $keka_mode ) {
	WP_CLI::line( sprintf( '%-30s %3d settings, %6.1f KB on every page; %2d tables, %5d KB; %d jobs', 'Together', ...$keka_sum ) );
	return;
}
if ( 'loud' === $keka_mode ) {
	$keka_was = (array) get_option( 'keka_dev_quiet', array() );
	wp_set_option_autoload_values( array_fill_keys( $keka_was, true ) );
	delete_option( 'keka_dev_quiet' );
	WP_CLI::success( count( $keka_was ) . ' settings are read on every page again.' );
	return;
}
if ( 'quiet' === $keka_mode ) {
	$keka_was = array();
	foreach ( $keka_found as $keka_f ) {
		foreach ( $keka_f['options'] as $keka_o ) {
			if ( in_array( $keka_o->autoload, wp_autoload_values_to_autoload(), true ) ) {
				$keka_was[] = $keka_o->name;
			}
		}
	}
	update_option( 'keka_dev_quiet', $keka_was, false );
	wp_set_option_autoload_values( array_fill_keys( $keka_was, false ) );
	WP_CLI::success( count( $keka_was ) . ' old settings are no longer read on every page.' );
	return;
}
if ( 'remove' === $keka_mode ) {
	foreach ( $keka_found as $keka_f ) {
		array_map( 'delete_option', array_column( $keka_f['options'], 'name' ) );
		array_map( 'wp_unschedule_hook', $keka_f['jobs'] );
		foreach ( $keka_f['tables'] as $keka_t ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $keka_t->name ) );
		}
	}
	WP_CLI::success( sprintf( 'Removed: %d settings, %d tables, %d jobs.', $keka_sum[0], $keka_sum[2], $keka_sum[4] ) );
	return;
}
WP_CLI::error( 'list, quiet, loud or remove' );
