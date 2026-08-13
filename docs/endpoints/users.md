# User Management Endpoints

All user routes are scoped to the authenticated user's company. A user id from another company returns `404`. Listing and creating users is available to **Managers & Admins**; role updates and deletion are **Admin only**.

## `GET /api/v1/users`

List the company's users — paginated (15/page).

- Role: **Manager, Admin**

### Example request

```bash
curl "http://127.0.0.1:8000/api/v1/users?page=1" \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Users retrieved.",
  "data": [
    {
      "id": 1,
      "name": "Admin User",
      "email": "admin@acme.test",
      "role": "Admin",
      "company_id": 1,
      "created_at": "2026-08-13T08:51:18.000000Z",
      "updated_at": "2026-08-13T08:51:18.000000Z"
    },
    {
      "id": 2,
      "name": "Manager User",
      "email": "manager@acme.test",
      "role": "Manager",
      "company_id": 1,
      "created_at": "2026-08-13T08:51:18.000000Z",
      "updated_at": "2026-08-13T08:51:18.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "links": [
      { "url": null, "label": "&laquo; Previous", "active": false },
      { "url": "http://127.0.0.1:8000/api/v1/users?page=1", "label": "1", "active": true },
      { "url": null, "label": "Next &raquo;", "active": false }
    ],
    "path": "http://127.0.0.1:8000/api/v1/users",
    "per_page": 15,
    "to": 3,
    "total": 3
  },
  "links": {
    "first": "http://127.0.0.1:8000/api/v1/users?page=1",
    "last": "http://127.0.0.1:8000/api/v1/users?page=1",
    "prev": null,
    "next": null
  }
}
```

### Errors

- `403` — Manager/Employee token: `{"success":false,"message":"You do not have permission to perform this action.","errors":null}`
- `401` — no token

---

## `POST /api/v1/users`

Create a user in the authenticated user's company.

- Role: **Manager, Admin**
- `company_id` is pinned from the acting user and never accepted from input.
- **Managers may assign `Employee` or `Manager` roles only** — attempting `role: Admin` returns `403` (`"Managers cannot create Admin users."`). Admins may assign any role.

### Request payload

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 255 |
| `email` | string | required, valid email, unique |
| `password` | string | required, min 8 |
| `role` | string | optional — `Admin`, `Manager`, `Employee` (default `Employee`) |

### Example request

```bash
curl -X POST http://127.0.0.1:8000/api/v1/users \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"New Manager","email":"newmanager@acme.test","password":"password","role":"Manager"}'
```

### Example response — `201`

```json
{
  "success": true,
  "message": "User created.",
  "data": {
    "id": 12,
    "name": "New Manager",
    "email": "newmanager@acme.test",
    "role": "Manager",
    "company_id": 1,
    "created_at": "2026-08-13T12:58:00.000000Z",
    "updated_at": "2026-08-13T12:58:00.000000Z"
  }
}
```

### Errors

- `403` — Manager/Employee token
- `422` — duplicate email, invalid role, short password

---

## `PUT /api/v1/users/{id}`

Change a user's role.

- Role: **Admin only**
- Changing **your own** role is blocked (`403`) so an admin cannot lock themselves out of their tenant.

### Request payload

| Field | Type | Rules |
|---|---|---|
| `role` | string | required — `Admin`, `Manager`, `Employee` |

### Example request

```bash
curl -X PUT http://127.0.0.1:8000/api/v1/users/3 \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"role":"Manager"}'
```

### Example response — `200`

```json
{
  "success": true,
  "message": "User role updated.",
  "data": {
    "id": 3,
    "name": "Employee User",
    "email": "employee@acme.test",
    "role": "Manager",
    "company_id": 1,
    "created_at": "2026-08-13T08:51:18.000000Z",
    "updated_at": "2026-08-13T13:00:00.000000Z"
  }
}
```

### Example error — `403` (own role)

```json
{
  "success": false,
  "message": "You cannot change your own role.",
  "errors": null
}
```

### Other errors

- `403` — Manager/Employee token: `"You do not have permission to perform this action."`
- `404` — user id from another company: `"Resource not found."`
- `422` — invalid role value: `{"errors":{"role":["The selected role is invalid."]}}`

---

## `DELETE /api/v1/users/{id}`

Soft-delete a user.

- Role: **Admin only**
- Deleting **your own** account is blocked (`403`) — an admin cannot remove themselves from their tenant.
- Soft-deleted users can no longer log in; they disappear from listings and their email becomes available for reuse, while their audit history is preserved.

### Example request

```bash
curl -X DELETE http://127.0.0.1:8000/api/v1/users/3 \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "User deleted.",
  "data": null
}
```

### Example error — `403` (own account)

```json
{
  "success": false,
  "message": "You cannot delete your own account.",
  "errors": null
}
```

### Other errors

- `403` — Manager/Employee token: `"You do not have permission to perform this action."`
- `404` — user id from another company: `"Resource not found."`
