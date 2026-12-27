<?php
/**
 * Removes the gateway settings when the plugin is deleted.
 *
 * Payment details stored on orders are kept: they are part of the order
 * history the shop may need for accounting.
 *
 * @package WcVietQr
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'woocommerce_vietqr_settings' );
