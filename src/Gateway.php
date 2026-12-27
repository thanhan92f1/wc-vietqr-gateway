<?php
/**
 * The WooCommerce payment gateway.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

use Exception;
use WC_Admin_Settings;
use WC_Order;
use WC_Payment_Gateway;
use WcVietQr\VietQr\InvalidSetting;
use WcVietQr\VietQr\SettingsValidator;
use WcVietQr\VietQr\TransferContent;

/**
 * "Bank transfer (VietQR)": the order is placed on hold and the customer is
 * shown a VietQR code to pay with their banking app. The merchant confirms
 * the order by hand once the money is on the account statement; the plugin
 * never talks to a bank.
 */
final class Gateway extends WC_Payment_Gateway {

	public const ID = Plugin::GATEWAY_ID;

	/**
	 * Sets up the gateway from its saved settings.
	 */
	public function __construct() {
		$this->id                 = self::ID;
		$this->has_fields         = false;
		$this->method_title       = __( 'VietQR bank transfer', 'wc-vietqr-gateway' );
		$this->method_description = __( 'Customers pay by scanning a VietQR code with any Vietnamese banking app (NAPAS 247 instant transfer). Orders are put on hold until you confirm that the money has arrived.', 'wc-vietqr-gateway' );
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'save_settings' ) );
	}

	/**
	 * Settings fields.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'           => array(
				'title'   => __( 'Enable/Disable', 'wc-vietqr-gateway' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable VietQR bank transfer', 'wc-vietqr-gateway' ),
				'default' => 'no',
			),
			'title'             => array(
				'title'       => __( 'Title', 'wc-vietqr-gateway' ),
				'type'        => 'safe_text',
				'description' => __( 'Payment method name shown at checkout.', 'wc-vietqr-gateway' ),
				'default'     => __( 'Bank transfer (VietQR)', 'wc-vietqr-gateway' ),
				'desc_tip'    => true,
			),
			'description'       => array(
				'title'       => __( 'Description', 'wc-vietqr-gateway' ),
				'type'        => 'textarea',
				'description' => __( 'Shown at checkout when the customer selects this method.', 'wc-vietqr-gateway' ),
				'default'     => __( 'After placing the order, scan the VietQR code with your banking app. We ship your order once the transfer has arrived.', 'wc-vietqr-gateway' ),
				'desc_tip'    => true,
			),
			'bank_bin'          => array(
				'title'       => __( 'Bank', 'wc-vietqr-gateway' ),
				'type'        => 'select',
				'class'       => 'wc-enhanced-select',
				'options'     => self::bank_options(),
				'description' => __( 'Bank that holds the receiving account (identified by its NAPAS BIN).', 'wc-vietqr-gateway' ),
				'default'     => '',
			),
			'account_number'    => array(
				'title'       => __( 'Account number', 'wc-vietqr-gateway' ),
				'type'        => 'text',
				'description' => __( 'Spaces and dashes are removed automatically.', 'wc-vietqr-gateway' ),
				'default'     => '',
			),
			'account_name'      => array(
				'title'       => __( 'Account holder', 'wc-vietqr-gateway' ),
				'type'        => 'text',
				'description' => __( 'Exactly as your bank shows it, so customers can check they are paying the right account.', 'wc-vietqr-gateway' ),
				'default'     => '',
			),
			'transfer_template' => array(
				'title'       => __( 'Transfer content', 'wc-vietqr-gateway' ),
				'type'        => 'text',
				/* translators: 1: {order_number} placeholder, 2: {order_id} placeholder. */
				'description' => sprintf( __( 'Pre-filled transfer description, used to match payments to orders. Must contain %1$s or %2$s; letters, digits and spaces only, at most 25 characters.', 'wc-vietqr-gateway' ), '<code>{order_number}</code>', '<code>{order_id}</code>' ),
				'default'     => TransferContent::DEFAULT_TEMPLATE,
			),
			'instructions'      => array(
				'title'       => __( 'Instructions', 'wc-vietqr-gateway' ),
				'type'        => 'textarea',
				'description' => __( 'Optional text shown below the QR code on the thank-you page and in e-mails.', 'wc-vietqr-gateway' ),
				'default'     => '',
				'desc_tip'    => true,
			),
		);
	}

	/**
	 * Only offered for VND stores with a complete bank account.
	 */
	public function is_available() {
		if ( ! parent::is_available() ) {
			return false;
		}
		if ( 'VND' !== get_woocommerce_currency() ) {
			return false;
		}

		return null !== $this->account();
	}

	/**
	 * The configured beneficiary, or null if the settings are incomplete.
	 */
	public function account(): ?Account {
		return Account::from_settings( $this->settings );
	}

	/**
	 * Puts the order on hold and records what the customer has to pay.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return array{result: string, redirect?: string}
	 */
	public function process_payment( $order_id ) {
		$order   = wc_get_order( $order_id );
		$account = $this->account();

		if ( ! $order instanceof WC_Order || null === $account ) {
			wc_add_notice( __( 'VietQR bank transfer is not available right now. Please choose another payment method.', 'wc-vietqr-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$content = TransferContent::render( $this->get_option( 'transfer_template', TransferContent::DEFAULT_TEMPLATE ), (string) $order->get_order_number(), $order->get_id() );
		OrderPayment::record( $order, $account, $content );

		if ( (float) $order->get_total() > 0 ) {
			// Stock is reduced by WooCommerce when the order goes on hold.
			$order->update_status( 'on-hold', __( 'Awaiting VietQR bank transfer.', 'wc-vietqr-gateway' ) );
		} else {
			$order->payment_complete();
		}

		if ( WC()->cart instanceof \WC_Cart ) {
			WC()->cart->empty_cart();
		}

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Action callback for the settings screen (actions must not return a value).
	 */
	public function save_settings(): void {
		$this->process_admin_options();
	}

	/**
	 * Saves the settings and reports validation errors on the settings screen.
	 */
	public function process_admin_options() {
		$saved = parent::process_admin_options();

		foreach ( $this->get_errors() as $error ) {
			if ( class_exists( WC_Admin_Settings::class ) ) {
				WC_Admin_Settings::add_error( $error );
			}
		}

		return $saved;
	}

	/**
	 * Validates the bank BIN.
	 *
	 * @param string $key   Field key.
	 * @param mixed  $value Posted value.
	 *
	 * @throws Exception When the value is invalid; WooCommerce shows the message and keeps the old value.
	 */
	public function validate_bank_bin_field( $key, $value ): string {
		return $this->validated( static fn ( string $v ): string => SettingsValidator::bin( $v ), $value );
	}

	/**
	 * Validates and normalises the account number.
	 *
	 * @param string $key   Field key.
	 * @param mixed  $value Posted value.
	 *
	 * @throws Exception When the value is invalid.
	 */
	public function validate_account_number_field( $key, $value ): string {
		return $this->validated( static fn ( string $v ): string => SettingsValidator::account_number( $v ), $value );
	}

	/**
	 * Validates the account holder name.
	 *
	 * @param string $key   Field key.
	 * @param mixed  $value Posted value.
	 *
	 * @throws Exception When the value is invalid.
	 */
	public function validate_account_name_field( $key, $value ): string {
		return $this->validated( static fn ( string $v ): string => SettingsValidator::account_name( sanitize_text_field( $v ) ), $value );
	}

	/**
	 * Validates the transfer content template.
	 *
	 * @param string $key   Field key.
	 * @param mixed  $value Posted value.
	 *
	 * @throws Exception When the value is invalid.
	 */
	public function validate_transfer_template_field( $key, $value ): string {
		return $this->validated( static fn ( string $v ): string => SettingsValidator::transfer_template( sanitize_text_field( $v ) ), $value );
	}

	/**
	 * Translated message for a settings validation error.
	 *
	 * @param InvalidSetting $error Error.
	 */
	public static function setting_error_message( InvalidSetting $error ): string {
		return match ( $error->getCode() ) {
			InvalidSetting::BIN                   => __( 'Choose the bank that holds the receiving account.', 'wc-vietqr-gateway' ),
			InvalidSetting::ACCOUNT_NUMBER_EMPTY  => __( 'Enter the account number that receives the transfers.', 'wc-vietqr-gateway' ),
			InvalidSetting::ACCOUNT_NUMBER_FORMAT => __( 'The account number may only contain letters and digits, at most 19 of them.', 'wc-vietqr-gateway' ),
			InvalidSetting::ACCOUNT_NAME_EMPTY    => __( 'Enter the account holder name exactly as the bank shows it.', 'wc-vietqr-gateway' ),
			InvalidSetting::ACCOUNT_NAME_LENGTH   => __( 'The account holder name is too long (at most 100 characters).', 'wc-vietqr-gateway' ),
			InvalidSetting::TEMPLATE_PLACEHOLDER  => __( 'The transfer content must contain {order_number} or {order_id}, otherwise payments cannot be matched to orders.', 'wc-vietqr-gateway' ),
			InvalidSetting::TEMPLATE_CHARACTERS   => __( 'Apart from the placeholders, the transfer content may only contain letters, digits and spaces: many banks reject other characters.', 'wc-vietqr-gateway' ),
			InvalidSetting::TEMPLATE_LENGTH       => __( 'The transfer content is too long: with a 10-digit order number it must fit in 25 characters.', 'wc-vietqr-gateway' ),
			default                               => $error->getMessage(),
		};
	}

	/**
	 * Bank choices for the settings select, keyed by BIN.
	 *
	 * @return array<int|string, string>
	 */
	public static function bank_options(): array {
		$options = array( '' => __( 'Choose a bank…', 'wc-vietqr-gateway' ) );

		/**
		 * Filters the banks offered in the settings.
		 *
		 * Add a bank that is missing from the bundled list, or remove the ones
		 * you never want to see.
		 *
		 * @param list<array{bin: string, short_name: string, name: string}> $banks Banks.
		 */
		$banks = apply_filters( 'wc_vietqr_banks', Banks::all() );
		foreach ( is_array( $banks ) ? $banks : array() as $bank ) {
			if ( is_array( $bank ) && isset( $bank['bin'], $bank['short_name'], $bank['name'] ) && 1 === preg_match( '/^[0-9]{6}$/D', (string) $bank['bin'] ) ) {
				$options[ (string) $bank['bin'] ] = sprintf( '%s – %s', $bank['short_name'], $bank['name'] );
			}
		}

		return $options;
	}

	/**
	 * Runs a validator on a posted value and turns its error into the
	 * exception type WooCommerce reports.
	 *
	 * @param callable(string): string $validator Validator.
	 * @param mixed                    $value     Posted value.
	 *
	 * @throws Exception When the value is invalid.
	 */
	private function validated( callable $validator, $value ): string {
		$value = is_scalar( $value ) ? trim( wp_unslash( (string) $value ) ) : '';

		try {
			return $validator( $value );
		} catch ( InvalidSetting $e ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- WooCommerce escapes it when it displays the error.
			throw new Exception( self::setting_error_message( $e ) );
		}
	}
}
