=== SR Wallet ===
Contributors: shohelranaweb
Tags: woocommerce, wallet, store credit, payment gateway
Requires at least: 6.5
Requires PHP: 7.4
Requires WooCommerce: 7.9
Stable tag: 1.2.3
License: GPL-2.0-or-later

Secure, manual-only WooCommerce wallet system.

== Features ==

1. My Account > Wallet menu.
2. Customer wallet balance and transaction history.
3. Admin-only manual Add / Deduct.
4. WooCommerce checkout Wallet payment when balance is sufficient.
5. Atomic wallet transactions to prevent negative balances and duplicate concurrent order charging.
6. HPOS-compatible order handling through WooCommerce CRUD APIs.
7. Classic checkout payment gateway plus Checkout Block payment-method integration.
8. Admin capability + nonce checks and escaped output.
9. Wallet funds cannot be added by customers.
10. Wallet balances and transaction history are retained on deactivation and uninstall. Reinstalling the plugin can continue using the existing wallet data.

== Explicitly NOT included ==

- Customer self top-up.
- Automatic refunds.
- Automatic wallet credits.
- Affiliate commissions.
- Bonuses.
- Scheduled/background wallet automation.

== Installation ==

1. Install and activate WooCommerce first.
2. Install and activate SR Wallet.
3. Go to WooCommerce > Settings > Payments.
4. Enable Wallet Balance.
5. Use SR Wallet in wp-admin to Add / Deduct customer balances.
6. Customers see Wallet in WooCommerce My Account.

== Security ==

- All privileged admin wallet changes require the manage_woocommerce capability and a WordPress nonce.
- Wallet updates use InnoDB transactions and row locking.
- Wallet payments require a logged-in customer and the order must belong to that customer.
- Wallet payment requests are checked against the order's selected payment method.
- Duplicate concurrent wallet debits for the same order are serialized and rejected when the amount differs.
- No secrets, API keys, or payment-provider credentials are stored by this plugin.

== Compatibility ==

The plugin declares WooCommerce HPOS compatibility. Checkout Block support is included using WooCommerce's server-side payment-method integration and client-side block payment registration APIs.

Thoroughly test on staging/local WordPress before production deployment, especially after WordPress or WooCommerce major updates.

= = 1.2.3 =
* Successful SR Wallet payments now set the order status to Completed immediately.

= = 1.2.2 =
* Admin UI styles are now scoped to the SR Wallet screen to prevent theme/plugin CSS leakage.

= 1.2.1 ==

- Hardened concurrent order-debit handling by locking the wallet row before checking for an existing order debit.
- Added amount-mismatch protection for repeated wallet payment attempts.
- Validated that wallet payment requests match the order's selected payment method.
- Added currency minor-unit handling for Checkout Block cart totals and display.
- Added optimized composite transaction lookup index.
- Corrected metadata/version documentation.



- Wallet balances and transaction history are retained during plugin uninstall to prevent accidental loss of financial records.
