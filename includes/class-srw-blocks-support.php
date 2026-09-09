<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'SRW_Wallet_Blocks_Support' ) && class_exists( 'Automattic\\WooCommerce\\Blocks\\Payments\\Integrations\\AbstractPaymentMethodType' ) ) :

	class SRW_Wallet_Blocks_Support extends Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {

		protected $name = 'sr_wallet';

		private $gateway;

		public function initialize() {
			$this->gateway = new WC_Gateway_SRW_Wallet();
		}

		public function is_active() {
			return $this->gateway && 'yes' === $this->gateway->get_option( 'enabled', 'no' );
		}

		public function get_payment_method_script_handles() {
			wp_register_script(
				'srw-wallet-blocks',
				SRW_URL . 'assets/js/wallet-blocks.js',
				array( 'wc-blocks-registry', 'wc-settings', 'wp-element' ),
				SRW_VERSION,
				true
			);

			return array( 'srw-wallet-blocks' );
		}

		public function get_payment_method_data() {
			$balance = is_user_logged_in() ? SRW_Wallet::get_balance( get_current_user_id() ) : 0;

			return array(
				'title'       => $this->gateway ? $this->gateway->get_title() : __( 'Wallet Balance', 'sr-wallet' ),
				'description' => $this->gateway ? $this->gateway->get_description() : __( 'Pay using your available wallet balance.', 'sr-wallet' ),
				'balance'     => (float) $balance,
				'currency'    => get_woocommerce_currency(),
				'currency_minor_unit' => wc_get_price_decimals(),
				'supports'    => $this->gateway ? $this->gateway->supports : array( 'products' ),
			);
		}
	}

endif;
