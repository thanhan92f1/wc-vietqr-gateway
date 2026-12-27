<?php
/**
 * Gateway behaviour inside WooCommerce.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Integration;

use WC_Order;
use WcVietQr\Gateway;
use WcVietQr\OrderPayment;
use WcVietQr\VietQr\Payload;

/**
 * @covers \WcVietQr\Gateway
 * @covers \WcVietQr\OrderPayment
 * @covers \WcVietQr\Plugin
 */
final class GatewayTest extends TestCase {

	public function test_gateway_is_registered_with_woocommerce(): void {
		$this->assertContains( Gateway::class, apply_filters( 'woocommerce_payment_gateways', array() ) );
		$this->assertArrayHasKey( Gateway::ID, WC()->payment_gateways()->payment_gateways() );
	}

	public function test_available_for_a_configured_vnd_shop(): void {
		$this->assertTrue( $this->gateway()->is_available() );
	}

	public function test_unavailable_in_other_currencies(): void {
		update_option( 'woocommerce_currency', 'USD' );

		$this->assertFalse( $this->gateway()->is_available() );
	}

	public function test_unavailable_until_the_account_is_configured(): void {
		update_option( 'woocommerce_' . Gateway::ID . '_settings', array_merge( self::SETTINGS, array( 'account_number' => '' ) ) );

		$this->assertFalse( $this->gateway()->is_available() );
	}

	public function test_unavailable_when_disabled(): void {
		update_option( 'woocommerce_' . Gateway::ID . '_settings', array_merge( self::SETTINGS, array( 'enabled' => 'no' ) ) );

		$this->assertFalse( $this->gateway()->is_available() );
	}

	public function test_process_payment_puts_the_order_on_hold_and_records_the_details(): void {
		$order  = $this->create_order();
		$result = $this->gateway()->process_payment( $order->get_id() );

		$this->assertSame( 'success', $result['result'] );
		$this->assertArrayHasKey( 'redirect', $result );
		$this->assertStringContainsString( 'order-received', (string) $result['redirect'] );

		$order = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $order );
		$this->assertSame( 'on-hold', $order->get_status() );
		$this->assertFalse( $order->is_paid() );
		$this->assertSame( '970436', $order->get_meta( OrderPayment::META_BIN ) );
		$this->assertSame( self::ACCOUNT_NUMBER, $order->get_meta( OrderPayment::META_ACCOUNT_NUMBER ) );
		$this->assertSame( 'DH' . $order->get_order_number(), $order->get_meta( OrderPayment::META_TRANSFER_CONTENT ) );

		$payment = OrderPayment::for_order( $order );
		$this->assertNotNull( $payment );

		// The QR payload a phone would scan.
		$decoded = Payload::decode( $payment->payload->encode() );
		$this->assertSame( 300000, $decoded->amount );
		$this->assertSame( '970436', $decoded->bin );
		$this->assertSame( self::ACCOUNT_NUMBER, $decoded->account_number );
		$this->assertSame( 'DH' . $order->get_order_number(), $decoded->purpose );
	}

	public function test_details_do_not_change_when_settings_change_later(): void {
		$order = $this->create_order();
		$this->gateway()->process_payment( $order->get_id() );

		update_option( 'woocommerce_' . Gateway::ID . '_settings', array_merge( self::SETTINGS, array( 'account_number' => '999999' ) ) );

		$order = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $order );

		$payment = OrderPayment::for_order( $order );
		$this->assertNotNull( $payment );
		$this->assertSame( self::ACCOUNT_NUMBER, $payment->payload->account_number );
	}

	public function test_free_orders_are_completed_immediately(): void {
		$order  = $this->create_order( 0 );
		$result = $this->gateway()->process_payment( $order->get_id() );

		$this->assertSame( 'success', $result['result'] );
		$order = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $order );
		$this->assertTrue( $order->is_paid() );
	}

	public function test_orders_in_other_currencies_have_no_qr(): void {
		$order = $this->create_order();
		$this->gateway()->process_payment( $order->get_id() );
		$order = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $order );

		$order->set_currency( 'USD' );

		$this->assertNull( OrderPayment::for_order( $order ) );
	}

	public function test_process_payment_fails_cleanly_without_an_account(): void {
		update_option( 'woocommerce_' . Gateway::ID . '_settings', array_merge( self::SETTINGS, array( 'bank_bin' => '' ) ) );
		$order = $this->create_order();

		$result = $this->gateway()->process_payment( $order->get_id() );

		$this->assertSame( 'failure', $result['result'] );
		wc_clear_notices();
	}

	public function test_settings_are_normalised_and_invalid_values_rejected(): void {
		$gateway = $this->gateway();
		$prefix  = 'woocommerce_' . Gateway::ID . '_';

		$gateway->set_post_data(
			array(
				$prefix . 'enabled'           => '1',
				$prefix . 'title'             => 'VietQR',
				$prefix . 'description'       => '',
				$prefix . 'bank_bin'          => '970415',
				$prefix . 'account_number'    => ' 1010-2020 3030 ',
				$prefix . 'account_name'      => '  TRAN   THI B ',
				$prefix . 'transfer_template' => 'DH-{order_number}',
				$prefix . 'instructions'      => '',
			)
		);
		$gateway->process_admin_options();

		$saved = get_option( $prefix . 'settings' );
		$this->assertIsArray( $saved );
		$this->assertSame( '970415', $saved['bank_bin'] );
		$this->assertSame( '101020203030', $saved['account_number'] );
		$this->assertSame( 'TRAN THI B', $saved['account_name'] );
		// The invalid template is rejected and the previous value kept.
		$this->assertSame( 'DH{order_number}', $saved['transfer_template'] );

		$errors = $gateway->get_errors();
		$this->assertCount( 1, $errors );
		$this->assertStringContainsString( 'letters, digits and spaces', $errors[0] );
	}

	public function test_bank_options_can_be_filtered(): void {
		$filter = static function ( array $banks ): array {
			$banks[] = array(
				'bin'        => '123456',
				'short_name' => 'Example Bank',
				'name'       => 'Example Bank Ltd',
			);
			$banks[] = array(
				'bin'        => 'invalid',
				'short_name' => 'Broken',
				'name'       => 'Broken',
			);
			return $banks;
		};
		add_filter( 'wc_vietqr_banks', $filter );

		$options = Gateway::bank_options();

		remove_filter( 'wc_vietqr_banks', $filter );
		$this->assertArrayHasKey( '123456', $options );
		$this->assertArrayHasKey( '970436', $options );
		$this->assertNotContains( 'Broken – Broken', $options );
		$this->assertSame( '', array_key_first( $options ) );
	}
}
