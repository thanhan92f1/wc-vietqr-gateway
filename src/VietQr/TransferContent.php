<?php
/**
 * Transfer content ("nội dung chuyển khoản") built from a template.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\VietQr;

/**
 * Turns a merchant template such as "DH {order_number}" into the text the
 * customer's banking app puts in the transfer description.
 *
 * Bank apps and interbank messages are unreliable with anything but plain
 * letters, digits and spaces: Vietnamese diacritics are often dropped or
 * mangled and some banks reject punctuation outright. The content is
 * therefore transliterated to ASCII and reduced to [A-Za-z0-9 ], and kept
 * within the 25 characters EMVCo allows for ID 62-08.
 */
final class TransferContent {

	public const MAX_LENGTH = Payload::MAX_TEXT_LENGTH;

	public const PLACEHOLDER_ORDER_NUMBER = '{order_number}';
	public const PLACEHOLDER_ORDER_ID     = '{order_id}';

	/** Default template: short, unambiguous and easy to search for in a bank statement. */
	public const DEFAULT_TEMPLATE = 'DH{order_number}';

	/**
	 * Vietnamese letters with diacritics and their ASCII base letters.
	 *
	 * @var array<string, string>
	 */
	private const TRANSLITERATION = array(
		'a' => 'àáảãạăằắẳẵặâầấẩẫậ',
		'A' => 'ÀÁẢÃẠĂẰẮẲẴẶÂẦẤẨẪẬ',
		'd' => 'đ',
		'D' => 'Đ',
		'e' => 'èéẻẽẹêềếểễệ',
		'E' => 'ÈÉẺẼẸÊỀẾỂỄỆ',
		'i' => 'ìíỉĩị',
		'I' => 'ÌÍỈĨỊ',
		'o' => 'òóỏõọôồốổỗộơờớởỡợ',
		'O' => 'ÒÓỎÕỌÔỒỐỔỖỘƠỜỚỞỠỢ',
		'u' => 'ùúủũụưừứửữự',
		'U' => 'ÙÚỦŨỤƯỪỨỬỮỰ',
		'y' => 'ỳýỷỹỵ',
		'Y' => 'ỲÝỶỸỴ',
	);

	/**
	 * Renders a template for one order.
	 *
	 * If the result would be longer than 25 characters (a very long custom
	 * order number), the order number alone is used instead so that the
	 * important part is never cut off; it is truncated only as a last resort.
	 *
	 * @param string $template     Template with {order_number} and/or {order_id}.
	 * @param string $order_number Order number as shown to the customer (may contain a prefix).
	 * @param int    $order_id     Internal order ID.
	 */
	public static function render( string $template, string $order_number, int $order_id ): string {
		$number  = self::sanitize( $order_number );
		$content = self::sanitize(
			strtr(
				self::transliterate( $template ),
				array(
					self::PLACEHOLDER_ORDER_NUMBER => $number,
					self::PLACEHOLDER_ORDER_ID     => (string) $order_id,
				)
			)
		);

		if ( strlen( $content ) > self::MAX_LENGTH ) {
			$content = '' !== $number ? $number : (string) $order_id;
		}
		if ( '' === $content ) {
			$content = (string) $order_id;
		}

		return substr( $content, 0, self::MAX_LENGTH );
	}

	/**
	 * Reduces text to ASCII letters, digits and single spaces.
	 *
	 * @param string $text Any UTF-8 text.
	 */
	public static function sanitize( string $text ): string {
		$text = (string) preg_replace( '/\s+/u', ' ', self::transliterate( $text ) );
		$text = (string) preg_replace( '/[^A-Za-z0-9 ]+/', '', $text );

		return trim( (string) preg_replace( '/ {2,}/', ' ', $text ) );
	}

	/**
	 * Replaces Vietnamese letters with diacritics by their base letter
	 * ("Đơn hàng" becomes "Don hang"). Other characters are left alone.
	 *
	 * @param string $text UTF-8 text.
	 */
	public static function transliterate( string $text ): string {
		static $map = null;
		if ( null === $map ) {
			$map = array();
			foreach ( self::TRANSLITERATION as $ascii => $letters ) {
				foreach ( mb_str_split( $letters, 1, 'UTF-8' ) as $letter ) {
					$map[ $letter ] = $ascii;
				}
			}
		}

		// Decomposed input (base letter + combining marks, as typed on some
		// keyboards) is handled by dropping the combining diacritical marks.
		$text = (string) preg_replace( '/[\x{0300}-\x{036F}]/u', '', $text );

		return strtr( $text, $map );
	}
}
