<?php
/**
 * Shared fixtures for the integration tests.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Integration;

use WC_Order;
use WC_Product_Simple;
use WcVietQr\Gateway;

/**
 * Configures a VND shop with the gateway enabled.
 */
abstract class TestCase extends \WP_UnitTestCase {

	public const ACCOUNT_NUMBER = '0011001234567';

	/**
	 * Settings of a fully configured gateway.
	 *
	 * @var array<string, string>
	 */
	protected const SETTINGS = array(
		'enabled'           => 'yes',
		'title'             => 'Bank transfer (VietQR)',
		'description'       => 'Scan the code after ordering.',
		'bank_bin'          => '970436',
		'account_number'    => self::ACCOUNT_NUMBER,
		'account_name'      => 'NGUYEN VAN A',
		'transfer_template' => 'DH{order_number}',
		'instructions'      => 'Thank you!',
	);

	public function set_up(): void {
		parent::set_up();
		update_option( 'woocommerce_currency', 'VND' );
		update_option( 'woocommerce_price_num_decimals', '0' );
		update_option( 'woocommerce_' . Gateway::ID . '_settings', self::SETTINGS );
	}

	/**
	 * A fresh gateway reading the current settings.
	 */
	protected function gateway(): Gateway {
		return new Gateway();
	}

	/**
	 * A pending VND order paid with the gateway: 2 x 150,000 dong.
	 *
	 * @param int $price Unit price in dong.
	 */
	protected function create_order( int $price = 150000 ): WC_Order {
		$product = new WC_Product_Simple();
		$product->set_name( 'Ao dai' );
		$product->set_regular_price( (string) $price );
		$product->save();

		$order = wc_create_order();
		$this->assertInstanceOf( WC_Order::class, $order );
		$order->add_product( $product, 2 );
		$order->set_currency( 'VND' );
		$order->set_billing_email( 'customer@example.com' );
		$order->set_billing_first_name( 'Lan' );
		$order->set_payment_method( Gateway::ID );
		$order->calculate_totals( false );
		$order->save();

		return $order;
	}
}
