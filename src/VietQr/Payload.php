<?php
/**
 * VietQR payload (NAPAS profile of EMVCo Merchant-Presented Mode).
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\VietQr;

use WcVietQr\Emv\Crc16;
use WcVietQr\Emv\MalformedPayload;
use WcVietQr\Emv\Tlv;

/**
 * A VietQR transfer request: "send this amount to this account at this bank,
 * with this transfer content".
 *
 * Layout produced by encode():
 *
 *     00 Payload Format Indicator      "01"
 *     01 Point of Initiation Method    "11" (static, no amount) or "12" (dynamic)
 *     38 Merchant Account Information  NAPAS template:
 *        00 GUID                       "A000000727"
 *        01 Beneficiary organisation   00 acquirer/bank BIN, 01 account or card number
 *        02 Service code               "QRIBFTTA" (to account) or "QRIBFTTC" (to card)
 *     53 Transaction Currency          "704" (VND, ISO 4217)
 *     54 Transaction Amount            whole dong, optional
 *     58 Country Code                  "VN"
 *     62 Additional Data Field         01 bill number, 08 purpose (transfer content), optional
 *     63 CRC                           CRC-16/CCITT-FALSE
 *
 * Instances are immutable and always valid: the constructor rejects anything
 * a banking app would refuse to scan.
 */
final class Payload {

	public const GUID            = 'A000000727';
	public const SERVICE_ACCOUNT = 'QRIBFTTA';
	public const SERVICE_CARD    = 'QRIBFTTC';
	public const CURRENCY_VND    = '704';
	public const COUNTRY_CODE    = 'VN';

	/** Largest amount that fits the 13 characters of ID "54". */
	public const MAX_AMOUNT = 9999999999999;

	/** EMVCo limit for the Additional Data Field sub-fields used here. */
	public const MAX_TEXT_LENGTH = 25;

	/** NAPAS account numbers are at most 19 characters. */
	public const MAX_ACCOUNT_LENGTH = 19;

	/**
	 * Builds a payload.
	 *
	 * @param string      $bin            Six-digit NAPAS bank identification number.
	 * @param string      $account_number Beneficiary account number (or card number for QRIBFTTC).
	 * @param int|null    $amount         Amount in dong, or null to let the payer type it.
	 * @param string|null $purpose        Transfer content (ID 62-08), printable ASCII, up to 25 characters.
	 * @param string      $service        Self::SERVICE_ACCOUNT or self::SERVICE_CARD.
	 * @param string|null $bill_number    Bill number (ID 62-01), printable ASCII, up to 25 characters.
	 *
	 * @throws MalformedPayload When a value is outside what VietQR allows.
	 */
	public function __construct(
		public readonly string $bin,
		public readonly string $account_number,
		public readonly ?int $amount = null,
		public readonly ?string $purpose = null,
		public readonly string $service = self::SERVICE_ACCOUNT,
		public readonly ?string $bill_number = null,
	) {
		if ( 1 !== preg_match( '/^[0-9]{6}$/D', $bin ) ) {
			throw new MalformedPayload( 'The bank BIN must be exactly 6 digits.' );
		}

		if ( self::SERVICE_ACCOUNT === $service ) {
			if ( 1 !== preg_match( '/^[A-Za-z0-9]{1,' . self::MAX_ACCOUNT_LENGTH . '}$/D', $account_number ) ) {
				throw new MalformedPayload( 'The account number must be 1 to 19 letters or digits.' );
			}
		} elseif ( self::SERVICE_CARD === $service ) {
			if ( 1 !== preg_match( '/^[0-9]{12,19}$/D', $account_number ) ) {
				throw new MalformedPayload( 'The card number must be 12 to 19 digits.' );
			}
		} else {
			throw new MalformedPayload( sprintf( 'Unknown VietQR service code "%s".', $service ) );
		}

		if ( null !== $amount && ( $amount < 1 || $amount > self::MAX_AMOUNT ) ) {
			throw new MalformedPayload( 'The amount must be a positive whole number of dong with at most 13 digits.' );
		}

		self::assert_text( $purpose, 'transfer content' );
		self::assert_text( $bill_number, 'bill number' );
	}

	/**
	 * Whether the code is meant for a single transaction (it carries an amount).
	 */
	public function is_dynamic(): bool {
		return null !== $this->amount;
	}

	/**
	 * The complete payload string, CRC included, ready to be put in a QR code.
	 */
	public function encode(): string {
		$account = Tlv::encode(
			array(
				array( '00', self::GUID ),
				array(
					'01',
					Tlv::encode(
						array(
							array( '00', $this->bin ),
							array( '01', $this->account_number ),
						)
					),
				),
				array( '02', $this->service ),
			)
		);

		$objects = array(
			array( '00', '01' ),
			array( '01', $this->is_dynamic() ? '12' : '11' ),
			array( '38', $account ),
			array( '53', self::CURRENCY_VND ),
		);
		if ( null !== $this->amount ) {
			$objects[] = array( '54', (string) $this->amount );
		}
		$objects[] = array( '58', self::COUNTRY_CODE );

		$additional = array();
		if ( null !== $this->bill_number ) {
			$additional[] = array( '01', $this->bill_number );
		}
		if ( null !== $this->purpose ) {
			$additional[] = array( '08', $this->purpose );
		}
		if ( array() !== $additional ) {
			$objects[] = array( '62', Tlv::encode( $additional ) );
		}

		$body = Tlv::encode( $objects ) . '6304';

		return $body . Crc16::hex( $body );
	}

	/**
	 * Parses and validates a VietQR payload.
	 *
	 * Data objects that VietQR transfers do not use (merchant category, name,
	 * city, other account templates...) are tolerated and ignored, so payloads
	 * printed by banks for merchants decode too.
	 *
	 * @param string $payload Payload as read from the QR code.
	 *
	 * @throws MalformedPayload When the payload is not a valid VietQR transfer request.
	 */
	public static function decode( string $payload ): self {
		$objects = Tlv::decode( $payload );

		$last = $objects[ count( $objects ) - 1 ];
		if ( '63' !== $last[0] || 1 !== preg_match( '/^[0-9A-Fa-f]{4}$/D', $last[1] ) ) {
			throw new MalformedPayload( 'The payload must end with a 4-character CRC (ID 63).' );
		}
		if ( ! Crc16::payload_is_valid( $payload ) ) {
			throw new MalformedPayload( 'The CRC does not match the payload.' );
		}
		if ( '01' !== $objects[0][1] || '00' !== $objects[0][0] ) {
			throw new MalformedPayload( 'The payload must start with Payload Format Indicator "01" (ID 00).' );
		}

		$initiation = Tlv::find( $objects, '01' );
		if ( null !== $initiation && '11' !== $initiation && '12' !== $initiation ) {
			throw new MalformedPayload( 'Point of Initiation Method (ID 01) must be "11" or "12".' );
		}

		$currency = Tlv::find( $objects, '53' );
		if ( null !== $currency && self::CURRENCY_VND !== $currency ) {
			throw new MalformedPayload( sprintf( 'VietQR transfers are in VND (704), not currency %s.', $currency ) );
		}

		$country = Tlv::find( $objects, '58' );
		if ( null !== $country && self::COUNTRY_CODE !== $country ) {
			throw new MalformedPayload( sprintf( 'Country code (ID 58) must be VN, got %s.', $country ) );
		}

		$template = Tlv::find( $objects, '38' );
		if ( null === $template ) {
			throw new MalformedPayload( 'There is no NAPAS merchant account information (ID 38).' );
		}
		$account = Tlv::decode( $template );
		$guid    = Tlv::find( $account, '00' );
		if ( null === $guid || self::GUID !== strtoupper( $guid ) ) {
			throw new MalformedPayload( 'ID 38 does not carry the NAPAS GUID A000000727.' );
		}
		$beneficiary = Tlv::find( $account, '01' );
		$service     = Tlv::find( $account, '02' );
		if ( null === $beneficiary || null === $service ) {
			throw new MalformedPayload( 'ID 38 must contain the beneficiary (01) and the service code (02).' );
		}
		$beneficiary    = Tlv::decode( $beneficiary );
		$bin            = Tlv::find( $beneficiary, '00' );
		$account_number = Tlv::find( $beneficiary, '01' );
		if ( null === $bin || null === $account_number ) {
			throw new MalformedPayload( 'The beneficiary must contain a BIN (00) and an account number (01).' );
		}

		$amount = Tlv::find( $objects, '54' );
		if ( null !== $amount ) {
			$amount = self::parse_amount( $amount );
		}

		$purpose     = null;
		$bill_number = null;
		$additional  = Tlv::find( $objects, '62' );
		if ( null !== $additional ) {
			$additional  = Tlv::decode( $additional );
			$purpose     = Tlv::find( $additional, '08' );
			$bill_number = Tlv::find( $additional, '01' );
		}

		return new self( $bin, $account_number, $amount, $purpose, $service, $bill_number );
	}

	/**
	 * Parses ID 54. EMVCo allows a decimal point; the dong has no minor unit,
	 * so only zeros may follow it ("150000", "150000." or "150000.00").
	 *
	 * @param string $value Raw ID 54 value.
	 *
	 * @throws MalformedPayload When the value is not a whole positive amount.
	 */
	private static function parse_amount( string $value ): int {
		if ( 1 !== preg_match( '/^([0-9]+)(?:\.0*)?$/D', $value, $match ) ) {
			throw new MalformedPayload( sprintf( 'Transaction amount "%s" is not a whole number of dong.', $value ) );
		}
		$digits = ltrim( $match[1], '0' );
		if ( '' === $digits || strlen( $digits ) > 13 ) {
			throw new MalformedPayload( sprintf( 'Transaction amount "%s" is out of range.', $value ) );
		}

		return (int) $digits;
	}

	/**
	 * Checks an Additional Data Field value: printable ASCII ("ans"), 1-25 characters.
	 *
	 * @param string|null $value Value or null when absent.
	 * @param string      $what  Field name for the error message.
	 *
	 * @throws MalformedPayload When the value is empty, too long or not printable ASCII.
	 */
	private static function assert_text( ?string $value, string $what ): void {
		if ( null === $value ) {
			return;
		}
		if ( 1 !== preg_match( '/^[\x20-\x7E]{1,' . self::MAX_TEXT_LENGTH . '}$/D', $value ) ) {
			throw new MalformedPayload( sprintf( 'The %s must be 1 to %d printable ASCII characters.', $what, self::MAX_TEXT_LENGTH ) );
		}
	}
}
