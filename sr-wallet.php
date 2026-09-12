<?php
/**
 * Plugin Name: SR Wallet
 * Plugin URI: https://shohelranaweb.com/
 * Description: Secure manual wallet credit/debit with WooCommerce Wallet checkout payment.
 * Version: 1.2.3
 * Author: Shohel Rana Web
 * Author URI: https://shohelranaweb.com/
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * WC requires at least: 7.9
 * WC tested up to: 10.3
 * Text Domain: sr-wallet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRW_VERSION', '1.2.3' );
define( 'SRW_FILE', __FILE__ );
define( 'SRW_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRW_URL', plugin_dir_url( __FILE__ ) );

define( 'SRW_WALLET_TABLE_VERSION', '1.1.0' );

/**
 * Declare HPOS compatibility before WooCommerce initializes.
 */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			__FILE__,
			true
		);
	}
} );

require_once SRW_DIR . 'includes/class-srw-wallet.php';
require_once SRW_DIR . 'includes/class-srw-admin.php';
require_once SRW_DIR . 'includes/class-srw-my-account.php';

/**
 * Boot plugin after plugins are loaded.
 * WooCommerce-dependent gateway is loaded only after WooCommerce is available.
 */
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
		add_action( 'admin_notices', 'srw_missing_woocommerce_notice' );
		return;
	}

	SRW_Wallet::init();
	SRW_Admin::init();
	SRW_My_Account::init();

	// Load the gateway only after WooCommerce has loaded its payment API.
	$load_gateway = static function () {
		if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
			return;
		}

		require_once SRW_DIR . 'includes/class-srw-gateway.php';
		SRW_Gateway::init();
	};

	if ( did_action( 'woocommerce_loaded' ) ) {
		$load_gateway();
	} else {
		add_action( 'woocommerce_loaded', $load_gateway, 20 );
	}

}, 20 );

function srw_missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'SR Wallet requires WooCommerce to be active. Please activate WooCommerce first.', 'sr-wallet' )
	);
}

/**
 * Activation: create tables + endpoint rewrite rules.
 */
register_activation_hook( __FILE__, function () {
	SRW_Wallet::install();
	SRW_Wallet::register_endpoint();
	flush_rewrite_rules();
} );

/**
 * Deactivation: only flush rewrites. Never delete wallet data.
 */
register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );
