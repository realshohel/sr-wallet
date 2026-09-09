<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SRW_Wallet {

	private static $wallet_table;
	private static $transactions_table;

	public static function init() {
		global $wpdb;

		self::$wallet_table       = $wpdb->prefix . 'srw_wallets';
		self::$transactions_table = $wpdb->prefix . 'srw_wallet_transactions';

		add_action( 'init', array( __CLASS__, 'register_endpoint' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
	}

	public static function install() {
		global $wpdb;

		self::$wallet_table       = $wpdb->prefix . 'srw_wallets';
		self::$transactions_table = $wpdb->prefix . 'srw_wallet_transactions';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$sql_wallets = "CREATE TABLE " . self::$wallet_table . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			balance decimal(20,4) NOT NULL DEFAULT 0.0000,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id)
		) ENGINE=InnoDB $charset_collate;";

		$sql_transactions = "CREATE TABLE " . self::$transactions_table . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			type varchar(20) NOT NULL,
			amount decimal(20,4) NOT NULL DEFAULT 0.0000,
			balance_after decimal(20,4) NOT NULL DEFAULT 0.0000,
			reason varchar(255) NOT NULL DEFAULT '',
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id_created_at (user_id, created_at),
			KEY order_id (order_id),
			KEY type_order_id (type, order_id),
			KEY user_type_order (user_id, type, order_id)
		) ENGINE=InnoDB $charset_collate;";

		dbDelta( $sql_wallets );
		dbDelta( $sql_transactions );

		update_option( 'srw_wallet_table_version', SRW_WALLET_TABLE_VERSION );
	}

	public static function maybe_upgrade() {
		$version = get_option( 'srw_wallet_table_version', '' );
		if ( SRW_WALLET_TABLE_VERSION !== $version ) {
			self::install();
		}
	}

	public static function register_endpoint() {
		add_rewrite_endpoint( 'wallet', EP_ROOT | EP_PAGES );
	}

	private static function ensure_initialized() {
		if ( ! self::$wallet_table ) {
			global $wpdb;
			self::$wallet_table       = $wpdb->prefix . 'srw_wallets';
			self::$transactions_table = $wpdb->prefix . 'srw_wallet_transactions';
		}
	}

	public static function ensure_wallet( $user_id ) {
		global $wpdb;
		self::ensure_initialized();

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return false;
		}

		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM " . self::$wallet_table . " WHERE user_id = %d LIMIT 1",
				$user_id
			)
		);

		if ( $exists ) {
			return true;
		}

		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO " . self::$wallet_table . " (user_id, balance, updated_at) VALUES (%d, 0.0000, %s)",
				$user_id,
				current_time( 'mysql', true )
			)
		);

		return false !== $result;
	}

	public static function get_balance( $user_id ) {
		global $wpdb;
		self::ensure_initialized();

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return 0.0;
		}

		self::ensure_wallet( $user_id );

		$balance = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT balance FROM " . self::$wallet_table . " WHERE user_id = %d LIMIT 1",
				$user_id
			)
		);

		return (float) $balance;
	}

	/**
	 * Manual/admin adjustment. Amount is always positive and type controls direction.
	 */
	public static function adjust_balance( $user_id, $amount, $type, $reason = '', $order_id = 0, $created_by = 0 ) {
		global $wpdb;
		self::ensure_initialized();

		$user_id    = absint( $user_id );
		$amount     = (float) $amount;
		$type       = 'credit' === $type ? 'credit' : ( 'debit' === $type ? 'debit' : '' );
		$order_id   = absint( $order_id );
		$created_by = absint( $created_by );
		$reason     = sanitize_text_field( $reason );

		if ( ! $user_id || $amount <= 0 || ! $type ) {
			return new WP_Error( 'invalid_wallet_adjustment', __( 'Invalid wallet adjustment.', 'sr-wallet' ) );
		}

		$amount_decimal = wc_format_decimal( $amount, 4 );
		$signed_decimal = 'credit' === $type ? $amount_decimal : '-' . $amount_decimal;
		$now            = current_time( 'mysql', true );

		self::ensure_wallet( $user_id );

		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			return new WP_Error( 'wallet_transaction_failed', __( 'Could not start wallet transaction.', 'sr-wallet' ) );
		}

		try {
			$wallet_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM " . self::$wallet_table . " WHERE user_id = %d FOR UPDATE",
					$user_id
				)
			);

			if ( ! $wallet_id ) {
				throw new Exception( __( 'Wallet could not be found.', 'sr-wallet' ) );
			}

			$updated = $wpdb->query(
				$wpdb->prepare(
					"UPDATE " . self::$wallet_table . " SET balance = balance + %s, updated_at = %s WHERE id = %d AND (balance + %s) >= 0",
					$signed_decimal,
					$now,
					$wallet_id,
					$signed_decimal
				)
			);

			if ( 1 !== (int) $updated ) {
				throw new Exception( __( 'Insufficient wallet balance for this deduction.', 'sr-wallet' ) );
			}

			$balance_after = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT balance FROM " . self::$wallet_table . " WHERE id = %d LIMIT 1",
					$wallet_id
				)
			);

			$inserted = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO " . self::$transactions_table . " (user_id, type, amount, balance_after, reason, order_id, created_by, created_at) VALUES (%d, %s, %s, %s, %s, %d, %d, %s)",
					$user_id,
					$type,
					$amount_decimal,
					wc_format_decimal( $balance_after, 4 ),
					$reason,
					$order_id,
					$created_by,
					$now
				)
			);

			if ( false === $inserted ) {
				throw new Exception( __( 'Could not save wallet transaction.', 'sr-wallet' ) );
			}

			if ( false === $wpdb->query( 'COMMIT' ) ) {
				throw new Exception( __( 'Could not complete wallet transaction.', 'sr-wallet' ) );
			}

			return array(
				'balance' => (float) $balance_after,
				'transaction_id' => (int) $wpdb->insert_id,
			);
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'wallet_adjustment_failed', $e->getMessage() );
		}
	}

	/**
	 * Atomic order debit. This prevents double charging the same order.
	 */
	public static function debit_for_order( $user_id, $order_id, $amount, $reason = '' ) {
		global $wpdb;
		self::ensure_initialized();

		$user_id = absint( $user_id );
		$order_id = absint( $order_id );
		$amount = (float) $amount;
		$reason = sanitize_text_field( $reason );

		if ( ! $user_id || ! $order_id || $amount <= 0 ) {
			return new WP_Error( 'invalid_wallet_payment', __( 'Invalid wallet payment.', 'sr-wallet' ) );
		}

		$amount_decimal = wc_format_decimal( $amount, 4 );
		$now = current_time( 'mysql', true );

		self::ensure_wallet( $user_id );

		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			return new WP_Error( 'wallet_transaction_failed', __( 'Could not start wallet transaction.', 'sr-wallet' ) );
		}

		try {
			// Lock the wallet row before checking for an existing debit.
			// This serializes concurrent requests for the same user's balance and
			// closes the race where two requests could both observe no prior debit.
			$wallet_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM " . self::$wallet_table . " WHERE user_id = %d FOR UPDATE",
					$user_id
				)
			);

			if ( ! $wallet_id ) {
				throw new Exception( __( 'Wallet could not be found.', 'sr-wallet' ) );
			}

			$existing = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, amount, balance_after FROM " . self::$transactions_table . " WHERE user_id = %d AND type = 'debit' AND order_id = %d ORDER BY id DESC LIMIT 1",
					$user_id,
					$order_id
				),
				ARRAY_A
			);

			if ( $existing ) {
				$existing_amount = wc_format_decimal( $existing['amount'], 4 );

				if ( $existing_amount !== $amount_decimal ) {
					throw new Exception( __( 'This order already has a wallet debit with a different amount.', 'sr-wallet' ) );
				}

				$wpdb->query( 'COMMIT' );
				return array(
					'already_debited' => true,
					'balance' => (float) $existing['balance_after'],
					'transaction_id' => (int) $existing['id'],
				);
			}

			$updated = $wpdb->query(
				$wpdb->prepare(
					"UPDATE " . self::$wallet_table . " SET balance = balance - %s, updated_at = %s WHERE id = %d AND balance >= %s",
					$amount_decimal,
					$now,
					$wallet_id,
					$amount_decimal
				)
			);

			if ( 1 !== (int) $updated ) {
				throw new Exception( __( 'Insufficient wallet balance.', 'sr-wallet' ) );
			}

			$balance_after = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT balance FROM " . self::$wallet_table . " WHERE id = %d LIMIT 1",
					$wallet_id
				)
			);

			$inserted = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO " . self::$transactions_table . " (user_id, type, amount, balance_after, reason, order_id, created_by, created_at) VALUES (%d, 'debit', %s, %s, %s, %d, %d, %s)",
					$user_id,
					$amount_decimal,
					wc_format_decimal( $balance_after, 4 ),
					$reason,
					$order_id,
					0,
					$now
				)
			);

			if ( false === $inserted ) {
				throw new Exception( __( 'Could not save wallet transaction.', 'sr-wallet' ) );
			}

			if ( false === $wpdb->query( 'COMMIT' ) ) {
				throw new Exception( __( 'Could not complete wallet transaction.', 'sr-wallet' ) );
			}

			return array(
				'already_debited' => false,
				'balance' => (float) $balance_after,
				'transaction_id' => (int) $wpdb->insert_id,
			);
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'wallet_payment_failed', $e->getMessage() );
		}
	}

	public static function get_transactions( $user_id, $limit = 50 ) {
		global $wpdb;
		self::ensure_initialized();

		$user_id = absint( $user_id );
		$limit   = max( 1, min( 200, absint( $limit ) ) );

		if ( ! $user_id ) {
			return array();
		}

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, type, amount, balance_after, reason, order_id, created_by, created_at FROM " . self::$transactions_table . " WHERE user_id = %d ORDER BY id DESC LIMIT %d",
				$user_id,
				$limit
			),
			ARRAY_A
		);
	}

	public static function get_recent_transactions( $limit = 20 ) {
		global $wpdb;
		self::ensure_initialized();

		$limit = max( 1, min( 100, absint( $limit ) ) );

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.*, u.user_login, u.display_name FROM " . self::$transactions_table . " t LEFT JOIN {$wpdb->users} u ON u.ID = t.user_id ORDER BY t.id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);
	}
}
