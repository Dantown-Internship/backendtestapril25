# PR Description (ready to paste)

---

**Full name:** Obioma Onwuka

## Notes / assumptions made

- **Multi-tenancy is single shared database with `company_id` scoping** — the task's schema (FKs on users and expenses) dictates this over database-per-tenant, which would be over-engineering for the scale.
- **Tenancy and RBAC are hand-rolled** (no stancl/tenancy, no spatie/permission) as required — a `TenantScope` global scope constrains every `User`/`Expense` query to the authenticated user's company, and a string-backed `Role` enum + custom `role:` middleware enforce the role matrix.
- **Expenses and users use SoftDeletes** — deletes preserve history; expenses can be restored (audited); a composite unique `(email, deleted_at)` index lets a soft-deleted user's email be reused safely.
- **Manager expansion** (beyond the task's matrix): Managers may soft-delete their **own** expenses only, and view/add users — but can never assign the `Admin` role (privilege-escalation guard).
- **Synchronous audit writes** from the observer — the acting user's id is only reliably available while the request is in flight; queuing them would add infrastructure for no benefit at this scale.
- **API is versioned** under `/api/v1` from day one.
- **Stack details**: Laravel 12 + Sanctum 4; `predis/predis` (no phpredis extension locally); `QUEUE_CONNECTION=database` (task-allowed, zero extra infra); `MAIL_MAILER=log` locally so the weekly report renders to `storage/logs/laravel.log`; `CACHE_STORE=redis` with graceful fallback.
- **Composite index `(company_id, created_at)`** on expenses satisfies the required "index on company_id" (leftmost prefix) while actually serving the paginated list query (`WHERE company_id … ORDER BY created_at`); `user_id` is auto-indexed as a foreign key.
- **Seeded demo data**: two companies (Acme/Globex), each with Admin/Manager/Employee (password `password`) and 30 expenses, so every claim in this PR is reproducible in minutes.

## Features implemented

1. **Custom multi-tenancy** — `TenantScope` global scope (`Auth::hasUser()`-driven, so login/queue/console are unaffected) + `BelongsToCompany` trait + `forCompany()` console scope. Cross-tenant access resolves to **404 by design** (no data-existence disclosure); `company_id` is a trust boundary — never accepted from request input.
2. **Custom RBAC** — `App\Enums\Role` + `EnsureRole` middleware (`role:Admin` / `role:Manager,Admin`), 403 envelopes; **future-proof**: adding a role is one enum case + one middleware argument, and tenancy guarantees no role ever escapes its company.
3. **Manager-role expansion** — tenancy-scoped: soft-delete own expenses, view users, add users (role capped at Manager).
4. **SoftDeletes** — expenses (with `restore` endpoint) and users (login blocked after deletion, email reusable).
5. **Redis integration** — expense lists cached per (company, search, page) with per-company version-key invalidation (no cache tags — unsupported on file/array drivers), read-modify-write bumps, and outage-proof try/catch around every cache op.
6. **Proper API responses** — uniform envelope `{success, message, data}` / `{success, message, errors}` for **every** response including 401/403/404/422; JsonResources; pagination `meta`/`links` preserved inside the envelope.
7. **Sanctum auth** — login (explicit `web` guard), admin-only register, logout with token revocation.
8. **Audit logging** — every expense update/delete/restore recorded synchronously with old/new JSON (`changes`); tenant-scoped admin listing with `?action=` filter.
9. **Queues + scheduler** — per-company `SendWeeklyExpenseReport` job (database queue) → mailable to each company's admins; registered as `weekly-expense-report` (Mondays 08:00).
10. **Security hardening** — scoped route-model binding runs before role checks (cross-tenant = 404 even for under-privileged roles), self-role-change and self-account-delete blocked, hashed passwords, enum-validated roles, unique-email enforcement at DB level.
11. **Performance** — composite index, eager loading with pruned columns, Redis-cached lists.
12. **Tests** — 64 feature tests / 186 assertions (PHPUnit, sqlite `:memory:` — no infra needed), covering the full role matrix, tenant isolation both directions, soft deletes, audit writes, and the weekly report job.
13. **Documentation** — endpoint reference with payloads and examples in `docs/endpoints/`, a **Postman collection** (`docs/postman/`), hands-on guide (`docs/readme.md`), and per-phase engineering notes in `docs/phases/`.

## Features skipped (with reasons)

- **OpenAPI/Scribe docs** — deliberately out of scope; the endpoint reference + Postman collection cover the API surface.
- **Frontend** — the task is an API; none requested.
- **Microservices** — a single Laravel app is the right shape for this task.
- **Third-party tenancy/permission packages** — custom implementations were required.
- **Custom rate limits** — Laravel's `throttle:api` defaults are kept.
- Nothing else from the task was skipped; every task requirement plus the documented extras is implemented.

## Instructions for testing

See [testing-instructions.md](testing-instructions.md) — setup commands, seeded credentials, a full curl walkthrough, the test suite (`php artisan test` → 64/186 green), the weekly report job, and Redis notes. The quickest path: import the Postman collection and use the seeded accounts.
