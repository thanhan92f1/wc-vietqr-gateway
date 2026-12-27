<?php
/**
 * QR code on the thank-you page and in e-mails.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Integration;

use WC_Order;
use WcVietQr\EmailQr;
use WcVietQr\OrderDisplay;
use WcVietQr\OrderPayment;

/**
 * @covers \WcVietQr\OrderDisplay
 * @covers \WcVietQr\EmailQr
 */
final class DisplayTest extends TestCase {

	public function set_up(): void {
		parent::set_up();
		EmailQr::reset();
		reset_phpmailer_instance();
	}

	public function tear_down(): void {
		EmailQr::reset();
		reset_phpmailer_instance();
		parent::tear_down();
	}

	/**
	 * Places an order with the gateway and returns it reloaded.
	 */
	private function placed_order(): WC_Order {
		$order = $this->create_order();
		$this->gateway()->process_payment( $order->get_id() );
		$order = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $order );

		return $order;
	}

	/**
	 * Output of an action.
	 *
	 * @param string $hook    Action.
	 * @param mixed  ...$args Arguments.
	 */
	private function capture( string $hook, ...$args ): string {
		ob_start();
		do_action( $hook, ...$args );
		return (string) ob_get_clean();
	}

	public function test_thank_you_page_shows_the_qr_code_and_bank_details(): void {
		$order = $this->placed_order();

		$html = $this->capture( 'woocommerce_thankyou_vietqr', $order->get_id() );

		$this->assertStringContainsString( 'data:image/svg+xml;base64,', $html );
		$this->assertStringContainsString( 'Vietcombank', $html );
		$this->assertStringContainsString( self::ACCOUNT_NUMBER, $html );
		$this->assertStringContainsString( 'NGUYEN VAN A', $html );
		$this->assertStringContainsString( 'DH' . $order->get_order_number(), $html );
		$this->assertStringContainsString( 'Thank you!', $html );
		$this->assertStringContainsString( 'data:image/png;base64,', $html, 'download link for the PNG' );

		$this->assertSame( 1, preg_match( '#src="data:image/svg\+xml;base64,([A-Za-z0-9+/=]+)"#', $html, $match ) );
		$svg = base64_decode( $match[1], true );
		$this->assertIsString( $svg );
		$this->assertStringContainsString( '<svg', $svg );
	}

	public function test_my_account_order_page_shows_the_qr_code(): void {
		$order = $this->placed_order();

		$this->assertStringContainsString( 'data:image/svg+xml;base64,', $this->capture( 'woocommerce_view_order', $order->get_id() ) );
	}

	public function test_nothing_is_shown_once_the_order_is_paid(): void {
		$order = $this->placed_order();
		$order->update_status( 'processing' );

		$this->assertSame( '', $this->capture( 'woocommerce_thankyou_vietqr', $order->get_id() ) );
	}

	public function test_nothing_is_shown_for_other_payment_methods(): void {
		$order = $this->placed_order();
		$order->set_payment_method( 'bacs' );
		$order->save();

		// WooCommerce prints its own order details on this hook; ours must be absent.
		$this->assertStringNotContainsString( 'wc-vietqr', $this->capture( 'woocommerce_view_order', $order->get_id() ) );
	}

	public function test_on_hold_email_embeds_the_qr_code_as_an_inline_png(): void {
		$order = $this->placed_order();
		reset_phpmailer_instance();

		$emails = WC()->mailer()->get_emails();
		$this->assertArrayHasKey( 'WC_Email_Customer_On_Hold_Order', $emails );
		$emails['WC_Email_Customer_On_Hold_Order']->trigger( $order->get_id(), $order );

		$mailer = tests_retrieve_phpmailer_instance();
		$sent   = $mailer->get_sent( 0 );
		$this->assertNotFalse( $sent, 'the on-hold e-mail was sent' );
		$this->assertStringContainsString( self::ACCOUNT_NUMBER, $sent->body );
		$this->assertStringContainsString( 'DH' . $order->get_order_number(), $sent->body );
		$this->assertSame( 1, preg_match( '/src="cid:(wc-vietqr-[0-9]+-[0-9a-f]{12})"/', $sent->body, $match ) );

		$inline = array_values(
			array_filter(
				$mailer->getAttachments(),
				static fn ( array $attachment ): bool => $match[1] === $attachment[7]
			)
		);
		$this->assertCount( 1, $inline );
		$this->assertSame( 'image/png', $inline[0][4] );
		$this->assertSame( 'inline', $inline[0][6] );
		$this->assertStringStartsWith( "\x89PNG", $inline[0][0] );
	}

	public function test_placing_the_order_sends_the_customer_the_details(): void {
		$order = $this->create_order();
		$this->gateway()->process_payment( $order->get_id() );

		$bodies = array_column( tests_retrieve_phpmailer_instance()->mock_sent, 'body' );
		$found  = array_filter( $bodies, static fn ( string $body ): bool => str_contains( $body, self::ACCOUNT_NUMBER ) );

		$this->assertNotEmpty( $found, 'an e-mail with the bank details went out when the order went on hold' );
	}

	public function test_plain_text_email(): void {
		$order = $this->placed_order();

		ob_start();
		OrderDisplay::email( $order, false, true );
		$text = (string) ob_get_clean();

		$this->assertStringContainsString( 'Account number: ' . self::ACCOUNT_NUMBER, $text );
		$this->assertStringContainsString( 'Transfer content: DH' . $order->get_order_number(), $text );
		$this->assertStringNotContainsString( '<', $text );
	}

	public function test_admin_emails_do_not_get_the_qr_code(): void {
		$order = $this->placed_order();

		ob_start();
		OrderDisplay::email( $order, true, false );
		$this->assertSame( '', (string) ob_get_clean() );
	}

	public function test_pending_image_is_not_attached_to_unrelated_mail(): void {
		$order   = $this->placed_order();
		$payment = OrderPayment::for_order( $order );
		$this->assertNotNull( $payment );

		// Rendered (e.g. an e-mail preview) but never sent...
		$this->assertNotNull( EmailQr::prepare( $payment->payload->encode(), $order->get_id() ) );
		// ...then an unrelated message goes out.
		wp_mail( 'someone@example.com', 'Hello', 'No QR code here' );

		$this->assertSame( array(), tests_retrieve_phpmailer_instance()->getAttachments() );
	}

	public function test_admin_order_screen_shows_the_transfer_content(): void {
		$order = $this->placed_order();

		$html = $this->capture( 'woocommerce_admin_order_data_after_billing_address', $order );

		$this->assertStringContainsString( 'DH' . $order->get_order_number(), $html );
	}
}
