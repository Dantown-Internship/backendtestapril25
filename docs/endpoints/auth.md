# Auth Endpoints

## `POST /api/v1/login`

Authenticate and issue a Sanctum token. Public — no auth header.

### Request payload

| Field | Type | Rules |
|---|---|---|
| `email` | string | required, valid email |
| `password` | string | required |

### Example request

```bash
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@acme.test","password":"password"}'
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "user": {
      "id": 1,
      "name": "Admin User",
      "email": "admin@acme.test",
      "role": "Admin",
      "company_id": 1,
      "created_at": "2026-08-13T08:51:18.000000Z",
      "updated_at": "2026-08-13T08:51:18.000000Z"
    },
    "token": "1|nuM1Et23Dfr8sHFFZxFPxHBJ0Ts5bTZ2I0mdmPKY37bd2ea2"
  }
}
```

### Example error — `401` (wrong credentials)

```json
{
  "success": false,
  "message": "The provided credentials are incorrect.",
  "errors": null
}
```

### Example error — `422` (validation)

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field must be a valid email address."],
    "password": ["The password field is required."]
  }
}
```

---

## `POST /api/v1/register`

Create a user **in the authenticated admin's company**. There is no public self-registration.

- Auth: `Bearer <token>` · Role: **Admin only**
- `company_id` is pinned from the acting admin — a `company_id` in the payload is ignored.

### Request payload

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 255 |
| `email` | string | required, valid email, unique |
| `password` | string | required, min 8 |
| `role` | string | optional — `Admin`, `Manager`, `Employee` (default `Employee`) |

### Example request

```bash
curl -X POST http://127.0.0.1:8000/api/v1/register \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"New Manager","email":"newmanager@acme.test","password":"password","role":"Manager"}'
```

### Example response — `201`

```json
{
  "success": true,
  "message": "User registered.",
  "data": {
    "id": 11,
    "name": "New Manager",
    "email": "newmanager@acme.test",
    "role": "Manager",
    "company_id": 1,
    "created_at": "2026-08-13T12:55:00.000000Z",
    "updated_at": "2026-08-13T12:55:00.000000Z"
  }
}
```

### Example error — `403` (manager/employee token)

```json
{
  "success": false,
  "message": "You do not have permission to perform this action.",
  "errors": null
}
```

### Example error — `401` (no token)

```json
{
  "success": false,
  "message": "Unauthenticated.",
  "errors": null
}
```

### Example error — `422` (invalid role / duplicate email)

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "role": ["The selected role is invalid."]
  }
}
```

---

## `GET /api/v1/user`

The authenticated user.

- Auth: `Bearer <token>` · Role: any

### Example request

```bash
curl http://127.0.0.1:8000/api/v1/user \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Authenticated user.",
  "data": {
    "id": 2,
    "name": "Manager User",
    "email": "manager@acme.test",
    "role": "Manager",
    "company_id": 1,
    "created_at": "2026-08-13T08:51:18.000000Z",
    "updated_at": "2026-08-13T08:51:18.000000Z"
  }
}
```

---

## `POST /api/v1/logout`

Revoke the token presented with the current request.

- Auth: `Bearer <token>` · Role: any

### Example request

```bash
curl -X POST http://127.0.0.1:8000/api/v1/logout \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

### Example response — `200`

```json
{
  "success": true,
  "message": "Logged out.",
  "data": null
}
```

The presented token is deleted from `personal_access_tokens` — further requests with it return `401 Unauthenticated.`
