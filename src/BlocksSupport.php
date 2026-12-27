<?php
/**
 * Cart and Checkout blocks integration.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Makes the gateway selectable in the block-based checkout. The block only
 * shows the title and description; the QR code appears on the order
 * confirmation page as with the classic checkout.
 */
final class BlocksSupport extends AbstractPaymentMethodType {

	public const SCRIPT_HANDLE = 'wc-vietqr-blocks';

	/**
	 * Payment method name; must match the gateway ID.
	 *
	 * @var string
	 */
	protected $name = Plugin::GATEWAY_ID;

	/**
	 * Loads the gateway settings.
	 */
	public function initialize(): void {
		$settings       = get_option( 'woocommerce_' . Plugin::GATEWAY_ID . '_settings', array() );
		$this->settings = is_array( $settings ) ? $settings : array();
	}

	/**
	 * Active when the classic gateway would be offered.
	 */
	public function is_active(): bool {
		$gateway = Plugin::gateway();

		return null !== $gateway && $gateway->is_available();
	}

	/**
	 * Script that registers the method in the checkout block.
	 *
	 * @return list<string>
	 */
	public function get_payment_method_script_handles(): array {
		$src = plugins_url( 'assets/js/blocks.js', PLUGIN_FILE );
		wp_register_script(
			self::SCRIPT_HANDLE,
			'' !== $src ? $src : false,
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			VERSION,
			true
		);

		return array( self::SCRIPT_HANDLE );
	}

	/**
	 * Data available to the script as getSetting( 'vietqr_data' ).
	 *
	 * @return array{title: string, description: string, supports: array<int|string, mixed>}
	 */
	public function get_payment_method_data(): array {
		$gateway = Plugin::gateway();

		return array(
			'title'       => null !== $gateway ? $gateway->get_title() : (string) $this->get_setting( 'title' ),
			'description' => null !== $gateway ? $gateway->get_description() : (string) $this->get_setting( 'description' ),
			'supports'    => null !== $gateway ? array_values( array_filter( $gateway->supports, array( $gateway, 'supports' ) ) ) : array( 'products' ),
		);
	}
}
