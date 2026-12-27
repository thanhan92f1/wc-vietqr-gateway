<?php
/**
 * Hooks the plugin into WordPress and WooCommerce.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use Automattic\WooCommerce\Utilities\FeaturesUtil;

/**
 * Bootstrap: every hook the plugin uses is registered here.
 */
final class Plugin {

	/**
	 * Gateway ID. Defined here rather than only on Gateway because referencing
	 * Gateway::ID while plugins load would autoload a class that extends
	 * WC_Payment_Gateway before WooCommerce itself is loaded ("wc-" sorts
	 * before "woocommerce").
	 */
	public const GATEWAY_ID = 'vietqr';

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Registers the hooks. Safe to call more than once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'before_woocommerce_init', array( self::class, 'declare_compatibility' ) );
		add_filter( 'woocommerce_payment_gateways', array( self::class, 'register_gateway' ) );
		add_action( 'woocommerce_blocks_payment_method_type_registration', array( self::class, 'register_blocks_support' ) );

		add_action( 'woocommerce_thankyou_' . self::GATEWAY_ID, array( OrderDisplay::class, 'page' ) );
		add_action( 'woocommerce_view_order', array( OrderDisplay::class, 'page' ), 5 );
		add_action( 'woocommerce_email_before_order_table', array( OrderDisplay::class, 'email' ), 10, 3 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( OrderDisplay::class, 'admin' ) );
		add_action( 'phpmailer_init', array( EmailQr::class, 'attach' ) );

		add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * Declares support for HPOS (custom order tables) and the checkout blocks.
	 */
	public static function declare_compatibility(): void {
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', PLUGIN_FILE, true );
			FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PLUGIN_FILE, true );
		}
	}

	/**
	 * Adds the gateway to WooCommerce.
	 *
	 * @param mixed $gateways Gateway class names or instances.
	 *
	 * @return array<int|string, mixed>
	 */
	public static function register_gateway( $gateways ): array {
		$gateways   = is_array( $gateways ) ? $gateways : array();
		$gateways[] = Gateway::class;

		return $gateways;
	}

	/**
	 * Registers the checkout block integration.
	 *
	 * @param mixed $registry Payment method registry.
	 */
	public static function register_blocks_support( $registry ): void {
		if ( $registry instanceof PaymentMethodRegistry ) {
			$registry->register( new BlocksSupport() );
		}
	}

	/**
	 * The gateway instance WooCommerce uses, if WooCommerce is loaded.
	 */
	public static function gateway(): ?Gateway {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		$gateway  = $gateways[ self::GATEWAY_ID ] ?? null;

		return $gateway instanceof Gateway ? $gateway : null;
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param mixed $links Existing links.
	 *
	 * @return array<int|string, mixed>
	 */
	public static function action_links( $links ): array {
		$links = is_array( $links ) ? $links : array();

		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . self::GATEWAY_ID ) ),
				esc_html__( 'Settings', 'wc-vietqr-gateway' )
			)
		);

		return $links;
	}
}
