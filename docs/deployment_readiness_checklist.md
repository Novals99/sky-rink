# SKY RINK — Production Deployment Readiness Checklist

**Status:** Pre-Production Documentation (Operational Tasks — NOT Executed Against Live Infrastructure)  
**Target Stack:** PHP `8.4.x`, CodeIgniter `4.7.x`, MySQL `8.0.x` (InnoDB, `utf8mb4_unicode_ci`), Apache / Nginx with HTTPS

---

## 1. Environment & Security Configuration
- [ ] Set `CI_ENVIRONMENT = production` in `.env` (disables debug stack traces and enables `app/Views/errors/html/production.php`).
- [ ] Configure `app.baseURL` to the exact canonical HTTPS origin (e.g., `https://skyrink.example.id/`).
- [ ] Keep `app.CSPEnabled = true`, `app.appTimezone = 'Asia/Jakarta'`, `app.defaultLocale = 'id'`.
- [ ] Set a strong, unique database user password (never `root` with empty password).
- [ ] Remove `seed.defaultPassword` from production `.env` after initial provisioning; rotate all seeded passwords immediately.
- [ ] Confirm `.env` and `phpunit.xml` are **never** committed or web-accessible; document root must point strictly to `public/`.
- [ ] Keep `session.cookieSecure = true`, `session.cookieHTTPOnly = true`, `session.cookieSameSite = 'Lax'` under HTTPS.
- [ ] Verify `writable/` permissions allow PHP writes for logs/cache/sessions while blocking direct HTTP access.

## 2. HTTPS & Reverse Proxy / Web Server
- [ ] Terminate TLS 1.2/1.3 with a valid certificate (e.g., Let's Encrypt or managed CA).
- [ ] Redirect all HTTP (`:80`) requests to HTTPS (`:443`) with `301`.
- [ ] Enable `Strict-Transport-Security: max-age=31536000; includeSubDomains` only after confirming full HTTPS coverage.
- [ ] Configure proxy header trust (`app.proxyIPs`) if running behind a reverse proxy or load balancer.

## 3. Compression & Static Asset Caching
- [ ] Enable **gzip** or **Brotli** compression for `text/html`, `text/css`, `application/javascript`, `image/svg+xml`, `application/json`.
  - Expected savings on localized CSS/JS (`~610 KB`–`819 KB` uncompressed dev payloads) ≈ `65%–75%`.
- [ ] Set long-lived `Cache-Control` headers for immutable versioned assets under `public/assets/vendor/`, `public/assets/fonts/`, and `public/assets/img/`.
- [ ] Keep HTML responses `Cache-Control: no-store` / `private` for authenticated views and QR endpoints.

## 4. PHP OPcache Configuration (Recommended)
```ini
[opcache]
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.validate_timestamps=0   ; set to 1 in staging; flush OPcache on deploy
```

## 5. Scheduled Reservation Expiration Job
The CLI command `php spark skyrink:expire-reservations` is implemented, tested, and idempotent (`App\Commands\ExpireReservations` → `ArenaService::expirePendingOrders()`).

**Linux (`crontab -e`):**
```cron
* * * * * cd /var/www/skyrink && /usr/bin/php spark skyrink:expire-reservations >> /var/log/skyrink-expire.log 2>&1
```

**Windows Task Scheduler (every 1–5 minutes):**
- Program: `C:\path\to\php.exe`
- Arguments: `spark skyrink:expire-reservations`
- Start in: `C:\path\to\iceskating-app`

## 6. Database Backups & Monitoring
- [ ] Schedule nightly automated `mysqldump --single-transaction --routines --triggers skyrink_db` backups with offsite encrypted retention.
- [ ] Test database restore procedure periodically on a staging instance.
- [ ] Monitor `writable/logs/` for `CRITICAL`/`ERROR` entries, failed logins, and transaction rollback messages.
- [ ] Restrict production database access to localhost/private subnet only.

## 7. Dependency Compatibility Note (`chillerlan/php-qrcode`)
- Installed version: `chillerlan/php-qrcode` `5.0.0` (verified working and independently decodable on PHP `8.4.21`).
- Known upstream note: Emits `E_DEPRECATED` notices on PHP `8.4` implicitly nullable parameter syntax (suppressed from user output in production via `CI_ENVIRONMENT = production` and `Config\Exceptions::$logDeprecations`).
- Action: Monitor upstream releases for a PHP 8.4 deprecation-clean version; **do not** upgrade blindly without re-running `verify_p1.py` independent QR decoding and concurrency tests.

## 8. Post-Deployment Smoke Checks
- [ ] `GET /login` returns `200`, strict CSP header, zero external requests.
- [ ] `GET /rute-tidak-ditemukan` returns `404` branded Indonesian SKY RINK page (no debug info).
- [ ] `GET /logout` and `GET /demo/reset` return `404`.
- [ ] `php spark skyrink:expire-reservations` executes cleanly and logs `Expired 0 unpaid reservation(s).`.
- [ ] End-to-end Customer → Kasir → Rink Operator → SPV → Manager → Owner sanity check succeeds.
