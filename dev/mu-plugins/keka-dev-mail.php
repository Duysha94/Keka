<?php
/**
 * Stand only: mail never leaves the machine. Each message is written to KEKA_MAIL_DIR as a file
 * (.html when it is HTML, else .txt) with its headers on top, so letters can be opened and checked.
 *
 * @package Keka
 */

add_filter(
	'pre_wp_mail',
	static function ( $result, array $atts ) {
		if ( ! defined( 'KEKA_MAIL_DIR' ) ) {
			return $result;
		}
		$headers = is_array( $atts['headers'] ) ? implode( "\n", $atts['headers'] ) : (string) $atts['headers'];
		$html    = (bool) preg_match( '#content-type:\s*text/html#i', $headers ) || 'text/html' === apply_filters( 'wp_mail_content_type', 'text/plain' );
		$name    = gmdate( 'His' ) . '-' . substr( md5( wp_json_encode( $atts ) . microtime() ), 0, 6 ) . '-' . sanitize_title( (string) $atts['subject'] );
		$top     = 'To: ' . implode( ', ', (array) $atts['to'] ) . "\nSubject: " . $atts['subject'] . "\n" . $headers . "\nAttachments: " . implode( ', ', (array) $atts['attachments'] );
		file_put_contents( trailingslashit( KEKA_MAIL_DIR ) . substr( $name, 0, 80 ) . ( $html ? '.html' : '.txt' ), ( $html ? '<!-- ' . $top . " -->\n" : $top . "\n\n" ) . $atts['message'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return true;
	},
	10,
	2
);
