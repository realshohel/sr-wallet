# SR Wallet

Secure, manual-only WooCommerce wallet system for store credit.

## Scope

- My Account → Wallet
- Wallet balance + transaction history
- Admin-only Add / Deduct
- Checkout payment using wallet balance

## Intentionally excluded

Customer top-ups, automatic refunds, bonuses, affiliate commissions, and scheduled wallet automation are not included.

## Development

This repository is source-only. Do not commit WordPress configuration, database dumps, production uploads, secrets, or generated ZIP files.

## Release validation

Before production deployment, test:

- Plugin activation/deactivation
- Admin credit/debit permissions and nonce rejection
- Insufficient debit rejection
- Checkout Block wallet visibility
- Successful wallet payment
- Duplicate/concurrent wallet payment attempts
- Wrong-user order payment rejection
- Uninstall data retention
- HPOS-enabled order flow

## Uninstall behavior

Uninstalling the plugin does not delete wallet balances or transaction history. The wallet tables are intentionally retained so financial records are not accidentally destroyed.


## 1.2.3

- Successful SR Wallet payments now set the order status to Completed immediately.
