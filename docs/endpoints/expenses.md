# Expense Endpoints

All expense routes require `Bearer <token>` (any role, unless noted). Every route is scoped to the authenticated user's company; foreign ids return `404`.

## `GET /api/v1/expenses`

List the company's expenses — paginated (15/page), newest first, searchable.

### Query parameters

| Param | Type | Description |
|---|---|---|
| `search` | string | optional — matches expense `title` **or** `category` (partial, case-insensitive) |
| `page` | integer | optional — page number, default 1 |

Served from the Redis cache, invalidated automatically on every expense write (per-company version keys).

### Example request

```bash
curl "http://127.0.0.1:8000/api/v1/expenses?search=Meals&page=1" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Expenses retrieved.",
  "data": [
    {
      "id": 61,
      "title": "Team lunch",
      "amount": "120.50",
      "category": "Meals",
      "company_id": 1,
      "user": {
        "id": 3,
        "name": "Employee User",
        "email": "employee@acme.test",
        "role": "Employee",
        "company_id": 1,
        "created_at": "2026-08-13T08:51:18.000000Z",
        "updated_at": "2026-08-13T08:51:18.000000Z"
      },
      "created_at": "2026-08-13T09:10:00.000000Z",
      "updated_at": "2026-08-13T09:10:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "links": [
      { "url": null, "label": "&laquo; Previous", "active": false },
      { "url": "http://127.0.0.1:8000/api/v1/expenses?search=Meals&page=1", "label": "1", "active": true },
      { "url": null, "label": "Next &raquo;", "active": false }
    ],
    "path": "http://127.0.0.1:8000/api/v1/expenses",
    "per_page": 15,
    "to": 1,
    "total": 1
  },
  "links": {
    "first": "http://127.0.0.1:8000/api/v1/expenses?search=Meals&page=1",
    "last": "http://127.0.0.1:8000/api/v1/expenses?search=Meals&page=1",
    "prev": null,
    "next": null
  }
}
```

---

## `POST /api/v1/expenses`

Create an expense — pinned to the authenticated user and their company.

- Role: **any** (Employee, Manager, Admin)
- `company_id` in the payload is ignored (derived from the token).

### Request payload

| Field | Type | Rules |
|---|---|---|
| `title` | string | required, max 255 |
| `amount` | number | required, numeric, `> 0` |
| `category` | string | required, max 255 |

### Example request

```bash
curl -X POST http://127.0.0.1:8000/api/v1/expenses \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"title":"Team lunch","amount":120.50,"category":"Meals"}'
```

### Example response — `201`

```json
{
  "success": true,
  "message": "Expense created.",
  "data": {
    "id": 61,
    "title": "Team lunch",
    "amount": "120.50",
    "category": "Meals",
    "company_id": 1,
    "user": {
      "id": 3,
      "name": "Employee User",
      "email": "employee@acme.test",
      "role": "Employee",
      "company_id": 1,
      "created_at": "2026-08-13T08:51:18.000000Z",
      "updated_at": "2026-08-13T08:51:18.000000Z"
    },
    "created_at": "2026-08-13T09:10:00.000000Z",
    "updated_at": "2026-08-13T09:10:00.000000Z"
  }
}
```

### Example error — `422`

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "title": ["The title field is required."],
    "amount": ["The amount field must be greater than 0."],
    "category": ["The category field is required."]
  }
}
```

---

## `PUT /api/v1/expenses/{id}`

Update an expense (partial updates allowed).

- Role: **Manager, Admin**

### Request payload — all optional, send only what changes

| Field | Type | Rules |
|---|---|---|
| `title` | string | max 255 |
| `amount` | number | numeric, `> 0` |
| `category` | string | max 255 |

### Example request

```bash
curl -X PUT http://127.0.0.1:8000/api/v1/expenses/61 \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"title":"Team lunch (updated)","amount":140.00}'
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Expense updated.",
  "data": {
    "id": 61,
    "title": "Team lunch (updated)",
    "amount": "140.00",
    "category": "Meals",
    "company_id": 1,
    "user": {
      "id": 3,
      "name": "Employee User",
      "email": "employee@acme.test",
      "role": "Employee",
      "company_id": 1,
      "created_at": "2026-08-13T08:51:18.000000Z",
      "updated_at": "2026-08-13T08:51:18.000000Z"
    },
    "created_at": "2026-08-13T09:10:00.000000Z",
    "updated_at": "2026-08-13T09:12:00.000000Z"
  }
}
```

### Errors

- `403` — Employee token: `{"success":false,"message":"You do not have permission to perform this action.","errors":null}`
- `404` — id belongs to another company: `{"success":false,"message":"Resource not found.","errors":null}`
- `422` — invalid field values (same shape as create)

Every successful update is recorded in `audit_logs` with the old and new values of the changed fields.

---

## `DELETE /api/v1/expenses/{id}`

Soft-delete an expense.

- Role: **Manager, Admin**
- **Managers may delete only their own expenses**; Admins may delete any expense in the company.
- The row is soft-deleted (`deleted_at` set) — it disappears from lists but history and the audit trail are preserved.

### Example request

```bash
curl -X DELETE http://127.0.0.1:8000/api/v1/expenses/61 \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Expense deleted.",
  "data": null
}
```

### Errors

- `403` — Employee token, or a Manager deleting another user's expense: `{"success":false,"message":"You can only delete your own expenses.","errors":null}`
- `404` — id belongs to another company, or already soft-deleted

The delete is recorded in `audit_logs` (`action = deleted`) with the full pre-delete row under `changes.old`.

---

## `POST /api/v1/expenses/{id}/restore`

Restore a soft-deleted expense.

- Role: **Admin only**
- Takes the raw `id` of a soft-deleted expense — ids of live expenses or other companies return `404`.

### Example request

```bash
curl -X POST http://127.0.0.1:8000/api/v1/expenses/61/restore \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Expense restored.",
  "data": {
    "id": 61,
    "title": "Team lunch",
    "amount": "120.50",
    "category": "Meals",
    "company_id": 1,
    "user": {
      "id": 3,
      "name": "Employee User",
      "email": "employee@acme.test",
      "role": "Employee",
      "company_id": 1,
      "created_at": "2026-08-13T08:51:18.000000Z",
      "updated_at": "2026-08-13T08:51:18.000000Z"
    },
    "created_at": "2026-08-13T09:10:00.000000Z",
    "updated_at": "2026-08-13T09:15:00.000000Z"
  }
}
```

### Errors

- `403` — Manager/Employee token
- `404` — id is a live expense, belongs to another company, or does not exist

The restore is recorded in `audit_logs` (`action = restored`) and reappears in list responses.
