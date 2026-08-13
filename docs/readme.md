# Hands-On Guide — Multi-Tenant SaaS Expense Management API

> The hands-on file: project summary, endpoints, and test features. For full details see the [root README](../README.md), the [endpoint reference](endpoints/README.md), the [pre-pr notes](pre-pr/README.md), and the [phase docs](phases/).

## Project summary

A Laravel 12 API where multiple companies manage expenses in strict isolation, built as a mid-level technical test. Hand-rolled multi-tenancy and RBAC (no third-party tenancy or permission packages — Sanctum is the only auth dependency, as the task requires).

- **Multi-tenancy** — single shared DB, every tenant row pinned to `company_id`; a global scope (`Auth::hasUser()`-driven) constrains all queries to the authenticated user's company → cross-tenant access is a **404 by design**.
- **RBAC** — `Admin` / `Manager` / `Employee` enum + custom `role:` middleware; future-proof: new roles plug in as one enum case + one route argument, and tenancy keeps every role inside its company.
- **Manager expansion** — Managers delete their own expenses and view/add users (role capped at Manager — no privilege escalation).
- **SoftDeletes** — expenses (with restore) and users (login blocked after deletion, email reusable).
- **Redis** — cached expense lists with per-company version-key invalidation, outage-proof.
- **Queues + scheduler** — weekly per-category expense report emailed to each company's admins.
- **Audit logs** — every expense update/delete/restore recorded with old/new JSON.
- **API versioning** — everything under `/api/v1`.
- **Proper API responses** — uniform `{success, message, data}` / `{success, message, errors}` envelopes on every response, pagination `meta`/`links` included.

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
mysql -u root -e "CREATE DATABASE IF NOT EXISTS downtowntest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
php artisan serve
```

Seeded accounts (password `password`): `admin@acme.test`, `manager@acme.test`, `employee@acme.test` (+ `@globex.test` twins) — two companies, 30 expenses each, so tenant isolation can be verified by hand.

## Endpoints

14 routes under `/api/v1`, all Bearer-token protected except login:

| Method | Endpoint | Access |
|---|---|---|
| POST | `/login` | public |
| POST | `/register` | Admin |
| GET | `/user` | any |
| POST | `/logout` | any |
| GET | `/expenses` | any (search + pagination, Redis-cached) |
| POST | `/expenses` | any |
| PUT | `/expenses/{id}` | Manager, Admin |
| DELETE | `/expenses/{id}` | Manager (own only), Admin |
| POST | `/expenses/{id}/restore` | Admin |
| GET | `/users` | Manager, Admin |
| POST | `/users` | Manager (role ≤ Manager), Admin |
| PUT | `/users/{id}` | Admin (own role blocked) |
| DELETE | `/users/{id}` | Admin (own account blocked) |
| GET | `/audit-logs` | Admin (`?action=` filter) |

Full payloads, rules, and real response examples: [endpoints/README.md](endpoints/README.md).

## Try it with Postman

Import `docs/postman/multi-tenancy-expense-management-api.json` — all 14 endpoints documented with example payloads (21 requests incl. tenancy and search/pagination variants), organized by role. Run **Auth → Login** and copy the token into `ADMIN_TOKEN`; the manager's token goes into `TOKEN`.

## Test features

`php artisan test` → **64 tests / 186 assertions**, PHPUnit on sqlite `:memory:` (no MySQL/Redis needed):

- `AuthTest` — login/register/logout flows, token revocation, validation envelopes
- `ExpenseManagementTest` — CRUD, search, pagination, soft deletes, restore, manager own-expense rule
- `UserManagementTest` — admin/manager user management, role cap, self-protection guards
- `TenantIsolationTest` — cross-tenant 404s in both directions, list purity
- `AuditLogTest` — old/new diffs, delete/restore rows, tenant-scoped listing
- `WeeklyReportTest` — per-company aggregation, admins-only delivery (`Mail::fake`)

## Weekly report

```bash
php artisan schedule:list                    # weekly-expense-report (Mondays 08:00)
php artisan schedule:test --name=weekly-expense-report
php artisan queue:work
```

## Where everything lives

- [endpoints/](endpoints/README.md) — per-endpoint reference
- [pre-pr/](pre-pr/README.md) — PR description, features, skipped features, testing instructions
- [phases/](phases/) — phase-by-phase engineering notes
- [postman/](postman/multi-tenancy-expense-management-api.json) — Postman collection
