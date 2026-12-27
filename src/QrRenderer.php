<?php
/**
 * Server-side QR code rendering.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Renders payloads with chillerlan/php-qrcode, so no order data ever leaves
 * the shop's server to be turned into an image.
 *
 * Error correction level M and the standard four-module quiet zone are what
 * Vietnamese banks print on their own VietQR codes and scan reliably from a
 * phone screen.
 */
final class QrRenderer {

	/**
	 * SVG as a data: URI, for <img src> on web pages.
	 *
	 * @param string $data Payload.
	 */
	public static function svg_data_uri( string $data ): string {
		$options = new QROptions(
			array(
				'outputInterface' => QRMarkupSVG::class,
				'outputBase64'    => true,
				'eccLevel'        => EccLevel::M,
				'addQuietzone'    => true,
				'quietzoneSize'   => 4,
			)
		);

		return (string) ( new QRCode( $options ) )->render( $data );
	}

	/**
	 * PNG bytes, for e-mail clients (most do not display SVG) and for saving
	 * the code to a phone's photo library. Needs the GD extension.
	 *
	 * @param string $data  Payload.
	 * @param int    $scale Pixels per module.
	 *
	 * @return string|null PNG bytes, or null when GD is not available.
	 */
	public static function png( string $data, int $scale = 6 ): ?string {
		if ( ! self::can_render_png() ) {
			return null;
		}

		$options = new QROptions(
			array(
				'outputInterface' => QRGdImagePNG::class,
				'outputBase64'    => false,
				'eccLevel'        => EccLevel::M,
				'addQuietzone'    => true,
				'quietzoneSize'   => 4,
				'scale'           => max( 1, $scale ),
			)
		);

		return (string) ( new QRCode( $options ) )->render( $data );
	}

	/**
	 * Whether PNG output is possible on this server.
	 */
	public static function can_render_png(): bool {
		return extension_loaded( 'gd' ) && function_exists( 'imagepng' );
	}
}
