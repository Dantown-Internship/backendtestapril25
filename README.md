# Multi-Tenant Expense Management API

Laravel 12 API implementation for a SaaS expense management system with company-level tenant isolation, Sanctum token authentication, RBAC, cached expense listings, queued weekly reports, and audit logs.

## Implemented Features

- Multi-tenant `companies`, `users`, `expenses`, and `audit_logs` schema.
- Sanctum token login and protected API routes.
- RBAC roles: `Admin`, `Manager`, `Employee`.
- Tenant-safe queries: users can only read or mutate data for their own `company_id`.
- Expense listing with pagination, search by `title` or `category`, eager-loaded users, and cache keys scoped by company/query/page.
- Indexes on expense tenant/user/category columns for common filters.
- Queued weekly expense report job mailed to company admins and scheduled every Monday at 08:00.
- Audit logs for expense update/delete actions, including old and new values.
- Admin-only audit log endpoint with tenant-scoped pagination and filters.
- Feature tests for authentication, RBAC, tenant isolation, audit logging, and queued reports.

## Assumptions

- `POST /api/register` is public company onboarding and creates the first Admin user.
- `POST /api/users` is the admin-only endpoint for adding users with any allowed role under the authenticated admin's company.
- Employees can view and create company expenses, but cannot update or delete expenses.
- Managers can update company expenses, but cannot delete expenses or manage users.
- Admins can manage company users and expenses.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

The seeder creates a demo admin:

```text
email: admin@example.com
password: password
```

For Redis caching, set:

```env
CACHE_STORE=redis
REDIS_CLIENT=phpredis
```

The app also works with the default database cache store.

## API Endpoints

```text
POST   /api/login
POST   /api/register          Register company and first Admin
GET    /api/expenses
POST   /api/expenses
PUT    /api/expenses/{id}     Admin, Manager
DELETE /api/expenses/{id}     Admin only
GET    /api/users             Admin only
POST   /api/users             Admin only
PUT    /api/users/{id}        Admin only
GET    /api/audit-logs        Admin only
```

Send protected requests with:

```text
Authorization: Bearer <token>
Accept: application/json
```

Expense search example:

```text
GET /api/expenses?search=travel&per_page=15
```

Audit log filter example:

```text
GET /api/audit-logs?action=expense.updated&per_page=15
```

## Queues And Scheduler

The weekly report job uses Laravel queues. Run a worker with:

```bash
php artisan queue:work
```

Add Laravel's scheduler to cron in production:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## Tests

```bash
php artisan test
```

Current local result:

```text
Tests: 9 passed (72 assertions)
```
