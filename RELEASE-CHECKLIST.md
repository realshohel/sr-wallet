# SR Wallet Release Checklist

Current release: v1.2.3

## Static checks

- PHP syntax lint passes for every PHP file.
- JavaScript syntax check passes for the Checkout Block script.
- No secrets, API keys, database dumps, or production credentials are committed.
- Plugin/runtime ZIP contains only runtime files.
- Repository metadata and documentation are kept outside the runtime ZIP.

## Security checks

- Admin wallet adjustments require `manage_woocommerce` capability.
- Admin wallet adjustments require a WordPress nonce.
- All request input is normalized/validated and output is escaped.
- Customer wallet balance is read only for the logged-in customer.
- Customer self top-up functionality does not exist.
- Wallet debit requires logged-in ownership of the order.
- Wallet debit verifies the order's selected payment method.
- Wallet balance cannot become negative.
- Concurrent wallet debits for the same user are serialized with an InnoDB row lock.
- Repeated wallet payment attempts are idempotent for the same order and amount.
- An existing debit with a different amount is rejected.

## Functional staging tests

1. Add credit and verify balance/history.
2. Deduct balance and verify insufficient-balance rejection.
3. Verify Wallet appears in Checkout Block when balance covers total.
4. Verify Wallet is unavailable when balance is insufficient.
5. Pay an order with Wallet and verify order is paid.
6. Verify exactly one debit transaction is created.
7. Refresh/retry the order and verify it is not charged twice.
8. Verify another logged-in user cannot pay someone else's order with Wallet.
9. Verify deactivation preserves wallet data.
10. Verify uninstall does not remove wallet tables/data; financial history is retained after explicit uninstall.
11. Repeat critical payment tests with HPOS enabled.
12. Repeat critical tests after cache/minification layers are cleared.
