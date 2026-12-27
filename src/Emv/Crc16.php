<?php
/**
 * CRC-16/CCITT-FALSE checksum used by EMVCo QR codes.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Emv;

/**
 * CRC-16 with polynomial 0x1021, initial value 0xFFFF, no reflection and no
 * final XOR (the "CCITT-FALSE" variant in the CRC catalogue). This is what
 * EMVCo Merchant-Presented Mode section 4.7.3 asks for: ISO/IEC 13239,
 * polynomial '1021', initial value 'FFFF', computed over every data object up
 * to and including the ID and length of the CRC object ("6304").
 */
final class Crc16 {

	private const POLYNOMIAL = 0x1021;

	/**
	 * Lookup table, built on first use.
	 *
	 * @var array<int, int>|null
	 */
	private static ?array $table = null;

	/**
	 * Checksum of a byte string.
	 *
	 * @param string $data Raw bytes (UTF-8 text is checksummed byte by byte).
	 */
	public static function checksum( string $data ): int {
		$table  = self::table();
		$crc    = 0xFFFF;
		$length = strlen( $data );

		for ( $i = 0; $i < $length; $i++ ) {
			$crc = ( ( $crc << 8 ) & 0xFFFF ) ^ $table[ ( ( $crc >> 8 ) ^ ord( $data[ $i ] ) ) & 0xFF ];
		}

		return $crc;
	}

	/**
	 * Checksum as the four upper-case hex characters stored in ID "63".
	 *
	 * @param string $data Raw bytes.
	 */
	public static function hex( string $data ): string {
		return sprintf( '%04X', self::checksum( $data ) );
	}

	/**
	 * Whether a complete EMVCo payload ends with a correct "6304XXXX" CRC.
	 *
	 * Only the trailer is inspected; use Tlv::decode() to check the structure.
	 * Lower-case hex digits are accepted although the spec mandates upper case.
	 *
	 * @param string $payload Complete payload.
	 */
	public static function payload_is_valid( string $payload ): bool {
		if ( strlen( $payload ) < 8 || 1 !== preg_match( '/6304([0-9A-Fa-f]{4})$/D', $payload, $match ) ) {
			return false;
		}

		return strtoupper( $match[1] ) === self::hex( substr( $payload, 0, -4 ) );
	}

	/**
	 * Builds the 256-entry table for a most-significant-bit-first CRC.
	 *
	 * @return array<int, int>
	 */
	private static function table(): array {
		if ( null === self::$table ) {
			$table = array();
			for ( $byte = 0; $byte < 256; $byte++ ) {
				$value = $byte << 8;
				for ( $bit = 0; $bit < 8; $bit++ ) {
					$value = ( ( $value & 0x8000 ) ? ( ( $value << 1 ) ^ self::POLYNOMIAL ) : ( $value << 1 ) ) & 0xFFFF;
				}
				$table[ $byte ] = $value;
			}
			self::$table = $table;
		}

		return self::$table;
	}
}
