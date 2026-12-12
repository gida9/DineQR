# DineQR patch notes — 2026-12-11

## Applied in this source package

### Payment idempotency hardening
- Added `request_hash` to `qr_payments` through a new nullable migration.
- The fingerprint captures payment method, mode, partial amount/equal parts, and external reference.
- Reusing a payment reference with a different fingerprint now returns HTTP 409 instead of silently treating it as a duplicate.
- Exact retries remain no-ops, including payments allocated across multiple orders.
- Fixed-share retries now pass through the same idempotency validation instead of returning early solely because `paid_at` is set.
- Legacy payment rows without a fingerprint retain a safe no-double-charge replay path; changed partial amounts and external references are rejected where the old row contains enough information to verify them.
- Added regression tests for legacy changed amount, full-vs-partial payload reuse, and changed external reference.

### Financial behavior intentionally preserved
- Existing cents-based allocation order and calculation were not redesigned.
- Payment still updates `paid_total`, `payment_status`, and `paid_at`.
- Payment does not mark an order `completed`; closing the table session remains a separate workflow.
- No refund, tax, gateway, or settlement behavior was invented.

## Validation performed
- PHP syntax lint passed for 117 PHP files across app, routes, migrations, tests, bootstrap, and config.
- PHPUnit could not be executed in this runtime: PHP 8.4.24 is present, but required extensions `dom`, `mbstring`, and `xmlwriter` are absent; PDO has no database driver installed. Therefore migrations and database-backed tests remain unverified here.
- No production database was accessed and no migration was executed.

## Required before use
1. Back up the target database.
2. Ensure PHP 8.4+ has `pdo_sqlite` for tests and `dom`, `mbstring`, `xmlwriter` for PHPUnit (and the appropriate PDO driver for the production database).
3. Run `php artisan migrate --pretend` in a staging copy, inspect the SQL, then run the migration in staging.
4. Run `php artisan test --filter=SecureTableBillingTest`, followed by the full test suite.
5. Validate the new column and payment behavior against the actual MariaDB/MySQL production engine before release.

## Known product gaps — not represented as completed
- Customer shared-bill pages are currently view-only; there is no customer payment POST route or integrated online gateway.
- Item-level selection/allocation and per-item paid quantities are not implemented. Existing fixed equal shares are staff-recorded shares, not customer self-service payments.
- Refunds, reconciliation, production gateway callbacks, tax-compliance verification, and MariaDB concurrency validation remain outstanding.
- Theme, menu, operations, localization, and release tasks listed in `DINEQR_REMAINING_TASKS.md` still require their own implementation and verification.

This package is a source patch, not a production deployment or a claim that all DineQR product gaps are closed.
