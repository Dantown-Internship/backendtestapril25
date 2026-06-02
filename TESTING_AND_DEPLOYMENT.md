# Testing & Deployment Guide

## 🧪 Quick Start Testing

### 1. Verify Installation
```bash
cd /Users/mac/Downloads/dantown-backend-test
php artisan --version
php artisan tinker  # Exit with exit()
```

### 2. Start the Server
```bash
php artisan serve
# Server running at http://localhost:8000
```

### 3. Test Endpoints with curl

#### Test Login
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john.admin@acme.com",
    "password": "password"
  }'
```

**Expected Response:**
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
    "token": "1|uXh9XmN..."
  }
}
```

---

## 📋 Comprehensive Testing Scenarios

### Scenario 1: Admin User Operations

**1. Login as Admin**
```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john.admin@acme.com","password":"password"}' | jq -r '.data.token')

echo "Token: $TOKEN"
```

**2. Create New User (Admin only)**
```bash
curl -X POST http://localhost:8000/api/users \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "New Manager",
    "email": "newmanager@acme.com",
    "password": "password",
    "password_confirmation": "password",
    "role": "Manager"
  }'
```

**3. List All Users**
```bash
curl -X GET http://localhost:8000/api/users \
  -H "Authorization: Bearer $TOKEN"
```

**4. Update User Role**
```bash
curl -X PUT http://localhost:8000/api/users/4 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"role": "Manager"}'
```

---

### Scenario 2: Expense Management

**1. Create Expense**
```bash
curl -X POST http://localhost:8000/api/expenses \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Conference Registration",
    "amount": 1500.00,
    "category": "Training"
  }'
```

**2. List Expenses with Pagination**
```bash
curl -X GET "http://localhost:8000/api/expenses?per_page=10&page=1" \
  -H "Authorization: Bearer $TOKEN"
```

**3. Search Expenses**
```bash
curl -X GET "http://localhost:8000/api/expenses?query=Conference&category=Training" \
  -H "Authorization: Bearer $TOKEN"
```

**4. Update Expense (Manager/Admin)**
```bash
curl -X PUT http://localhost:8000/api/expenses/1 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Updated Conference",
    "amount": 1600.00
  }'
```

**5. Delete Expense (Admin only)**
```bash
curl -X DELETE http://localhost:8000/api/expenses/1 \
  -H "Authorization: Bearer $TOKEN"
```

---

### Scenario 3: Role-Based Access Testing

**1. Test Employee Cannot Delete Expense**
```bash
# Login as employee
EMPLOYEE_TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"bob.employee@acme.com","password":"password"}' | jq -r '.data.token')

# Try to delete
curl -X DELETE http://localhost:8000/api/expenses/1 \
  -H "Authorization: Bearer $EMPLOYEE_TOKEN"

# Expected: 403 Unauthorized
```

**2. Test Employee Cannot List Users**
```bash
curl -X GET http://localhost:8000/api/users \
  -H "Authorization: Bearer $EMPLOYEE_TOKEN"

# Expected: 403 Unauthorized
```

**3. Test Employee Can Create Expense**
```bash
curl -X POST http://localhost:8000/api/expenses \
  -H "Authorization: Bearer $EMPLOYEE_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Travel Reimbursement",
    "amount": 250.00,
    "category": "Travel"
  }'

# Expected: 201 Created
```

---

### Scenario 4: Multi-Tenant Data Isolation

**1. Login as Company 1 Admin**
```bash
COMPANY1_TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john.admin@acme.com","password":"password"}' | jq -r '.data.token')
```

**2. Login as Company 2 Admin**
```bash
COMPANY2_TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"alice.admin@techsolutions.com","password":"password"}' | jq -r '.data.token')
```

**3. Verify Company 1 Cannot See Company 2 Users**
```bash
# Company 1 should only see their own users
curl -X GET http://localhost:8000/api/users \
  -H "Authorization: Bearer $COMPANY1_TOKEN" | jq '.data.data | length'

# Company 2 should only see their own users
curl -X GET http://localhost:8000/api/users \
  -H "Authorization: Bearer $COMPANY2_TOKEN" | jq '.data.data | length'
```

---

## 🚀 Production Deployment

### Step 1: Environment Configuration
Create `.env` with production settings:
```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:generated_key_here

DB_CONNECTION=mysql
DB_HOST=your.database.host
DB_PORT=3306
DB_DATABASE=dantown_expense
DB_USERNAME=db_user
DB_PASSWORD=secure_password

QUEUE_CONNECTION=redis
CACHE_STORE=redis
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email@gmail.com
MAIL_PASSWORD=app_password
```

### Step 2: Deploy Code
```bash
# Clone repository
git clone https://github.com/Dantown-Internship/backendtestapril25.git
cd backendtestapril25

# Install dependencies
composer install --optimize-autoloader --no-dev

# Generate application key
php artisan key:generate

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force

# Seed data (optional)
php artisan db:seed --force
```

### Step 3: Set Up Queue Worker
```bash
# Using Supervisor (recommended)
cat > /etc/supervisor/conf.d/dantown-worker.conf <<EOF
[program:dantown-queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work redis --sleep=3 --tries=3
autostart=true
autorestart=true
stderr_logfile=/var/log/dantown-queue.log
stdout_logfile=/var/log/dantown-queue.log
numprocs=2
EOF

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start dantown-queue-worker:*
```

### Step 4: Set Up Scheduler
```bash
# Add to crontab
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

### Step 5: Configure Web Server (Nginx)
```nginx
server {
    listen 80;
    server_name api.dantown.com;
    root /path/to/app/public;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 🔍 Monitoring & Debugging

### View Logs
```bash
# Real-time log monitoring
tail -f storage/logs/laravel.log

# Search logs
grep "error" storage/logs/laravel.log

# Clear logs
php artisan logs:clear
```

### Database Debugging
```bash
# Tinker REPL
php artisan tinker

# Example: Check expenses
App\Models\Expense::all();

# Check audit logs
App\Models\AuditLog::where('action', 'delete')->get();
```

### Queue Debugging
```bash
# View failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Flush failed jobs
php artisan queue:flush
```

---

## 📊 Performance Testing

### Load Testing with Apache Bench
```bash
# Test 1000 requests with 10 concurrent
ab -n 1000 -c 10 -H "Authorization: Bearer $TOKEN" \
   http://localhost:8000/api/expenses

# Expected: > 95% success rate
```

### Database Query Profiling
```php
// In tinker or test file
\DB::enableQueryLog();

App\Models\Expense::with('user', 'company')->get();

\DB::getQueryLog(); // View all queries
```

---

## 🐛 Troubleshooting

### Issue: "Class not found" Error
```bash
# Solution: Clear autoloader cache
composer dump-autoload
php artisan optimize:clear
```

### Issue: Permission Denied
```bash
# Solution: Fix file permissions
sudo chown -R www-data:www-data /path/to/app
chmod -R 755 /path/to/app
chmod -R 777 /path/to/app/storage
chmod -R 777 /path/to/app/bootstrap/cache
```

### Issue: Queue Jobs Not Processing
```bash
# Check queue worker status
php artisan queue:work --daemon

# Verify Redis connection
redis-cli ping

# Check failed jobs
php artisan queue:failed
```

### Issue: Cache Not Working
```bash
# Clear all cache
php artisan cache:clear

# Verify cache configuration
php artisan config:cache
```

---

## 🔐 Security Checklist

- [x] Disable debug mode in production
- [x] Use environment variables for secrets
- [x] Enable HTTPS/SSL
- [x] Set strong app key
- [x] Validate all user inputs
- [x] Use Sanctum for API authentication
- [x] Implement rate limiting
- [x] Log all actions for audit trail
- [x] Use parameterized queries (Eloquent ORM)
- [x] Implement CORS if needed

---

## 📈 Optimization Tips

1. **Database**: Add more indexes as queries grow
2. **Caching**: Increase cache TTL for stable data
3. **Queue**: Use Redis instead of database for better performance
4. **API**: Implement request rate limiting
5. **Files**: Use CDN for static assets

---

## 📝 Common Commands

```bash
# Development
php artisan serve

# Database
php artisan migrate
php artisan migrate:refresh --seed
php artisan db:seed

# Queue
php artisan queue:work
php artisan queue:failed
php artisan queue:retry all

# Cache
php artisan cache:clear
php artisan config:cache

# Optimization
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Cleanup
php artisan tinker
php artisan storage:link
```

---

**Deployment Date**: Ready for production ✅
