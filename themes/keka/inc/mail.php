<?php
/**
 * Letters in the house manner.
 *
 * Every letter the site sends through wp_mail() that is plain text (WordPress's own letters, the
 * contact form's notice, the newsletter notice) or an HTML fragment (the contact form's reply) is
 * drawn in the KEKA letter: the logo, black type on white, a black band at the foot. The plain text
 * stays in the letter as its text part. Letters that are whole HTML documents already (WooCommerce,
 * MailPoet) are left alone; WooCommerce's are drawn in the same manner by its own styles below.
 *
 * @package Keka
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * The KEKA letter around some HTML.
 *
 * @param string $inner   The letter's words, as HTML.
 * @param string $subject Subject (the document title).
 */
function keka_letter( string $inner, string $subject = '' ): string {
	$logo  = get_template_directory_uri() . '/assets/img/logo-mail.png';
	$home  = home_url( '/' );
	$name  = get_bloginfo( 'name' );
	$font  = get_template_directory_uri() . '/assets/fonts/montserrat-latin.woff2';
	$motto = keka_t( 'foot_motto' );
	$copy  = str_replace( '{year}', (string) wp_date( 'Y' ), keka_t( 'foot_copy' ) );
	[ 'ink' => $ink, 'soft' => $soft, 'grey' => $grey, 'wash' => $wash, 'rule' => $rule, 'paper' => $paper, 'night-grey' => $dim ] = KEKA_COLOURS; // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- a list of names, not an array.
	$fam = "'Montserrat','Helvetica Neue',Helvetica,Arial,sans-serif";
	// Inline styles for the few tags the words use (some mail clients ignore the style block).
	$inner = strtr(
		$inner,
		array(
			'<p class="label">'       => '<p style="margin:0 0 22px;color:' . $grey . ';font:500 10px/1.5 ' . $fam . ';letter-spacing:.16em;text-transform:uppercase">',
			'<p class="note">'        => '<p style="margin:28px 0 0;padding:18px 20px;background:' . $wash . ';color:' . $grey . ';font:400 12px/1.6 ' . $fam . '">',
			'<table class="summary">' => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:30px 0 0;border-top:1px solid ' . $rule . ';border-bottom:1px solid ' . $rule . ';border-collapse:collapse">',
			'<th>'                    => '<th align="left" style="padding:20px 0 8px;color:' . $grey . ';font:500 10px/1.5 ' . $fam . ';letter-spacing:.16em;text-transform:uppercase">',
			'<td>'                    => '<td style="padding:0 0 12px;color:' . $soft . ';font:400 14px/1.7 ' . $fam . '">',
			'<h1>'                    => '<h1 style="margin:0 0 28px;color:' . $ink . ';font:300 30px/1.2 ' . $fam . ';letter-spacing:.12em;text-transform:uppercase">',
			'<h2>'                    => '<h2 style="margin:30px 0 14px;color:' . $ink . ';font:500 12px/1.5 ' . $fam . ';letter-spacing:.2em;text-transform:uppercase">',
			'<p>'                     => '<p style="margin:0 0 18px;color:' . $soft . ';font:400 15px/1.75 ' . $fam . '">',
			'<a '                     => '<a style="color:' . $ink . ';text-decoration:underline" ',
		)
	);
	ob_start();
	?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light only">
<title><?php echo esc_html( $subject ? $subject : $name ); ?></title>
<style>
@font-face { font-family: 'Montserrat'; font-style: normal; font-weight: 100 900; src: url(<?php echo esc_url( $font ); ?>) format('woff2'); }
body { margin: 0; padding: 0; background: <?php echo esc_attr( $wash ); ?>; }
a { color: <?php echo esc_attr( $ink ); ?>; }
@media (max-width: 620px) { .keka-pad { padding-left: 24px !important; padding-right: 24px !important; } }
</style>
</head>
<body style="margin:0;padding:0;background:<?php echo esc_attr( $wash ); ?>;">
<!-- keka-letter -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:<?php echo esc_attr( $wash ); ?>;">
<tr><td align="center" style="padding:36px 12px;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:<?php echo esc_attr( $paper ); ?>;border-collapse:collapse;">
		<tr><td class="keka-pad" align="center" style="padding:44px 48px 30px;">
			<a href="<?php echo esc_url( $home ); ?>" style="text-decoration:none;"><img src="<?php echo esc_url( $logo ); ?>" width="60" height="60" alt="<?php echo esc_attr( $name ); ?>" style="display:block;border:0;width:60px;height:60px;"></a>
		</td></tr>
		<tr><td class="keka-pad" style="padding:0 48px;"><div style="height:1px;line-height:1px;background:<?php echo esc_attr( $rule ); ?>;">&nbsp;</div></td></tr>
		<tr><td class="keka-pad" style="padding:44px 48px 46px;color:<?php echo esc_attr( $soft ); ?>;font:400 15px/1.75 <?php echo esc_attr( $fam ); ?>;">
			<?php echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the letter's own words, escaped by keka_mail_html() or written by the site's owner. ?>
		</td></tr>
		<tr><td class="keka-pad" style="padding:26px 48px;background:<?php echo esc_attr( $ink ); ?>;">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
				<td style="color:<?php echo esc_attr( $paper ); ?>;font:500 10px/1.5 <?php echo esc_attr( $fam ); ?>;letter-spacing:.2em;text-transform:uppercase;"><?php echo esc_html( $motto ); ?></td>
				<td align="right" style="color:<?php echo esc_attr( $dim ); ?>;font:400 10px/1.5 <?php echo esc_attr( $fam ); ?>;letter-spacing:.12em;"><a href="<?php echo esc_url( $home ); ?>" style="color:<?php echo esc_attr( $dim ); ?>;text-decoration:none;"><?php echo esc_html( (string) wp_parse_url( $home, PHP_URL_HOST ) ); ?></a> &nbsp; <?php echo esc_html( $copy ); ?></td>
			</tr></table>
		</td></tr>
	</table>
</td></tr>
</table>
</body>
</html>
	<?php
	return (string) ob_get_clean();
}

/**
 * Plain text into the letter's HTML: paragraphs, line breaks, links that can be clicked.
 *
 * @param string $text Plain text.
 */
function keka_mail_html( string $text ): string {
	$text = str_replace( array( "\r\n", "\r" ), "\n", trim( $text ) );
	// WordPress writes addresses as <https://...>; keep them as addresses.
	$text  = (string) preg_replace( '#<(https?://[^>\s]+)>#', '$1', $text );
	$paras = preg_split( "/\n{2,}/", $text );
	$out   = '';
	foreach ( is_array( $paras ) ? $paras : array() as $para ) {
		$out .= '<p>' . nl2br( make_clickable( esc_html( $para ) ), false ) . "</p>\n";
	}
	return $out;
}

/**
 * The text part kept for the letter that is being sent.
 *
 * @param string|null $set Text to keep (null: read).
 */
function keka_mail_alt( ?string $set = null ): string {
	static $alt = '';
	if ( null !== $set ) {
		$alt = $set;
	}
	return $alt;
}

/**
 * Draw plain and fragment letters in the KEKA letter.
 *
 * @param array<string, mixed> $atts wp_mail() arguments.
 * @return array<string, mixed>
 */
function keka_mail( array $atts ): array {
	$message = (string) ( $atts['message'] ?? '' );
	$headers = $atts['headers'] ?? array();
	$lines   = is_array( $headers ) ? $headers : preg_split( "/\r?\n/", (string) $headers );
	$lines   = is_array( $lines ) ? array_values( array_filter( $lines ) ) : array();
	$joined  = implode( "\n", $lines );
	keka_mail_alt( '' );
	// Contact Form 7 wraps an HTML letter in a bare document of its own: the words are taken out of it, and the
	// paragraphs it puts inside table cells are dropped, so the letter can be drawn like the others. Only its HTML
	// letters: in a plain one any tags are what the visitor typed, and stay plain text.
	$cf7 = preg_match( '#^x-wpcf7-content-type:\s*text/(html|plain)#im', $joined, $type ) ? strtolower( $type[1] ) : '';
	if ( 'html' === $cf7 && preg_match( '#^\s*<!doctype html>.*?<body[^>]*>(.*)</body>\s*</html>\s*$#is', $message, $m ) ) {
		$message = trim( (string) preg_replace( array( '#(<t[hd][^>]*>)\s*<p>\s*#i', '#\s*</p>\s*(</t[hd]>)#i', '#\s+(</(?:p|h[1-6])>)#i' ), '$1', $m[1] ) );
	}
	if ( '' === trim( $message ) || ( 'plain' !== $cf7 && preg_match( '#<html|<!doctype|<body#i', $message ) ) || preg_match( '#content-type:\s*multipart#i', $joined ) ) {
		return $atts;
	}
	/**
	 * Leave a letter as it is.
	 *
	 * @param bool                 $skip Skip.
	 * @param array<string, mixed> $atts wp_mail() arguments.
	 */
	if ( apply_filters( 'keka_mail_skip', false, $atts ) ) {
		return $atts;
	}
	$is_html = (bool) preg_match( '#content-type:\s*text/html#i', $joined ) || 'text/html' === apply_filters( 'wp_mail_content_type', 'text/plain' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter, read to know the letter's type.
	if ( $is_html ) {
		$inner = $message;
		keka_mail_alt( trim( html_entity_decode( wp_strip_all_tags( (string) preg_replace( '#<(br|/p|/h[1-6]|/tr)[^>]*>#i', "\n", $message ) ), ENT_QUOTES, 'UTF-8' ) ) );
	} else {
		$inner = keka_mail_html( $message );
		keka_mail_alt( $message );
	}
	$lines           = array_values( array_filter( $lines, static fn( string $l ): bool => ! preg_match( '#^content-type:#i', trim( $l ) ) ) );
	$lines[]         = 'Content-Type: text/html; charset=UTF-8';
	$atts['headers'] = $lines;
	$atts['message'] = keka_letter( $inner, (string) ( $atts['subject'] ?? '' ) );
	return $atts;
}
add_filter( 'wp_mail', 'keka_mail', 20 );

/**
 * The text part of the letter, for mail clients that read text only.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $mailer Mailer.
 */
function keka_mail_text_part( $mailer ): void {
	$alt = keka_mail_alt();
	if ( '' !== $alt && str_contains( (string) $mailer->Body, '<!-- keka-letter -->' ) && '' === (string) $mailer->AltBody ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's names.
		$mailer->AltBody = $alt; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's names.
	}
	keka_mail_alt( '' );
}
add_action( 'phpmailer_init', 'keka_mail_text_part' );

/**
 * WooCommerce letters in the same manner: Montserrat, black type, thin rules, black buttons.
 * Added to WooCommerce's own styles, so its templates stay current.
 *
 * @param mixed $css WooCommerce's styles.
 */
function keka_wc_email_styles( mixed $css ): string {
	$font = get_template_directory_uri() . '/assets/fonts/montserrat-latin.woff2';
	[ 'ink' => $ink, 'soft' => $soft, 'grey' => $grey, 'wash' => $wash, 'rule' => $rule, 'paper' => $paper ] = KEKA_COLOURS; // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- a list of names, not an array.
	$fam = "'Montserrat','Helvetica Neue',Helvetica,Arial,sans-serif";
	return (string) $css . "
@font-face { font-family: 'Montserrat'; font-style: normal; font-weight: 100 900; src: url({$font}) format('woff2'); }
body, #wrapper, #body_content_inner, #body_content_inner p, .td, th, td, .address, .text { font-family: {$fam} !important; }
#wrapper { background-color: {$wash} !important; }
#inner_wrapper { border-radius: 0 !important; }
#body_content_inner hr { height: 6px !important; margin: 0 !important; border: 0 !important; }
#template_container { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; background-color: {$paper} !important; }
#template_header_image { padding: 40px 0 6px !important; text-align: center !important; }
#template_header_image img { width: 60px !important; height: auto !important; }
#template_header, #header_wrapper { background-color: {$paper} !important; border-radius: 0 !important; color: {$ink} !important; text-align: center !important; }
#header_wrapper { padding: 28px 48px 6px !important; }
#header_wrapper h1, #template_header h1 { color: {$ink} !important; font: 300 26px/1.25 {$fam} !important; letter-spacing: .14em !important; text-transform: uppercase !important; text-align: center !important; text-shadow: none !important; }
#body_content { background-color: {$paper} !important; }
#body_content_inner { color: {$soft} !important; font-size: 14px !important; line-height: 1.75 !important; }
#body_content_inner_cell { padding: 30px 48px 40px !important; }
h2, h3 { color: {$ink} !important; font: 500 12px/1.5 {$fam} !important; letter-spacing: .18em !important; text-transform: uppercase !important; }
a, .link { color: {$ink} !important; text-decoration: underline !important; }
.td, .email-order-details td, .email-order-details th { border-color: {$rule} !important; color: {$soft} !important; }
.email-order-details .order-totals-total th, .email-order-details .order-totals-total td { color: {$ink} !important; }
.address { padding: 14px 16px !important; border: 1px solid {$rule} !important; border-radius: 0 !important; color: {$soft} !important; }
.email-order-item-meta, .wc-item-meta { color: {$grey} !important; }
#template_footer #credit, #template_footer #credit p { color: {$grey} !important; font: 400 11px/1.6 {$fam} !important; letter-spacing: .08em !important; text-align: center !important; }
#template_footer { border-top: 0 !important; }
.button, .wc-button, a.button { background-color: {$ink} !important; border-radius: 0 !important; color: {$paper} !important; text-decoration: none !important; font: 500 11px/1 {$fam} !important; letter-spacing: .16em !important; text-transform: uppercase !important; padding: 16px 28px !important; }
";
}
add_filter( 'woocommerce_email_styles', 'keka_wc_email_styles', 20 );

/**
 * WooCommerce letters show the KEKA logo when no header image is set in WooCommerce → Settings → Emails.
 *
 * @param mixed $value Stored value.
 * @return mixed
 */
function keka_wc_email_logo( $value ) {
	return $value ? $value : get_template_directory_uri() . '/assets/img/logo-mail.png';
}
add_filter( 'option_woocommerce_email_header_image', 'keka_wc_email_logo' );
add_filter( 'default_option_woocommerce_email_header_image', 'keka_wc_email_logo' );
