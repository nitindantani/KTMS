# TollTrack Pro — PHP Toll Tax Management System

A complete, production-ready toll plaza management system built with PHP 8.2, MySQL 8.0, Bootstrap 5, and jQuery. Perfect for managing toll collection, vehicle records, FASTag integration, and real-time reporting.

## 🎯 Features

- **Role-Based Authentication**: Admin, Supervisor, and Operator roles with session management
- **Vehicle Management**: CRUD operations with registration number validation and FASTag linking
- **Real-Time Toll Processing**: AJAX-powered booth operations with multiple payment modes
- **FASTag Integration**: Automated balance deduction and low-balance alerts
- **Pass Management**: Monthly and yearly passes with exemption support
- **Live Dashboard**: Real-time stats with Chart.js visualizations
- **Report Generation**: Daily, weekly, and monthly revenue reports (PDF/Excel)
- **Audit Logging**: Complete action tracking for compliance
- **Responsive Design**: Mobile-optimized operator interface
- **Email Notifications**: PHPMailer integration for alerts and receipts
- **Security**: PDO prepared statements, CSRF protection, Bcrypt passwords

## 📋 Quick Start

### Prerequisites
- PHP 8.2 or higher
- MySQL 8.0 or higher
- Apache with mod_rewrite
- Composer

### Local Setup (XAMPP)

1. **Clone or download the project**
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/yourname/toll-system.git toll-system
   ```

2. **Copy environment file**
   ```bash
   cp .env.example .env
   ```

3. **Create database**
   ```bash
   mysql -u root -p < database/toll_db.sql
   ```

4. **Set permissions**
   ```bash
   chmod 755 -R .
   chmod 777 receipts logs
   ```

5. **Access application**
   - Login: http://localhost/toll-system/login.php
   - Default: admin@tolltrack.com / Admin@123

### Docker Setup

1. **Start containers**
   ```bash
   docker-compose up -d
   ```

2. **Import database**
   ```bash
   docker-compose exec mysql mysql -u root -p toll_db < database/toll_db.sql
   ```

3. **Access services**
   - Application: http://localhost:8080
   - PHPMyAdmin: http://localhost:8081

## 📁 Project Structure

```
toll-system/
├── api/                    # AJAX API endpoints
│   ├── process_toll.php   # Toll payment processing
│   ├── live_stats.php     # Real-time statistics
│   ├── feed.php           # Live transaction feed
│   └── scan_fastag.php    # FASTag scanning
├── config/
│   ├── bootstrap.php      # Environment loader
│   ├── Database.php       # PDO singleton
│   ├── db.php             # Quick accessor
│   └── auth.php           # Auth helpers
├── controllers/
│   ├── AuthController.php      # Authentication
│   ├── VehicleController.php   # Vehicle CRUD
│   └── ReportController.php    # Report generation
├── services/
│   └── FasTagService.php  # FASTag operations
├── database/
│   └── toll_db.sql        # Schema and seed data
├── docker/
│   ├── Dockerfile         # PHP-Apache image
│   └── php.ini            # PHP configuration
├── assets/
│   ├── css/               # Stylesheets
│   └── js/                # JavaScript files
├── receipts/              # Generated PDFs
├── logs/                  # Error logs
├── dashboard.php          # Main dashboard
├── login.php              # Authentication page
├── vehicles.php           # Vehicle management
├── .htaccess              # Apache rewrites
├── deploy.sh              # Deployment script
└── docker-compose.yml     # Docker services
```

## 🔐 Security

- **SQL Injection**: All queries use PDO prepared statements
- **CSRF Protection**: Tokens on all forms
- **Password Security**: Bcrypt hashing (password_hash)
- **Session Security**: session_regenerate_id() on login
- **File Protection**: .htaccess blocks sensitive files (.env, /config, /vendor)
- **Input Validation**: Sanitization on all user inputs
- **HTTPS**: .htaccess redirect (uncomment for production)

## 🚀 Deployment

### cPanel/Shared Hosting

1. **Upload files via FTP/cPanel File Manager**
2. **Create MySQL database**
3. **Import database schema**
4. **Copy .env.example to .env** and update credentials
5. **Set permissions**:
   - Directories: 755
   - Files: 644
   - receipts/logs: 777
6. **Test**: Visit your-domain.com/toll-system/login.php

### Production Checklist

- [ ] Update .env with production credentials
- [ ] Change default admin password
- [ ] Enable HTTPS in .htaccess
- [ ] Set display_errors to Off
- [ ] Configure SMTP for email notifications
- [ ] Run health check: /health.php
- [ ] Test all payment modes
- [ ] Backup database regularly
- [ ] Monitor error logs

## 📊 API Endpoints

### Toll Processing
```
POST /api/process_toll.php
Body: {vehicle_id, booth_id, payment_mode, csrf_token}
Response: {success, txn_id, amount, status}
```

### Live Statistics
```
GET /api/live_stats.php?type=stats|transactions|chart
Response: {stats: {revenue, vehicle_count, active_booths, failed_transactions}}
```

### Transaction Feed
```
GET /api/feed.php?since=UNIX_TIMESTAMP
Response: {transactions: [{vehicle_reg, amount, status, timestamp}]}
```

### FASTag Scanner
```
POST /api/scan_fastag.php
Body: {booth_id, fastag_number, csrf_token}
Response: {vehicle, toll_amount, fastag_balance}
```

## 👥 Default Users

| Role       | Email                    | Password    |
|-----------|--------------------------|------------|
| Admin     | admin@tolltrack.com      | Admin@123  |
| Supervisor| supervisor@tolltrack.com | Super@123  |
| Operator  | operator1@tolltrack.com  | Oper@123   |

## 📞 Support & Documentation

- **Database Schema**: See `database/toll_db.sql`
- **Deployment**: See `deploy.sh` and Docker files
- **Prompts Guide**: See `tolltrack-prompt-guide.html`

## 📝 License

This project is provided as-is for educational and commercial use.

## 🙏 Contributing

Found a bug or have an improvement? Please create an issue or pull request.

---

**Made with ❤️ for toll management** | TollTrack Pro v1.0
