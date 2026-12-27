<?php
/**
 * Tests for the CRC-16 implementation.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVietQr\Emv\Crc16;

/**
 * @covers \WcVietQr\Emv\Crc16
 */
final class Crc16Test extends TestCase {

	/**
	 * Bit-by-bit CRC-16/CCITT-FALSE written straight from the algorithm
	 * description (MSB first, poly 0x1021, init 0xFFFF, no reflection, no
	 * final XOR), independent of the table-driven production code.
	 *
	 * @param string $data Bytes.
	 */
	private static function reference( string $data ): int {
		$crc    = 0xFFFF;
		$length = strlen( $data );
		for ( $i = 0; $i < $length; $i++ ) {
			$crc ^= ord( $data[ $i ] ) << 8;
			for ( $bit = 0; $bit < 8; $bit++ ) {
				$crc = ( ( $crc & 0x8000 ) ? ( ( $crc << 1 ) ^ 0x1021 ) : ( $crc << 1 ) ) & 0xFFFF;
			}
		}
		return $crc;
	}

	public function test_catalogue_check_value(): void {
		// "check" value of CRC-16/IBM-3740 (alias CCITT-FALSE) in the CRC catalogue.
		$this->assertSame( 0x29B1, Crc16::checksum( '123456789' ) );
		$this->assertSame( '29B1', Crc16::hex( '123456789' ) );
	}

	public function test_empty_input_is_the_initial_value(): void {
		$this->assertSame( 0xFFFF, Crc16::checksum( '' ) );
	}

	public function test_hex_is_zero_padded_upper_case(): void {
		$this->assertMatchesRegularExpression( '/^[0-9A-F]{4}$/', Crc16::hex( 'a' ) );
		$this->assertSame( sprintf( '%04X', self::reference( 'a' ) ), Crc16::hex( 'a' ) );
	}

	public function test_matches_the_bitwise_reference_on_many_inputs(): void {
		for ( $length = 0; $length < 300; $length += 7 ) {
			$data = '';
			for ( $i = 0; $i < $length; $i++ ) {
				$data .= chr( ( $i * 37 + $length * 11 + 5 ) % 256 );
			}
			$this->assertSame( self::reference( $data ), Crc16::checksum( $data ), "length {$length}" );
		}
	}

	public function test_emvco_appendix_example(): void {
		$payload = Vectors::emvco_appendix_b();

		$this->assertStringEndsWith( '6304A13A', $payload );
		$this->assertSame( 'A13A', Crc16::hex( substr( $payload, 0, -4 ) ) );
		$this->assertTrue( Crc16::payload_is_valid( $payload ) );
	}

	/**
	 * @dataProvider vietqr_vectors
	 *
	 * @param string $payload Payload with a CRC computed by another implementation.
	 */
	public function test_published_vietqr_payloads_verify( string $payload ): void {
		$this->assertTrue( Crc16::payload_is_valid( $payload ) );
		$this->assertSame( substr( $payload, -4 ), sprintf( '%04X', self::reference( substr( $payload, 0, -4 ) ) ) );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function vietqr_vectors(): array {
		$vectors = array();
		foreach ( Vectors::vietqr() as $name => $vector ) {
			$vectors[ $name ] = array( $vector[0] );
		}
		return $vectors;
	}

	public function test_payload_validation_rejects_tampering(): void {
		$payload = Vectors::vietqr()['dynamic, 10000 dong'][0];

		$this->assertFalse( Crc16::payload_is_valid( str_replace( '10000', '90000', $payload ) ) );
		$this->assertFalse( Crc16::payload_is_valid( substr( $payload, 0, -1 ) ) );
		$this->assertFalse( Crc16::payload_is_valid( substr( $payload, 0, -8 ) ) );
		$this->assertFalse( Crc16::payload_is_valid( '6304' ) );
		$this->assertFalse( Crc16::payload_is_valid( '' ) );
	}

	public function test_lower_case_crc_digits_are_accepted(): void {
		$payload = Vectors::emvco_appendix_b();

		$this->assertTrue( Crc16::payload_is_valid( substr( $payload, 0, -4 ) . 'a13a' ) );
	}
}
