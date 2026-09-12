<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce wallet payment gateway.
 * This file is loaded only after WooCommerce is available.
 */
final class SRW_Gateway {

	public static function init() {
		if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
			return;
		}

		add_filter( 'woocommerce_payment_gateways', array( __CLASS__, 'register_gateway' ) );

		// Register the Checkout Block integration directly on WooCommerce's
		// payment-method registry hook. The callback receives the registry
		// instance and must register the integration immediately.
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			array( __CLASS__, 'register_blocks_integration' )
		);
	}

	public static function register_gateway( $methods ) {
		$methods[] = 'WC_Gateway_SRW_Wallet';
		return $methods;
	}

	public static function register_blocks_integration( $payment_method_registry ) {
		$class = 'Automattic\\WooCommerce\\Blocks\\Payments\\Integrations\\AbstractPaymentMethodType';

		if ( ! class_exists( $class ) ) {
			return;
		}

		if ( ! is_object( $payment_method_registry ) || ! method_exists( $payment_method_registry, 'register' ) ) {
			return;
		}

		require_once SRW_DIR . 'includes/class-srw-blocks-support.php';

		if ( class_exists( 'SRW_Wallet_Blocks_Support' ) ) {
			$payment_method_registry->register( new SRW_Wallet_Blocks_Support() );
		}
	}
}

if ( ! class_exists( 'WC_Gateway_SRW_Wallet' ) && class_exists( 'WC_Payment_Gateway' ) ) :

	class WC_Gateway_SRW_Wallet extends WC_Payment_Gateway {

		public function __construct() {
			$this->id                 = 'sr_wallet';
			$this->icon               = '';
			$this->has_fields         = false;
			$this->method_title       = __( 'SR Wallet', 'sr-wallet' );
			$this->method_description = __( 'Pay WooCommerce orders using the customer wallet balance.', 'sr-wallet' );
			$this->supports           = array( 'products' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title       = $this->get_option( 'title', __( 'Wallet Balance', 'sr-wallet' ) );
			$this->description = $this->get_option( 'description', __( 'Pay using your available wallet balance.', 'sr-wallet' ) );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_filter( 'woocommerce_payment_complete_order_status', array( $this, 'set_wallet_order_completed_status' ), 10, 3 );
		}

		/**
		 * Make successfully paid SR Wallet orders completed immediately.
		 * This is limited to this gateway and lets WooCommerce handle the
		 * payment-complete lifecycle, stock reduction, and status transition.
		 *
		 * @param string        $status   Default status selected by WooCommerce.
		 * @param int           $order_id Order ID.
		 * @param WC_Order|false $order     Order object when available.
		 * @return string
		 */
		public function set_wallet_order_completed_status( $status, $order_id = 0, $order = false ) {
			if ( $order && $this->id === $order->get_payment_method() ) {
				return 'completed';
			}

			return $status;
		}

		public function init_form_fields() {
			$this->form_fields = array(
				'enabled' => array(
					'title'   => __( 'Enable/Disable', 'sr-wallet' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable Wallet Balance', 'sr-wallet' ),
					'default' => 'no',
				),
				'title' => array(
					'title'   => __( 'Title', 'sr-wallet' ),
					'type'    => 'text',
					'default' => __( 'Wallet Balance', 'sr-wallet' ),
				),
				'description' => array(
					'title'   => __( 'Description', 'sr-wallet' ),
					'type'    => 'textarea',
					'default' => __( 'Pay using your available wallet balance.', 'sr-wallet' ),
				),
			);
		}

		public function is_available() {
			if ( 'yes' !== $this->get_option( 'enabled', 'no' ) ) {
				return false;
			}

			if ( ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->cart ) {
				return false;
			}

			$total = (float) WC()->cart->get_total( 'edit' );

			if ( $total <= 0 ) {
				return false;
			}

			return SRW_Wallet::get_balance( get_current_user_id() ) + 0.0000001 >= $total;
		}

		public function payment_fields() {
			if ( $this->description ) {
				echo wpautop( wp_kses_post( $this->description ) );
			}

			$balance = SRW_Wallet::get_balance( get_current_user_id() );
			printf(
				'<p class="srw-checkout-balance"><strong>%1$s:</strong> %2$s</p>',
				esc_html__( 'Available wallet balance', 'sr-wallet' ),
				wp_kses_post( wc_price( $balance ) )
			);
		}

		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				wc_add_notice( __( 'Unable to find the order.', 'sr-wallet' ), 'error' );
				return array( 'result' => 'failure' );
			}

			if ( ! is_user_logged_in() || (int) $order->get_user_id() !== get_current_user_id() ) {
				wc_add_notice( __( 'You are not authorized to pay this order with wallet.', 'sr-wallet' ), 'error' );
				return array( 'result' => 'failure' );
			}

			if ( $this->id !== $order->get_payment_method() ) {
				wc_add_notice( __( 'Invalid wallet payment request.', 'sr-wallet' ), 'error' );
				return array( 'result' => 'failure' );
			}

			if ( $order->is_paid() ) {
				return array(
					'result'   => 'success',
					'redirect' => $this->get_return_url( $order ),
				);
			}

			$amount = (float) $order->get_total();
			$result = SRW_Wallet::debit_for_order(
				get_current_user_id(),
				$order_id,
				$amount,
				sprintf( __( 'Wallet payment for order #%d', 'sr-wallet' ), $order_id )
			);

			if ( is_wp_error( $result ) ) {
				wc_add_notice( $result->get_error_message(), 'error' );
				return array( 'result' => 'failure' );
			}

			$order->update_meta_data( '_srw_wallet_debited', 'yes' );
			$order->add_order_note( __( 'Order paid using SR Wallet.', 'sr-wallet' ) );
			$order->payment_complete();
			$order->save();

			if ( function_exists( 'WC' ) && WC()->cart ) {
				WC()->cart->empty_cart();
			}

			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}
	}

endif;
