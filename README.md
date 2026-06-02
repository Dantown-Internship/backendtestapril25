# 🧾 Dantown Multi-Tenant Expense Management API

A production-ready Laravel 11 API for managing expenses in a multi-tenant SaaS environment with complete role-based access control, audit logging, and performance optimization.

## ✨ Features

✅ **Multi-Tenant Support** - Complete data isolation per company  
✅ **Role-Based Access Control** - Admin, Manager, Employee roles  
✅ **Laravel Sanctum Authentication** - Secure token-based API auth  
✅ **RESTful API Endpoints** - Complete CRUD operations  
✅ **Audit Logging** - Track all changes with old/new values  
✅ **Background Jobs** - Weekly expense reports via queue  
✅ **Performance Optimized** - Caching, indexing, eager loading  
✅ **Comprehensive Documentation** - Guides for testing and deployment  

## 🚀 Quick Start

### Prerequisites
- PHP 8.1+
- Composer
- SQLite (default) or MySQL

### Installation

```bash
# 1. Navigate to project
cd /Users/mac/Downloads/dantown-backend-test

# 2. Install dependencies
composer install

# 3. Setup environment
cp .env.example .env
php artisan key:generate

# 4. Setup database
php artisan migrate:refresh --seed

# 5. Verify installation
bash verify.sh

# 6. Start development server
php artisan serve
```

**Server running at**: `http://localhost:8000`

## 🔑 Test Credentials

All test users have password: `password`

### Acme Corporation (Company 1)
- **Admin**: john.admin@acme.com
- **Manager**: jane.manager@acme.com
- **Employee**: bob.employee@acme.com

### Tech Solutions Inc (Company 2)
- **Admin**: alice.admin@techsolutions.com
- **Manager**: tom.manager@techsolutions.com
- **Employee**: sarah.employee@techsolutions.com

### Business Ventures LLC (Company 3)
- **Admin**: mike.admin@businessventures.com
- **Employee**: lucy.employee@businessventures.com

## 📚 API Endpoints

### Authentication
```
POST /api/login           - User login
POST /api/register        - Register new user (admin only)
POST /api/logout          - User logout
```

### Expenses (Company-scoped)
```
GET    /api/expenses      - List expenses (paginated, searchable)
POST   /api/expenses      - Create expense
PUT    /api/expenses/{id} - Update expense (Manager/Admin)
DELETE /api/expenses/{id} - Delete expense (Admin only)
```

### Users (Admin only)
```
GET    /api/users         - List company users
POST   /api/users         - Add new user
PUT    /api/users/{id}    - Update user role
DELETE /api/users/{id}    - Delete user
```

## 🧪 Testing

### With Postman
1. Import: `Dantown_Expense_API.postman_collection.json`
2. Login to get token
3. Test all endpoints

### With curl

```bash
# Login
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john.admin@acme.com","password":"password"}' | jq -r '.data.token')

# List expenses
curl -X GET http://localhost:8000/api/expenses \
  -H "Authorization: Bearer $TOKEN"

# Create expense
curl -X POST http://localhost:8000/api/expenses \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Office Supplies",
    "amount": 150.00,
    "category": "Supplies"
  }'
```

## 📖 Documentation

- **[IMPLEMENTATION.md](IMPLEMENTATION.md)** - Complete implementation details
- **[TESTING_AND_DEPLOYMENT.md](TESTING_AND_DEPLOYMENT.md)** - Testing and production deployment
- **[SUBMISSION.md](SUBMISSION.md)** - Submission summary with all features

## 🏗️ Architecture

### Database Schema
- **companies** - Company information
- **users** - Users with role and company_id
- **expenses** - Company expenses with audit trail
- **audit_logs** - Complete audit trail of all operations
- **personal_access_tokens** - Sanctum tokens for authentication
- **jobs** - Queue job storage

### Models & Relationships
- `Company` - has many Users, Expenses, AuditLogs
- `User` - belongs to Company, has many Expenses
- `Expense` - belongs to Company and User
- `AuditLog` - tracks all create/update/delete operations

## 🔒 Security Features

- **Multi-Tenant Isolation** - Users only see their company's data
- **Authentication** - Laravel Sanctum token-based auth
- **Authorization** - Role-based access control on all endpoints
- **Audit Trail** - Complete history of all operations
- **Validation** - Input validation on all endpoints
- **Password Hashing** - Bcrypt password encryption

## ⚙️ Configuration

### Environment Variables (.env)
```env
# Database
DB_CONNECTION=sqlite
# or for MySQL:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_DATABASE=dantown
# DB_USERNAME=root
# DB_PASSWORD=secret

# Queue
QUEUE_CONNECTION=database

# Cache
CACHE_STORE=database

# Mail (for weekly reports)
MAIL_MAILER=log  # or smtp for production
```

## 📊 Performance Features

- **Eager Loading** - Prevents N+1 query problems
- **Database Indexes** - On company_id and user_id
- **Caching** - Redis/Database caching for expense lists
- **Pagination** - Default 15 items per page
- **Search** - Full-text search on title and category

## 🔄 Background Jobs

### Weekly Expense Report
Automatically sent every Monday at 09:00 AM to all admins

```bash
# Run manually
php artisan queue:work

# Or schedule with cron
* * * * * php /path/to/artisan schedule:run
```

## 📋 Project Structure

```
├── app/
│   ├── Console/Kernel.php              # Scheduler
│   ├── Http/Controllers/Api/
│   │   ├── AuthController.php          # Login/Register
│   │   ├── ExpenseController.php       # CRUD operations
│   │   └── UserController.php          # User management
│   ├── Models/                         # Eloquent models
│   ├── Jobs/                           # Queue jobs
│   └── Mail/                           # Email templates
├── database/
│   ├── migrations/                     # Database schema
│   └── seeders/                        # Test data
├── routes/
│   └── api.php                         # API routes
├── config/
│   └── auth.php                        # Sanctum config
└── documentation files
```

## 💾 Database Setup

### Fresh Migration
```bash
php artisan migrate:fresh --seed
```

### Specific Operations
```bash
php artisan migrate              # Run migrations
php artisan migrate:rollback     # Rollback last batch
php artisan db:seed              # Run seeders
php artisan cache:clear          # Clear cache
```

## 🚀 Production Deployment

### Environment Setup
```bash
# Copy environment
cp .env.example .env

# Generate key
php artisan key:generate

# Install production dependencies
composer install --optimize-autoloader --no-dev

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Database Migration
```bash
php artisan migrate --force
```

### Queue Worker (Supervisor)
```bash
# Install supervisor
sudo apt-get install supervisor

# Create config /etc/supervisor/conf.d/dantown.conf
# Then restart supervisor
sudo supervisorctl restart all
```

See [TESTING_AND_DEPLOYMENT.md](TESTING_AND_DEPLOYMENT.md) for detailed production setup.

## 🧪 Verification

Run the verification script to check setup:
```bash
bash verify.sh
```

## 📞 Support

- **Email**: dantownhr@gmail.com
- **Phone**: 09068633429
- **Repository**: https://github.com/Dantown-Internship/backendtestapril25

## 📝 Key Implementation Details

### Task 1: Multi-Tenant Database ✅
- Companies, Users, Expenses, and AuditLog tables
- Proper relationships and foreign keys
- Indexes on frequently queried columns

### Task 2: Authentication & RBAC ✅
- Laravel Sanctum for token authentication
- Three roles: Admin, Manager, Employee
- Company data isolation enforced

### Task 3: API Endpoints ✅
- 11 RESTful endpoints
- Pagination and search
- Proper HTTP status codes

### Task 4: Performance ✅
- Eager loading prevents N+1 queries
- Database indexes on company_id and user_id
- Redis caching for expensive queries

### Task 5: Background Jobs ✅
- Weekly expense reports
- Laravel Queue integration
- Scheduler for automation

### Task 6: Audit Logging ✅
- Complete audit trail
- Change tracking (old/new values)
- User and timestamp tracking

## ✅ Implementation Status

All features implemented and tested ✅
- Database schema complete
- Authentication working
- All endpoints functional
- Security features active
- Performance optimized
- Documentation complete
- Ready for production

## 📈 Tech Stack

- **Framework**: Laravel 11
- **Language**: PHP 8.1+
- **Database**: SQLite (dev) / MySQL (prod)
- **Authentication**: Laravel Sanctum
- **Queue**: Database/Redis
- **Cache**: Database/Redis

## 📄 License

This project is provided for the Dantown technical assessment.

---

**Status**: ✅ Production Ready  
**Last Updated**: June 2, 2026  
**Version**: 1.0.0
