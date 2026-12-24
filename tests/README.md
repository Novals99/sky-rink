# SKY RINK — Automated PHPUnit Feature Test Suite

## Isolation Guarantee
All automated tests execute strictly against a dedicated MySQL database named **`skyrink_test`**.
`Tests\Support\SkyRinkTestCase` aborts immediately with a `RuntimeException` if the active `tests` connection points to any database other than `skyrink_test`. It never modifies `skyrink_db`.

## Setup
1. Create the isolated test database (once):
   ```sql
   CREATE DATABASE IF NOT EXISTS skyrink_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Verify `phpunit.xml` (gitignored; copy from `phpunit.dist.xml` if absent) sets:
   - `CI_ENVIRONMENT = testing`
   - `database.tests.DBDriver = MySQLi`
   - `database.tests.database = skyrink_test`
   - `database.tests.DBPrefix = ""`
   - `SEED_DEFAULT_PASSWORD` to a test-only password (never a production secret).

## Running Tests
```powershell
php vendor\phpunit\phpunit\phpunit --testdox
```
*(On Windows paths containing spaces, invoking `php vendor\phpunit\phpunit\phpunit` avoids the batch wrapper quoting limitation of `vendor\bin\phpunit`.)*

## Test Suites
- `tests/feature/AuthAndAccessTest.php` — login, inactive user, POST-only logout, portal separation, RBAC, Manager–Owner boundary, F-31 radio check, F-32 class cleanup, F-33 Indonesian 404, F-35 clean UI text, login throttling.
- `tests/feature/BookingAndPaymentTest.php` — multi-ticket booking, past/invalid date, inactive/full session, DB-authoritative pricing, Kasir confirmation, duplicate/revert blocking, invalid payment method, walk-in payment rule.
- `tests/feature/InventoryAndQrTest.php` — shoe/aid/locker/accessory lifecycle, idempotent cancellation restoration, unique opaque QR tokens, validation/reuse/unpaid rejection, Customer IDOR protection, shoe borrow/return/duplicate protection.
- `tests/feature/ReportingAndExpiryTest.php` — SPV date/shift recap, pending-payment acknowledgement policy, Manager arbitrary period rejection, Owner `info` filter & verification status, reservation expiration CLI logic & idempotency.

## Concurrency Verification
PHPUnit runs single-threaded; 5-way parallel MySQL concurrency tests (final quota race, duplicate QR redemption race, duplicate payment confirm race) remain covered by `scratch/verify_p1.py`.
