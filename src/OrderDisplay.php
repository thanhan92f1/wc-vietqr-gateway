<?php
/**
 * Shows the QR code and bank details to the customer.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use WC_Order;

/**
 * Renders the payment details on the thank-you page, the "My account" order
 * page and customer e-mails while the order is waiting for payment.
 *
 * The markup comes from templates/vietqr/*.php, which themes can override
 * in yourtheme/woocommerce/vietqr/.
 */
final class OrderDisplay {

	public const CONTEXT_PAGE  = 'page';
	public const CONTEXT_EMAIL = 'email';
	public const CONTEXT_PLAIN = 'plain';

	/**
	 * Thank-you and "view order" pages.
	 *
	 * @param int|string $order_id Order ID.
	 */
	public static function page( $order_id ): void {
		$order = wc_get_order( (int) $order_id );
		if ( $order instanceof WC_Order ) {
			self::render( $order, self::CONTEXT_PAGE );
		}
	}

	/**
	 * Customer e-mails (hooked to woocommerce_email_before_order_table).
	 *
	 * @param mixed $order         Order.
	 * @param mixed $sent_to_admin Whether the e-mail goes to the shop.
	 * @param mixed $plain_text    Whether the e-mail is plain text.
	 */
	public static function email( $order, $sent_to_admin = false, $plain_text = false ): void {
		if ( $sent_to_admin || ! $order instanceof WC_Order ) {
			return;
		}

		self::render( $order, $plain_text ? self::CONTEXT_PLAIN : self::CONTEXT_EMAIL );
	}

	/**
	 * Reminds the merchant what to look for on the bank statement.
	 *
	 * @param mixed $order Order being edited.
	 */
	public static function admin( $order ): void {
		if ( ! $order instanceof WC_Order || Plugin::GATEWAY_ID !== $order->get_payment_method() ) {
			return;
		}

		$content = $order->get_meta( OrderPayment::META_TRANSFER_CONTENT );
		if ( ! is_string( $content ) || '' === $content ) {
			return;
		}

		printf(
			'<p class="wc-vietqr-admin"><strong>%s</strong> <code>%s</code></p>',
			esc_html__( 'VietQR transfer content:', 'wc-vietqr-gateway' ),
			esc_html( $content )
		);
	}

	/**
	 * Renders the payment details if the order is still waiting for a VietQR payment.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $context One of the CONTEXT_* constants.
	 */
	public static function render( WC_Order $order, string $context ): void {
		if ( Plugin::GATEWAY_ID !== $order->get_payment_method() || ! $order->has_status( array( 'on-hold', 'pending' ) ) ) {
			return;
		}

		$payment = OrderPayment::for_order( $order );
		if ( null === $payment ) {
			return;
		}

		$data        = $payment->payload->encode();
		$qr_src      = null;
		$qr_download = null;

		if ( self::CONTEXT_PAGE === $context ) {
			$qr_src = QrRenderer::svg_data_uri( $data );
			$png    = QrRenderer::png( $data, 8 );
			if ( null !== $png ) {
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- data: URI of an image.
				$qr_download = 'data:image/png;base64,' . base64_encode( $png );
			}
		} elseif ( self::CONTEXT_EMAIL === $context ) {
			$cid = EmailQr::prepare( $data, $order->get_id() );
			if ( null !== $cid ) {
				$qr_src = 'cid:' . $cid;
			}
		}

		$settings     = get_option( 'woocommerce_' . Plugin::GATEWAY_ID . '_settings', array() );
		$instructions = is_array( $settings ) && isset( $settings['instructions'] ) && is_string( $settings['instructions'] ) ? $settings['instructions'] : '';

		wc_get_template(
			self::CONTEXT_PLAIN === $context ? 'vietqr/payment-details-plain.php' : 'vietqr/payment-details.php',
			array(
				'order'            => $order,
				'context'          => $context,
				'bank_name'        => $payment->bank_name(),
				'account_number'   => $payment->payload->account_number,
				'account_name'     => $payment->account_name,
				'amount'           => $payment->payload->amount,
				'transfer_content' => (string) $payment->payload->purpose,
				'qr_src'           => $qr_src,
				'qr_download'      => $qr_download,
				'instructions'     => $instructions,
			),
			'',
			plugin_dir_path( PLUGIN_FILE ) . 'templates/'
		);
	}
}
