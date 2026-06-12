# Multi-Tenant SaaS Expense Management API

A secure, scalable, and multi-tenant Expense Management API built with Laravel 12. The system allows multiple companies to manage their expenses independently while ensuring strict tenant isolation, role-based access control, audit logging, and background job processing.

---

## Features

### Multi-Tenant Architecture

* Company-based data isolation
* Users can only access records belonging to their company
* Global tenant scope applied to company-owned resources

### Authentication

* Laravel Sanctum token-based authentication
* Secure login and protected API routes

### Role-Based Access Control (RBAC)

Three supported roles:

| Role     | Permissions               |
| -------- | ------------------------- |
| ADMIN    | Manage users and expenses |
| MANAGER  | Manage expenses           |
| EMPLOYEE | Create and view expenses  |

### Expense Management

* Create expenses
* View company expenses
* Update expenses
* Delete expenses
* Search expenses by title or category
* Pagination support

### Audit Logging

Tracks:

* Expense updates
* Expense deletions

Stored information:

* User performing the action
* Company
* Action type
* Previous values
* New values

### Background Processing

* Laravel Queues
* Weekly expense report generation
* Scheduler integration

### Performance Optimizations

* Eager Loading
* Database Indexing
* Redis-ready caching support

---

# Technology Stack

* Laravel 13
* PHP 8.3
* MySQL
* Laravel Sanctum
* Laravel Queues
* Laravel Scheduler
* UUID Primary Keys

---

# Project Structure

```text
app
├── Enums
├── Http
│   ├── Controllers
│   └── Requests
├── Jobs
├── Models
├── Observers
├── Policies
├── Providers
├── Services
├── Traits
```

---

# Installation

Clone the repository:

```bash
git clone <repository-url>

cd project-directory
```

Install dependencies:

```bash
composer install
```

Copy environment file:

```bash
cp .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

Configure database credentials inside:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=multi_tenant_saas_based
DB_USERNAME=root
DB_PASSWORD=
```

---

# Database Setup

Run migrations and seeders:

```bash
php artisan migrate:fresh --seed
```

---

# Seeded Users

The application ships with a default company and three users.

| Role     | Email                                         | Password |
| -------- | --------------------------------------------- | -------- |
| ADMIN    | [admin@acme.com](mailto:admin@acme.com)       | password |
| MANAGER  | [manager@acme.com](mailto:manager@acme.com)   | password |
| EMPLOYEE | [employee@acme.com](mailto:employee@acme.com) | password |

---

# Authentication

## Login

POST

```http
/api/login
```

Request Body:

```json
{
    "email": "admin@acme.com",
    "password": "password"
}
```

Response:

```json
{
    "user": {},
    "token": "1|xxxxxxxxxxxxxxxx"
}
```

Use the returned token in all protected requests:

```http
Authorization: Bearer YOUR_TOKEN
```

---

# API Endpoints

## Authentication

### Login

```http
POST /api/login
```

### Register User

Admin Only

```http
POST /api/register
```

---

## Expenses

### List Expenses

```http
GET /api/expenses
```

Supports:

```http
GET /api/expenses?search=laptop
```

---

### Create Expense

```http
POST /api/expenses
```

Body:

```json
{
    "title": "Laptop Purchase",
    "amount": 1200,
    "category": "Equipment"
}
```

---

### Update Expense

Admin / Manager Only

```http
PUT /api/expenses/{id}
```

---

### Delete Expense

Admin Only

```http
DELETE /api/expenses/{id}
```

---

## Users

### List Users

Admin Only

```http
GET /api/users
```

### Create User

Admin Only

```http
POST /api/users
```

### Update User Role

Admin Only

```http
PUT /api/users/{id}
```

---

# Multi-Tenant Security

All expense and audit log queries are automatically filtered using the authenticated user's company.

Example:

```php
Expense::query()->get();
```

Automatically becomes:

```sql
SELECT *
FROM expenses
WHERE company_id = current_user_company_id
```

This prevents cross-company data access.

---

# Audit Logging

Every expense update or delete action generates an audit log entry.

Example:

```json
{
    "action": "UPDATED",
    "changes": {
        "old": {
            "amount": 100
        },
        "new": {
            "amount": 150
        }
    }
}
```

---

# Queue Configuration

Configure queue driver:

```env
QUEUE_CONNECTION=database
```

Create queue table:

```bash
php artisan queue:table

php artisan migrate
```

Start worker:

```bash
php artisan queue:work
```

---

# Scheduler

The weekly report job is scheduled using Laravel Scheduler.

Run scheduler locally:

```bash
php artisan schedule:work
```

Production Cron:

```bash
* * * * * php /path-to-project/artisan schedule:run >> /dev/null 2>&1
```

---

# Redis Cache (Optional)

Configure Redis:

```env
CACHE_STORE=redis

QUEUE_CONNECTION=redis
```

Used for:

* Expense listing cache
* Queue processing

---

# Authorization Matrix

| Action            | Admin | Manager | Employee |
| ----------------- | ----- | ------- | -------- |
| View Expenses     | ✅     | ✅       | ✅        |
| Create Expense    | ✅     | ✅       | ✅        |
| Update Expense    | ✅     | ✅       | ❌        |
| Delete Expense    | ✅     | ❌       | ❌        |
| View Users        | ✅     | ❌       | ❌        |
| Create Users      | ✅     | ❌       | ❌        |
| Update User Roles | ✅     | ❌       | ❌        |

---

# Design Decisions

* Service Layer Pattern
* Form Request Validation
* Policy-Based Authorization
* Observer-Based Audit Logging
* UUID Primary Keys
* Tenant Isolation Through Global Scopes
* Queue-Based Background Processing
* Laravel Sanctum Authentication

---

