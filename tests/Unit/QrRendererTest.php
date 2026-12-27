<?php
/**
 * Tests for QR rendering.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Unit;

use chillerlan\QRCode\QRCode;
use PHPUnit\Framework\TestCase;
use WcVietQr\QrRenderer;
use WcVietQr\VietQr\Payload;

/**
 * @covers \WcVietQr\QrRenderer
 */
final class QrRendererTest extends TestCase {

	public function test_svg_data_uri(): void {
		$uri = QrRenderer::svg_data_uri( ( new Payload( '970436', '0011001234567', 150000, 'DH1042' ) )->encode() );

		$prefix = 'data:image/svg+xml;base64,';
		$this->assertStringStartsWith( $prefix, $uri );

		$svg = base64_decode( substr( $uri, strlen( $prefix ) ), true );
		$this->assertIsString( $svg );
		$this->assertStringContainsString( '<svg', $svg );
		$this->assertStringContainsString( 'viewBox', $svg );
	}

	public function test_png_decodes_back_to_the_same_payload(): void {
		if ( ! QrRenderer::can_render_png() ) {
			$this->markTestSkipped( 'GD is not available.' );
		}

		$payload = ( new Payload( '970422', '0123456789', 2500000, 'DH20241042', Payload::SERVICE_ACCOUNT, 'INV42' ) )->encode();
		$png     = QrRenderer::png( $payload );

		$this->assertIsString( $png );
		$this->assertStringStartsWith( "\x89PNG\r\n\x1a\n", $png );

		// Read the image back with the library's own decoder: what a phone
		// scans must be exactly the payload, CRC included.
		$decoded = ( new QRCode() )->readFromBlob( $png );
		$this->assertSame( $payload, $decoded->data );
		$this->assertSame( 2500000, Payload::decode( $decoded->data )->amount );
	}

	public function test_png_scale_changes_the_image_size(): void {
		if ( ! QrRenderer::can_render_png() ) {
			$this->markTestSkipped( 'GD is not available.' );
		}

		$payload = ( new Payload( '970422', '0123456789' ) )->encode();
		$small   = getimagesizefromstring( (string) QrRenderer::png( $payload, 2 ) );
		$large   = getimagesizefromstring( (string) QrRenderer::png( $payload, 8 ) );

		$this->assertIsArray( $small );
		$this->assertIsArray( $large );
		$this->assertSame( $small[0] * 4, $large[0] );
	}
}
