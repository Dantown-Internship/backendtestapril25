# Multi-Tenant SaaS Expense Management API

A Laravel 12 API where multiple companies manage their expenses in strict isolation. Built as a technical test — hand-rolled multi-tenancy and RBAC, no third-party tenancy or permission packages (Sanctum is used for token auth, as required).

> **Hands-on guide:** [docs/readme.md](docs/readme.md) · **Postman collection:** [docs/postman/multi-tenancy-expense-management-api.json](docs/postman/multi-tenancy-expense-management-api.json) · **PR notes:** [docs/pre-pr/](docs/pre-pr/README.md)

- **Multi-tenancy**: single shared database, every tenant row pinned to a `company_id`; a global scope constrains all queries to the authenticated user's company — cross-tenant access resolves to `404` by design.
- **RBAC**: `Admin` / `Manager` / `Employee` role enum + custom `role:` middleware (no spatie/permission).
- **Performance**: composite `(company_id, created_at)` index, eager loading, Redis-cached expense lists with per-company version-key invalidation.
- **Queues**: database queue + weekly scheduler job emailing a per-category expense report to every company's admins.
- **Audit logging**: every expense update/delete records old + new values in `audit_logs`.

## Requirements

- PHP 8.2+ (built on 8.4), Composer
- MySQL 8 / MariaDB
- Redis (optional — the cache code fails over gracefully; `CACHE_STORE=file` also works)
- Laravel scheduler + queue worker for the weekly report

## Setup

```bash
composer install
cp .env.example .env            # defaults: mysql, downtowntest, root / no password
php artisan key:generate

# create the database
mysql -u root -e "CREATE DATABASE IF NOT EXISTS downtowntest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed
php artisan serve
```

The `.env` ships with `QUEUE_CONNECTION=database`, `CACHE_STORE=redis` (predis; `CACHE_STORE=file` if you have no Redis), and `MAIL_MAILER=log`.

### Seeded demo accounts (password for all: `password`)

| Company   | Role     | Email              |
|-----------|----------|--------------------|
| Acme Corp | Admin    | `admin@acme.test`    |
| Acme Corp | Manager  | `manager@acme.test`  |
| Acme Corp | Employee | `employee@acme.test` |
| Globex Inc| Admin    | `admin@globex.test`    |
| Globex Inc| Manager  | `manager@globex.test`  |
| Globex Inc| Employee | `employee@globex.test` |

Each company has 30 seeded expenses. Two companies exist specifically so tenant isolation can be verified by hand.

## API

All routes live under the **`/api/v1`** version prefix. All protected routes require `Authorization: Bearer <token>` and `Accept: application/json`. Responses use a consistent envelope: `{success, message, data}` (lists add `meta` and `links` for pagination); errors are `{success, message, errors}` — including `401`, `403`, `404` and `422`.

> Full endpoint reference with payloads and examples: [docs/endpoints/](docs/endpoints/README.md)

| Method | Endpoint | Access | Description |
|---|---|---|---|
| POST | `/api/v1/login` | public | Issue a Sanctum token |
| POST | `/api/v1/register` | Admin | Create a user in the admin's company |
| GET | `/api/v1/user` | any | Authenticated user |
| POST | `/api/v1/logout` | any | Revoke the current token |
| GET | `/api/v1/expenses` | any | Company expenses, paginated, `?search=` on title/category |
| POST | `/api/v1/expenses` | any | Create expense (company pinned from auth, never input) |
| PUT | `/api/v1/expenses/{id}` | Manager, Admin | Update expense |
| DELETE | `/api/v1/expenses/{id}` | Manager, Admin | Soft-delete expense — Managers only their own (audited) |
| POST | `/api/v1/expenses/{id}/restore` | Admin | Restore a soft-deleted expense (audited) |
| GET | `/api/v1/users` | Manager, Admin | Company users, paginated |
| POST | `/api/v1/users` | Manager, Admin | Create user — Managers capped at Manager role |
| PUT | `/api/v1/users/{id}` | Admin | Change a user's role (own role is blocked) |
| DELETE | `/api/v1/users/{id}` | Admin | Soft-delete a user (own account is blocked) |
| GET | `/api/v1/audit-logs` | Admin | Company audit trail, paginated, `?action=` filter |

**Role matrix** — Employee: view + create expenses. Manager: + update any expense, delete own expenses, view/add users (role capped at Manager). Admin: + delete/restore any expense, manage user roles/deletion, and view audit logs.

## Weekly expense report

- Job: `SendWeeklyExpenseReport` (per company) — aggregates the last week's expenses by category and emails each of the company's admins (`MAIL_MAILER=log` renders it to `storage/logs/laravel.log` locally).
- Scheduler: registered in `routes/console.php` as `weekly-expense-report` (Mondays, 08:00).

```bash
php artisan schedule:list          # see the task
php artisan schedule:test          # dispatch it now
php artisan queue:work             # process it
# or once-off:
php artisan tinker --execute="App\Jobs\SendWeeklyExpenseReport::dispatchSync(App\Models\Company::first());"
```

## Tests

```bash
php artisan test                   # PHPUnit feature suite — runs on sqlite :memory:, no MySQL/Redis needed
php vendor/bin/pint --test
```

The suite covers the auth flow, the full RBAC matrix per endpoint, tenant isolation in both directions, search/pagination, soft deletion, audit writes, and the weekly report job.

## Design notes & assumptions

- **Tenancy**: `TenantScope` (a global scope) constrains `User` and `Expense` queries to the authenticated user's `company_id`. It uses `Auth::hasUser()` only, so login, queue workers, seeders and tinker are unaffected. Jobs/console use the explicit `forCompany($id)` scope.
- **RBAC**: string column + PHP enum (`App\Enums\Role`) + `EnsureRole` middleware (`role:Admin,Manager`), enforced per route. Role violations return 403; cross-tenant access returns 404 via scoped route-model binding.
- **Cache**: expense lists are cached per (company, search, page) under a per-company version key bumped by the `ExpenseObserver` on every write — no cache tags (unsupported on file/array drivers), `Cache::increment` avoided for the same reason. Cache outages never break the API.
- **Audit**: synchronous writes from the observer (actor identity is only reliable at write time). Updates store only the changed attributes' old/new pairs; deletes store the full old row. Deletes are **soft deletes**, so history is preserved.
- **Indexes**: composite `(company_id, created_at)` on expenses satisfies the required `company_id` index (leftmost prefix) while serving the paginated list query; `user_id` is indexed automatically as a foreign key.
- **Omissions** (not in the task): no OpenAPI/Scribe docs — everything else originally omitted (user deletion, audit-log listing, logout, expense restore, API versioning) is implemented.
