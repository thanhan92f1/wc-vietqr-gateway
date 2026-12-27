<?php
/**
 * Checkout block integration.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Integration;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use WcVietQr\BlocksSupport;
use WcVietQr\Gateway;

/**
 * @covers \WcVietQr\BlocksSupport
 */
final class BlocksTest extends TestCase {

	public function test_payment_method_is_registered_for_the_checkout_block(): void {
		$registry = new PaymentMethodRegistry();
		do_action( 'woocommerce_blocks_payment_method_type_registration', $registry );

		$this->assertTrue( $registry->is_registered( Gateway::ID ) );
		$this->assertInstanceOf( BlocksSupport::class, $registry->get_registered( Gateway::ID ) );
	}

	public function test_script_and_data(): void {
		$support = new BlocksSupport();
		$support->initialize();

		$this->assertSame( array( BlocksSupport::SCRIPT_HANDLE ), $support->get_payment_method_script_handles() );
		$this->assertTrue( wp_script_is( BlocksSupport::SCRIPT_HANDLE, 'registered' ) );
		$this->assertStringEndsWith( 'assets/js/blocks.js', (string) wp_scripts()->registered[ BlocksSupport::SCRIPT_HANDLE ]->src );

		$data = $support->get_payment_method_data();
		$this->assertArrayHasKey( 'title', $data );
		$this->assertArrayHasKey( 'description', $data );
		$this->assertContains( 'products', $data['supports'] );
	}
}
