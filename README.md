# Expense Management API

Multi-tenant expense management API. Each company (tenant) has its own users and
expenses, isolated from every other company. Built on Laravel + Sanctum +
stancl/tenancy.

## Setup

```
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

The app needs a database (MySQL by default, see `.env`) and, for caching, a
tagged cache store - `redis` in `.env.example`, but `array` works fine for
local testing if you don't have Redis running. `database`/`file` cache
stores don't support tags and will break the caching in
`ExpenseController`, so don't use those.

To run the queue worker (needed for the weekly report job and queued mail):

```
php artisan queue:work
```

To run the scheduler (in production this is a cron entry running
`schedule:run` every minute):

```
php artisan schedule:work
```

API docs (Swagger/OpenAPI, generated from the code by dedoc/scramble) are at
`/docs/api` once the app is running.

## How tenancy works here

Companies are the tenants (`App\Models\Company`, single-database mode via
stancl/tenancy - one shared database, every tenant-owned row carries a
`company_id`). There's no subdomain or path per company; a request identifies
its company through its Sanctum token. Because of that, tenancy is
initialized in a custom middleware (`App\Http\Middleware\InitializeTenancyFromUser`)
that runs after `auth:sanctum`, from `$request->user()->company`, instead of
one of the package's built-in domain/path identification middleware.

Once tenancy is initialized, `User`, `Expense` and `AuditLog` (all use
`BelongsToTenant`) are automatically scoped to the current company on every
query - including route-model binding, so `PUT /api/expenses/{id}` for an
expense belonging to a different company 404s rather than 403s.

## Auth & onboarding

`POST /api/register` creates a **new company** plus its first user, who is
always an Admin - there's no other way to create a company. Every other user
is added afterwards by that Admin through `POST /api/users`. This seemed like
the only interpretation of "register → Admin only" that isn't a chicken/egg
problem (you can't require an authenticated Admin to create the first Admin).

```
POST /api/register
{
  "company_name": "Acme Inc",
  "company_email": "billing@acme.test",
  "name": "Jane Admin",
  "email": "jane@acme.test",
  "password": "password",
  "password_confirmation": "password"
}
```

`POST /api/login` returns a Sanctum token for `Authorization: Bearer <token>`.

## Roles

- **Admin** - everything: manage users, manage expenses.
- **Manager** - create/update expenses, cannot delete or touch users.
- **Employee** - create/view expenses only.

Enforced by the `role` middleware for user management (Admin-only as a group)
and by `ExpensePolicy` for update/delete on expenses.

## Seeded data

`php artisan migrate --seed` creates two companies (Acme Inc, Globex Corp)
with an admin/manager/employee each and a handful of expenses, so you can
immediately test tenant isolation (log in as an Acme user, you'll never see
Globex's data) and role enforcement. Every seeded user's password is
`password`.

## Tests

```
php artisan test
```

Covers tenant isolation, role enforcement on expenses/users, and that
updating/deleting an expense writes an audit log entry.

## What's not implemented

- Password reset / email verification flows - not in the spec, skipped.
- Soft deletes on expenses - spec's audit log already keeps the old values
  of deleted expenses, so a hard delete plus audit trail felt sufficient.
