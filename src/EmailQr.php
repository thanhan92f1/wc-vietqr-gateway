<?php
/**
 * Embeds the QR code in HTML e-mails as an inline image.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Gmail, Outlook and most other clients neither display SVG nor data: URIs,
 * so the e-mail references a PNG attached as a related MIME part
 * ("cid:" URL). The template asks for a Content-ID while it is rendered and
 * the PNG is attached when wp_mail() hands the message to PHPMailer.
 *
 * This only works when mail goes through PHPMailer (WordPress' default and
 * SMTP plugins); mailers that replace wp_mail() with an HTTP API get the
 * bank details as text without the image.
 */
final class EmailQr {

	/**
	 * Image waiting for the next message: [content id, PNG bytes].
	 *
	 * @var array{0: string, 1: string}|null
	 */
	private static ?array $pending = null;

	/**
	 * Renders the PNG and returns the Content-ID to reference, or null when
	 * PNG output is not available.
	 *
	 * @param string $data     Payload.
	 * @param int    $order_id Order ID, used to make the Content-ID unique.
	 */
	public static function prepare( string $data, int $order_id ): ?string {
		$png = QrRenderer::png( $data );
		if ( null === $png ) {
			return null;
		}

		$cid           = sprintf( 'wc-vietqr-%d-%s', $order_id, substr( hash( 'sha256', $data ), 0, 12 ) );
		self::$pending = array( $cid, $png );

		return $cid;
	}

	/**
	 * Attaches the pending image if the message actually references it.
	 *
	 * Hooked to phpmailer_init. The pending image is consumed either way, so
	 * it can never end up in an unrelated message.
	 *
	 * @param PHPMailer $mailer Mailer about to send.
	 */
	public static function attach( $mailer ): void {
		if ( null === self::$pending ) {
			return;
		}

		list( $cid, $png ) = self::$pending;
		self::$pending     = null;

		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer API.
		if ( ! $mailer instanceof PHPMailer || ! str_contains( (string) $mailer->Body, 'cid:' . $cid ) ) {
			return;
		}

		$mailer->addStringEmbeddedImage( $png, $cid, 'vietqr.png', PHPMailer::ENCODING_BASE64, 'image/png' );
	}

	/**
	 * Drops a pending image (used by tests and when rendering is aborted).
	 */
	public static function reset(): void {
		self::$pending = null;
	}
}
