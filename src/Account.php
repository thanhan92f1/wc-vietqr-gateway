<?php
/**
 * The bank account that receives transfers.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use WcVietQr\VietQr\InvalidSetting;
use WcVietQr\VietQr\SettingsValidator;

/**
 * A complete, validated beneficiary: bank BIN, account number and holder name.
 */
final class Account {

	/**
	 * Creates an account; use from_settings() for untrusted input.
	 *
	 * @param string $bin    Six-digit NAPAS BIN.
	 * @param string $number Account number.
	 * @param string $name   Account holder name, shown to the customer.
	 */
	public function __construct(
		public readonly string $bin,
		public readonly string $number,
		public readonly string $name,
	) {
	}

	/**
	 * Builds the account from the gateway settings, or returns null when the
	 * merchant has not finished configuring it.
	 *
	 * @param array<string, mixed> $settings Gateway settings.
	 */
	public static function from_settings( array $settings ): ?self {
		try {
			return new self(
				SettingsValidator::bin( self::text( $settings, 'bank_bin' ) ),
				SettingsValidator::account_number( self::text( $settings, 'account_number' ) ),
				SettingsValidator::account_name( self::text( $settings, 'account_name' ) )
			);
		} catch ( InvalidSetting $e ) {
			return null;
		}
	}

	/**
	 * Short name of the bank, or its BIN when the bank is not in the list.
	 */
	public function bank_name(): string {
		$bank = Banks::find( $this->bin );

		return null !== $bank ? $bank['short_name'] : $this->bin;
	}

	/**
	 * Reads a scalar setting as a string.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $key      Key.
	 */
	private static function text( array $settings, string $key ): string {
		$value = $settings[ $key ] ?? '';

		return is_scalar( $value ) ? (string) $value : '';
	}
}
