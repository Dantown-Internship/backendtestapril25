# Features Implemented (detailed)

## 1. Custom multi-tenancy (no third-party packages)

- **`app/Scopes/TenantScope.php`** — a global scope constraining every query on scoped models to `Auth::user()->company_id`. It uses `Auth::hasUser()` exclusively, so login, queue workers, seeders and tinker never trigger an authentication attempt (scope no-ops outside request context).
- **`app/Models/Concerns/BelongsToCompany.php`** — applied to `User`, `Expense` and `AuditLog`; adds the global scope, a `forCompany(int $companyId)` console/job scope, and the `company()` relation.
- **Isolation guarantees**: every list/update/delete resolves through scoped queries or scoped route-model binding, so a foreign id returns **404 by design** — even for under-privileged roles, because binding runs before the role middleware (no data-existence disclosure).
- **Trust boundary**: `company_id` is always pinned from the authenticated user — never accepted from request input (proven by tests that attempt to inject it).

## 2. Custom RBAC (no spatie/permission)

- **`app/Enums/Role.php`** — string-backed enum `Admin` / `Manager` / `Employee`; column + `Rule::enum` validation + model cast.
- **`app/Http/Middleware/EnsureRole.php`** — `role:Admin` / `role:Manager,Admin` per-route enforcement with envelope-shaped 403s.
- **Role matrix** (all tenant-confined):

| Role | Expenses | Users | Audit logs |
|---|---|---|---|
| Employee | list, create | — | — |
| Manager | list, create, update, **delete own** | list, create (role capped at Manager) | — |
| Admin | everything incl. delete any + restore | list, create, role updates, delete | list |

- **Future-proof authorization**: adding a role = one enum case + one middleware argument — no schema change, no permission table. Because every query goes through the tenant scope, a new role can never access data outside its company, no matter what routes it is attached to.

## 3. Manager-role expansion (tenancy-scoped)

- Managers soft-delete **their own** expenses only (`You can only delete your own expenses.` otherwise); Admins delete any.
- Managers can view their company's users and add users — but assigning the `Admin` role returns 403 (`Managers cannot create Admin users.`), preventing privilege escalation within the tenant.

## 4. SoftDeletes

- **Expenses**: soft delete preserves history; `POST /api/v1/expenses/{id}/restore` (Admin) brings them back — audited as `restored`; soft-deleted rows vanish from lists.
- **Users**: soft delete blocks login and removes the user from listings; a composite unique `(email, deleted_at)` index keeps live emails unique while freeing a deleted user's address for reuse.

## 5. Redis integration

- Expense list cache keys: `expenses:list:{companyId}:{version}:{md5(search)}:{page}` + `expenses:version:{companyId}` — the observer bumps the version on every create/update/delete/restore, so stale pages die naturally. **No cache tags** (unsupported on file/array drivers — tests run on array); read-modify-write bumps instead of `Cache::increment` for the same reason.
- Every cache read/write is wrapped in try/catch — a Redis outage can never break the API; `CACHE_STORE=file` is a documented fallback.
- Laravel's cache lives in Redis **database 1** (`REDIS_CACHE_DB` default); inspect with `redis-cli -n 1 keys '*'`.

## 6. Proper API responses

- `App\Support\ApiResponse` envelope: `{success, message, data}` / `{success, message, errors}` — **including** 401/403/404/422 (via `shouldRenderJsonWhen` + exception rendering in `bootstrap/app.php` and the `ApiRequest` base FormRequest).
- JsonResources (`UserResource`, `ExpenseResource`, `AuditLogResource`) and paginated responses preserve `meta`/`links` inside the envelope.

## 7. Sanctum authentication

- `POST /api/v1/login` (explicit `web` guard — immune to default-guard switches), `POST /api/v1/register` (Admin-only, company pinned), `POST /api/v1/logout` (revokes the presented token).

## 8. Audit logging

- `audit_logs` (id, user_id, company_id, action, changes, created_at — append-only, no updated_at) written **synchronously** by `ExpenseObserver`:
  - `updated` → `{old: changed-attrs-only, new: changed-attrs}` (restore-induced pseudo-updates suppressed)
  - `deleted` → `{old: full pre-delete row, new: null}`
  - `restored` → `{old: null, new: row}`
- Tenant-scoped admin listing: `GET /api/v1/audit-logs?action=updated|deleted|restored`.

## 9. Queues + scheduler (weekly report)

- `SendWeeklyExpenseReport` (database queue, one job **per company** for retry isolation) aggregates the last week's expenses by category and emails `WeeklyExpenseReport` to that company's admins.
- Scheduler task `weekly-expense-report` (Mondays 08:00) in `routes/console.php`; verified with `schedule:list`, `schedule:test`, `queue:work` (0 failed jobs).

## 10. Security hardening (beyond the task)

- Route-model binding resolves under the tenant scope **before** role checks — cross-tenant probes return 404 regardless of the caller's role.
- Self-role-change and self-account-delete are blocked (admins can't lock themselves out of their tenant).
- Passwords bcrypt-hashed (`hashed` cast), roles enum-validated, email uniqueness enforced at the DB level.

## 11. Performance

- Composite `(company_id, created_at)` index serves the paginated list query; eager loading with pruned columns (`user:id,name,email,role,company_id`) avoids N+1 without pulling password hashes.

## 12. Tests

- **64 tests / 186 assertions** — PHPUnit feature suite on sqlite `:memory:` with array cache/sync queue/array mail (zero infrastructure): `AuthTest`, `ExpenseManagementTest`, `UserManagementTest`, `TenantIsolationTest`, `AuditLogTest`, `WeeklyReportTest`. Covers the full role matrix, both-direction tenant isolation, soft deletes + restore, audit diffs, cache-independent behavior, and the weekly report aggregation.

## 13. Documentation

- `docs/endpoints/` — every endpoint with payloads, rules, and real example responses.
- **Postman collection** — `docs/postman/multi-tenancy-expense-management-api.json` (v2.1): all 14 endpoints as 21 requests (tenancy + search/pagination variants included), organized into Auth/Admin/Manager folders with role-specific tokens (`ADMIN_TOKEN`/`TOKEN`) — import and click through.
- `docs/readme.md` — hands-on guide (summary, quick start, endpoints, test features).
- `docs/phases/` — per-phase engineering notes and decisions.
