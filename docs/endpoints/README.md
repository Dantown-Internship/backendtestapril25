# API Endpoints Reference

Every endpoint of the Expense Management API, with payloads and example requests/responses.

## Conventions

| Item | Value |
|---|---|
| Base URL (local) | `http://127.0.0.1:8000/api/v1` |
| Auth | `Authorization: Bearer <token>` (Sanctum personal access token from `/login`) |
| Content type | `Content-Type: application/json` and `Accept: application/json` |
| Envelope | Success: `{success, message, data}` · Error: `{success, message, errors}` |
| Paginated lists | `data` = items array, plus top-level `meta` and `links` |
| Dates | ISO-8601 UTC (`2026-08-13T08:51:18.000000Z`) |
| Amounts | String with 2 decimals (`"120.50"`) |
| Errors | `401` unauthenticated · `403` role violation · `404` not found / other tenant · `422` validation |

All response examples below are real outputs from the seeded application.

## Role matrix

| Role | Expenses: list/create | Expenses: update | Expenses: delete/restore | Users: list/create/role/delete | Audit logs |
|---|---|---|---|---|---|
| Employee | ✅ | ❌ 403 | ❌ 403 | ❌ 403 | ❌ 403 |
| Manager | ✅ | ✅ | ✅ own expenses only | ✅ list/create (role capped at Manager) | ❌ 403 |
| Admin | ✅ | ✅ | ✅ | ✅ | ✅ |

Tenant isolation: every endpoint operates **only on the authenticated user's company**. A cross-tenant id returns `404` (by design — no data-existence disclosure). `company_id` is always derived from the authenticated user and is **never accepted from request input**.

## Seeded demo accounts (password: `password`)

| Company | Admin | Manager | Employee |
|---|---|---|---|
| Acme Corp | `admin@acme.test` | `manager@acme.test` | `employee@acme.test` |
| Globex Inc | `admin@globex.test` | `manager@globex.test` | `employee@globex.test` |

## Quick start (curl)

```bash
# 1. Login
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@acme.test","password":"password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')

# 2. List expenses
curl -s "http://127.0.0.1:8000/api/v1/expenses?search=Meals&page=1" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

## Endpoints by file

- [auth.md](auth.md) — `POST /login`, `POST /register`, `GET /user`, `POST /logout`
- [expenses.md](expenses.md) — `GET/POST /expenses`, `PUT/DELETE /expenses/{id}`, `POST /expenses/{id}/restore`
- [users.md](users.md) — `GET/POST /users`, `PUT/DELETE /users/{id}`
- [audit-logs.md](audit-logs.md) — `GET /audit-logs`
