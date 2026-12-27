<?php
/**
 * Integration test bootstrap: WordPress test suite + WooCommerce + this plugin.
 *
 * @package WcVietQr
 */

$wc_vietqr_tests_dir = getenv( 'WP_TESTS_DIR' );
$wc_vietqr_wc_dir    = getenv( 'WC_DIR' );
if ( false === $wc_vietqr_tests_dir || '' === $wc_vietqr_tests_dir || false === $wc_vietqr_wc_dir || '' === $wc_vietqr_wc_dir ) {
	fwrite( STDERR, "Set WP_TESTS_DIR and WC_DIR (see bin/run-integration-tests.sh).\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	exit( 1 );
}

require_once $wc_vietqr_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $wc_vietqr_wc_dir ) {
		require $wc_vietqr_wc_dir . '/woocommerce.php';
		require dirname( __DIR__, 2 ) . '/wc-vietqr-gateway.php';
	}
);

tests_add_filter(
	'setup_theme',
	static function () {
		// Same as WooCommerce's own test bootstrap: create its tables and roles.
		WC_Install::install();
		$GLOBALS['wp_roles'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		wp_roles();
	}
);

require $wc_vietqr_tests_dir . '/includes/bootstrap.php';

// Instantiate the mailer now so that its hooks are part of the state the
// test suite restores after every test.
WC()->mailer();

require_once __DIR__ . '/TestCase.php';
