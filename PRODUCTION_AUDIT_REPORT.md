# Production Readiness Audit Report

**Project:** SMS Laravel (School Management System — Nepal Edition)  
**Audit Date:** 2026-12-06  
**Workspace:** `z:\Xampp\htdocs\SMS_Laravel`  

---

## Final Verdict

**CONDITIONALLY READY** — Non-critical issues or external verification remain.

No critical unmitigated runtime vulnerabilities (SQLi, stored/reflected XSS, unauthenticated IDOR, or webshell infections) were found in the application code, and three security/configuration gaps were remediated during this audit. However, production deployment **must not proceed** until:
1. The full PHPUnit test suite (`vendor/bin/phpunit`) and `php -l` syntax checks pass in CI/Linux (blocked locally in this Windows sandbox by Application Control policy on `php.exe`).
2. Frontend production assets are compiled (`npm run prod` under Node 14 in CI) so `public/css/app.css` is generated and verified alongside `public/js/app.js` and `public/mix-manifest.json`.
3. Production `.env` secrets and flags (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, strong `DB_PASSWORD`, `VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY`) are configured on the target host.

---

## 1. Project Architecture Overview

- **Pattern:** Monolithic Laravel MVC web application with Blade server-rendered templates, repository/service helpers (`app/Services/`, `app/Repositories/`, `app/Helpers/Qs.php`), and a view composer (`app/Http/View/Composers/ShellComposer.php`) for shared navigation/notification state.
- **Domains:**
  - Core school administration (students, admissions, classes, sections, subjects, grades, exams, marks, promotions, timetables, dorms).
  - Two-sided billing & accounting (`AccountantBillingController`, `PortalBillingController`, `PaymentController`, `AccountingController`, `PayrollController`).
  - Nepal-specific modules (Bikram Sambat calendar via `NepaliDateService`, Nepal IEMIS/SEE via `NepalEmisController`, cascading Nepal locations via `NepalLocationController` / `api.php`).
  - Academic & campus operations (homework, lesson plans, e-learning quizzes/forum, study materials, attendance, certificates/vault, library, inventory, transport, visitors, feedback, hostel/canteen, messaging/surveys).
  - PWA & Web Push (`PwaController`, `public/sw.js`, `PushSubscription`).
  - Operations & observability (`HealthCheckController` with `/health/liveness`, `/health/readiness`, `/health/diagnostic`; `AuditLogController`).

---

## 2. Technologies and Dependencies

### Backend (`composer.json`)
- **PHP:** `^8.2`
- **Framework:** `laravel/framework: ^8.40` (EOL for security fixes)
- **Key Packages:** `barryvdh/laravel-dompdf: ^2.0`, `ernilambar/nepali-date: ^1.0`, `fideloper/proxy: ^4.4`, `fruitcake/laravel-cors: ^2.0`, `guzzlehttp/guzzle: ^7.0.1`, `hashids/hashids: ^4.1.0`, `laravel/ui: ^3.0`, `minishlink/web-push: ^11.0`, `predis/predis: ^3.8`
- **Dev Packages:** `phpunit/phpunit: ^9.3.3`, `mockery/mockery: ^1.4.2`, `nunomaduro/collision: ^5.0|^6.0`, `barryvdh/laravel-ide-helper: ^2.8`

### Frontend (`package.json`)
- **Build Tool:** `laravel-mix: ^2.0` (Webpack 3, requires Node 14 in CI)
- **Libraries:** `vue: ^2.5.7`, `bootstrap: ^4.0.0`, `jquery: ^3.2`, `axios: ^0.18`, `lodash: ^4.17.5`

---

## 3. Issues Discovered & 4. Severity

| # | Issue | Severity | Area | Status |
|---|---|---|---|---|
| 1 | `php.exe` blocked by local Windows Application Control policy; PHPUnit & `php -l` could not run locally | **High** (Verification Gap) | Testing / CI | Requires CI verification |
| 2 | Missing `public/css/app.css` in local working tree (`node_modules` not installed) | **High** (Build Gap) | Frontend Build | Built in CI (`npm run prod` on Node 14) |
| 3 | `npm audit` reports 151 vulnerabilities (35 critical, 44 high, 66 moderate, 6 low) in legacy Mix 2 / Webpack 3 tree | **High** | Frontend Dependencies | Open (requires Vue 3 + Vite migration) |
| 4 | `laravel/framework: ^8.40` is end-of-life for upstream security patches | **High** | Backend Dependencies | Open (upgrade roadmap required) |
| 5 | Missing global HTTP security headers middleware (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `HSTS`) | **Medium** | Security Headers | **Fixed** |
| 6 | Missing `config/cors.php` while `HandleCors` is registered in `app/Http/Kernel.php` | **Medium** | CORS / Configuration | **Fixed** |
| 7 | Missing rate limiting (`throttle`) on `POST /pins/verify/{id}` (`PinController@verify`) | **Medium** | Auth / Brute-force | **Fixed** |
| 8 | `composer-setup.php` (64 KB) and `composer.phar` (3.8 MB) committed to repo root (`d54ee21`) | **Low** | Deployment Hygiene | **Fixed** (`composer-setup.php` removed) |
| 9 | Missing rate limiting (`throttle`) on `POST /password/email` (`ForgotPasswordController@sendResetLinkEmail`) | **Medium** | Auth / Abuse Prevention | **Fixed** (`throttle:6,1`) |
| 10 | Local `.env` uses `APP_ENV=local`, `APP_DEBUG=true`, empty `DB_PASSWORD`, `CACHE_DRIVER=file`, `QUEUE_CONNECTION=sync` | **Info** (Env-specific) | Configuration | Must use production `.env` on server (`.env.example` updated) |

---

## 5. Fixes Implemented

1. **Global Security Headers Middleware**
   - Created [app/Http/Middleware/SecurityHeaders.php](file:///z:/Xampp/htdocs/SMS_Laravel/app/Http/Middleware/SecurityHeaders.php) setting `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, and `Strict-Transport-Security` on HTTPS requests (without overwriting stricter controller-level headers).
   - Registered `\App\Http\Middleware\SecurityHeaders::class` in [app/Http/Kernel.php](file:///z:/Xampp/htdocs/SMS_Laravel/app/Http/Kernel.php).
2. **Explicit CORS Configuration**
   - Created [config/cors.php](file:///z:/Xampp/htdocs/SMS_Laravel/config/cors.php) restricting CORS to `api/*` and `sanctum/csrf-cookie` with `allowed_origins` scoped to `APP_URL` and `supports_credentials => false`.
3. **PIN Verification Rate Limiting**
   - Added `->middleware('throttle:10,1')` to `pins.verify` in [routes/web.php](file:///z:/Xampp/htdocs/SMS_Laravel/routes/web.php).
4. **Password Reset Email Rate Limiting**
   - Added `$this->middleware('throttle:6,1')->only('sendResetLinkEmail');` in [ForgotPasswordController.php](file:///z:/Xampp/htdocs/SMS_Laravel/app/Http/Controllers/Auth/ForgotPasswordController.php).
5. **Repository & Env Template Hygiene**
   - Removed `composer-setup.php` from the repository root.
   - Documented `FORCE_HTTPS=true` and `HEALTH_CHECK_SECRET=` under Production Requirements in [.env.example](file:///z:/Xampp/htdocs/SMS_Laravel/.env.example).
6. **SEO & Code Cleanliness**
   - Added a dynamic `/sitemap.xml` route in [routes/web.php](file:///z:/Xampp/htdocs/SMS_Laravel/routes/web.php) covering public landing, admissions, and legal pages.
   - Removed the leftover `console.log` in [ExampleComponent.vue](file:///z:/Xampp/htdocs/SMS_Laravel/resources/js/components/ExampleComponent.vue).
   - Added `X-Permitted-Cross-Domain-Policies: none` to [SecurityHeaders.php](file:///z:/Xampp/htdocs/SMS_Laravel/app/Http/Middleware/SecurityHeaders.php).

---

## 6. Tests Executed and Actual Results

| Check | Command | Result | Notes |
|---|---|---|---|
| PHP CLI / Unit & Feature Tests | `php -v` / `vendor/bin/phpunit` | **Not Executed (Blocked)** | Windows Application Control policy blocked `php.exe` in this environment. Must be verified in `.github/workflows/ci.yml`. |
| Frontend Dependency Audit | `npm audit` | **Completed (Issues Found)** | `151 vulnerabilities (6 low, 66 moderate, 44 high, 35 critical)` in `package-lock.json` (dev/build toolchain). |
| Compiled Assets Check | `Test-Path public/js/app.js`, `public/css/app.css`, `public/mix-manifest.json` | **Partial** | `public/js/app.js` = `True`, `public/mix-manifest.json` = `True`, `public/css/app.css` = `False` (`node_modules` not installed locally). |
| Static Security Scans | PowerShell `Select-String` across `app/`, `resources/views/`, `public/`, `storage/` | **Passed** | Zero webshells, zero unparameterized raw SQL interpolation, and zero unsafe Blade `{!! ... !!}` output found. |

---

## 7. Security Audit Findings

- **SQL Injection:** All 21 occurrences of `whereRaw`, `selectRaw`, `orderByRaw`, `DB::raw`, and `DB::select` in `app/` were inspected; all use static expressions (`0 = 1`, `SELECT 1 AS alive`) or bound parameters (`LOWER(name) = ?`).
- **XSS:** Only two `{!! ... !!}` expressions with PHP variables exist in `resources/views/`: `json_encode($initialData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)` in `entrance_results.blade.php` and `e($label)` in `icon.blade.php`.
- **Access Control & IDOR:** Role middleware (`teamSA`, `teamSAT`, `teamAccount`, `super_admin`, `my_parent`) and controller-level checks (`canAccessStudentRecord`, `userIsTeamAccount`, `user_id` scoping) are consistently applied. Financial mutations (`PayrollController@markPaid`) use `DB::transaction()` + `lockForUpdate()`.
- **File Uploads & Private Downloads:** Sensitive student documents are stored via `storePrivateUpload()` on the `local` disk (outside `public/`), validated by MIME/size, and served through authorized controller downloads.
- **Sessions & Cookies:** `config/session.php` enforces `http_only => true`, `same_site => 'lax'`, and `secure => env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')`.
- **PWA Service Worker (`public/sw.js`):** Explicitly excludes `/login`, `/logout`, `/password`, `/marks`, `/payments`, `/receipts`, `/invoices`, `/ajax`, and `/api` from offline role caching, and rejects `no-store` responses.

---

## 8. Performance Findings

- `ShellComposer` uses a request-scoped static cache (`spl_object_id(request()) . ':' . $user->id`) to prevent duplicate queries across shared partials.
- `.env.example` defaults to `CACHE_DRIVER=file`, `SESSION_DRIVER=file`, and `QUEUE_CONNECTION=sync`. For multi-worker or higher-concurrency production traffic, configure Redis (`CACHE_DRIVER=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`) with a Supervisor queue worker, and run `php artisan config:cache`, `route:cache`, and `view:cache` during deployment.

---

## 9. Remaining Known Issues

1. **Legacy Frontend Toolchain:** `laravel-mix: ^2.0` / `webpack: 3` requires Node 14 and carries 151 `npm audit` vulnerabilities (see `docs/frontend-modernization.md`).
2. **Laravel 8 EOL:** Upgrade path to Laravel 10/11 should be scheduled.
3. **Local Test Execution:** PHPUnit suite (`tests/Feature/*`, `tests/Unit/*`) must be confirmed green in GitHub Actions (`ci.yml`) after merging the fixes from Section 5.

---

## 10. Deployment Configuration

- **CI Pipeline (`.github/workflows/ci.yml`):** Runs `composer validate --strict`, `php -l` across all PHP files, `config:cache`, `route:list` (before and after migrations), `check-migration-safety.php --strict`, `migrate:fresh` / `rollback` / `migrate` / `db:seed` on `mysql_test`, `vendor/bin/phpunit`, and `npm run prod` on Node 14.
- **CD Pipeline (`.github/workflows/cd.yml`):** Enforces valid 40-char commit SHA, verifies CI gate (`verify-ci-gate.php`), builds `--no-dev --optimize-autoloader` vendor + `npm run prod` assets, packages an explicit allowlist tarball (excluding `.env`, `tests`, `node_modules`, `.git`, `composer-setup.php`, `composer.phar`), generates and verifies SHA-256 checksums, and requires `DEPLOY_SSH_KNOWN_HOSTS` to prevent MITM attacks.

---

## 11. Backup and Rollback Strategy

- **Database Backups:** Application provides `DatabaseBackupCommand` and `DatabaseRestoreCommand`, alongside documented procedures in `docs/DATABASE_BACKUP_RESTORE_GUIDE.md` and `docs/DISASTER_RECOVERY_TEST_REPORT.md`. Always take a pre-migration snapshot (`mysqldump` / `php artisan db:backup`) before running `php artisan migrate --force` in production.
- **Application Rollback:** Follow `docs/ROLLBACK-PROCEDURE.md` and `docs/CI_CD_ROLLBACK_GUIDE.md`: redeploy the previous verified `release-<SHA>.tar.gz` artifact (or switch release symlink), run `php artisan migrate:rollback` only if a reversible migration was applied and verified, and clear/rebuild caches (`config:cache`, `route:cache`, `view:cache`).

---

## 12. Final Deployment Recommendation

**Verdict: CONDITIONALLY READY**

1. Commit and push the security fixes (`SecurityHeaders.php`, `Kernel.php`, `config/cors.php`, `routes/web.php`, `ForgotPasswordController.php`, `.env.example`, and removal of `composer-setup.php`) and confirm **all jobs pass** in `.github/workflows/ci.yml` (PHP 8.2 tests + Node 14 frontend build).
2. Deploy exclusively through `.github/workflows/cd.yml` (never via `git pull` into a web-accessible root) with a hardened production `.env` (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `FORCE_HTTPS=true`).
