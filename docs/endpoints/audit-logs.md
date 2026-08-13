# Audit Log Endpoints

## `GET /api/v1/audit-logs`

List the authenticated admin's company audit trail — newest first, paginated (15/page).

- Role: **Admin only**
- Tenant-scoped: only rows for the admin's company appear.
- Logged actions: `updated` (changed fields, old + new), `deleted` (full pre-delete row), `restored`.

### Query parameters

| Param | Type | Description |
|---|---|---|
| `action` | string | optional — filter by `updated`, `deleted` or `restored` |
| `page` | integer | optional — page number, default 1 |

### Example request

```bash
curl "http://127.0.0.1:8000/api/v1/audit-logs?action=updated&page=1" \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Audit logs retrieved.",
  "data": [
    {
      "id": 2,
      "action": "updated",
      "changes": {
        "old": {
          "title": "Original title",
          "amount": "100.00",
          "updated_at": "2026-08-13T09:10:00.000000Z"
        },
        "new": {
          "title": "New title",
          "amount": "250.50",
          "updated_at": "2026-08-13T09:12:00.000000Z"
        }
      },
      "company_id": 1,
      "user": {
        "id": 2,
        "name": "Manager User",
        "email": "manager@acme.test",
        "role": "Manager",
        "company_id": 1,
        "created_at": "2026-08-13T08:51:18.000000Z",
        "updated_at": "2026-08-13T08:51:18.000000Z"
      },
      "created_at": "2026-08-13T09:12:00.000000Z"
    },
    {
      "id": 1,
      "action": "deleted",
      "changes": {
        "old": {
          "id": 5,
          "company_id": 1,
          "user_id": 2,
          "title": "Autem reiciendis sint iure.",
          "amount": "244.96",
          "category": "Travel",
          "created_at": "2026-08-13T08:51:18.000000Z",
          "updated_at": "2026-08-13T09:11:00.000000Z",
          "deleted_at": "2026-08-13T09:11:00.000000Z"
        },
        "new": null
      },
      "company_id": 1,
      "user": {
        "id": 1,
        "name": "Admin User",
        "email": "admin@acme.test",
        "role": "Admin",
        "company_id": 1,
        "created_at": "2026-08-13T08:51:18.000000Z",
        "updated_at": "2026-08-13T08:51:18.000000Z"
      },
      "created_at": "2026-08-13T09:11:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "links": [
      { "url": null, "label": "&laquo; Previous", "active": false },
      { "url": "http://127.0.0.1:8000/api/v1/audit-logs?action=updated&page=1", "label": "1", "active": true },
      { "url": null, "label": "Next &raquo;", "active": false }
    ],
    "path": "http://127.0.0.1:8000/api/v1/audit-logs",
    "per_page": 15,
    "to": 2,
    "total": 2
  },
  "links": {
    "first": "http://127.0.0.1:8000/api/v1/audit-logs?action=updated&page=1",
    "last": "http://127.0.0.1:8000/api/v1/audit-logs?action=updated&page=1",
    "prev": null,
    "next": null
  }
}
```

### Errors

- `403` — Manager/Employee token: `{"success":false,"message":"You do not have permission to perform this action.","errors":null}`
- `401` — no token
