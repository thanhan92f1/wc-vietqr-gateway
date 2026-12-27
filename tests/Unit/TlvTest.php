<?php
/**
 * Tests for the TLV codec.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVietQr\Emv\MalformedPayload;
use WcVietQr\Emv\Tlv;

/**
 * @covers \WcVietQr\Emv\Tlv
 */
final class TlvTest extends TestCase {

	public function test_encodes_in_the_given_order(): void {
		$this->assertSame(
			'000201010212' . '5303704',
			Tlv::encode(
				array(
					array( '00', '01' ),
					array( '01', '12' ),
					array( '53', '704' ),
				)
			)
		);
	}

	public function test_length_counts_characters_not_bytes(): void {
		$this->assertSame( '0104最佳运输', Tlv::encode( array( array( '01', '最佳运输' ) ) ) );
	}

	public function test_maximum_length(): void {
		$value = str_repeat( 'x', 99 );
		$this->assertSame( '0599' . $value, Tlv::encode( array( array( '05', $value ) ) ) );
		$this->assertSame( array( array( '05', $value ) ), Tlv::decode( '0599' . $value ) );
	}

	/**
	 * @dataProvider unencodable
	 *
	 * @param list<array{0: string, 1: string}> $objects Data objects.
	 */
	public function test_rejects_unencodable_objects( array $objects ): void {
		$this->expectException( MalformedPayload::class );
		Tlv::encode( $objects );
	}

	/**
	 * @return array<string, array{0: list<array{0: string, 1: string}>}>
	 */
	public static function unencodable(): array {
		return array(
			'one-digit id'  => array( array( array( '1', 'x' ) ) ),
			'letter id'     => array( array( array( 'A1', 'x' ) ) ),
			'empty value'   => array( array( array( '01', '' ) ) ),
			'too long'      => array( array( array( '01', str_repeat( 'x', 100 ) ) ) ),
			'invalid utf-8' => array( array( array( '01', "\xC3\x28" ) ) ),
			'duplicate id'  => array( array( array( '01', 'a' ), array( '01', 'b' ) ) ),
		);
	}

	public function test_decodes_the_emvco_appendix_example(): void {
		$objects = Tlv::decode( Vectors::emvco_appendix_b() );

		$this->assertSame(
			array( '00', '01', '29', '31', '52', '58', '59', '60', '64', '54', '53', '55', '56', '62', '91', '63' ),
			array_column( $objects, 0 )
		);
		$this->assertSame( 'BEST TRANSPORT', Tlv::find( $objects, '59' ) );
		$this->assertSame( '23.72', Tlv::find( $objects, '54' ) );
		$this->assertSame( 'A13A', Tlv::find( $objects, '63' ) );

		$language = Tlv::decode( (string) Tlv::find( $objects, '64' ) );
		$this->assertSame(
			array( array( '00', 'ZH' ), array( '01', '最佳运输' ), array( '02', '北京' ) ),
			$language
		);
	}

	public function test_round_trip(): void {
		$objects = array(
			array( '00', '01' ),
			array( '26', Tlv::encode( array( array( '00', 'example.com' ), array( '01', 'Tiếng Việt' ) ) ) ),
			array( '99', '1' ),
		);

		$this->assertSame( $objects, Tlv::decode( Tlv::encode( $objects ) ) );
	}

	public function test_find_returns_null_for_missing_ids(): void {
		$this->assertNull( Tlv::find( Tlv::decode( '000201' ), '01' ) );
	}

	/**
	 * @dataProvider undecodable
	 *
	 * @param string $data Malformed data.
	 */
	public function test_rejects_malformed_data( string $data ): void {
		$this->expectException( MalformedPayload::class );
		Tlv::decode( $data );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function undecodable(): array {
		return array(
			'empty'            => array( '' ),
			'short header'     => array( '000' ),
			'trailing header'  => array( '00020101' ),
			'non-digit length' => array( '00A201' ),
			'non-digit id'     => array( 'X00201' ),
			'zero length'      => array( '0000' ),
			'truncated value'  => array( '000501' ),
			'duplicate id'     => array( '000201000201' ),
			'invalid utf-8'    => array( "0002\xC3\x28" ),
		);
	}
}
