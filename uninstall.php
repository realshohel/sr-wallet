<?php
/**
 * Uninstall SR Wallet.
 *
 * Wallet balances and transaction history are intentionally retained.
 * This prevents accidental loss of customer financial records when the
 * plugin is removed. Reinstalling SR Wallet can continue using the
 * existing wallet tables.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Do not delete wallet balances, transaction history, or table metadata.
// Only remove the wallet rewrite endpoint from the active rewrite rules.
flush_rewrite_rules();
