<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SRW_My_Account {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_endpoint' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'add_menu_item' ), 20 );
		add_action( 'woocommerce_account_wallet_endpoint', array( __CLASS__, 'render_wallet' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function register_endpoint() {
		add_rewrite_endpoint( 'wallet', EP_ROOT | EP_PAGES );
	}

	public static function add_menu_item( $items ) {
		if ( ! is_user_logged_in() ) {
			return $items;
		}

		$new = array();
		foreach ( $items as $key => $label ) {
			if ( 'customer-logout' === $key ) {
				$new['wallet'] = __( 'Wallet', 'sr-wallet' );
			}
			$new[ $key ] = $label;
		}

		return $new;
	}

	public static function enqueue_assets() {
		if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return;
		}

		wp_enqueue_style(
			'srw-wallet',
			SRW_URL . 'assets/css/wallet.css',
			array(),
			SRW_VERSION
		);
	}

	public static function render_wallet() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user_id = get_current_user_id();
		SRW_Wallet::ensure_wallet( $user_id );

		$balance      = SRW_Wallet::get_balance( $user_id );
		$transactions = SRW_Wallet::get_transactions( $user_id, 50 );

		include SRW_DIR . 'templates/wallet-page.php';
	}
}
