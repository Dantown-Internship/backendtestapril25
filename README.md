# Multi-Tenant Expense Management API

A Laravel 13 API for companies to manage expenses with strict tenant isolation, Sanctum token authentication, and role-based access for Admins, Managers, and Employees.

The original technical-test brief is preserved in `readme`. Implementation guidance and completion criteria are in `AGENTS.md`.

## Requirements

- PHP 8.3 or newer
- Composer
- MySQL or PostgreSQL for local/production use
- SQLite PDO extension for the isolated test suite
- Node.js/npm (only required for Laravel frontend asset tooling)

## Local Setup

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Configure the database connection in `.env` before running migrations. Never commit `.env`.

## Tests and Formatting

The automated tests use an in-memory SQLite database and do not modify the local development database.

```bash
php artisan test
vendor/bin/pint --test
```

On PowerShell, `vendor\bin\pint --test` is also supported.

## API Endpoints Implemented

Public:

- `POST /api/register`
- `POST /api/login`

Authenticated:

- `GET /api/user`
- `POST /api/logout`
- `GET /api/expenses` (paginated; accepts `search`, `page`, and `per_page`)
- `POST /api/expenses`
- `PUT /api/expenses/{id}` (Admin and Manager only)
- `DELETE /api/expenses/{id}` (Admin only)

Admin only:

- `GET /api/users`
- `POST /api/users`
- `PUT /api/users/{id}`

All user-management queries are scoped to the authenticated Admin's company. Cross-tenant identifiers return `404` and request data cannot choose or change `company_id`.

Expense queries are also scoped before resource authorization. Expense creation always uses the authenticated user's ID and company ID; supplied ownership fields are rejected. Updates and deletions write append-only audit snapshots in the same database transaction as the expense mutation.

## Expense List Cache

Expense lists are cached as plain response arrays. Every key includes the company ID, company cache generation, normalized search, page, page size, and stable sort. Successful expense creation, update, or deletion increments only that company's generation after the database write completes, making all older list variants unreachable without flushing another tenant's cache.

The database cache driver works locally. Redis is recommended in production:

```env
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
EXPENSE_LIST_CACHE_TTL_MINUTES=5
```

Install/enable the PHP Redis extension and run a Redis server before selecting this store. Tests continue to use Laravel's in-memory `array` store and require no Redis service.

## Registration Assumption

The assignment labels `POST /api/register` as “Admin only,” but a new company has no authenticated Admin. This implementation treats registration as the public tenant-bootstrap operation: it atomically creates a company, its first Admin, and a Sanctum token. Every subsequent user is created by an authenticated company Admin through `POST /api/users`.

## Roles

| Capability | Admin | Manager | Employee |
| --- | --- | --- | --- |
| List company expenses | Yes | Yes | Yes |
| Create own expense | Yes | Yes | Yes |
| Update company expense | Yes | Yes | No |
| Delete company expense | Yes | No | No |
| List/create/update users | Yes | No | No |

The sole Admin of a company cannot be demoted. Another Admin must be created first.

## Remaining Work

- Queued and scheduled weekly Admin reports
- Final operational and API request documentation
