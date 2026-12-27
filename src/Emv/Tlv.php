<?php
/**
 * EMVCo ID-length-value encoding.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Emv;

/**
 * Encodes and decodes EMVCo QR data objects.
 *
 * Each data object is a two-digit ID, a two-digit length and the value. The
 * length counts characters, not bytes (EMVCo MPM 4.4.1.1), which only matters
 * for UTF-8 values such as the Merchant Information - Language Template.
 *
 * Data objects are passed around as ordered lists of [id, value] pairs rather
 * than as id => value maps, because PHP silently turns numeric string keys
 * such as "38" into integers.
 */
final class Tlv {

	public const MAX_LENGTH = 99;

	/**
	 * Encodes data objects in the given order.
	 *
	 * @param list<array{0: string, 1: string}> $objects [id, value] pairs.
	 *
	 * @throws MalformedPayload When an ID or value cannot be encoded.
	 */
	public static function encode( array $objects ): string {
		$out  = '';
		$seen = array();

		foreach ( $objects as list( $id, $value ) ) {
			if ( 1 !== preg_match( '/^[0-9]{2}$/D', $id ) ) {
				throw new MalformedPayload( sprintf( 'Data object ID "%s" must be two digits.', $id ) );
			}
			if ( isset( $seen[ $id ] ) ) {
				throw new MalformedPayload( sprintf( 'Data object ID %s appears more than once.', $id ) );
			}
			$seen[ $id ] = true;

			if ( ! mb_check_encoding( $value, 'UTF-8' ) ) {
				throw new MalformedPayload( sprintf( 'Data object %s is not valid UTF-8.', $id ) );
			}
			$length = mb_strlen( $value, 'UTF-8' );
			if ( $length < 1 || $length > self::MAX_LENGTH ) {
				throw new MalformedPayload( sprintf( 'Data object %s must be 1 to %d characters long, got %d.', $id, self::MAX_LENGTH, $length ) );
			}

			$out .= $id . sprintf( '%02d', $length ) . $value;
		}

		return $out;
	}

	/**
	 * Decodes a string of data objects (a payload or a template value).
	 *
	 * @param string $data Encoded data objects.
	 *
	 * @return list<array{0: string, 1: string}> [id, value] pairs in payload order.
	 *
	 * @throws MalformedPayload When the data is truncated, not UTF-8 or repeats an ID.
	 */
	public static function decode( string $data ): array {
		if ( '' === $data ) {
			throw new MalformedPayload( 'There are no data objects to decode.' );
		}

		$chars = preg_split( '//u', $data, -1, PREG_SPLIT_NO_EMPTY );
		if ( false === $chars ) {
			throw new MalformedPayload( 'The payload is not valid UTF-8.' );
		}

		$objects  = array();
		$seen     = array();
		$total    = count( $chars );
		$position = 0;

		while ( $position < $total ) {
			if ( $position + 4 > $total ) {
				throw new MalformedPayload( sprintf( 'Truncated data object header at character %d.', $position ) );
			}

			$id     = implode( '', array_slice( $chars, $position, 2 ) );
			$length = implode( '', array_slice( $chars, $position + 2, 2 ) );
			if ( 1 !== preg_match( '/^[0-9]{2}$/D', $id ) || 1 !== preg_match( '/^[0-9]{2}$/D', $length ) ) {
				throw new MalformedPayload( sprintf( 'Invalid data object header "%s%s" at character %d.', $id, $length, $position ) );
			}

			$length = (int) $length;
			if ( 0 === $length ) {
				throw new MalformedPayload( sprintf( 'Data object %s has a zero length.', $id ) );
			}
			if ( $position + 4 + $length > $total ) {
				throw new MalformedPayload( sprintf( 'Data object %s is truncated: %d characters announced.', $id, $length ) );
			}
			if ( isset( $seen[ $id ] ) ) {
				throw new MalformedPayload( sprintf( 'Data object ID %s appears more than once.', $id ) );
			}
			$seen[ $id ] = true;

			$objects[] = array( $id, implode( '', array_slice( $chars, $position + 4, $length ) ) );

			$position += 4 + $length;
		}

		return $objects;
	}

	/**
	 * Looks up the value of a data object.
	 *
	 * @param list<array{0: string, 1: string}> $objects Decoded data objects.
	 * @param string                            $id      Two-digit ID.
	 */
	public static function find( array $objects, string $id ): ?string {
		foreach ( $objects as list( $object_id, $value ) ) {
			if ( $object_id === $id ) {
				return $value;
			}
		}

		return null;
	}
}
