# Deployment Guide: Bulk Order Assignment System

This guide provides step-by-step instructions for deploying the Bulk Order Assignment System on XAMPP.

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [XAMPP Installation](#xampp-installation)
3. [PHP Configuration](#php-configuration)
4. [MySQL Configuration](#mysql-configuration)
5. [Application Setup](#application-setup)
6. [Database Setup](#database-setup)
7. [Verification](#verification)
8. [Security Considerations](#security-considerations)
9. [Troubleshooting](#troubleshooting)
10. [Performance Tuning](#performance-tuning)

---

## Prerequisites

### System Requirements

- **Operating System**: Windows 10/11, macOS, or Linux
- **RAM**: Minimum 2GB (4GB recommended)
- **Disk Space**: Minimum 500MB free space
- **Browser**: Modern web browser (Chrome, Firefox, Edge, Safari)

### Software Requirements

- **XAMPP**: Version 8.0 or higher (includes Apache, MySQL, PHP)
- **PHP**: Version 7.4 or higher (included with XAMPP)
- **MySQL**: Version 8.0 or higher (included with XAMPP)

---

## XAMPP Installation

### Windows

1. **Download XAMPP**

   - Visit [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Download XAMPP for Windows (PHP 8.0 or higher)

2. **Install XAMPP**

   - Run the installer as Administrator
   - Choose installation directory (default: `C:\xampp`)
   - Select components: Apache, MySQL, PHP, phpMyAdmin
   - Complete the installation

3. **Start XAMPP Control Panel**
   - Launch XAMPP Control Panel from Start Menu
   - Start Apache and MySQL services
   - Verify both services show "Running" status

### macOS

1. **Download XAMPP**

   - Visit [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Download XAMPP for macOS

2. **Install XAMPP**

   - Open the downloaded DMG file
   - Drag XAMPP to Applications folder
   - Open XAMPP from Applications

3. **Start Services**
   - Launch XAMPP Manager
   - Start Apache and MySQL servers
   - Verify services are running

### Linux

1. **Download XAMPP**

   ```bash
   wget https://www.apachefriends.org/xampp-files/8.0.x/xampp-linux-x64-8.0.x-installer.run
   ```

2. **Install XAMPP**

   ```bash
   chmod +x xampp-linux-x64-8.0.x-installer.run
   sudo ./xampp-linux-x64-8.0.x-installer.run
   ```

3. **Start Services**
   ```bash
   sudo /opt/lampp/lampp start
   ```

---

## PHP Configuration

### Required PHP Extensions

The following PHP extensions must be enabled (most are enabled by default in XAMPP):

- `pdo_mysql` - PDO MySQL driver
- `mysqli` - MySQL improved extension
- `json` - JSON support
- `mbstring` - Multibyte string support

### Verify PHP Extensions

1. **Check PHP Version**

   ```bash
   php -v
   ```

   Should show PHP 7.4 or higher

2. **Check Installed Extensions**
   ```bash
   php -m
   ```
   Verify the required extensions are listed

### Configure php.ini

1. **Locate php.ini**

   - Windows: `C:\xampp\php\php.ini`
   - macOS: `/Applications/XAMPP/xamppfiles/etc/php.ini`
   - Linux: `/opt/lampp/etc/php.ini`

2. **Recommended Settings**

   Edit `php.ini` and set the following values:

   ```ini
   ; Maximum execution time (seconds)
   max_execution_time = 300

   ; Maximum input time (seconds)
   max_input_time = 300

   ; Memory limit
   memory_limit = 256M

   ; Maximum POST data size
   post_max_size = 20M

   ; Maximum upload file size
   upload_max_filesize = 20M

   ; Error reporting (development)
   error_reporting = E_ALL
   display_errors = On
   display_startup_errors = On

   ; Error reporting (production)
   ; error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT
   ; display_errors = Off
   ; log_errors = On
   ; error_log = /path/to/php-error.log

   ; Timezone
   date.timezone = UTC

   ; Enable PDO MySQL
   extension=pdo_mysql

   ; Enable MySQLi
   extension=mysqli
   ```

3. **Restart Apache**
   - Stop and start Apache in XAMPP Control Panel
   - Or restart XAMPP services

---

## MySQL Configuration

### Access MySQL

1. **Using phpMyAdmin**

   - Open browser: `http://localhost/phpmyadmin`
   - Default credentials:
     - Username: `root`
     - Password: (empty)

2. **Using MySQL Command Line**

   ```bash
   # Windows
   C:\xampp\mysql\bin\mysql.exe -u root

   # macOS
   /Applications/XAMPP/xamppfiles/bin/mysql -u root

   # Linux
   /opt/lampp/bin/mysql -u root
   ```

### Configure MySQL

1. **Edit my.ini / my.cnf**

   - Windows: `C:\xampp\mysql\bin\my.ini`
   - macOS/Linux: `/opt/lampp/etc/my.cnf`

2. **Recommended Settings**

   ```ini
   [mysqld]
   # InnoDB settings for better performance
   innodb_buffer_pool_size = 256M
   innodb_log_file_size = 64M
   innodb_flush_log_at_trx_commit = 2
   innodb_flush_method = O_DIRECT

   # Connection settings
   max_connections = 200
   wait_timeout = 600
   interactive_timeout = 600

   # Query cache (if using MySQL 5.7)
   query_cache_type = 1
   query_cache_size = 32M

   # Character set
   character-set-server = utf8mb4
   collation-server = utf8mb4_unicode_ci

   # Binary logging (optional, for replication)
   # log-bin = mysql-bin
   # binlog_format = ROW

   # Slow query log (for debugging)
   slow_query_log = 1
   slow_query_log_file = /path/to/slow-query.log
   long_query_time = 2
   ```

3. **Restart MySQL**
   - Stop and start MySQL in XAMPP Control Panel

### Set MySQL Root Password (Recommended)

```sql
-- Connect to MySQL as root
mysql -u root

-- Set password
ALTER USER 'root'@'localhost' IDENTIFIED BY 'your_secure_password';
FLUSH PRIVILEGES;
EXIT;
```

**Important**: Update `config/database.php` with the new password.

---

## Application Setup

### 1. Copy Application Files

1. **Locate htdocs Directory**

   - Windows: `C:\xampp\htdocs`
   - macOS: `/Applications/XAMPP/xamppfiles/htdocs`
   - Linux: `/opt/lampp/htdocs`

2. **Create Project Directory**

   ```bash
   # Navigate to htdocs
   cd C:\xampp\htdocs  # Windows
   # cd /Applications/XAMPP/xamppfiles/htdocs  # macOS
   # cd /opt/lampp/htdocs  # Linux

   # Create project directory
   mkdir losung360-php
   ```

3. **Copy Application Files**
   - Copy all project files to `htdocs/losung360-php/`
   - Ensure directory structure is preserved:
     ```
     losung360-php/
     ├── api/
     ├── config/
     ├── docs/
     ├── sql/
     ├── src/
     ├── tests/
     └── README.md
     ```

### 2. Configure Database Connection

1. **Edit config/database.php**

   ```php
   <?php
   // Database configuration
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'order_assignment_system');
   define('DB_USER', 'root');
   define('DB_PASS', '');  // Update if you set a password
   define('DB_CHARSET', 'utf8mb4');
   ```

2. **Update Credentials**
   - Set `DB_PASS` if you configured a MySQL root password
   - Optionally create a dedicated database user (see Security Considerations)

### 3. Set File Permissions

**Linux/macOS Only**:

```bash
# Make files readable by Apache
chmod -R 755 /opt/lampp/htdocs/losung360-php

# Make config directory writable (if needed for logs)
chmod -R 775 /opt/lampp/htdocs/losung360-php/config
```

---

## Database Setup

### 1. Create Database

**Option A: Using phpMyAdmin**

1. Open `http://localhost/phpmyadmin`
2. Click "New" in the left sidebar
3. Database name: `order_assignment_system`
4. Collation: `utf8mb4_unicode_ci`
5. Click "Create"

**Option B: Using MySQL Command Line**

```sql
mysql -u root -p
CREATE DATABASE order_assignment_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### 2. Import Database Schema

**Option A: Using phpMyAdmin**

1. Select `order_assignment_system` database
2. Click "Import" tab
3. Choose file: `sql/schema.sql`
4. Click "Go"

**Option B: Using MySQL Command Line**

```bash
# Windows
C:\xampp\mysql\bin\mysql.exe -u root order_assignment_system < C:\xampp\htdocs\losung360-php\sql\schema.sql

# macOS/Linux
/opt/lampp/bin/mysql -u root order_assignment_system < /opt/lampp/htdocs/losung360-php/sql/schema.sql
```

### 3. Load Sample Data (Optional)

```bash
# Windows
C:\xampp\mysql\bin\mysql.exe -u root order_assignment_system < C:\xampp\htdocs\losung360-php\sql\sample_data.sql

# macOS/Linux
/opt/lampp/bin/mysql -u root order_assignment_system < /opt/lampp/htdocs/losung360-php/sql/sample_data.sql
```

### 4. Verify Database Setup

```bash
# Run verification script
php tests/verify_setup.php
```

Or manually verify:

```sql
mysql -u root -p order_assignment_system

-- Check tables
SHOW TABLES;

-- Check sample data
SELECT COUNT(*) FROM orders;
SELECT COUNT(*) FROM couriers;
SELECT COUNT(*) FROM courier_locations;

EXIT;
```

---

## Verification

### 1. Test Apache and PHP

1. **Create test file**: `htdocs/losung360-php/test.php`

   ```php
   <?php
   phpinfo();
   ?>
   ```

2. **Access in browser**: `http://localhost/losung360-php/test.php`
3. **Verify**: PHP info page displays
4. **Delete test file** after verification

### 2. Test Database Connection

```bash
php tests/check_couriers.php
```

Expected output: List of couriers from database

### 3. Test API Endpoints

**Option A: Using cURL**

```bash
# Test unassigned orders
curl "http://localhost/losung360-php/api/orders/unassigned.php?limit=5"

# Test available couriers
curl "http://localhost/losung360-php/api/couriers/available.php?limit=5"

# Test bulk assignment
curl -X POST "http://localhost/losung360-php/api/assignments/bulk.php" \
  -H "Content-Type: application/json" \
  -d '{"order_ids": [1, 2, 3], "assignment_mode": "partial"}'

# Test assignments
curl "http://localhost/losung360-php/api/assignments/index.php?limit=5"

# Test metrics
curl "http://localhost/losung360-php/api/metrics/"
```

**Option B: Using Test Script**

```bash
php tests/test_api_endpoints.php
```

**Option C: Using Browser**

- Open: `http://localhost/losung360-php/api/test.html`
- Interactive API testing interface

### 4. Verify All Tests Pass

```bash
# Run all test scripts
php tests/test_assignment_service.php
php tests/test_retry_service.php
php tests/test_metrics_service.php
```

---

## Security Considerations

### Production Deployment Checklist

#### 1. Database Security

**Create Dedicated Database User**:

```sql
-- Create user with limited privileges
CREATE USER 'order_app'@'localhost' IDENTIFIED BY 'strong_password_here';

-- Grant only necessary privileges
GRANT SELECT, INSERT, UPDATE, DELETE ON order_assignment_system.* TO 'order_app'@'localhost';
FLUSH PRIVILEGES;
```

**Update config/database.php**:

```php
define('DB_USER', 'order_app');
define('DB_PASS', 'strong_password_here');
```

**Remove Root Access**:

- Never use root user in production
- Set strong root password
- Disable remote root access

#### 2. PHP Security

**Update php.ini for Production**:

```ini
; Disable error display
display_errors = Off
display_startup_errors = Off

; Enable error logging
log_errors = On
error_log = /path/to/secure/php-error.log

; Disable dangerous functions
disable_functions = exec,passthru,shell_exec,system,proc_open,popen

; Hide PHP version
expose_php = Off

; Session security
session.cookie_httponly = 1
session.cookie_secure = 1  ; If using HTTPS
session.use_strict_mode = 1
```

#### 3. Application Security

**Add Authentication**:

The current API has no authentication. For production:

1. Implement API key authentication
2. Use JWT tokens for session management
3. Add rate limiting to prevent abuse
4. Implement IP whitelisting if applicable

**Example API Key Middleware**:

```php
// api/middleware/auth.php
function requireApiKey() {
    $headers = getallheaders();
    $apiKey = $headers['X-API-Key'] ?? '';

    $validKeys = ['your-secret-api-key-1', 'your-secret-api-key-2'];

    if (!in_array($apiKey, $validKeys)) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHORIZED',
                'message' => 'Invalid or missing API key'
            ]
        ]);
        exit;
    }
}
```

**HTTPS Configuration**:

1. Obtain SSL certificate (Let's Encrypt, commercial CA)
2. Configure Apache for HTTPS
3. Force HTTPS redirects
4. Update CORS settings for production domain

#### 4. File Permissions

**Linux/macOS**:

```bash
# Application files: read-only for web server
chmod -R 755 /opt/lampp/htdocs/losung360-php

# Config files: restrict access
chmod 640 /opt/lampp/htdocs/losung360-php/config/database.php
chown root:apache /opt/lampp/htdocs/losung360-php/config/database.php

# Prevent .git exposure
chmod 700 /opt/lampp/htdocs/losung360-php/.git
```

#### 5. Input Validation

All API endpoints already implement input validation. Ensure:

- All user inputs are validated
- SQL injection prevention via prepared statements
- XSS prevention via output encoding
- CSRF protection for state-changing operations

#### 6. Monitoring and Logging

**Enable Application Logging**:

```php
// Add to config/database.php or create config/logging.php
define('LOG_FILE', '/var/log/order-assignment/app.log');
define('LOG_LEVEL', 'ERROR');  // ERROR, WARN, INFO, DEBUG
```

**Monitor Logs**:

- PHP error log
- MySQL slow query log
- Application logs
- Apache access/error logs

#### 7. Backup Strategy

**Database Backups**:

```bash
# Daily backup script
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/mysql"
mysqldump -u root -p order_assignment_system > $BACKUP_DIR/backup_$DATE.sql
gzip $BACKUP_DIR/backup_$DATE.sql

# Keep only last 30 days
find $BACKUP_DIR -name "backup_*.sql.gz" -mtime +30 -delete
```

**Automate with Cron** (Linux/macOS):

```bash
# Edit crontab
crontab -e

# Add daily backup at 2 AM
0 2 * * * /path/to/backup-script.sh
```

#### 8. Network Security

- Use firewall to restrict MySQL port (3306) access
- Only allow localhost connections to MySQL
- Use VPN for remote database access
- Implement rate limiting at network level

---

## Troubleshooting

### Common Issues

#### 1. Apache Won't Start

**Symptoms**: Apache shows "Stopped" in XAMPP Control Panel

**Solutions**:

- **Port 80 in use**:

  ```bash
  # Windows: Check what's using port 80
  netstat -ano | findstr :80

  # Change Apache port in httpd.conf
  # Edit: C:\xampp\apache\conf\httpd.conf
  # Change: Listen 80 → Listen 8080
  ```

- **Skype conflict**: Disable Skype's use of ports 80/443
- **IIS conflict**: Stop IIS service if running

#### 2. MySQL Won't Start

**Symptoms**: MySQL shows "Stopped" in XAMPP Control Panel

**Solutions**:

- **Port 3306 in use**:

  ```bash
  # Check what's using port 3306
  netstat -ano | findstr :3306
  ```

- **Corrupt InnoDB**: Check MySQL error log

  ```
  C:\xampp\mysql\data\mysql_error.log
  ```

- **Recovery**: Backup data, reinstall MySQL

#### 3. Database Connection Errors

**Error**: "SQLSTATE[HY000] [2002] Connection refused"

**Solutions**:

- Verify MySQL is running
- Check database credentials in `config/database.php`
- Verify database exists: `SHOW DATABASES;`
- Check MySQL port: default is 3306

#### 4. API Returns 404

**Error**: "Not Found" when accessing API endpoints

**Solutions**:

- Verify file path: `htdocs/losung360-php/api/...`
- Check URL: `http://localhost/losung360-php/api/...`
- Verify Apache is running
- Check Apache error log

#### 5. API Returns 500 Internal Server Error

**Solutions**:

- Check PHP error log
- Enable error display temporarily:
  ```php
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  ```
- Verify database connection
- Check file permissions

#### 6. Slow Query Performance

**Solutions**:

- Run query optimization script:

  ```bash
  mysql -u root order_assignment_system < sql/optimize_queries.sql
  ```

- Check indexes:

  ```sql
  SHOW INDEX FROM orders;
  SHOW INDEX FROM couriers;
  SHOW INDEX FROM assignments;
  ```

- Analyze slow queries:

  ```sql
  -- Enable slow query log
  SET GLOBAL slow_query_log = 'ON';
  SET GLOBAL long_query_time = 2;

  -- Check slow query log
  -- Location: C:\xampp\mysql\data\hostname-slow.log
  ```

#### 7. Transaction Deadlocks

**Error**: "Deadlock found when trying to get lock"

**Solutions**:

- Reduce batch size in bulk assignments
- Implement retry logic (already included)
- Check for long-running transactions
- Optimize query order to reduce lock contention

---

## Performance Tuning

### 1. PHP Optimization

**Enable OPcache** (php.ini):

```ini
[opcache]
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
```

### 2. MySQL Optimization

**InnoDB Buffer Pool**:

```ini
# Allocate 50-70% of available RAM
innodb_buffer_pool_size = 1G  # Adjust based on RAM
```

**Query Cache** (MySQL 5.7):

```ini
query_cache_type = 1
query_cache_size = 64M
query_cache_limit = 2M
```

### 3. Application Optimization

**Batch Size Tuning**:

Test different batch sizes for optimal performance:

```bash
php tests/test_batch_size_tuning.php
```

Recommended batch sizes:

- Small datasets (< 1,000 orders): 50-100
- Medium datasets (1,000-10,000 orders): 100-200
- Large datasets (> 10,000 orders): 200-500

**Connection Pooling**:

Consider using persistent connections:

```php
// In Database class
$options = [
    PDO::ATTR_PERSISTENT => true,
    // ... other options
];
```

### 4. Monitoring Performance

**Enable Query Profiling**:

```sql
SET profiling = 1;

-- Run your query
SELECT * FROM orders WHERE status = 'NEW';

-- View profile
SHOW PROFILES;
SHOW PROFILE FOR QUERY 1;
```

**Monitor Metrics**:

```bash
# Check API metrics
curl "http://localhost/losung360-php/api/metrics/"
```

---

## Maintenance

### Regular Tasks

**Daily**:

- Monitor error logs
- Check disk space
- Review slow query log

**Weekly**:

- Backup database
- Review assignment metrics
- Check courier utilization

**Monthly**:

- Optimize database tables
- Review and archive old logs
- Update dependencies

### Database Maintenance

**Optimize Tables**:

```sql
OPTIMIZE TABLE orders;
OPTIMIZE TABLE couriers;
OPTIMIZE TABLE assignments;
OPTIMIZE TABLE assignment_logs;
```

**Analyze Tables**:

```sql
ANALYZE TABLE orders;
ANALYZE TABLE couriers;
ANALYZE TABLE assignments;
```

**Archive Old Data**:

```sql
-- Archive assignments older than 90 days
CREATE TABLE assignments_archive LIKE assignments;

INSERT INTO assignments_archive
SELECT * FROM assignments
WHERE assignment_date < DATE_SUB(NOW(), INTERVAL 90 DAY);

DELETE FROM assignments
WHERE assignment_date < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

---

## Support and Resources

### Documentation

- [API Documentation](../api/README.md)
- [Performance Optimization](PERFORMANCE_OPTIMIZATION_SUMMARY.md)
- [Query Optimization](QUERY_OPTIMIZATION.md)
- [Batch Processing](BATCH_PROCESSING.md)
- [Metrics Implementation](METRICS_IMPLEMENTATION.md)

### External Resources

- [XAMPP Documentation](https://www.apachefriends.org/docs/)
- [PHP Manual](https://www.php.net/manual/)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [Apache HTTP Server Documentation](https://httpd.apache.org/docs/)

### Getting Help

For issues or questions:

1. Check this deployment guide
2. Review troubleshooting section
3. Check application logs
4. Consult project documentation
5. Contact development team

---

## Appendix

### A. Directory Structure

```
losung360-php/
├── api/                    # REST API endpoints
│   ├── assignments/
│   │   ├── bulk.php       # Bulk assignment endpoint
│   │   └── index.php      # View assignments endpoint
│   ├── couriers/
│   │   └── available.php  # Available couriers endpoint
│   ├── metrics/
│   │   └── index.php      # Metrics endpoint
│   ├── orders/
│   │   └── unassigned.php # Unassigned orders endpoint
│   ├── README.md          # API documentation
│   ├── ResponseHandler.php
│   └── test.html          # API testing interface
├── config/
│   └── database.php       # Database configuration
├── docs/                  # Documentation
│   ├── DEPLOYMENT_GUIDE.md
│   ├── PERFORMANCE_OPTIMIZATION_SUMMARY.md
│   └── ...
├── sql/                   # SQL scripts
│   ├── schema.sql         # Database schema
│   ├── sample_data.sql    # Sample data
│   ├── optimize_queries.sql
│   └── verify_setup.sql
├── src/                   # Source code
│   ├── autoload.php
│   ├── Database.php
│   ├── Models/
│   ├── Repositories/
│   └── Services/
├── tests/                 # Test scripts
│   ├── test_api_endpoints.php
│   ├── test_assignment_service.php
│   └── ...
└── README.md              # Project README
```

### B. Environment Variables

For production, consider using environment variables:

```php
// config/database.php
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'order_assignment_system');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
```

Set environment variables:

**Windows**:

```cmd
setx DB_HOST "localhost"
setx DB_NAME "order_assignment_system"
setx DB_USER "order_app"
setx DB_PASS "your_password"
```

**Linux/macOS**:

```bash
export DB_HOST="localhost"
export DB_NAME="order_assignment_system"
export DB_USER="order_app"
export DB_PASS="your_password"
```

### C. Quick Reference Commands

**Start/Stop XAMPP**:

```bash
# Windows: Use XAMPP Control Panel

# Linux
sudo /opt/lampp/lampp start
sudo /opt/lampp/lampp stop
sudo /opt/lampp/lampp restart

# macOS: Use XAMPP Manager
```

**MySQL Commands**:

```bash
# Connect to MySQL
mysql -u root -p

# Import SQL file
mysql -u root -p database_name < file.sql

# Export database
mysqldump -u root -p database_name > backup.sql

# Show databases
mysql -u root -p -e "SHOW DATABASES;"
```

**PHP Commands**:

```bash
# Check PHP version
php -v

# Check PHP modules
php -m

# Run PHP script
php script.php

# Check PHP configuration
php -i
```

---

**Document Version**: 1.0  
**Last Updated**: January 2026  
**Maintained By**: Development Team
