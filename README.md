# Multi-Tenant Expense Management API

A multi-tenant SaaS expense management API built with Laravel and Sanctum for the Dantown backend assessment. Multiple companies share a single database with strictly isolated data: every tenant-owned query is constrained by a fail-closed global scope, role-based access control governs every endpoint, expense writes are audit-logged atomically, list queries are cached with version-key invalidation, and a queued weekly job emails each company's admins an xlsx expense report. The original assessment brief is in the [`readme`](readme) file.

## Requirements

- PHP 8.4+ (composer constraint allows 8.3)
- Composer
- MySQL (or PostgreSQL/SQLite — anything Laravel supports)
- Redis — optional; the database driver is used for cache and queue by default

## Setup

```bash
git clone <repository-url> && cd backendtestapril25
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database and driver settings in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=expense_management
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database
CACHE_STORE=database
```

Create the database, then migrate:

```bash
mysql -u root -e "CREATE DATABASE expense_management"
php artisan migrate
```

To use Redis instead of the database drivers (recommended in production), set `CACHE_STORE=redis` and `QUEUE_CONNECTION=redis` — no code changes are required.

## Demo data

Seed two demo companies with known credentials and a realistic spread of expenses:

```bash
php artisan migrate:fresh --seed
```

| Email                 | Role     | Company    | Password   |
| --------------------- | -------- | ---------- | ---------- |
| `admin@acme.test`     | Admin    | Acme Inc   | `password` |
| `manager@acme.test`   | Manager  | Acme Inc   | `password` |
| `employee@acme.test`  | Employee | Acme Inc   | `password` |
| `admin@globex.test`   | Admin    | Globex Ltd | `password` |
| `manager@globex.test` | Manager  | Globex Ltd | `password` |
| `employee@globex.test`| Employee | Globex Ltd | `password` |

Logging in as the two different admins demonstrates tenant isolation — each sees only their own company's expenses and users — and the mix of recent and >2-week-old expense dates makes the weekly report's last-week filter meaningful.

## Running

```bash
php artisan serve          # API at http://localhost:8000
php artisan queue:work     # processes queued jobs (weekly report emails)
php artisan schedule:work  # runs the scheduler (weekly report dispatches Mondays 08:00)
```

## Testing

```bash
php artisan test
```

Zero setup required — the test suite (47 Pest tests) runs against an in-memory SQLite database configured in `phpunit.xml`.

## API Reference

All endpoints are JSON. Authenticated endpoints require `Authorization: Bearer <token>`.

| Method | Path                   | Access                           |
| ------ | ---------------------- | -------------------------------- |
| POST   | `/api/register`        | Public — creates company + Admin |
| POST   | `/api/login`           | Public                           |
| GET    | `/api/expenses`        | Admin, Manager, Employee         |
| POST   | `/api/expenses`        | Admin, Manager, Employee         |
| PUT\|PATCH | `/api/expenses/{uuid}` | Admin, Manager               |
| DELETE | `/api/expenses/{uuid}` | Admin                            |
| GET    | `/api/users`           | Admin                            |
| POST   | `/api/users`           | Admin                            |
| PUT    | `/api/users/{uuid}`    | Admin (cannot change own role)   |

### Identifiers

Auto-increment integer ids are never exposed. Every resource is identified and route-bound by `uuid` exclusively.

### Amounts

Amounts are stored and transferred as **integer minor units** (e.g. `125000` = 1,250.00). Validation: integer, minimum 1. This avoids floating-point rounding errors.

### Response envelope

Every endpoint responds with a consistent envelope:

```json
{
    "status": "success",
    "message": "Expense created",
    "data": { "expense": { "...": "..." } },
    "errors": null
}
```

Errors use the same shape with `status: "failed"`:

```json
{
    "status": "failed",
    "message": "Invalid credentials",
    "data": null,
    "errors": null
}
```

Validation failures return Laravel's standard `422` response (`{"message": "...", "errors": {...}}`). `DELETE /api/expenses/{uuid}` returns `204 No Content`.

### Examples

Register (bootstraps a company and its first Admin, atomically):

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "company_name": "Acme Inc",
    "company_email": "ops@acme.test",
    "name": "Jane Admin",
    "email": "jane@acme.test",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

Returns `201` with `data.user` and `data.token` (Sanctum bearer token).

Login:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "jane@acme.test", "password": "password123"}'
```

Create an expense (`amount` in minor units — 1,250.00 below):

```bash
curl -X POST http://localhost:8000/api/expenses \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"title": "Team lunch", "amount": 125000, "category": "Meals"}'
```

List expenses with search, exact-category filter, sorting and pagination:

```bash
curl -G http://localhost:8000/api/expenses \
  -H "Authorization: Bearer <token>" \
  --data-urlencode "filter[search]=lunch" \
  --data-urlencode "filter[category]=Meals" \
  --data-urlencode "sort=-amount" \
  --data-urlencode "perPage=25" \
  --data-urlencode "page=1"
```

- `filter[search]` matches title or category (`/api/users`: name or email)
- `filter[category]` exact match (`/api/users`: `filter[role]`)
- `sort` one of `created_at`, `amount`, `title` (`/api/users`: `created_at`, `name`); prefix `-` for descending; default `-created_at`
- `perPage` 1–100 (default 15), `page` for pagination

The list response is paginated under `data.expenses` (or `data.users`): `{data, current_page, per_page, last_page, total, from, to, prev_page_url, next_page_url}`.

Change a user's role (Admin only):

```bash
curl -X PUT http://localhost:8000/api/users/<uuid> \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"role": "Manager"}'
```

## Role Permission Matrix

| Action               | Admin         | Manager | Employee |
| -------------------- | ------------- | ------- | -------- |
| List expenses        | Yes           | Yes     | Yes      |
| Create expense       | Yes           | Yes     | Yes      |
| Update expense       | Yes           | Yes     | No       |
| Delete expense       | Yes           | No      | No       |
| List/search users    | Yes           | No      | No       |
| Add user to company  | Yes           | No      | No       |
| Change a user's role | Yes (not own) | No      | No       |

Authorization is enforced through policies (`ExpensePolicy`, `UserPolicy`). Cross-tenant resources return `404`, never `403` — the existence of another company's data is never leaked.

## Architecture Notes

- **Tenancy (fail-closed).** Single database; tenant-owned models use the `BelongsToCompany` trait, which adds a `company` global scope. Authenticated queries are constrained to the user's `company_id`; unauthenticated contexts get **zero rows** (`0 = 1`) rather than all rows — background jobs and console code must explicitly opt in via `withoutGlobalScope('company')`. `company_id` is auto-filled on create, so a client can never write into another tenant.
- **Tenancy enforcement is layered, not inline.** The obvious alternative — an explicit `if ($expense->company_id !== $user->company_id) return error;` in each controller action — was deliberately rejected as the *primary* mechanism: inline checks must be remembered on every new endpoint (one omission is a cross-tenant leak), and answering with an error confirms the resource exists in another tenant. Instead the check is enforced in two layers that cannot be forgotten: the global scope makes foreign rows invisible at the query layer (route binding 404s before the controller runs), and the policies (`ExpensePolicy`, `UserPolicy`) still re-verify `company_id` equality as defense-in-depth should the scope ever be bypassed.
- **Caching with version-key invalidation.** Expense lists are cached for 5 minutes per company per filter-set (`App\Support\ExpenseCache`). Each company has a version counter embedded in every list key; `ExpenseObserver` bumps it on every create/update/delete, instantly orphaning all stale entries. No tag support needed, so it works on any driver — `database` locally, Redis via `CACHE_STORE=redis`. `config/cache.php` carries a `serializable_classes` allowlist for safely caching paginated Eloquent results.
- **Audit logging.** `ExpenseObserver` writes an `audit_logs` row (action, old/new values, `user_id`, `company_id`) on every expense update and delete. The controller wraps the write in `DB::transaction`, so a failed audit insert rolls back the expense write — the log can never silently diverge from the data.
- **Weekly reports (constant memory).** The scheduler dispatches the queued `SendWeeklyExpenseReports` job Mondays at 08:00. It streams companies with `lazyById`, and per company builds an xlsx via a closure **generator** feeding `rap2hpoutre/fast-excel` — paged chunks with constrained `select`s and eager-loaded users, so memory stays flat and there are no N+1 queries regardless of expense volume. Each company admin receives a markdown summary email with the report attached (no attachment when there are no expenses); the file is deleted after sending. Failures are isolated per company, and `tries = 1` prevents a retry from re-emailing admins who already received their report.
- **DataTable filtering.** A small `DataTable` abstraction over `spatie/laravel-query-builder` gives both list endpoints uniform `filter[...]`/`sort`/`perPage` handling with whitelisted filters and sorts, clamped page sizes, and eager-loaded relations.
- **Consistent responses.** The `ApiResponse` trait produces the `{status, message, data, errors}` envelope everywhere; `FormRequest` validation and policy checks keep controllers thin.

## Assumptions

- **"`POST /api/register` → Admin only".** Registration is the tenant bootstrap: it *creates* a new company together with its first **Admin** user (atomically) and cannot produce any other role. Adding further users to an existing company is the separate, Admin-only `POST /api/users`. Requiring an authenticated admin to register would make it impossible to ever create the first tenant.
- **Cross-tenant access returns 404.** A request targeting another company's resource is answered with `404 Not Found` rather than `403`, so the API never confirms that the resource exists.
- **Amounts are integer minor units.** The brief does not specify a money format; integers (e.g. `125000` = 1,250.00) were chosen to avoid floating-point precision issues. Clients format for display.
- **Redis is optional.** The brief recommends Redis; locally the `database` driver backs both cache and queue so the project runs with zero extra infrastructure. The cache invalidation strategy is driver-agnostic, so production switches to Redis purely via environment variables.
- **Admins cannot change their own role** — prevents a company from accidentally locking itself out of its last admin account.
- **Framework version.** Built on Laravel 13 with PHP 8.4, satisfying the brief's "Laravel 10+" requirement.
