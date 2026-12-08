# Local Setup — Warsha Parts API (Laravel 13)

This project was scaffolded with `laravel/laravel` v13.11.0 and runs on
**Laravel Framework 13.45.0**.

## Stack on this machine

| Component | Value |
| --- | --- |
| Project root | `E:\SERVER\PARTS_REFACTOR\htdocs\WARSHA_PARTS` |
| PHP (CLI) | 8.5.13 — `E:\SERVER\PARTS_REFACTOR\php\php.exe` |
| Composer | 2.11.3 — `E:\SERVER\PARTS_REFACTOR\tools\composer.phar` |
| Database | MariaDB 10.11.19 at `127.0.0.1:3306` |
| App database | `warsha_local` (utf8mb4 / utf8mb4_unicode_ci) |
| DB user | `warsha` (password in `.env` → `DB_PASSWORD`) |
| Web server (dev) | `php artisan serve` on `http://127.0.0.1:8000` |

Enabled PHP extensions required by Laravel: `pdo_mysql`, `mbstring`, `openssl`,
`curl`, `fileinfo`, `zip`, `intl`, `soap`, `gd`, `bcmath`, `tokenizer`, `xml`.

## Environment files

- `.env` — local configuration (never commit; already in `.gitignore`).
- `APP_TIMEZONE=Asia/Riyadh` is read by `config/app.php`.
- Laravel session/cache/queue tables are migrated into `warsha_local`.

## Daily commands

Run these from `E:\SERVER\PARTS_REFACTOR\htdocs\WARSHA_PARTS`:

```powershell
php artisan serve                 # http://127.0.0.1:8000
php artisan migrate               # apply migrations
php artisan make:model Part -m    # scaffold
composer require <package>        # install a package
php artisan test                  # run the test suite
```

If `php` or `composer` is not found in a shell where the updated PATH has not
been loaded yet, use the absolute paths shown in the stack table.

## Implementing the legacy API

The legacy contract lives in `E:\SERVER\htdocs\warsha_parts\apis\index.php`:
clients call `POST /apis/index.php` with a `key` (action) and `account` (tenant)
and receive JSON.

The strangler approach keeps that contract while moving logic into Laravel:

1. Add a single catch-all route (for example `POST /apis/index.php`) that maps
   `key` to a controller/action via an action registry.
2. Port actions in slices (catalog reads → catalog writes → Taqdeer → payments →
   partners/logistics), each behind a parity test against the legacy response.
3. Keep the response envelope byte-compatible (`text/html` header, stringified
   numerics) until clients are migrated, then switch to proper JSON.

Do not copy the hardcoded production credentials, Firebase key files, or
API tokens from the legacy tree; move them into `.env` / a secrets store.
