# Local Setup — Warsha Parts API (Laravel 13)

This project was scaffolded with `laravel/laravel` v13.11.0 and runs on
**Laravel Framework 13.45.0**.

## Stack on this machine

| Component | Value |
| --- | --- |
| Project root | `E:\SERVER\PARTS_REFACTOR\htdocs\WARSHA_PARTS` |
| PHP (CLI + Apache module) | 8.5.13 — `E:\SERVER\PARTS_REFACTOR\php\php.exe` |
| Composer | 2.11.3 — `E:\SERVER\PARTS_REFACTOR\tools\composer.phar` |
| Database | MariaDB 10.11.19 at `127.0.0.1:3306` |
| App database | `warshapl_jnefuncyhf_pne_obbx` (see `.env`) |
| DB user | `root` (password in `.env` → `DB_PASSWORD`) |
| Web server (dev) | `php artisan serve` on `http://127.0.0.1:8000` |
| XAMPP URL | `http://localhost/WARSHA_PARTS/public/` |

Enabled PHP extensions required by Laravel: `pdo_mysql`, `mbstring`, `openssl`,
`curl`, `fileinfo`, `zip`, `intl`, `soap`, `gd`, `bcmath`, `tokenizer`, `xml`.

## Environment files

- `.env` — local configuration (never commit; already in `.gitignore`).
- `APP_TIMEZONE=Asia/Riyadh` is read by `config/app.php`.
- `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync` on purpose:
  Laravel does not create framework tables inside the legacy database.
  If you later switch to the database drivers, restore the cache/jobs
  migrations first.
- The database named `warshapl_jnefuncyhf_pne_obbx` was empty when the new
  `users` table was migrated into it. `warsha_local` still exists for scratch
  work and automated tests use SQLite in memory.

## Web access is locked down

The project sits under the XAMPP document root, so the application root has an
`.htaccess` that denies everything; only `public/` re-grants access. Verified:

- `http://localhost/WARSHA_PARTS/.env` → **403**
- `http://localhost/WARSHA_PARTS/.git/config` → **403**
- `http://localhost/WARSHA_PARTS/public/` → 200

On a real server, point the vhost `DocumentRoot` directly at `public/` instead.

## API

Routes live in `routes/api.php` and are registered in `bootstrap/app.php`.

| Method | URI | Action |
| --- | --- | --- |
| GET | `/api/users` | paginated list (`search`, `org_id`, `is_active`, `per_page` ≤ 100) |
| POST | `/api/users` | create |
| GET | `/api/users/{user}` | show |
| PUT/PATCH | `/api/users/{user}` | update |
| DELETE | `/api/users/{user}` | delete |
| PATCH | `/api/users/{user}/toggle-active` | flip `is_active` |

All responses use one envelope:

```json
{ "status": 200, "message": "", "data": {}, "meta": {} }
```

Validation, model-not-found and route-not-found errors are rendered in the same
envelope for `api/*` requests.

The new `users` table is the normalized schema (`id`, `email`, `name_en`,
`name_ar`, `is_active`, `org_id`, string timestamps). It does **not** match the
legacy `users` columns (`User_Id`, `Organization_Id`, `Email`, `nameEn`,
`nameAr`, `isActive`); a data-mapping step is still required if the legacy
tables are imported into this database.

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

## Frontend build (admin panel)

The panel uses Vite 8 + Tailwind 4 + Alpine.js, which need Node `^20.19 || >=22.13`.
Node 14.17.0 is the system default here, so either install Node 22 (see
`.nvmrc`) or use a portable copy. Build once:

```powershell
npm install
npm run build
```

The API itself does not need the frontend build, but `/admin` needs
`public/build/manifest.json` and the compiled assets.

## Admin panel (`/admin`)

```powershell
php artisan migrate
php artisan db:seed --class=PanelAdminSeeder   # admin@warshaplus.com
php artisan panel:password admin@warshaplus.com
php artisan serve                              # then open /admin
```

Only active `super_admin` / `admin` accounts may sign in. The panel covers
countries, access overrides, services, dependencies, subscriptions, roles,
account roles, API logs, response fields, and profile/password. See
`ACCESS_CONTROL.md` §12 for the full feature list.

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
