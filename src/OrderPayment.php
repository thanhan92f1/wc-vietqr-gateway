<?php
/**
 * VietQR payment details stored on an order.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use WC_Order;
use WcVietQr\Emv\MalformedPayload;
use WcVietQr\VietQr\Payload;

/**
 * The beneficiary and transfer content are copied onto the order when it is
 * placed, so the QR code a customer sees later (thank-you page, e-mail, "My
 * account") never changes if the merchant edits the settings afterwards.
 */
final class OrderPayment {

	public const META_BIN              = '_wc_vietqr_bin';
	public const META_ACCOUNT_NUMBER   = '_wc_vietqr_account_number';
	public const META_ACCOUNT_NAME     = '_wc_vietqr_account_name';
	public const META_TRANSFER_CONTENT = '_wc_vietqr_transfer_content';

	/**
	 * Use for_order().
	 *
	 * @param Payload $payload      Payload for the order.
	 * @param string  $account_name Account holder name.
	 */
	private function __construct(
		public readonly Payload $payload,
		public readonly string $account_name,
	) {
	}

	/**
	 * Copies the beneficiary and transfer content onto the order (not saved).
	 *
	 * @param WC_Order $order            Order.
	 * @param Account  $account          Beneficiary.
	 * @param string   $transfer_content Rendered transfer content.
	 */
	public static function record( WC_Order $order, Account $account, string $transfer_content ): void {
		$order->update_meta_data( self::META_BIN, $account->bin );
		$order->update_meta_data( self::META_ACCOUNT_NUMBER, $account->number );
		$order->update_meta_data( self::META_ACCOUNT_NAME, $account->name );
		$order->update_meta_data( self::META_TRANSFER_CONTENT, $transfer_content );
	}

	/**
	 * Payment details of an order, or null if it was not placed with this
	 * gateway, is not in VND, or its stored details are unusable.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function for_order( WC_Order $order ): ?self {
		if ( 'VND' !== $order->get_currency() ) {
			return null;
		}

		$bin     = self::meta( $order, self::META_BIN );
		$account = self::meta( $order, self::META_ACCOUNT_NUMBER );
		if ( '' === $bin || '' === $account ) {
			return null;
		}

		$content = self::meta( $order, self::META_TRANSFER_CONTENT );
		$amount  = (int) round( (float) $order->get_total() );

		try {
			$payload = new Payload( $bin, $account, $amount > 0 ? $amount : null, '' !== $content ? $content : null );
		} catch ( MalformedPayload $e ) {
			return null;
		}

		return new self( $payload, self::meta( $order, self::META_ACCOUNT_NAME ) );
	}

	/**
	 * Short name of the beneficiary bank, or its BIN when unknown.
	 */
	public function bank_name(): string {
		return ( new Account( $this->payload->bin, $this->payload->account_number, $this->account_name ) )->bank_name();
	}

	/**
	 * Reads a string meta value.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $key   Meta key.
	 */
	private static function meta( WC_Order $order, string $key ): string {
		$value = $order->get_meta( $key );

		return is_scalar( $value ) ? (string) $value : '';
	}
}
