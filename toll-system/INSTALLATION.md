# TollTrack Pro Installation & Troubleshooting Guide

## Quick Start - 5 Minutes

### Step 1: Create .env File
```bash
cp .env.example .env
```

### Step 2: Edit .env
Open `.env` and set database credentials:
```
DB_HOST=localhost
DB_NAME=toll_db
DB_USER=root
DB_PASS=yourpassword
```

### Step 3: Create Database
```bash
mysql -u root -p < database/toll_db.sql
```

### Step 4: Access Application
- **Dashboard**: http://localhost/toll-system/
- **Login**: admin@tolltrack.com / Admin@123
- **Test Page**: http://localhost/toll-system/test.php
- **Setup Check**: http://localhost/toll-system/setup.php

---

## Common Errors & Solutions

### Error 1: "Call to undefined function require_once()"
**Cause**: Session not started before using functions
**Fix**: All files now have `session_start()` at the top. Already fixed!

### Error 2: "PDOException: SQLSTATE[HY000]: General error"
**Cause**: Database not imported or credentials wrong
**Solution**:
```bash
# Re-import database
mysql -u root -p toll_db < database/toll_db.sql

# Verify .env credentials
cat .env | grep DB_
```

### Error 3: "No such file or directory"
**Cause**: Running from wrong directory
**Solution**:
```bash
# Make sure you're in toll-system directory
cd /path/to/toll-system
pwd  # Should show: .../toll-system

# Then test
php test.php
```

### Error 4: ".env file not found"
**Cause**: .env not created
**Solution**:
```bash
cp .env.example .env
# Edit with your database credentials
```

### Error 5: "Class 'Database' not found"
**Cause**: bootstrap.php not loading .env
**Connection**: Make sure all files include bootstrap.php FIRST:
```php
require_once 'config/bootstrap.php';  // MUST be first!
```

---

## Testing Sequence

### 1. Basic System Test (Run First)
```
http://localhost/toll-system/test.php
```
Shows PHP version, extensions, file structure

### 2. Full Setup Check
```
http://localhost/toll-system/setup.php
```
Tests database connection, directories, configuration

### 3. Try Login Page
```
http://localhost/toll-system/login.php
```
**Use:** admin@tolltrack.com / Admin@123

### 4. Access Dashboard
```
http://localhost/toll-system/dashboard.php
```
Verify real-time stats and charts load

---

## File Structure Check

Make sure these files exist:

```
toll-system/
├── config/
│   ├── bootstrap.php       ✓ Environment loader
│   ├── Database.php        ✓ PDO singleton
│   ├── auth.php            ✓ Auth functions
│   └── db.php              ✓ Quick accessor
├── controllers/
│   ├── AuthController.php      ✓ Login logic
│   ├── VehicleController.php   ✓ Vehicle CRUD
│   └── ReportController.php    ✓ Reports
├── api/
│   ├── process_toll.php    ✓ Payment endpoint
│   ├── live_stats.php      ✓ Real-time stats
│   ├── feed.php            ✓ Live feed
│   └── scan_fastag.php     ✓ FASTag scanner
├── services/
│   ├── FasTagService.php   ✓ FASTag logic
│   └── NotificationService.php ✓ Email setup
├── database/
│   └── toll_db.sql         ✓ Schema & seed
├── .env                    ✓ Configuration (create from .env.example)
├── .env.example            ✓ Template
├── .htaccess               ✓ Apache routing
├── login.php               ✓ Login page
├── dashboard.php           ✓ Dashboard
├── vehicles.php            ✓ Vehicle management
├── test.php                ✓ System test
├── setup.php               ✓ Setup check
└── README.md               ✓ Documentation
```

---

## Database Import Troubleshooting

### If import fails:
```bash
# Check MySQL service is running
sudo systemctl start mysql  # Linux
# or start XAMPP on Windows

# Try importing with different method:
mysql -u root -p toll_db < database/toll_db.sql

# Or from MySQL console:
mysql -u root -p
> use toll_db;
> SOURCE database/toll_db.sql;
```

### Verify database imported:
```bash
mysql -u root -p -e "USE toll_db; SELECT COUNT(*) as tables FROM information_schema.tables WHERE table_schema='toll_db';"
```

Should show: **9** tables

---

## Environment Variables (.env)

Must have these:
```
DB_HOST=localhost        # Database host
DB_PORT=3306            # MySQL port
DB_NAME=toll_db         # Database name
DB_USER=root            # Database user
DB_PASS=                # Database password
DB_CHARSET=utf8mb4      # Character set

APP_NAME=TollTrack Pro  # Application name
APP_ENV=development     # Or: production
APP_DEBUG=true          # Or: false for production
```

---

## Default Test Users

After database import, login with:

| Role       | Email                    | Password  |
|-----------|--------------------------|-----------|
| Admin     | admin@tolltrack.com      | Admin@123 |
| Supervisor| supervisor@tolltrack.com | Super@123 |
| Operator  | operator1@tolltrack.com  | Oper@123  |

---

## Web Server Configuration

### Apache (XAMPP/cPanel)
- Place in: `C:\xampp\htdocs\toll-system` (XAMPP) or `/public_html/toll-system` (cPanel)
- Enable mod_rewrite: Already in `.htaccess`
- Access: http://localhost/toll-system/

### Local Development
```bash
# Option 1: Using XAMPP
Start Apache → http://localhost/toll-system/

# Option 2: Using PHP built-in server
cd toll-system
php -S localhost:8000
# Access: http://localhost:8000/login.php

# Option 3: Docker (if you have Docker installed)
docker-compose up -d
# Access: http://localhost:8080
# PHPMyAdmin: http://localhost:8081
```

---

## If Still Getting Errors

### Step 1: Check PHP error logs
```bash
# XAMPP
C:\xampp\apache\logs\error.log

# Linux
/var/log/apache2/error.log

# Docker
docker-compose logs php-apache
```

### Step 2: Check file permissions
```bash
# Linux/Mac
chmod 755 -R .
chmod 777 receipts logs

# Windows (in PowerShell as Admin)
icacls . /grant Everyone:F /T
```

### Step 3: Verify configuration
```bash
# Test PHP can read .env
php -r "require 'config/bootstrap.php'; var_dump(\$_ENV['DB_HOST'] ?? 'NOT LOADED');"

# Should show: string(9) "localhost"
```

---

## Getting Help

1. **Run test.php** first to identify specific issues
2. **Check error_log** in logs/ directory
3. **Verify .env** is properly formatted
4. **Confirm database** was imported successfully
5. **Check file permissions** on receipts/ and logs/ directories

---

## Production Deployment

### Before going live:
1. Change all default passwords
2. Set `APP_ENV=production`
3. Set `APP_DEBUG=false`
4. Configure SMTP for emails
5. Run security check: `/security_check.php`
6. Enable HTTPS in .htaccess
7. Set up automated backups

See `deploy.sh` and `docker-compose.yml` for deployment options.
