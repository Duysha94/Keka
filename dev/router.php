<?php
/**
 * Router for PHP's built-in server: real files are served as they are, PHP files and folder
 * indexes run as themselves, everything else goes to WordPress.
 *
 * @package Keka
 */

$keka_dir  = (string) getenv( 'WP_DIR' );
$keka_root = ( '' !== $keka_dir ? $keka_dir : dirname( __DIR__ ) . '/.wp' ) . '/site';
$keka_path = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$keka_file = $keka_root . $keka_path;

if ( is_dir( $keka_file ) && is_file( rtrim( $keka_file, '/' ) . '/index.php' ) && '/' !== $keka_path ) {
	$keka_path = rtrim( $keka_path, '/' ) . '/index.php';
	$keka_file = $keka_root . $keka_path;
}
if ( is_file( $keka_file ) && ! str_ends_with( $keka_path, '.php' ) ) {
	return false;
}
if ( is_file( $keka_file ) && str_ends_with( $keka_path, '.php' ) ) {
	$_SERVER['SCRIPT_NAME']     = $keka_path;
	$_SERVER['PHP_SELF']        = $keka_path;
	$_SERVER['SCRIPT_FILENAME'] = $keka_file;
	chdir( dirname( $keka_file ) );
	require $keka_file;
	return;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF']    = '/index.php';
chdir( $keka_root );
require $keka_root . '/index.php';
