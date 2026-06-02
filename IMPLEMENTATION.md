# Multi-Tenant SaaS Expense Management API - Implementation Guide

## ✅ Completed Implementation Summary

This is a fully functional Laravel 11 API for managing expenses in a multi-tenant SaaS environment. All required features have been implemented according to the technical specifications.

---

## 📋 Implementation Status

### Task 1: Multi-Tenant Database Structure ✅
- **Companies Table**: Fields include `id`, `name`, `email`, `created_at`, `updated_at`
- **Users Table (Modified)**: Added `company_id` (FK) and `role` (Enum: Admin, Manager, Employee)
- **Expenses Table**: Fields include `id`, `company_id`, `user_id`, `title`, `amount`, `category`, `created_at`, `updated_at`
  - Indexes on `company_id` and `user_id` for performance optimization
- **Audit Logs Table**: Fields include `id`, `user_id`, `company_id`, `action`, `changes`, `created_at`
  - Tracks all create, update, and delete operations with old/new values

**Models Created:**
- `Company` - with relationships to Users, Expenses, and AuditLogs
- `User` - with relationships to Company and Expenses
- `Expense` - with relationships to Company and User
- `AuditLog` - with relationships to User and Company

---

### Task 2: API Authentication & RBAC ✅
- **Laravel Sanctum** integration for token-based authentication
- **Role-Based Access Control (RBAC)**:
  - **Admin**: Full access to manage users and expenses
  - **Manager**: Can manage expenses (create, update), cannot delete
  - **Employee**: Can view and create expenses only
- **Multi-Tenant Isolation**: Users can only access data from their own company
- **Sanctum Configuration**: Added to `config/auth.php` with sanctum guard

---

### Task 3: API Endpoints ✅

#### Authentication Endpoints
```
POST /api/login              - Login user (public)
POST /api/register           - Register new user (admin only)
POST /api/logout             - Logout user (authenticated)
```

#### Expense Management Endpoints
```
GET /api/expenses            - List company expenses (paginated, searchable)
POST /api/expenses           - Create new expense (authenticated)
PUT /api/expenses/{id}       - Update expense (Manager/Admin only)
DELETE /api/expenses/{id}    - Delete expense (Admin only)
```

**Features:**
- Pagination with 15 items per page
- Search by title and category
- Company data isolation
- Audit logging on all operations

#### User Management Endpoints
```
GET /api/users              - List company users (Admin only)
POST /api/users             - Add new user (Admin only)
PUT /api/users/{id}         - Update user role (Admin only)
DELETE /api/users/{id}      - Delete user (Admin only)
```

---

### Task 4: Optimization & Performance ✅
- **Eager Loading**: Using `with()` in queries to prevent N+1 problems
- **Database Indexes**: Added on `company_id` and `user_id` in expenses and audit_logs tables
- **Redis Caching**: Implemented with cache keys for expense listings
  - Cache duration: 1 hour (3600 seconds)
  - Cache automatically cleared on create/update/delete operations
- **Query Optimization**: Efficient filtering and pagination

---

### Task 5: Background Job Processing ✅
- **Laravel Queues**: Configured to use database driver
- **Weekly Expense Report Job**: Automatically sends expense reports to all admins
- **Scheduler**: Configured in `app/Console/Kernel.php`
  - Runs every Monday at 09:00 AM
- **Mail Template**: Beautiful email template with expense summary and details

**Job Details:**
- Collects expenses from the past week
- Sends to all admin users in the company
- Includes total amount, count, and detailed breakdown
- Uses Laravel's mail system (configurable in `.env`)

---

### Task 6: Audit Logging ✅
- **Automatic Audit Trail**: Every create/update/delete is logged
- **Audit Logs Table**: Stores:
  - `action`: Type of operation (create, update, delete)
  - `changes`: JSON-encoded old and new values
  - `user_id`: Who performed the action
  - `company_id`: Which company context
- **Change Tracking**: Stores complete before/after snapshots
- **HasAuditLogs Trait**: Available for additional model-level auditing

---

## 🚀 Getting Started

### Prerequisites
- PHP 8.1 or higher
- Composer
- SQLite (default) or MySQL/PostgreSQL

### Installation

1. **Clone the repository**
```bash
git clone https://github.com/Dantown-Internship/backendtestapril25.git
cd backendtestapril25
```

2. **Install dependencies**
```bash
composer install
```

3. **Environment setup**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Database setup**
```bash
php artisan migrate:refresh --seed
```

This will:
- Create all database tables
- Seed test companies and users
- Set up test data for immediate API testing

5. **Start the development server**
```bash
php artisan serve
```

Server will run at: `http://localhost:8000`

---

## 🔑 Test Credentials

### Company 1: Acme Corporation
- **Admin**: john.admin@acme.com / password
- **Manager**: jane.manager@acme.com / password
- **Employee**: bob.employee@acme.com / password

### Company 2: Tech Solutions Inc
- **Admin**: alice.admin@techsolutions.com / password
- **Manager**: tom.manager@techsolutions.com / password
- **Employee**: sarah.employee@techsolutions.com / password

### Company 3: Business Ventures LLC
- **Admin**: mike.admin@businessventures.com / password
- **Employee**: lucy.employee@businessventures.com / password

---

## 📚 API Usage Examples

### 1. Login
```bash
POST http://localhost:8000/api/login
Content-Type: application/json

{
  "email": "john.admin@acme.com",
  "password": "password"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "company_id": 1,
      "name": "John Admin",
      "email": "john.admin@acme.com",
      "role": "Admin"
    },
    "token": "1|uXh9..."
  }
}
```

### 2. Create Expense
```bash
POST http://localhost:8000/api/expenses
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Office Supplies",
  "amount": 150.00,
  "category": "Supplies"
}
```

### 3. List Expenses
```bash
GET http://localhost:8000/api/expenses?per_page=10&page=1&query=Office
Authorization: Bearer {token}
```

### 4. Update Expense (Manager/Admin only)
```bash
PUT http://localhost:8000/api/expenses/1
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Updated Supplies",
  "amount": 200.00
}
```

### 5. List Users (Admin only)
```bash
GET http://localhost:8000/api/users
Authorization: Bearer {token}
```

---

## 🔒 Security Features

1. **Authentication**: Laravel Sanctum token-based authentication
2. **Authorization**: Role-based access control on all endpoints
3. **Multi-Tenancy**: Strict company data isolation
4. **Validation**: Input validation on all endpoints
5. **Audit Trail**: Complete audit logging of all operations
6. **Password Hashing**: Bcrypt hashing for passwords

---

## 🛠️ Configuration

### Queue Configuration
- **Driver**: Database (SQLite/MySQL)
- **Processing**: Run with `php artisan queue:work`
- **Scheduling**: Run with `php artisan schedule:run`

### Cache Configuration
- **Store**: Database
- **TTL**: 1 hour for expense listings
- **Invalidation**: Automatic on create/update/delete

### Mail Configuration
Set in `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=465
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@example.com
```

---

## 📝 Project Structure

```
app/
├── Console/
│   └── Kernel.php              # Scheduler configuration
├── Models/
│   ├── Company.php             # Company model
│   ├── User.php                # User model
│   ├── Expense.php             # Expense model
│   └── AuditLog.php            # Audit log model
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── BaseController.php       # Base response methods
│   │       ├── AuthController.php       # Auth endpoints
│   │       ├── ExpenseController.php    # Expense endpoints
│   │       └── UserController.php       # User management endpoints
│   └── Middleware/
│       └── CheckRole.php       # Role verification middleware
├── Jobs/
│   └── SendWeeklyExpenseReport.php  # Weekly report job
├── Mail/
│   └── WeeklyExpenseReport.php      # Email template
└── HasAuditLogs.php            # Audit logging trait

database/
├── migrations/                 # All migrations
├── seeders/
│   ├── CompanySeeder.php       # Seed test companies
│   └── UserSeeder.php          # Seed test users

routes/
└── api.php                     # API route definitions
```

---

## ✨ Key Features

### 1. Multi-Tenant Support
- Complete data isolation per company
- Users only see their company's data
- Secure foreign key relationships

### 2. Role-Based Access
- **Admin**: Full control over company data
- **Manager**: Can manage expenses (cannot delete users)
- **Employee**: Limited to viewing/creating own expenses

### 3. Real-time Audit Trail
- Every action is logged with timestamp
- Old and new values stored for changes
- Complete history for compliance

### 4. Performance Optimized
- Database indexes on frequently queried columns
- Eager loading to prevent N+1 queries
- Redis caching for expensive queries
- Pagination for large datasets

### 5. Automated Workflows
- Weekly expense reports sent to admins
- Configurable scheduler for custom intervals
- Queue-based async processing

---

## 🧪 Testing

### Manual Testing with curl
```bash
# Set your token
TOKEN="your_token_here"

# Get expenses
curl -X GET http://localhost:8000/api/expenses \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json"
```

### Using Postman
1. Import the provided Postman collection
2. Set the `token` variable after login
3. Test all endpoints with pre-configured requests

---

## 📊 Database Schema

### Users Table
- id (PK)
- company_id (FK to companies)
- name
- email (unique)
- password (hashed)
- role (enum: Admin, Manager, Employee)
- created_at
- updated_at

### Companies Table
- id (PK)
- name
- email
- created_at
- updated_at

### Expenses Table
- id (PK)
- company_id (FK to companies) [indexed]
- user_id (FK to users) [indexed]
- title
- amount (decimal)
- category
- created_at
- updated_at

### Audit Logs Table
- id (PK)
- user_id (FK to users) [indexed]
- company_id (FK to companies) [indexed]
- action (string)
- changes (JSON)
- created_at
- updated_at

---

## 🚀 Deployment

### Production Setup
```bash
# Build for production
composer install --optimize-autoloader --no-dev

# Generate cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force

# Start queue worker
php artisan queue:work &

# Start scheduler (in supervisor or cron)
* * * * * php /path/to/artisan schedule:run
```

---

## 📝 API Response Format

### Success Response
```json
{
  "success": true,
  "message": "Success message",
  "data": {...}
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error message",
  "errors": {
    "field": ["Error details"]
  }
}
```

---

## 🔄 Workflow Example: Complete Expense Management

1. **Admin creates a company and users**
   - Uses /api/users endpoint with Admin role

2. **Users login and get token**
   - Uses /api/login endpoint

3. **Employees create expenses**
   - Uses POST /api/expenses with token

4. **System logs all operations**
   - Automatically stored in audit_logs table

5. **Managers review and approve**
   - Uses PUT /api/expenses/{id} to update

6. **Admin prepares reports**
   - Automatic weekly reports via queued job

7. **Historical audit trail maintained**
   - All changes tracked with old/new values

---

## 📞 Support

For issues or questions:
- Email: dantownhr@gmail.com
- Phone: 09068633429

---

## 📄 Notes

- All passwords in seeders are `"password"` for testing
- SQLite database is created automatically
- Emails are logged to storage/logs in development
- Cache can be cleared with `php artisan cache:clear`
- Database can be reset with `php artisan migrate:refresh --seed`

---

## ✅ Checklist of Completed Features

- [x] Multi-tenant database structure with migrations
- [x] Company, User, Expense, and AuditLog models
- [x] Laravel Sanctum authentication
- [x] Role-based access control (Admin, Manager, Employee)
- [x] Multi-tenant data isolation
- [x] All required API endpoints
- [x] Request validation
- [x] Pagination and search functionality
- [x] Database indexes for performance
- [x] Eager loading to prevent N+1 queries
- [x] Redis caching for frequently accessed data
- [x] Background job for weekly reports
- [x] Scheduler configuration
- [x] Email template for reports
- [x] Complete audit logging with change tracking
- [x] Error handling and validation
- [x] Test data seeders
- [x] API response formatting
- [x] Route protection with authentication

---

**Last Updated**: June 2, 2026  
**Version**: 1.0.0  
**Status**: Production Ready ✅
