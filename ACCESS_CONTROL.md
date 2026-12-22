# Access Control, Subscriptions & API Logging

This document describes the temporary authentication, validation pipeline,
subscription (direct + inherited) model, roles, and API request logging that
were added to the Laravel refactor project.

> Full endpoint reference with request/response examples and test cases:
> [`docs/API.md`](docs/API.md). Postman collection: [`postman/`](postman/).

## 1. Temporary authentication

Every client API request must send:

```
X-Api-Key: <API_STATIC_KEY>
X-User-Email: <user email>
```

- `X-Api-Key` is compared with `API_STATIC_KEY` using a timing-safe compare.
- `X-User-Email` must be a valid email and becomes the request identity.
- Missing/invalid key returns `401 INVALID_API_KEY`.
- Missing/invalid email returns `400 INVALID_USER_EMAIL`.

This is intentionally isolated behind middleware so it can later be replaced by
token/session auth without touching subscription/role logic.

Config (`config/access.php`):

```env
API_STATIC_KEY=dev-static-api-key
API_AUTH_HEADER_KEY=X-Api-Key
API_AUTH_HEADER_EMAIL=X-User-Email
```

## 2. Request pipeline

```
Request
 └─ ApiRequestLogMiddleware        request id + timer, writes log in finally
     └─ TemporaryApiKeyAuthMiddleware   static key + email (never bypassable)
     └─ AccessControlMiddleware         resolve context + AccessPipeline
         ├─ country policy check        (bypassable by override "country")
         ├─ subscription check          (bypassable by override "subscription")
         └─ role/authorization           (never bypassable)
     └─ Controller
```

Responses keep the `{status, message, data}` envelope; denials also include a
machine-readable `code`.

## 3. Denial codes

| HTTP | code | meaning |
|---:|---|---|
| 401 | `INVALID_API_KEY` | missing/wrong API key |
| 400 | `INVALID_USER_EMAIL` | missing/invalid email header |
| 403 | `COUNTRY_BLOCKED` | caller country is inactive |
| 403 | `COUNTRY_UNRESOLVED` | country could not be resolved (fail-closed mode) |
| 403 | `SERVICE_NOT_SUBSCRIBED` | no direct/inherited subscription |
| 403 | `SUBSCRIPTION_EXPIRED` | matching subscription expired |
| 403 | `ROLE_FORBIDDEN` | reserved for role enforcement |

## 4. Country policies

`country_policies` holds one row per ISO country. `is_active=1` accepts the
country, `is_active=0` blocks it for all services.

- Seeded with all 249 ISO alpha-2 codes; `SA` and `YE` active by default.
- Unknown country behaviour: `COUNTRY_UNRESOLVED=deny` (default) or `allow`.
- GeoIP lookup order: optional trusted `CF-IPCountry`, then `geoip_cache`, then
  MaxMind `GeoLite2-Country.mmdb` if present, else unknown.
- On local/test loopback the resolver falls back to `SA`.

## 5. Access overrides

`access_overrides` stores per-email rule toggles:

```json
{"subscription": true, "country": false, "account_active": false}
```

- Each enabled toggle bypasses only its own rule.
- `is_active=0` disables the whole row.
- Auth, roles, and security are never bypassable.
- `bypassed_rules` are recorded in the request log.

## 6. Subscriptions (direct + inherited)

Direct grants live in `subscriptions` (one row per account + service):

```
subscriptions(account, service_key, dt_start, dt_expire, is_active, ...)
```

Parent/group inheritance is defined in `api_service_dependencies`
(`parent_service_key -> child_service_key`):

- Access to a parent grants its configured children (inherited).
- Access to a child does NOT grant the parent or siblings.
- Direct vs inherited is returned and logged.

Resolution order for requested service `S`:

1. Direct active, non-expired grant for `S` -> allow `direct`.
2. Active parent grant with an active dependency to `S` -> allow `inherited`.
3. Matching grant exists but expired -> `SUBSCRIPTION_EXPIRED`.
4. Otherwise -> `SERVICE_NOT_SUBSCRIBED`.

Example (seeded):

| account | direct service | can access |
|---|---|---|
| user_a@warshaplus.com | load_part | load_part (direct), part_details/part_photos (inherited) |
| user_b@warshaplus.com | part_details | part_details only |
| user_c@warshaplus.com | part | part only |
| old@warshaplus.com | load_part (expired) | nothing (expired) |

## 7. Roles

Tables `roles` and `account_roles` support multiple roles per email with no
expiry. Seeded roles and priorities:

| code | priority |
|---|---:|
| super_admin | 500 |
| admin | 400 |
| operation_manager | 300 |
| operation_admin | 200 |
| operation | 100 |

Role-based response-field filtering (`api_response_fields`,
`api_response_role_fields`) is schema-ready and opt-in per service; no service is
filtered until configured.

## 8. API request logging

Every client API request writes one row to `api_request_logs` in a `finally`
block, so logging never breaks the API. Captured fields include request id,
service, route/method/path, account, roles, IP/country, masked payload, truncated
response, status, denial reason, bypassed rules, subscription access type,
duration, sizes, user agent, and errors. The response includes an
`X-Request-Id` header.

Masked keys: `password`, `token`, `authorization`, `api_key`, `secret`,
`client_code`, `otp`, `x-api-key`.

## 9. Admin JSON API

Backend-only management API under `/api/admin`, protected by HTTP Basic auth
(`ADMIN_USER` / `ADMIN_PASSWORD`). No web/HTML frontend is shipped. Admin
routes bypass the client API-key middleware and the client access pipeline, but
they never bypass Basic auth, role, or security checks.

- `/api/admin/countries` — list/read/update country policies, toggle active.
- `/api/admin/access-overrides` — CRUD per-email overrides.
- `/api/admin/services` — CRUD service catalog.
- `/api/admin/service-dependencies` — CRUD parent → child inheritance.
- `/api/admin/subscriptions` — CRUD direct subscriptions.
- `/api/admin/roles`, `/api/admin/account-roles` — list/update roles, assign roles.
- `/api/admin/logs` — list and inspect request logs.

All admin responses use the same JSON envelope as the client API (returning
`404`/`422` envelopes on missing resources and validation errors).

## 10. Demo data and usage

Apply schema and demo data:

```bash
php artisan migrate --force
php artisan db:seed --force
```

Demo accounts (subscriptions/roles/overrides):

| email | notes |
|---|---|
| asif@warshaplus.com | parts.* and users.list direct subscriptions; operation_admin role |
| admin@warshaplus.com | super_admin role |
| manager@warshaplus.com | operation_manager role |
| user_a@warshaplus.com | load_part direct (inherits part_details/part_photos) |
| user_b@warshaplus.com | part_details direct only |
| user_c@warshaplus.com | part direct only |
| old@warshaplus.com | expired load_part |
| visitor@warshaplus.com | override: bypass subscription only |
| api-sub@warshaplus.com | override: bypass country + subscription |

Example request:

```bash
curl -s http://127.0.0.1:8000/api/parts \
  -H "X-Api-Key: dev-static-api-key" \
  -H "X-User-Email: asif@warshaplus.com"
```

Admin:

```bash
curl -u admin:admin123 "http://127.0.0.1:8000/api/admin/countries?status=active"
```

## 11. Tests

`php artisan test` covers auth failures, direct/inherited subscriptions,
no-reverse-inheritance, expiry, country blocking, override independence, bypass
marking, logging, and the admin panel (`tests/Feature/PanelTest.php`: login
throttling, role gate, every module's CRUD, self-lockout guard, audit rows,
and page rendering). Current suite: 61 tests, 283 assertions.

## 12. Web admin panel (`/admin`)

A Blade + Tailwind panel for the refactor features only. The legacy Angular
operations app and the JSON API stay untouched.

| Item | Value |
|---|---|
| URL | `/admin` (redirects to `/admin/login`) |
| Auth | Laravel session, email + password, remember me, throttled |
| Allowed roles | active `super_admin` or `admin` only (`config/panel.php`) |
| Design | RTL-aware shell, brand palette, dark mode, Cairo/Tajawal fonts |
| Audit | every mutation stored in `admin_audit_logs` |

### Pages

- Dashboard: country/subscription/override/service counters and recent API calls.
- Countries: search, filter, inline edit, enable/disable.
- Access overrides: list, create, edit, delete, per-rule toggles.
- Services: CRUD for the API service catalog.
- Dependencies: parent -> child inheritance, cycle-safe.
- Subscriptions: list/filter, create, edit, delete.
- Roles: edit name/description/priority/active (`super_admin` protected).
- Account roles: assign, toggle, remove; cannot remove your own admin access.
- API logs: filters and detail (payload, response, denial context).
- Response fields: per-service field catalog and role visibility matrix.
- My account: change password.

### Bootstrap

```bash
php artisan migrate
php artisan db:seed --class=PanelAdminSeeder
```

Credentials come from `PANEL_ADMIN_EMAIL` / `PANEL_ADMIN_PASSWORD`
(local default `admin@warshaplus.com` / `admin123`).

Reset a password in any environment:

```bash
php artisan panel:password admin@warshaplus.com
```

Relevant env keys: `PANEL_ADMIN_EMAIL`, `PANEL_ADMIN_PASSWORD`,
`PANEL_LOGIN_THROTTLE`, `PANEL_AUDIT_ENABLED`, `PANEL_BRAND_*`.

### Build assets

```bash
npm install
npm run build
```

The panel uses Vite + Tailwind 4 + Alpine.js. `npm` requires Node 20.19+ or
22.12+.
