<?php
/**
 * Validation and normalisation of the gateway settings.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\VietQr;

/**
 * Pure functions that clean up what the merchant typed and reject values
 * that would produce a QR code banking apps refuse.
 *
 * Messages are plain English; the gateway translates them where it shows
 * them, so this class has no WordPress dependency and is unit-tested alone.
 */
final class SettingsValidator {

	/** Longest order number the template must still have room for. */
	public const WORST_CASE_ORDER_NUMBER = '9999999999';

	public const MAX_ACCOUNT_NAME_LENGTH = 100;

	/**
	 * Validates a bank BIN.
	 *
	 * @param string $bin Six-digit NAPAS BIN.
	 *
	 * @throws InvalidSetting When the BIN is not six digits.
	 */
	public static function bin( string $bin ): string {
		$bin = trim( $bin );
		if ( 1 !== preg_match( '/^[0-9]{6}$/D', $bin ) ) {
			throw new InvalidSetting( 'Choose the bank: its NAPAS BIN must be exactly 6 digits.', InvalidSetting::BIN );
		}

		return $bin;
	}

	/**
	 * Normalises an account number. Spaces, dots and dashes that people copy
	 * from bank documents ("0123 456 789", "0123-456-789") are removed.
	 *
	 * @param string $account Account number as typed.
	 *
	 * @throws InvalidSetting When the account number is empty, too long or has other characters.
	 */
	public static function account_number( string $account ): string {
		$account = (string) preg_replace( '/[\s.\-]+/u', '', $account );
		if ( '' === $account ) {
			throw new InvalidSetting( 'Enter the account number that receives the transfers.', InvalidSetting::ACCOUNT_NUMBER_EMPTY );
		}
		if ( 1 !== preg_match( '/^[A-Za-z0-9]{1,' . Payload::MAX_ACCOUNT_LENGTH . '}$/D', $account ) ) {
			throw new InvalidSetting( 'The account number may only contain letters and digits, at most 19 of them.', InvalidSetting::ACCOUNT_NUMBER_FORMAT );
		}

		return $account;
	}

	/**
	 * Normalises the account holder name shown next to the QR code.
	 *
	 * Diacritics are kept (the name is only displayed, it is not part of the
	 * QR payload); whitespace is collapsed.
	 *
	 * @param string $name Account holder name.
	 *
	 * @throws InvalidSetting When the name is empty or too long.
	 */
	public static function account_name( string $name ): string {
		$name = trim( (string) preg_replace( '/\s+/u', ' ', $name ) );
		if ( '' === $name ) {
			throw new InvalidSetting( 'Enter the account holder name exactly as the bank shows it.', InvalidSetting::ACCOUNT_NAME_EMPTY );
		}
		if ( mb_strlen( $name, 'UTF-8' ) > self::MAX_ACCOUNT_NAME_LENGTH ) {
			throw new InvalidSetting( 'The account holder name is too long (at most 100 characters).', InvalidSetting::ACCOUNT_NAME_LENGTH );
		}

		return $name;
	}

	/**
	 * Validates the transfer content template.
	 *
	 * The template must identify the order, and its fixed text must leave room
	 * for a ten-digit order number within the 25-character limit, using only
	 * letters, digits and spaces (Vietnamese letters are transliterated).
	 *
	 * @param string $template Template as typed; an empty value means the default.
	 *
	 * @throws InvalidSetting When the template is unusable.
	 */
	public static function transfer_template( string $template ): string {
		$template = trim( (string) preg_replace( '/\s+/u', ' ', $template ) );
		if ( '' === $template ) {
			return TransferContent::DEFAULT_TEMPLATE;
		}

		if ( ! str_contains( $template, TransferContent::PLACEHOLDER_ORDER_NUMBER ) && ! str_contains( $template, TransferContent::PLACEHOLDER_ORDER_ID ) ) {
			throw new InvalidSetting( 'The transfer content must contain {order_number} or {order_id}, otherwise payments cannot be matched to orders.', InvalidSetting::TEMPLATE_PLACEHOLDER );
		}

		$fixed = TransferContent::transliterate(
			str_replace( array( TransferContent::PLACEHOLDER_ORDER_NUMBER, TransferContent::PLACEHOLDER_ORDER_ID ), '', $template )
		);
		if ( 1 !== preg_match( '/^[A-Za-z0-9 ]*$/D', $fixed ) ) {
			throw new InvalidSetting( 'Apart from the placeholders, the transfer content may only contain letters, digits and spaces: many banks reject other characters.', InvalidSetting::TEMPLATE_CHARACTERS );
		}

		$longest = TransferContent::sanitize(
			str_replace(
				array( TransferContent::PLACEHOLDER_ORDER_NUMBER, TransferContent::PLACEHOLDER_ORDER_ID ),
				self::WORST_CASE_ORDER_NUMBER,
				TransferContent::transliterate( $template )
			)
		);
		if ( strlen( $longest ) > TransferContent::MAX_LENGTH ) {
			throw new InvalidSetting( 'The transfer content is too long: with a 10-digit order number it must fit in 25 characters.', InvalidSetting::TEMPLATE_LENGTH );
		}

		return $template;
	}
}
