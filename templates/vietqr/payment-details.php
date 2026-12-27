<?php
/**
 * VietQR payment details: QR code and bank transfer information.
 *
 * Used on the thank-you page, the "My account" order page and HTML e-mails.
 * Override it by copying it to yourtheme/woocommerce/vietqr/payment-details.php.
 * Inline styles only, so that it also renders in e-mail clients.
 *
 * @package WcVietQr
 *
 * @var WC_Order    $order            Order waiting for payment.
 * @var string      $context          "page" or "email".
 * @var string      $bank_name        Short name of the beneficiary bank.
 * @var string      $account_number   Beneficiary account number.
 * @var string      $account_name     Account holder name.
 * @var int|null    $amount           Amount in dong (null for free-amount codes).
 * @var string      $transfer_content Transfer content to enter.
 * @var string|null $qr_src           Image URL (data: URI on pages, cid: URL in e-mails) or null.
 * @var string|null $qr_download      PNG data: URI to save the code, or null.
 * @var string      $instructions     Merchant instructions.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="wc-vietqr" style="margin: 0 0 2em; padding: 1em; border: 1px solid #e5e5e5; border-radius: 4px;">
	<h2 class="wc-vietqr__title" style="margin-top: 0;"><?php esc_html_e( 'Pay by bank transfer with VietQR', 'wc-vietqr-gateway' ); ?></h2>

	<?php if ( null !== $qr_src ) : ?>
		<p class="wc-vietqr__intro"><?php esc_html_e( 'Scan this code with your banking app: the account, amount and transfer content are filled in for you.', 'wc-vietqr-gateway' ); ?></p>
		<p class="wc-vietqr__code" style="text-align: center;">
			<img src="<?php echo esc_attr( $qr_src ); ?>" width="240" height="240" style="width: 240px; max-width: 100%; height: auto;"
				alt="<?php /* translators: %s: order number. */ echo esc_attr( sprintf( __( 'VietQR code for order %s', 'wc-vietqr-gateway' ), $order->get_order_number() ) ); ?>" />
		</p>
		<?php if ( null !== $qr_download ) : ?>
			<p class="wc-vietqr__download" style="text-align: center;">
				<a href="<?php echo esc_attr( $qr_download ); ?>" download="<?php echo esc_attr( 'vietqr-' . $order->get_order_number() . '.png' ); ?>"><?php esc_html_e( 'Save the QR image (to open it from your banking app on this phone)', 'wc-vietqr-gateway' ); ?></a>
			</p>
		<?php endif; ?>
	<?php else : ?>
		<p class="wc-vietqr__intro"><?php esc_html_e( 'Please make a bank transfer with the details below.', 'wc-vietqr-gateway' ); ?></p>
	<?php endif; ?>

	<table class="wc-vietqr__details shop_table" cellspacing="0" cellpadding="6" style="width: 100%; border-collapse: collapse;">
		<tbody>
			<tr>
				<th scope="row" style="text-align: left;"><?php esc_html_e( 'Bank', 'wc-vietqr-gateway' ); ?></th>
				<td><?php echo esc_html( $bank_name ); ?></td>
			</tr>
			<tr>
				<th scope="row" style="text-align: left;"><?php esc_html_e( 'Account number', 'wc-vietqr-gateway' ); ?></th>
				<td><strong><?php echo esc_html( $account_number ); ?></strong></td>
			</tr>
			<?php if ( '' !== $account_name ) : ?>
				<tr>
					<th scope="row" style="text-align: left;"><?php esc_html_e( 'Account holder', 'wc-vietqr-gateway' ); ?></th>
					<td><?php echo esc_html( $account_name ); ?></td>
				</tr>
			<?php endif; ?>
			<?php if ( null !== $amount ) : ?>
				<tr>
					<th scope="row" style="text-align: left;"><?php esc_html_e( 'Amount', 'wc-vietqr-gateway' ); ?></th>
					<td><strong><?php echo wp_kses_post( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) ); ?></strong></td>
				</tr>
			<?php endif; ?>
			<?php if ( '' !== $transfer_content ) : ?>
				<tr>
					<th scope="row" style="text-align: left;"><?php esc_html_e( 'Transfer content', 'wc-vietqr-gateway' ); ?></th>
					<td><strong><code><?php echo esc_html( $transfer_content ); ?></code></strong></td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>

	<p class="wc-vietqr__note"><?php esc_html_e( 'Your order is on hold until the transfer arrives in our account; we will confirm it by e-mail.', 'wc-vietqr-gateway' ); ?></p>

	<?php if ( '' !== trim( $instructions ) ) : ?>
		<div class="wc-vietqr__instructions"><?php echo wp_kses_post( wpautop( wptexturize( $instructions ) ) ); ?></div>
	<?php endif; ?>
</section>
