<?php
/**
 * Plugin Name:          VietQR Bank Transfer for WooCommerce
 * Plugin URI:           https://github.com/thanhan92f1/wc-vietqr-gateway
 * Description:          Let customers pay by scanning a VietQR code with any Vietnamese banking app. The QR code is generated on your server; orders stay on hold until you confirm the transfer.
 * Version:              0.1.0
 * Requires at least:    6.6
 * Requires PHP:         8.2
 * Requires Plugins:     woocommerce
 * Author:               Nguyen Thanh An
 * Author URI:           https://github.com/thanhan92f1
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          wc-vietqr-gateway
 * WC requires at least: 9.0
 * WC tested up to:      10.4
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';

const PLUGIN_FILE = __FILE__;

if ( ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'VietQR Bank Transfer for WooCommerce is missing its vendor/ directory. Install the release zip, or run "composer install --no-dev" in the plugin folder.', 'wc-vietqr-gateway' )
			);
		}
	);
	return;
}

require_once __DIR__ . '/vendor/autoload.php';

Plugin::boot();
