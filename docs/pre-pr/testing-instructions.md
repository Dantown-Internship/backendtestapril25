# Testing Instructions

## 1. Requirements

- PHP 8.2+ (built on 8.4), Composer
- MySQL 8 / MariaDB
- Redis (optional — the cache code fails over gracefully; `CACHE_STORE=file` works)
- Postman (optional — import the bundled collection)

## 2. Setup

```bash
composer install
cp .env.example .env          # defaults: mysql, downtowntest, root / no password
php artisan key:generate

mysql -u root -e "CREATE DATABASE IF NOT EXISTS downtowntest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed
php artisan serve
```

## 3. Seeded demo accounts (password: `password`)

| Company | Admin | Manager | Employee |
|---|---|---|---|
| Acme Corp | `admin@acme.test` | `manager@acme.test` | `employee@acme.test` |
| Globex Inc | `admin@globex.test` | `manager@globex.test` | `employee@globex.test` |

Two companies are seeded specifically so tenant isolation can be verified by hand. Each has 30 expenses.

## 4. Quickest path — Postman

Import `docs/postman/multi-tenancy-expense-management-api.json` into Postman. Run **Auth → Login** (admin@acme.test / password) and copy the returned token into the collection variable **`ADMIN_TOKEN`**; log in as the manager and put that token into **`TOKEN`**. The collection is organized by role — **Admin** requests use `{{ADMIN_TOKEN}}`, **Manager** requests use `{{TOKEN}}` — covering all 14 endpoints (21 requests, including tenancy and search/pagination variants).

## 5. curl walkthrough (all against `/api/v1`)

```bash
BASE=http://127.0.0.1:8000/api/v1

# login
ADMIN=$(curl -s -X POST $BASE/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@acme.test","password":"password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')

# expenses: list / search / paginate
curl -s "$BASE/expenses?search=Meals&page=1" -H "Authorization: Bearer $ADMIN" -H "Accept: application/json"

# create
curl -s -X POST $BASE/expenses -H "Authorization: Bearer $ADMIN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"title":"Team lunch","amount":120.50,"category":"Meals"}'

# update (Managers & Admins)
curl -s -X PUT $BASE/expenses/1 -H "Authorization: Bearer $ADMIN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"amount":140.00}'

# soft delete (Manager: own only, Admin: any)
curl -s -X DELETE $BASE/expenses/1 -H "Authorization: Bearer $ADMIN" -H "Accept: application/json"

# restore (Admin)
curl -s -X POST $BASE/expenses/1/restore -H "Authorization: Bearer $ADMIN" -H "Accept: application/json"

# audit trail (Admin) — actions: updated | deleted | restored
curl -s "$BASE/audit-logs?action=deleted" -H "Authorization: Bearer $ADMIN" -H "Accept: application/json"

# users (Manager & Admin for list/create; Admin for role/delete)
curl -s "$BASE/users" -H "Authorization: Bearer $ADMIN" -H "Accept: application/json"
curl -s -X POST $BASE/users -H "Authorization: Bearer $ADMIN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"name":"New User","email":"new@acme.test","password":"password","role":"Manager"}'
curl -s -X PUT $BASE/users/3 -H "Authorization: Bearer $ADMIN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"role":"Manager"}'
curl -s -X DELETE $BASE/users/3 -H "Authorization: Bearer $ADMIN" -H "Accept: application/json"

# logout revokes the token
curl -s -X POST $BASE/logout -H "Authorization: Bearer $ADMIN" -H "Accept: application/json"
```

**Negative checks worth running:**
- Cross-tenant: use an Acme token on Globex ids (users 4-6, expenses 31-60) → `404 Resource not found.`
- Employee: update/delete expenses → 403; users/audit-logs → 403
- Manager: delete another user's expense → 403; create an `Admin`-role user → 403; update roles → 403
- After deleting a user: login with their email → 401; re-registering the email → 201

## 6. Automated tests

```bash
php artisan test           # 64 tests / 186 assertions — sqlite :memory:, no MySQL/Redis needed
php vendor/bin/pint --test # code style
```

The suite covers the auth flow, the complete RBAC matrix per endpoint, tenant isolation in both directions, soft deletes + restore, audit diffs, and the weekly report aggregation (via `Mail::fake`).

## 7. Weekly expense report (queue + scheduler)

```bash
php artisan schedule:list                         # see weekly-expense-report (Mondays 08:00)
php artisan schedule:test --name=weekly-expense-report   # dispatch now
php artisan queue:work                             # process the database queue

# or once-off, synchronous:
php artisan tinker --execute="App\Jobs\SendWeeklyExpenseReport::dispatchSync(App\Models\Company::first());"

# rendered mails appear in storage/logs/laravel.log (MAIL_MAILER=log)
```

## 8. Redis notes

- The app caches expense lists in Redis **database 1** (Laravel's cache connection default) — inspect with `docker exec backendtest-redis redis-cli -n 1 keys 'expenses:*'`.
- Cache writes bump a per-company version key; outage-proof by design. Without Redis, set `CACHE_STORE=file` and everything still works.
