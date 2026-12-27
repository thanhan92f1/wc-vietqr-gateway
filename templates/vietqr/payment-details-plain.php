<?php
/**
 * VietQR payment details for plain-text e-mails.
 *
 * Override it by copying it to yourtheme/woocommerce/vietqr/payment-details-plain.php.
 *
 * @package WcVietQr
 *
 * @var WC_Order $order            Order waiting for payment.
 * @var string   $bank_name        Short name of the beneficiary bank.
 * @var string   $account_number   Beneficiary account number.
 * @var string   $account_name     Account holder name.
 * @var int|null $amount           Amount in dong (null for free-amount codes).
 * @var string   $transfer_content Transfer content to enter.
 * @var string   $instructions     Merchant instructions.
 */

defined( 'ABSPATH' ) || exit;

echo "\n" . esc_html( mb_strtoupper( __( 'Pay by bank transfer with VietQR', 'wc-vietqr-gateway' ), 'UTF-8' ) ) . "\n\n";
echo esc_html__( 'Please make a bank transfer with the details below.', 'wc-vietqr-gateway' ) . "\n\n";

echo esc_html__( 'Bank', 'wc-vietqr-gateway' ) . ': ' . esc_html( $bank_name ) . "\n";
echo esc_html__( 'Account number', 'wc-vietqr-gateway' ) . ': ' . esc_html( $account_number ) . "\n";
if ( '' !== $account_name ) {
	echo esc_html__( 'Account holder', 'wc-vietqr-gateway' ) . ': ' . esc_html( $account_name ) . "\n";
}
if ( null !== $amount ) {
	echo esc_html__( 'Amount', 'wc-vietqr-gateway' ) . ': ' . esc_html( html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ) ) . "\n";
}
if ( '' !== $transfer_content ) {
	echo esc_html__( 'Transfer content', 'wc-vietqr-gateway' ) . ': ' . esc_html( $transfer_content ) . "\n";
}

echo "\n" . esc_html__( 'Your order is on hold until the transfer arrives in our account; we will confirm it by e-mail.', 'wc-vietqr-gateway' ) . "\n";

if ( '' !== trim( $instructions ) ) {
	echo "\n" . esc_html( wp_strip_all_tags( $instructions ) ) . "\n";
}

echo "\n----------------------------------------\n\n";
